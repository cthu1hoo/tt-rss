<?php
/** @group integration */
final class UpdateDaemonIntegrationTest extends DbTestCase {

    // ── reap_children ──

    public function test_reap_children_removes_finished_child(): void {
        // Fork a child that exits immediately
        $pid = pcntl_fork();

        if ($pid === 0) {
            // Child: kill self immediately
            posix_kill(posix_getpid(), SIGKILL);
            exit(0);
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
            exit(0);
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
        // Note: posix_kill($pid, 0) returns true for zombies too,
        // so we must use pcntl_waitpid to confirm the child is truly gone.
        $rc = pcntl_waitpid($pid, $status, WNOHANG);
        $this->assertEquals(
            0,
            $rc,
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
            exit(0);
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

    // ── sigchld_handler ──

    public function test_sigchld_handler_reaps_children(): void {
        // Fork a child that exits immediately
        $pid = pcntl_fork();

        if ($pid === 0) {
            // Child: kill self immediately
            posix_kill(posix_getpid(), SIGKILL);
            exit(0);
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
