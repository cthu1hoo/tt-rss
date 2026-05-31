<?php
use PHPUnit\Framework\TestCase;

/**
 * Tests for Logger static methods, ERROR_NAMES, and adapter output formats.
 *
 * The Logger class is a singleton that delegates to an adapter based on
 * Config::LOG_DESTINATION. We test the adapters directly and verify the
 * static ERROR_NAMES mapping.
 */
final class LoggerTest extends TestCase {

    // =========================================================================
    // ERROR_NAMES constant
    // =========================================================================

    public function test_error_names_contains_all_standard_errors(): void {
        $this->assertArrayHasKey(E_ERROR, Logger::ERROR_NAMES);
        $this->assertArrayHasKey(E_WARNING, Logger::ERROR_NAMES);
        $this->assertArrayHasKey(E_PARSE, Logger::ERROR_NAMES);
        $this->assertArrayHasKey(E_NOTICE, Logger::ERROR_NAMES);
        $this->assertArrayHasKey(E_CORE_ERROR, Logger::ERROR_NAMES);
        $this->assertArrayHasKey(E_CORE_WARNING, Logger::ERROR_NAMES);
        $this->assertArrayHasKey(E_COMPILE_ERROR, Logger::ERROR_NAMES);
        $this->assertArrayHasKey(E_COMPILE_WARNING, Logger::ERROR_NAMES);
        $this->assertArrayHasKey(E_USER_ERROR, Logger::ERROR_NAMES);
        $this->assertArrayHasKey(E_USER_WARNING, Logger::ERROR_NAMES);
        $this->assertArrayHasKey(E_USER_NOTICE, Logger::ERROR_NAMES);
        $this->assertArrayHasKey(E_STRICT, Logger::ERROR_NAMES);
        $this->assertArrayHasKey(E_RECOVERABLE_ERROR, Logger::ERROR_NAMES);
        $this->assertArrayHasKey(E_DEPRECATED, Logger::ERROR_NAMES);
        $this->assertArrayHasKey(E_USER_DEPRECATED, Logger::ERROR_NAMES);
    }

    public function test_error_names_contains_e_all(): void {
        // Logger uses E_ALL = 32767 (older PHP value), while PHP 8.x E_ALL = 30719
        $this->assertArrayHasKey(32767, Logger::ERROR_NAMES);
        $this->assertEquals("E_ALL", Logger::ERROR_NAMES[32767]);
    }

    public function test_error_names_format(): void {
        $this->assertEquals("E_ERROR", Logger::ERROR_NAMES[E_ERROR]);
        $this->assertEquals("E_WARNING", Logger::ERROR_NAMES[E_WARNING]);
        $this->assertEquals("E_PARSE", Logger::ERROR_NAMES[E_PARSE]);
        $this->assertEquals("E_USER_ERROR", Logger::ERROR_NAMES[E_USER_ERROR]);
    }

    // =========================================================================
    // Logger constants
    // =========================================================================

    public function test_log_destination_constants(): void {
        $this->assertEquals("sql", Logger::LOG_DEST_SQL);
        $this->assertEquals("stdout", Logger::LOG_DEST_STDOUT);
        $this->assertEquals("syslog", Logger::LOG_DEST_SYSLOG);
    }

    // =========================================================================
    // Logger_Stdout adapter
    // =========================================================================

    /**
     * Map error levels to their syslog priority constants.
     * LOG_ERR=3, LOG_WARNING=4, LOG_INFO=6
     */
    private function errorToPriority(int $errno): int {
        return match ($errno) {
            E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR => 3,
            E_WARNING, E_CORE_WARNING, E_COMPILE_WARNING, E_USER_WARNING => 4,
            default => 6,
        };
    }

    public function test_stdout_adapter_logs_error(): void {
        $adapter = new Logger_Stdout();
        ob_start();
        $result = $adapter->log_error(E_ERROR, "Test error message", "test.php", 42, "");
        $output = ob_get_clean();
        $this->assertTrue($result);
        $this->assertStringContainsString((string) $this->errorToPriority(E_ERROR), $output);
        $this->assertStringContainsString("E_ERROR", $output);
        $this->assertStringContainsString("test.php:42", $output);
        $this->assertStringContainsString("Test error message", $output);
    }

    public function test_stdout_adapter_logs_warning(): void {
        $adapter = new Logger_Stdout();
        ob_start();
        $result = $adapter->log_error(E_WARNING, "Test warning", "warn.php", 10, "");
        $output = ob_get_clean();
        $this->assertTrue($result);
        $this->assertStringContainsString((string) $this->errorToPriority(E_WARNING), $output);
        $this->assertStringContainsString("E_WARNING", $output);
    }

    public function test_stdout_adapter_logs_notice(): void {
        $adapter = new Logger_Stdout();
        ob_start();
        $result = $adapter->log_error(E_NOTICE, "Test notice", "notice.php", 5, "");
        $output = ob_get_clean();
        $this->assertTrue($result);
        $this->assertStringContainsString((string) $this->errorToPriority(E_NOTICE), $output);
        $this->assertStringContainsString("E_NOTICE", $output);
    }

    public function test_stdout_adapter_logs_user_error(): void {
        $adapter = new Logger_Stdout();
        ob_start();
        $result = $adapter->log_error(E_USER_ERROR, "User error", "user.php", 99, "context info");
        $output = ob_get_clean();
        $this->assertTrue($result);
        $this->assertStringContainsString((string) $this->errorToPriority(E_USER_ERROR), $output);
        $this->assertStringContainsString("E_USER_ERROR", $output);
    }

    public function test_stdout_adapter_logs_user_warning(): void {
        $adapter = new Logger_Stdout();
        ob_start();
        $result = $adapter->log_error(E_USER_WARNING, "User warning", "userw.php", 55, "");
        $output = ob_get_clean();
        $this->assertTrue($result);
        $this->assertStringContainsString((string) $this->errorToPriority(E_USER_WARNING), $output);
    }

    public function test_stdout_adapter_logs_core_error(): void {
        $adapter = new Logger_Stdout();
        ob_start();
        $result = $adapter->log_error(E_CORE_ERROR, "Core error", "core.php", 1, "");
        $output = ob_get_clean();
        $this->assertTrue($result);
        $this->assertStringContainsString((string) $this->errorToPriority(E_CORE_ERROR), $output);
    }

    public function test_stdout_adapter_logs_compile_error(): void {
        $adapter = new Logger_Stdout();
        ob_start();
        $result = $adapter->log_error(E_COMPILE_ERROR, "Compile error", "compile.php", 0, "");
        $output = ob_get_clean();
        $this->assertTrue($result);
        $this->assertStringContainsString((string) $this->errorToPriority(E_COMPILE_ERROR), $output);
    }

    public function test_stdout_adapter_logs_parse(): void {
        $adapter = new Logger_Stdout();
        ob_start();
        $result = $adapter->log_error(E_PARSE, "Parse error", "parse.php", 0, "");
        $output = ob_get_clean();
        $this->assertTrue($result);
        $this->assertStringContainsString((string) $this->errorToPriority(E_PARSE), $output);
    }

    public function test_stdout_adapter_output_format(): void {
        $adapter = new Logger_Stdout();
        ob_start();
        $adapter->log_error(E_WARNING, "Test", "file.php", 10, "");
        $output = ob_get_clean();
        // Format: [EEE] $priority $errname ($file:$line) $errstr\n
        // errname = "E_WARNING (2)" where 2 is the error code
        $this->assertMatchesRegularExpression(
            '/^\[EEE\] 4 E_WARNING \(2\) \(file\.php:10\) Test\n$/',
            $output
        );
    }

    // =========================================================================
    // Logger_Syslog adapter (when available)
    // =========================================================================

    public function test_syslog_adapter_maps_error_levels(): void {
        // We can't easily capture syslog output, but we can verify the adapter
        // doesn't throw exceptions for different error levels.
        // If syslog is not available, the calls will fail but not throw.
        $adapter = new Logger_Syslog();

        // These should not throw exceptions
        $result = $adapter->log_error(E_ERROR, "Error", "test.php", 1, "");
        $this->assertTrue($result);

        $result = $adapter->log_error(E_WARNING, "Warning", "test.php", 2, "");
        $this->assertTrue($result);

        $result = $adapter->log_error(E_NOTICE, "Notice", "test.php", 3, "");
        $this->assertTrue($result);
    }

    // =========================================================================
    // Logger singleton behavior
    // =========================================================================

    public function test_logger_singleton_returns_same_instance(): void {
        $logger1 = $this->invokeGetInstance();
        $logger2 = $this->invokeGetInstance();
        $this->assertSame($logger1, $logger2);
    }

    public function test_logger_clone_is_prevented(): void {
        $logger = $this->invokeGetInstance();
        $this->expectException(\Error::class);
        // @phpstan-ignore-next-line
        $clone = clone $logger;
    }

    /**
     * Use reflection to access the private get_instance() method.
     */
    private function invokeGetInstance(): Logger {
        $ref = new ReflectionClass(Logger::class);
        $method = $ref->getMethod('get_instance');
        $method->setAccessible(true);
        return $method->invoke(null);
    }

    // =========================================================================
    // Logger::log() static method
    // =========================================================================

    public function test_logger_log_with_stdout_adapter(): void {
        Config::set(Config::LOG_DESTINATION, Logger::LOG_DEST_STDOUT);
        // Reset singleton so new adapter is created
        $this->resetLoggerSingleton();

        ob_start();
        $result = Logger::log(E_WARNING, "Test log message", "test context");
        $output = ob_get_clean();

        $this->assertTrue($result);
        $this->assertStringContainsString("E_WARNING", $output);
        $this->assertStringContainsString("Test log message", $output);
        // Logger_Stdout does not include context in output

        // Reset to default
        $this->resetLoggerSingleton();
    }

    public function test_logger_log_error_with_stdout_adapter(): void {
        Config::set(Config::LOG_DESTINATION, Logger::LOG_DEST_STDOUT);
        $this->resetLoggerSingleton();

        ob_start();
        $result = Logger::log_error(E_ERROR, "Error with file info", "error.php", 123, "error context");
        $output = ob_get_clean();

        $this->assertTrue($result);
        $this->assertStringContainsString("E_ERROR", $output);
        $this->assertStringContainsString("error.php:123", $output);
        $this->assertStringContainsString("Error with file info", $output);
        // Logger_Stdout does not include context in output

        $this->resetLoggerSingleton();
    }

    /**
     * Reset the Logger singleton to ensure tests don't leak adapters.
     */
    private function resetLoggerSingleton(): void {
        $ref = new ReflectionClass(Logger::class);
        $prop = $ref->getProperty('instance');
        $prop->setAccessible(true);
        $prop->setValue(null, null);
    }
}
