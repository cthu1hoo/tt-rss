<?php
use Prometheus\CollectorRegistry;
use Prometheus\Storage\InMemory;
use PrometheusPushGateway\PushGateway;
class UpdateDaemon {

    /** @var array <int,int> */
    private array $children = [];

    private int $last_checkpoint = 0;
    private int $total_jobs_count = 0;
    private int $session_jobs_count = 0;

    /** How long workers get to stop on their own before they are killed outright on shutdown */
    const SHUTDOWN_GRACE_SECONDS = 10;

    /**
     * Parses the JSON payload produced by `update.php --pending-feed-ids`.
     *
     * @return array{0: list<int>, 1: list<int>}|null [feed ids, owner ids], null if the subprocess failed
     *         or produced something we can't use (db down, php error in the child, etc)
     */
    static function parse_pending_feeds(string $output): ?array {
        $decoded = json_decode($output, true);

        if (!is_array($decoded) || count($decoded) !== 2)
            return null;

        [$feed_ids, $owners] = $decoded;

        if (!is_array($feed_ids) || !is_array($owners))
            return null;

        return [array_values(array_map('intval', $feed_ids)),
                array_values(array_map('intval', $owners))];
    }

    function collect_metrics(int $pending_feeds): void {
        if ($pushgatewayHost = Config::get(Config::METRICS_PUSHGATEWAY_HOST)) {
            Debug::log("collecting master metrics...");

            try {
                $adapter = new InMemory();
                $registry = new CollectorRegistry($adapter);
                $pusher = new PushGateway($pushgatewayHost);

                $runningGauge = $registry->registerGauge(
                    '',
                    'feed_update_running_jobs',
                    'How many feed update jobs are running',
                    []);

                $runningGauge->set(count($this->children));

                $pendingGauge = $registry->registerGauge(
                    '',
                    'feed_update_pending_feeds',
                    'How many feeds are left to update',
                    []);

                $pendingGauge->set($pending_feeds);

                $totalJobsGauge = $registry->registerGauge(
                    '',
                    'feed_update_total_jobs',
                    'Total amount of update jobs started',
                    []);

                $totalJobsGauge->set($this->total_jobs_count);

                $sessionJobsGauge = $registry->registerGauge(
                    '',
                    'feed_update_session_jobs',
                    'Amount of update jobs started during last update session',
                    []);

                $sessionJobsGauge->set($this->session_jobs_count);

                Debug::log("pushing master metrics to {$pushgatewayHost}...");

                $pusher->push($registry, 'update_daemon', ['instance' => "master"]);
            } catch (\Throwable $e) {
                Debug::log("Got exception while pushing metrics: " . $e->getMessage() .
                    " (" . get_class($e) . ") in " . $e->getFile() . ":" . $e->getLine());
            }
        }
    }

    function run(): void {
        global $argv;

        // Enable async signals for better responsiveness
        pcntl_async_signals(true);

        $longopts = array("log:",
                "log-level:",
                "interval:",
                "quiet",
                "pending-feed-ids",
                "once",
                "help");

        $options = getopt("", $longopts);

        if (isset($options["pending-feed-ids"])) {
            print json_encode(RSSUtils::get_pending_feeds());
            exit(0);
        }

        if (isset($options["help"])) {
            print "Tiny Tiny RSS update daemon.\n\n";
            print "Options:\n";
            print "  --log FILE           - log messages to FILE\n";
            print "  --log-level N        - log verbosity level\n";
            print "  --quiet              - don't output messages to stdout\n";
            print "  --once               - run all pending tasks and exit\n";
            exit(0);
        }

        Debug::set_enabled(true);

        $log_level = Debug::map_loglevel(Config::get(Config::DAEMON_LOG_LEVEL));

        if (isset($options["log-level"])) {
            $log_level = Debug::map_loglevel((int)$options["log-level"]);
        }

        Debug::set_loglevel((int) $log_level);

        if (isset($options["log"])) {
            Debug::set_quiet(isset($options['quiet']));
            Debug::set_logfile($options["log"]);
            Debug::log("Logging to " . $options["log"]);
        } else {
            if (isset($options['quiet'])) {
                Debug::set_loglevel(Debug::LOG_DISABLED);
            }
        }

        $max_jobs = Config::get(Config::DAEMON_MAX_JOBS);
        $spawn_interval = Config::get(Config::DAEMON_SLEEP_INTERVAL);

        if (Config::isMigrationNeeded()) {
            print("Schema version is wrong, please upgrade the database.\n");
            exit(1);
        }

        // Protip: children close shared database handle when terminating, it's a bad idea to
        // do database stuff on main process from now on.

        pcntl_signal(SIGCHLD, [$this, 'sigchld_handler']);
        pcntl_signal(SIGINT, [$this, 'sigterm_handler']);
        pcntl_signal(SIGTERM, [$this, 'sigterm_handler']);

        $this->last_checkpoint = -1;

        Debug::log("entering main loop (max_jobs={$max_jobs})...");

        while (true) {

            // Since sleep is interrupted by SIGCHLD, track spawn timing manually.
            $time_until_spawn = $this->last_checkpoint + $spawn_interval - time();

            if ($time_until_spawn % 60 == 0) {
                $running_jobs = count($this->children);

                Debug::log("$running_jobs active tasks, next spawn in $time_until_spawn sec.");
            }

            if ($this->last_checkpoint + $spawn_interval < time()) {
                // get the list of pending feed IDs (can't use database)
                $output = [];
                exec(Config::get(Config::PHP_EXECUTABLE) . " {$argv[0]} --pending-feed-ids", $output);

                $pending = self::parse_pending_feeds(implode("", $output));

                if ($pending === null) {
                    // the subprocess failed or produced something we can't parse; retry on the next cycle
                    Debug::log("failed to parse pending feed ids, skipping this cycle. subprocess output: " .
                        truncate_string(implode(" ", $output), 256));
                } else {
                    [$pending_feed_ids, $owners] = $pending;

                    $this->collect_metrics(count($pending_feed_ids));

                    if (count($pending_feed_ids) > 0) {
                        Debug::log(implode(", ", $pending_feed_ids));

                        for ($j = count($this->children); $j < $max_jobs; $j++) {
                            $feed_id = array_shift($pending_feed_ids);

                            ++$this->total_jobs_count;
                            ++$this->session_jobs_count;

                            if (!$feed_id) {
                                Debug::log("no feed for this task, aborting...");
                                break;
                            }

                            $pid = pcntl_fork();

                            if ($pid == -1) {
                                Debug::log("fork failed!");
                                exit(1);
                            } else if ($pid) {
                                // master process

                                Debug::log("Spawned child process with PID $pid for task $j / feed $feed_id.");
                                $this->children[$pid] = time();
                            } else {
                                // become a process group leader so that the update.php subprocess
                                // spawned below can be signalled together with this forked process
                                posix_setsid();

                                $startTime = microtime(true);

                                $exitCode = -1;

                                try {
                                    $quiet = isset($options["quiet"]) ? "--quiet" : "";
                                    $log = isset($options['log']) ? '--log '.$options['log'] : '';

                                    if ($j === 0) {
                                        $housekeeping = '--housekeeping';

                                        if (count($owners) > 0) {
                                            $housekeeping .= " --housekeeping-user " . implode(",", $owners);
                                        }
                                    } else {
                                        $housekeeping = "";
                                    }

                                    Debug::log("starting child process for feed {$feed_id} / task {$j}...");

                                    passthru(Config::get(Config::PHP_EXECUTABLE) .
                                        " update.php --update-feed $feed_id $quiet $log --log-level $log_level $housekeeping", $exitCode);

                                    Debug::log("child process for {$feed_id} finished.");
                                } catch (\Throwable $e) {
                                    // Catch any error, crash, or exception so the child doesn't escape
                                    Debug::log("CRITICAL: Child process crashed: " . $e->getMessage());
                                    $exitCode = -1;

                                } finally {
                                    if ($pushgatewayHost = Config::get(Config::METRICS_PUSHGATEWAY_HOST)) {
                                        Debug::log("collecting metrics...");

                                        try {
                                            $adapter = new InMemory();
                                            $registry = new CollectorRegistry($adapter);
                                            $pusher = new PushGateway($pushgatewayHost);

                                            $duration = microtime(true) - $startTime;

                                            $statusGauge = $registry->registerGauge(
                                                '',
                                                'feed_update_status',
                                                'Status of the last feed update attempt (1 - success, 0 - failure)',
                                                ['feed_id']);

                                            $statusGauge->set($exitCode === 0 ? 1 : 0, [(string)$feed_id]);

                                            $exitCodeGauge = $registry->registerGauge(
                                                '',
                                                'feed_update_exit_code',
                                                'The exit status code of the last feed update attempt (0 means success)',
                                                ['feed_id']
                                            );

                                            $exitCodeGauge->set($exitCode, [(string)$feed_id]);

                                            $histogram = $registry->registerHistogram(
                                                '',
                                                'feed_update_duration_seconds',
                                                'How long it took for feed to update in seconds',
                                                ['feed_id'],
                                                [1, 5, 15, 30, 60, 120, 300]
                                            );

                                            $histogram->observe($duration, [(string)$feed_id]);

                                            Debug::log("pushing metrics to {$pushgatewayHost}...");

                                            $pusher->push($registry, 'update_daemon', ['instance' => "update-feed-{$feed_id}"]);
                                        } catch (\Throwable $e) {
                                            Debug::log("Got exception while pushing metrics: " . $e->getMessage() .
                                                " (" . get_class($e) . ") in " . $e->getFile() . ":" . $e->getLine());
                                        }
                                    }

                                    // HARD EXIT. The child MUST die here. No matter what.
                                    posix_kill(posix_getpid(), SIGKILL);
                                    exit(0);
                                }
                            }
                        }
                    } else if (isset($options['once'])) {
                        Debug::log("exiting since there's nothing to do and --once was specified.");
                        return;
                    } else {
                        Debug::log("jobs ran this during session: {$this->session_jobs_count}, total: {$this->total_jobs_count}");
                        $this->session_jobs_count = 0;
                    }
                }

                $this->last_checkpoint = time();
            }

            $this->check_child_runtime();
            $this->reap_children();

            sleep(1);
        }

    }

    function reap_children(): void {
        // Loop and reap any dead child process
        while (($dead_pid = pcntl_waitpid(-1, $status, WNOHANG)) > 0) {
            Debug::log("Child process with PID $dead_pid reaped.");

            // Remove the dead PID from your tracking arrays
            unset($this->children[$dead_pid]);
        }
    }

    /**
     * Signals a worker and the update.php subprocess it runs.
     *
     * Workers call posix_setsid() right after fork, so $pid doubles as their process group
     * id; signalling the group is what keeps update.php subprocesses from being orphaned
     * when the master stops a worker.
     */
    private function kill_child(int $pid, int $signal): void {
        if (!@posix_kill(-$pid, $signal))
            posix_kill($pid, $signal);
    }

    function check_child_runtime(): void {
        foreach ($this->children as $pid => $started) {
            if (time() - $started > Config::get(Config::DAEMON_MAX_CHILD_RUNTIME) + 10) {
                Debug::log("Child process with PID $pid seems to be stuck, aborting...");

                // 1. Kill the stuck process (and whatever it spawned)
                $this->kill_child($pid, SIGKILL);

                // 2. Wait for the process to become a zombie and reap it.
                // A blocking wait is safe here since SIGKILL ensures the
                // process will terminate very shortly.
                pcntl_waitpid($pid, $status);

                // 3. Remove it from tracking right away
                unset($this->children[$pid]);
            }
        }
    }

    /**
    * @SuppressWarnings(unused)
    * @param mixed $siginfo
    */
    function sigchld_handler(int $signo, $siginfo): void {
        Debug::log("Received SIGCHLD");

        $this->reap_children();
    }

    /**
     * Stops tracked workers before the master process exits, otherwise they (and their
     * update.php subprocesses) keep running with nobody reaping them.
     *
     * @param int $signo SIGINT or SIGTERM
     */
    function sigterm_handler(int $signo): void {
        Debug::log("Received signal $signo, shutting down master process...");

        $pids = array_keys($this->children);

        foreach ($pids as $pid) {
            $this->kill_child($pid, SIGTERM);
        }

        // give workers a grace period to stop on their own
        $deadline = time() + self::SHUTDOWN_GRACE_SECONDS;

        while ($pids && time() < $deadline) {
            foreach ($pids as $i => $pid) {
                // 0 means still running, -1 means already reaped by sigchld_handler
                if (pcntl_waitpid($pid, $status, WNOHANG) != 0) {
                    unset($pids[$i]);
                }
            }

            if ($pids)
                usleep(200000);
        }

        foreach ($pids as $pid) {
            Debug::log("Worker with PID $pid did not stop on its own, killing it.");

            $this->kill_child($pid, SIGKILL);
            pcntl_waitpid($pid, $status);
        }

        exit(0);
    }
}
