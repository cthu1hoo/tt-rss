<?php
/** @group integration */
final class UpdateDaemonIntegrationTest extends DbTestCase {

    /**
     * A forked child shares the PDO connection (i.e. the socket) of the test process. When that
     * child exits normally — or just drops its handle — pdo_pgsql sends a terminate message over
     * the shared socket and PostgreSQL closes the connection for the test process as well, which
     * then breaks every later test with "no connection to the server". Children must therefore
     * die by an unhandled signal, which is also why UpdateDaemon itself ends workers with SIGKILL.
     */
    private static function child_hard_exit(): void {
        posix_kill(posix_getpid(), SIGKILL);
        exit(0); // not reached
    }

    // ── reap_children ──

    public function test_reap_children_removes_finished_child(): void {
        // Fork a child that exits immediately
        $pid = pcntl_fork();

        if ($pid === 0) {
            self::child_hard_exit();
        }

        // Parent: wait for child to become a zombie.
        // We deliberately do NOT call waitpid here — we want reap_children()
        // to do the reaping.
        usleep(100000); // 100 ms — plenty for SIGKILL to take effect

        // Inject into daemon's children tracking
        $daemon = new UpdateDaemon();
        $ref = new ReflectionClass($daemon);
        $prop = $ref->getProperty('children');
        $prop->setAccessible(true);
        $prop->setValue($daemon, [$pid => time()]);

        // Verify child is tracked
        $children = $prop->getValue($daemon);
        $this->assertArrayHasKey($pid, $children, 'Child PID should be tracked before reap');

        // Call reap_children — should reap the zombie and remove it
        $reapMethod = $ref->getMethod('reap_children');
        $reapMethod->setAccessible(true);
        $reapMethod->invoke($daemon);

        // Verify child was removed
        $children = $prop->getValue($daemon);
        $this->assertArrayNotHasKey($pid, $children, 'Child PID should be removed after reap');
    }

    public function test_reap_children_noop_when_no_dead_children(): void {
        $daemon = new UpdateDaemon();
        $ref = new ReflectionClass($daemon);
        $prop = $ref->getProperty('children');
        $prop->setAccessible(true);

        // Start with empty children
        $prop->setValue($daemon, []);

        $reapMethod = $ref->getMethod('reap_children');
        $reapMethod->setAccessible(true);
        $reapMethod->invoke($daemon);

        // Should remain empty
        $children = $prop->getValue($daemon);
        $this->assertEmpty($children);
    }

    // ── check_child_runtime ──

    public function test_check_child_runtime_kills_stuck_child(): void {
        // Fork a child that sleeps for 10 seconds (will be "stuck")
        $pid = pcntl_fork();

        if ($pid === 0) {
            // Child: sleep for a long time
            sleep(10);
            self::child_hard_exit();
        }

        // Parent: wait for child to start
        usleep(100000); // 100 ms — child is still sleeping

        $daemon = new UpdateDaemon();
        $ref = new ReflectionClass($daemon);
        $prop = $ref->getProperty('children');
        $prop->setAccessible(true);

        // Inject the child with a start time 1000 seconds ago.
        // With the default DAEMON_MAX_CHILD_RUNTIME=300, the threshold is
        // 300+10 = 310 seconds. 1000 > 310, so the child will be detected
        // as stuck and killed.
        $prop->setValue($daemon, [$pid => time() - 1000]);

        // Call check_child_runtime — should detect and kill the stuck child
        $checkMethod = $ref->getMethod('check_child_runtime');
        $checkMethod->setAccessible(true);
        $checkMethod->invoke($daemon);

        // Verify the child was removed from tracking
        $children = $prop->getValue($daemon);
        $this->assertArrayNotHasKey(
            $pid,
            $children,
            'Stuck child PID should be removed after check_child_runtime'
        );

        // Verify the child process was actually killed and reaped.
        // pcntl_waitpid returns 0 if the process was already reaped,
        // or -1 if there is no such child process at all.
        $rc = pcntl_waitpid($pid, $status, WNOHANG);
        $this->assertContains(
            $rc,
            [0, -1],
            'Stuck child should have been killed and reaped (not even a zombie)'
        );
    }

    public function test_check_child_runtime_does_not_affect_healthy_child(): void {
        $daemon = new UpdateDaemon();
        $ref = new ReflectionClass($daemon);
        $prop = $ref->getProperty('children');
        $prop->setAccessible(true);

        // Fork a child that sleeps for 5 seconds (still alive)
        $pid = pcntl_fork();

        if ($pid === 0) {
            // Child: sleep
            sleep(5);
            self::child_hard_exit();
        }

        // Parent: wait for child to start
        usleep(100000); // 100 ms — child is still sleeping

        // Inject into daemon's children tracking (with current time)
        $prop->setValue($daemon, [$pid => time()]);

        // Call check_child_runtime — should NOT kill a healthy child
        $checkMethod = $ref->getMethod('check_child_runtime');
        $checkMethod->setAccessible(true);
        $checkMethod->invoke($daemon);

        // Verify the healthy child is still tracked (not removed)
        $children = $prop->getValue($daemon);
        $this->assertArrayHasKey(
            $pid,
            $children,
            'Healthy child PID should not be removed by check_child_runtime'
        );

        // Verify the child process is still alive
        $this->assertTrue(
            @posix_kill($pid, 0),
            'Healthy child process should still be running'
        );
    }

    // ── sigterm_handler ──

    /**
     * Forks a fake master which forks a worker (optionally with a subprocess of its own),
     * then runs the daemon shutdown handler inside that master — the handler calls exit(),
     * so it cannot run in the test process.
     *
     * The worker writes its pid (and the subprocess pid, if any) to $pid_file.
     */
    private function runShutdownHandler(string $pid_file, bool $with_subprocess): void {
        $master = pcntl_fork();

        if ($master === 0) {
            // sigterm_handler() ends with exit(), so this fork cannot reach child_hard_exit()
            // itself — it has to be killed by signal before its shutdown/destructors touch the
            // shared PDO connection. Same trick as the daemon worker it stands in for.
            register_shutdown_function(function(): void {
                posix_kill(posix_getpid(), SIGKILL);
            });

            $worker = pcntl_fork();

            if ($worker === 0) {
                // workers put themselves in their own process group after fork
                posix_setsid();

                $me = posix_getpid();
                $subprocess = 0;

                if ($with_subprocess) {
                    // stands in for the update.php subprocess a real worker runs via passthru()
                    $subprocess = pcntl_fork();

                    if ($subprocess === 0) {
                        sleep(30);
                        self::child_hard_exit();
                    }
                }

                file_put_contents($pid_file, $subprocess > 0 ? "$me\n$subprocess" : (string)$me);

                sleep(30);
                self::child_hard_exit();
            }

            // wait for the worker to report its pid(s)
            for ($i = 0; $i < 50; $i++) {
                clearstatcache();

                if (filesize($pid_file)) {
                    break;
                }
                usleep(100000);
            }

            $pids = array_map('intval', array_filter(explode("\n", (string)file_get_contents($pid_file))));

            $daemon = new UpdateDaemon();
            $ref = new ReflectionClass($daemon);

            $prop = $ref->getProperty('children');
            $prop->setAccessible(true);
            $prop->setValue($daemon, [$pids[0] => time()]);

            $handler = $ref->getMethod('sigterm_handler');
            $handler->setAccessible(true);
            $handler->invoke($daemon, SIGTERM);

            exit(1); // not reached, the handler exits
        }

        pcntl_waitpid($master, $status);
    }

    public function test_sigterm_handler_stops_workers(): void {
        $pid_file = tempnam(sys_get_temp_dir(), 'ttrss_daemon_test_');

        $this->runShutdownHandler($pid_file, false);

        clearstatcache();
        $worker = (int)file_get_contents($pid_file);
        unlink($pid_file);

        $this->assertGreaterThan(0, $worker, 'worker pid should have been reported');

        // the master only exits after its workers are reaped, so this pid must be gone
        $this->assertFalse(@posix_kill($worker, 0), 'worker should be stopped by sigterm_handler');
    }

    public function test_sigterm_handler_stops_worker_subprocesses(): void {
        $pid_file = tempnam(sys_get_temp_dir(), 'ttrss_daemon_test_');

        $this->runShutdownHandler($pid_file, true);

        clearstatcache();
        $pids = array_map('intval', array_filter(explode("\n", (string)file_get_contents($pid_file))));
        unlink($pid_file);

        $this->assertCount(2, $pids, 'worker and subprocess pids should have been reported');

        [$worker, $subprocess] = $pids;

        $this->assertFalse(@posix_kill($worker, 0), 'worker should be stopped by sigterm_handler');
        $this->assertFalse(@posix_kill($subprocess, 0),
            'subprocess of the worker should be stopped too (process group signal)');
    }

    // ── sigchld_handler ──

    public function test_sigchld_handler_reaps_children(): void {
        // Fork a child that exits immediately
        $pid = pcntl_fork();

        if ($pid === 0) {
            self::child_hard_exit();
        }

        // Parent: wait for child to become a zombie (don't reap)
        usleep(100000); // 100 ms

        // Inject into daemon's children tracking
        $daemon = new UpdateDaemon();
        $ref = new ReflectionClass($daemon);
        $prop = $ref->getProperty('children');
        $prop->setAccessible(true);
        $prop->setValue($daemon, [$pid => time()]);

        // Call sigchld_handler — should delegate to reap_children
        $handlerMethod = $ref->getMethod('sigchld_handler');
        $handlerMethod->setAccessible(true);
        $handlerMethod->invoke($daemon, SIGCHLD, null);

        // Verify child was removed
        $children = $prop->getValue($daemon);
        $this->assertArrayNotHasKey($pid, $children, 'Child PID should be removed by sigchld_handler');
    }
}
