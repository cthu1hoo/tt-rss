<?php

require_once __DIR__ . "/../plugins/auth_internal/init.php";

/**
 * Integration tests for login throttling and the two-step OTP flow of
 * Auth_Internal (SECURITY_PLAN.md §6).
 *
 * The bug being regression-tested: the OTP branches of
 * Auth_Internal::authenticate() returned before the AUTH_MIN_INTERVAL check,
 * so password + TOTP combinations could be retried at line rate forever.
 *
 * NOTE: tests_integration/run.sh exports TTRSS_AUTH_MIN_INTERVAL=0, so these
 * tests pin the interval through Config::set() themselves.
 *
 * NOTE: paths that render the OTP input form call exit(), so they cannot be
 * exercised in-process; the two-step flow is tested through its building
 * blocks (otp_second_step / throttle_check / record_auth_attempt).
 */
final class AuthInternalThrottleTest extends DbTestCase {

    private const PASSWORD = "s3cret-passphrase";
    private const INTERVAL = 60;

    private Auth_Internal $auth;
    private int $uid;
    private string $login = "throttle_test_user";

    protected function setUp(): void {
        parent::setUp();

        Config::set(Config::AUTH_MIN_INTERVAL, self::INTERVAL);

        $this->auth = new Auth_Internal();

        Db::pdo()->exec("DELETE FROM ttrss_users WHERE login = '{$this->login}'");

        $user = ORM::for_table('ttrss_users')->create();
        $user->login = $this->login;
        $user->pwd_hash = UserHelper::hash_new_password(self::PASSWORD);
        $user->access_level = UserHelper::ACCESS_LEVEL_USER;
        $user->last_login = Db::NOW();
        $user->save();

        $this->uid = (int) $user->id();

        unset($_SESSION['otp_pending'], $_SESSION['login_error_msg'], $_REQUEST['otp']);
    }

    protected function tearDown(): void {
        unset($_SESSION['otp_pending'], $_REQUEST['otp']);
        Db::pdo()->exec("DELETE FROM ttrss_users WHERE login = '{$this->login}'");

        parent::tearDown();
    }

    /** Invokes a private/protected method of Auth_Internal. */
    private function callPrivate(string $method, array $args = []): mixed {
        $ref = new ReflectionMethod(Auth_Internal::class, $method);
        $ref->setAccessible(true);
        return $ref->invoke($this->auth, ...$args);
    }

    private function setOtpEnabled(bool $enabled, string $secret = '0123456789abcdef0123'): void {
        $user = ORM::for_table('ttrss_users')->find_one($this->uid);
        $user->otp_enabled = $enabled;
        $user->otp_secret = $enabled ? $secret : null;
        $user->save();
    }

    /** Stamps last_auth_attempt relative to the DB clock (same clock the code compares against). */
    private function setLastAuthAttemptSecondsAgo(int $seconds_ago): void {
        $sth = Db::pdo()->prepare("UPDATE ttrss_users SET last_auth_attempt = NOW() - make_interval(secs => ?) WHERE id = ?");
        $sth->execute([$seconds_ago, $this->uid]);
    }

    private function getLastAuthAttempt(): ?string {
        $sth = Db::pdo()->prepare("SELECT last_auth_attempt FROM ttrss_users WHERE id = ?");
        $sth->execute([$this->uid]);
        $row = $sth->fetch();

        return $row['last_auth_attempt'] ?? null;
    }

    /** Current valid TOTP code for the test user. */
    private function currentOtpCode(): int {
        $secret = UserHelper::get_otp_secret($this->uid, true);
        $this->assertNotNull($secret, "OTP secret should be available for an OTP enabled user");

        return (int) OTPHP\TOTP::create($secret)->now();
    }

    // ------------------------------------------------------------------
    // plain (non-OTP) login path
    // ------------------------------------------------------------------

    public function test_failed_password_records_auth_attempt(): void {
        $this->assertNull($this->getLastAuthAttempt());

        $this->assertFalse($this->auth->authenticate($this->login, "wrong-pass"));

        $this->assertNotNull($this->getLastAuthAttempt(),
            "failed password verification must stamp last_auth_attempt");
    }

    public function test_correct_password_does_not_record_auth_attempt(): void {
        $this->assertSame($this->uid, $this->auth->authenticate($this->login, self::PASSWORD));
        $this->assertNull($this->getLastAuthAttempt());
    }

    public function test_second_attempt_within_interval_is_throttled(): void {
        $this->assertFalse($this->auth->authenticate($this->login, "wrong-pass"));

        // even with the right password, a second attempt inside the window is refused
        $this->assertFalse($this->auth->authenticate($this->login, self::PASSWORD));
        $this->assertStringContainsString("throttled", $_SESSION['login_error_msg'] ?? '');
    }

    public function test_attempt_older_than_interval_is_allowed(): void {
        $this->setLastAuthAttemptSecondsAgo(self::INTERVAL + 30);

        $this->assertSame($this->uid, $this->auth->authenticate($this->login, self::PASSWORD));
    }

    public function test_throttle_window_is_not_extended_by_throttled_attempts(): void {
        $this->setLastAuthAttemptSecondsAgo(self::INTERVAL - 1);
        $stamped = $this->getLastAuthAttempt();
        $this->assertNotNull($stamped);

        $this->assertFalse($this->auth->authenticate($this->login, self::PASSWORD));

        $this->assertSame($stamped, $this->getLastAuthAttempt(),
            "a throttled attempt must not push the window back (that would let an attacker lock a user out indefinitely)");
    }

    // ------------------------------------------------------------------
    // OTP path — the actual §6 regression
    // ------------------------------------------------------------------

    public function test_otp_login_is_throttled_after_failed_attempt(): void {
        $this->setOtpEnabled(true);

        // a failed attempt (wrong password, correct code) records the attempt ...
        $_REQUEST['otp'] = $this->currentOtpCode();
        $this->assertFalse($this->auth->authenticate($this->login, "wrong-pass"));
        $this->assertNotNull($this->getLastAuthAttempt());

        // ... and now a complete *correct* combined attempt inside the window has
        // to be refused. before the fix this bypassed throttling entirely.
        $_REQUEST['otp'] = $this->currentOtpCode();
        $this->assertFalse($this->auth->authenticate($this->login, self::PASSWORD));
        $this->assertStringContainsString("throttled", $_SESSION['login_error_msg'] ?? '');
    }

    public function test_otp_attempt_with_wrong_password_is_recorded(): void {
        $this->setOtpEnabled(true);

        $_REQUEST['otp'] = $this->currentOtpCode();

        $this->assertFalse($this->auth->authenticate($this->login, "wrong-pass"));
        $this->assertNotNull($this->getLastAuthAttempt());
    }

    public function test_check_otp_accepts_current_code_and_rejects_others(): void {
        $this->setOtpEnabled(true);

        $this->assertTrue(UserHelper::check_otp($this->uid, $this->currentOtpCode()));

        $future = (int) OTPHP\TOTP::create(UserHelper::get_otp_secret($this->uid, true))->at(time() + 3600);
        $this->assertFalse(UserHelper::check_otp($this->uid, $future),
            "codes outside the current window must not validate (zero leeway)");
    }

    // ------------------------------------------------------------------
    // session-bound second step
    // ------------------------------------------------------------------

    public function test_second_step_accepts_valid_code(): void {
        $this->setOtpEnabled(true);

        $_SESSION['otp_pending'] = ['user_id' => $this->uid, 'time' => time(), 'attempts' => 0];

        $this->assertSame($this->uid, $this->callPrivate('otp_second_step', [$this->uid, $this->currentOtpCode()]));
        $this->assertArrayNotHasKey('otp_pending', $_SESSION,
            "successful second step must clear the pending marker");
    }

    public function test_second_step_locks_out_after_max_wrong_codes(): void {
        $this->setOtpEnabled(true);

        $_SESSION['otp_pending'] = ['user_id' => $this->uid, 'time' => time(), 'attempts' => 0];

        for ($i = 0; $i < Auth_Internal::OTP_MAX_WRONG_CODE_ATTEMPTS; $i++) {
            $this->assertFalse($this->callPrivate('otp_second_step', [$this->uid, 0]));
        }

        $this->assertSame(Auth_Internal::OTP_MAX_WRONG_CODE_ATTEMPTS, $_SESSION['otp_pending']['attempts']);
        $this->assertGreaterThan(time(), $_SESSION['otp_pending']['lockout_until'] ?? 0);

        // a correct code is refused while locked out
        $this->assertFalse($this->callPrivate('otp_second_step', [$this->uid, $this->currentOtpCode()]));
        $this->assertStringContainsString("throttled", $_SESSION['login_error_msg'] ?? '');
    }

    public function test_second_step_is_exempt_from_the_user_interval(): void {
        $this->setOtpEnabled(true);

        // the first step stamps the attempt, so the second step has to be exempt,
        // otherwise the two-step flow would throttle itself
        $this->callPrivate('record_auth_attempt', [$this->uid]);

        $this->assertTrue($this->callPrivate('throttle_check', [$this->uid, true]));
        $this->assertFalse($this->callPrivate('throttle_check', [$this->uid, false]));
    }

    public function test_expired_pending_marker_is_discarded(): void {
        $_SESSION['otp_pending'] = [
            'user_id' => $this->uid,
            'time' => time() - Auth_Internal::OTP_PENDING_TIMEOUT_SECONDS - 1,
            'attempts' => 0,
        ];

        $this->assertFalse($this->callPrivate('otp_pending_fresh'));
        $this->assertArrayNotHasKey('otp_pending', $_SESSION);
    }

    public function test_pending_marker_is_returned_while_fresh(): void {
        $_SESSION['otp_pending'] = ['user_id' => $this->uid, 'time' => time(), 'attempts' => 0];

        $this->assertSame($this->uid, $this->callPrivate('otp_pending_fresh'));
    }

    // ------------------------------------------------------------------
    // service (app password) logins
    // ------------------------------------------------------------------

    public function test_service_login_of_otp_user_is_throttled(): void {
        $this->setOtpEnabled(true);

        // no app password exists for this user: must fail and record the attempt
        $this->assertFalse($this->auth->authenticate($this->login, "whatever", Auth_Base::AUTH_SERVICE_API));
        $this->assertNotNull($this->getLastAuthAttempt());

        // a second service attempt inside the window is refused before any
        // credential is looked at
        $this->assertFalse($this->auth->authenticate($this->login, "whatever", Auth_Base::AUTH_SERVICE_API));
        $this->assertStringContainsString("throttled", $_SESSION['login_error_msg'] ?? '');
    }
}
