<?php
class Auth_Internal extends Auth_Base implements IAuthModule2 {

    function about() {
        return array(null,
            "Authenticates against internal tt-rss database",
            "fox",
            true);
    }

    function init($host) {
        $host->add_hook($host::HOOK_AUTH_USER, $this);
    }

    /**
     * Authenticates against the internal user database.
     *
     * Rate limiting (SECURITY_PLAN §6):
     *  - every failed credential verification (password, app password, TOTP code)
     *    updates ttrss_users.last_auth_attempt;
     *  - a fresh attempt for the same user is refused outright if the last failed
     *    attempt is younger than AUTH_MIN_INTERVAL (this now covers the OTP and
     *    app password/service paths too, which used to bypass throttling);
     *  - the OTP two-step flow is bound to the session: the verified first factor
     *    is banked in $_SESSION and the second step verifies the code only,
     *    guarded by a per-session wrong-code counter. The counter itself is
     *    session-scoped (a fresh cookie resets it), but getting a new pending
     *    marker counts as an attempt, so the per-user AUTH_MIN_INTERVAL floor
     *    still applies and caps the guess rate. Deliberately no new DB columns.
     *
     * @param string|null $login
     * @param string|null $password
     * @param string|null $service app password service (AUTH_SERVICE_API etc), null for form logins
     * @return false|int (false if failed, user id otherwise; the OTP form path renders and exits)
     * @throws PDOException
     * @throws Exception
     */
    function authenticate($login, $password, $service = '') {

        $login = is_string($login) ? $login : null;
        $service = is_string($service) ? $service : '';
        $otp = (int) ($_REQUEST["otp"] ?? 0);

        // don't bother with null/null logins for auth_external etc
        if (!$login || !Config::get_schema_version() > 96)
            return false;

        // form logins can be disabled globally; service (app password) logins cannot
        if ($service === '' && Config::get(Config::DISABLE_LOGIN_FORM))
            return false;

        $user_id = UserHelper::find_user_by_login($login);

        // per-user minimum interval between failed attempts. exempts the bound
        // OTP second step only; every other attempt (including app passwords)
        // goes through it.
        $pending_user_id = (int) ($_SESSION["otp_pending"]["user_id"] ?? 0);
        $is_otp_second_step = $otp && $pending_user_id && $this->otp_pending_fresh() === $pending_user_id;

        if (!$this->throttle_check($user_id, $is_otp_second_step))
            return false;

        // second step of the two-step OTP flow: first factor is already banked in
        // the session, verify the code only.
        if ($is_otp_second_step && $pending_user_id === $user_id) {
            return $this->otp_second_step($user_id, $otp);
        }

        // service (app password) logins: check the app password first. for
        // OTP-enabled users app passwords are the only accepted service
        // credential, so don't fall back to the regular password there.
        if ($service !== '' && Config::get_schema_version() > 138) {
            $app_password_result = $user_id ? $this->check_app_password($login, (string) $password, $service) : false;

            if ($app_password_result) {
                return $app_password_result;
            }

            if ($user_id && UserHelper::is_otp_enabled($user_id)) {
                $this->record_auth_attempt($user_id);
                return false;
            }
        }

        if (!$this->check_password($user_id ?: 0, (string) $password)) {
            $this->record_auth_attempt($user_id);
            return false;
        }

        if ($user_id && UserHelper::is_otp_enabled($user_id)) {
            if ($otp && $this->verify_otp_code($user_id, $otp)) {
                unset($_SESSION["otp_pending"]);
                return $user_id;
            }

            // unbound (cookie-less / expired marker) attempt with a wrong code:
            // rate limit it like a failed password, otherwise the 6 digit code
            // space could be hammered at line rate whenever the password is known
            if ($otp) {
                $this->record_auth_attempt($user_id);
            }

            return $this->otp_first_step($user_id, (string) $login);
        }

        return $user_id;
    }

    /** Minimum interval (seconds) between failed authentication attempts of the same user */
    const THROTTLE_DEFAULT_SECONDS = 5;
    /** How long the verified first factor of the OTP flow stays valid */
    const OTP_PENDING_TIMEOUT_SECONDS = 600;
    /** Wrong TOTP codes accepted per session before the second step locks itself down */
    const OTP_MAX_WRONG_CODE_ATTEMPTS = 5;
    /** Lockout duration for the OTP second step after too many wrong codes */
    const OTP_ATTEMPTS_RESET_SECONDS = 300;

    /**
     * Enforces AUTH_MIN_INTERVAL between failed authentication attempts of the
     * same user. Covers every credential verification path of Auth_Internal
     * (password, app password, TOTP) - previously the OTP branches bypassed it
     * entirely.
     *
     * @param int|null $user_id null for unknown logins (throttling is done once
     *   the user is known; the login itself just fails)
     * @param bool $is_exempt set for the bound OTP second step only
     * @return bool true if the attempt may proceed
     */
    private function throttle_check(?int $user_id, bool $is_exempt = false): bool {
        if ($is_exempt || Config::get_schema_version() < 145)
            return true;

        if (!$user_id)
            return true;

        $user = ORM::for_table('ttrss_users')->find_one($user_id);

        if ($user && $user->last_auth_attempt) {
            $last_auth_attempt = strtotime($user->last_auth_attempt);

            if ($last_auth_attempt && time() - $last_auth_attempt < $this->auth_min_interval()) {
                Logger::log(E_USER_NOTICE, "Too many authentication attempts for {$user->login}, throttled.");

                // start an empty session to deliver login error message
                self::ensure_session();

                $_SESSION["login_error_msg"] = __("Too many authentication attempts, throttled.");

                // deliberately not bumping last_auth_attempt here: a sustained
                // attack would otherwise extend the window indefinitely and deny
                // the legitimate user login for as long as it runs
                return false;
            }
        }

        return true;
    }

    /**
     * Starts a session if the request doesn't carry an active one (first login
     * POST without a session cookie, etc). Needed because throttling messages and
     * the OTP two-step state live in $_SESSION.
     */
    private static function ensure_session(): void {
        if (session_status() != PHP_SESSION_ACTIVE)
            session_start();
    }

    private function auth_min_interval(): int {
        $interval = Config::get(Config::AUTH_MIN_INTERVAL);
        return is_numeric($interval) ? (int) $interval : self::THROTTLE_DEFAULT_SECONDS;
    }

    /**
     * Stamps ttrss_users.last_auth_attempt, which throttling is measured from.
     * Called after a failed credential verification (password, app password or
     * TOTP code) and when a new OTP pending marker is established, so that the
     * number of attempts a user can make per unit of time is bounded regardless
     * of which factor failed. No-op for unknown logins and on schemas without
     * the column (pre-145).
     * @param int|null $user_id
     */
    private function record_auth_attempt(?int $user_id): void {
        if (!$user_id || Config::get_schema_version() < 145)
            return;

        $user = ORM::for_table('ttrss_users')->find_one($user_id);

        if ($user) {
            $user->last_auth_attempt = Db::NOW();
            $user->save();
        }
    }

    /**
     * Verifies a TOTP code against the user's secret using constant-time
     * comparison. No leeway: only the current time window validates.
     * @param int $user_id
     * @param int $otp
     */
    private function verify_otp_code(int $user_id, int $otp): bool {
        return UserHelper::check_otp($user_id, $otp);
    }

    /**
     * Verifies the second step of the two-step OTP flow against the first factor
     * banked in the session. Per-session wrong-code counter (a new session
     * cookie resets it - the per-user AUTH_MIN_INTERVAL still rate-limits the
     * first factor).
     * @param int $user_id
     * @param int $otp
     * @return false|int
     */
    private function otp_second_step(int $user_id, int $otp): false|int {
        self::ensure_session();

        if ($this->otp_lockout_until() > time()) {
            $_SESSION["login_error_msg"] = __("Too many authentication attempts, throttled.");
            return false;
        }

        if ($this->verify_otp_code($user_id, $otp)) {
            unset($_SESSION["otp_pending"]);
            return $user_id;
        }

        $attempts = (int) ($_SESSION["otp_pending"]["attempts"] ?? 0) + 1;
        $_SESSION["otp_pending"]["attempts"] = $attempts;

        if ($attempts >= self::OTP_MAX_WRONG_CODE_ATTEMPTS) {
            $_SESSION["otp_pending"]["lockout_until"] = time() + self::OTP_ATTEMPTS_RESET_SECONDS;
        }

        return false;
    }

    /**
     * First step of the two-step OTP flow: password has verified, bank the first
     * factor in the session (so the second step doesn't re-verify - and can't be
     * used to re-roll - the password) and render the OTP input form.
     * @param int $user_id
     * @param string $login
     * @return never
     */
    private function otp_first_step(int $user_id, string $login): never {
        self::ensure_session();

        // preserve wrong-code counter / lockout across a re-render within the
        // pending window
        $existing = $this->otp_pending_fresh();

        if ($existing === $user_id) {
            $_SESSION["otp_pending"]["time"] = time();
        } else {
            // anchoring a NEW pending marker server-side counts as an attempt:
            // a cookie-less attacker (or one discarding cookies to reset the
            // per-session wrong-code counter) stays limited to one attempt per
            // AUTH_MIN_INTERVAL for this user. refreshing an existing marker is
            // not counted again.
            $this->record_auth_attempt($user_id);

            $_SESSION["otp_pending"] = [
                'user_id' => $user_id,
                'time' => time(),
                'attempts' => 0,
            ];
        }

        unset($_SESSION["login_error_msg"]);

        $return = urlencode(with_trailing_slash((string) ($_REQUEST["return"] ?? "")));
        ?>
                    <!DOCTYPE html>
                    <html>
                        <head>
                            <title>Tiny Tiny RSS</title>
                            <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
                            <?php foreach (["lib/dojo/dojo.js",
                                "lib/dojo/tt-rss-layer.js",
                                "js/utility.min.js"] as $jsfile) {
                                    echo javascript_tag($jsfile);
                                } ?>
                                <style type="text/css">
                                    @media (prefers-color-scheme: dark) {
                                        body {
                                            background : #303030;
                                        }
                                    }

                                    body.css_loading * {
                                        display : none;
                                    }
                                </style>

                                <script type="text/javascript">
                                    require({cache:{}});

                                    const UtilityApp = {
                                        init: function() {
                                            require(['dojo/parser', "dojo/ready", 'dijit/form/Button', 'dijit/form/Form',
                                                    'dijit/form/TextBox','dijit/form/ValidationTextBox'],function(parser, ready){
                                            ready(function() {
                                                    parser.parse();
                                                    dijit.byId("otp").focus();
                                                });
                                            });
                                        },
                                    };
                                </script>
                                <?= stylesheet_tag(get_theme_path("unified.css")) ?>
                            </head>
                            <body class="flat ttrss_utility otp">
                                <h1><?= __("Authentication") ?></h1>
                                <div class="content">
                                    <form dojoType="dijit.form.Form" action="public.php?return=<?= $return ?>" method="post" class="otpform">

                                        <?php foreach (["login", "password", "bw_limit", "remember_me", "profile"] as $key) {
                                            print \Controls\hidden_tag($key, $_POST[$key] ?? "");
                                        } ?>

                                        <?= \Controls\hidden_tag("op", "login") ?>

                                        <fieldset>
                                            <label><?= __("Please enter verification code (OTP):") ?></label>
                                            <input id="otp" dojoType="dijit.form.ValidationTextBox" required="1" autocomplete="off" size="6" name="otp" value=""/>
                                            <?= \Controls\submit_tag(__("Continue")) ?>
                                        </fieldset>
                                    </form>
                                </div>
                            </body>
                        </html>
                    <?php
                    exit;
    }

    /**
     * @return int|false user id of a fresh (non-expired, non-locked-out) pending
     *   first factor banked in the session, false otherwise
     */
    private function otp_pending_fresh(): false|int {
        $pending = $_SESSION["otp_pending"] ?? null;

        if (!is_array($pending) || empty($pending["user_id"]))
            return false;

        if (($pending["time"] ?? 0) + self::OTP_PENDING_TIMEOUT_SECONDS < time()) {
            unset($_SESSION["otp_pending"]);
            return false;
        }

        return (int) $pending["user_id"];
    }

    private function otp_lockout_until(): int {
        return (int) ($_SESSION["otp_pending"]["lockout_until"] ?? 0);
    }

    /**
     * @param int $owner_uid
     * @param string $password
     * @param string $service
     * @return int|false (false if failed, user id otherwise)
     * @throws PDOException
     * @throws Exception
     */
    function check_password(int $owner_uid, string $password, string $service = ''): false|int {

        $user = ORM::for_table('ttrss_users')->find_one($owner_uid);

        if (!$user) {
            return false;
        }

        $pwd_hash = $user['pwd_hash'];
        $login = $user['login'];

        // check app password only if service is specified
        if ($service && Config::get_schema_version() > 138) {
            return $this->check_app_password($login, $password, $service);
        }

        // New password_hash() format
        if (UserHelper::is_password_hash_format($pwd_hash)) {
            if (password_verify($password, $pwd_hash)) {
                if (password_needs_rehash($pwd_hash, PASSWORD_DEFAULT)) {
                    $new_hash = password_hash($password, PASSWORD_DEFAULT);
                    if ($new_hash) {
                        $this->pdo->prepare("UPDATE ttrss_users SET pwd_hash = ? WHERE id = ?")
                                 ->execute([$new_hash, $owner_uid]);
                    }
                }
                return $owner_uid;
            }
            return false;
        }

        // Legacy format: verify with old method, then upgrade
        $salt = $user['salt'] ?? '';
        if (!str_contains($pwd_hash, ':')) {
            return false;
        }
        list($pwd_algo, $raw_hash) = explode(':', $pwd_hash, 2);

        if (!in_array($pwd_algo, UserHelper::HASH_ALGOS)) {
            return false;
        }

        $test_hash = UserHelper::hash_password($password, $salt, $pwd_algo);

        if (hash_equals($pwd_hash, $test_hash)) {
            $new_hash = UserHelper::hash_new_password($password);
            if ($new_hash) {
                Logger::log(E_USER_NOTICE, "Upgrading password of user $login to password_hash() format");
                $this->pdo->prepare("UPDATE ttrss_users SET pwd_hash = ? WHERE id = ?")
                         ->execute([$new_hash, $owner_uid]);
            }
            return $owner_uid;
        }

        return false;
    }

    function change_password(int $owner_uid, string $old_password, string $new_password) : string {

        if ($this->check_password($owner_uid, $old_password)) {

            $new_password_hash = UserHelper::hash_new_password($new_password);

            $user = ORM::for_table('ttrss_users')->find_one($owner_uid);

            $user->pwd_hash = $new_password_hash;
            $user->save();

            if ($_SESSION["uid"] ?? 0 == $owner_uid)
                $_SESSION["pwd_hash"] = $new_password_hash;

            if ($user->email) {
                $mailer = new Mailer();

                $tpl = new Templator();

                $tpl->readTemplateFromFile("password_change_template.txt");

                $tpl->setVariable('LOGIN', $user->login);
                $tpl->setVariable('TTRSS_HOST', Config::get_self_url());

                $tpl->addBlock('message');

                $tpl->generateOutputToString($message);

                $mailer->mail(["to_name" => $user->login,
                    "to_address" => $user->email,
                    "subject" => "[tt-rss] Password change notification",
                    "message" => $message]);

            }

            return __("Password has been changed.");
        } else {
            return "ERROR: ".__('Old password is incorrect.');
        }
    }

    /**
     * @param string $login
     * @param string $password
     * @param string $service
     * @return false|int (false if failed, user id otherwise)
     * @throws PDOException
     * @throws Exception
     */
    private function check_app_password(string $login, string $password, string $service): false|int {
        $sth = $this->pdo->prepare("SELECT p.id, p.pwd_hash, u.id AS uid
            FROM ttrss_app_passwords p, ttrss_users u
            WHERE p.owner_uid = u.id AND LOWER(u.login) = LOWER(?) AND service = ?");
        $sth->execute([$login, $service]);

        while ($row = $sth->fetch()) {
            $app_pwd_hash = $row["pwd_hash"];

            // New password_hash() format
            if (UserHelper::is_password_hash_format($app_pwd_hash)) {
                if (password_verify($password, $app_pwd_hash)) {
                    $pass = ORM::for_table('ttrss_app_passwords')->find_one($row["id"]);
                    $pass->last_used = Db::NOW();

                    if (password_needs_rehash($app_pwd_hash, PASSWORD_DEFAULT)) {
                        $new_hash = password_hash($password, PASSWORD_DEFAULT);
                        if ($new_hash) {
                            $pass->pwd_hash = $new_hash;
                        }
                    }

                    $pass->save();
                    return $row['uid'];
                }
                continue;
            }

            // Legacy format
            list($pwd_algo, $raw_hash, $salt) = explode(":", $app_pwd_hash, 3);

            $test_hash = UserHelper::hash_password($password, $salt, $pwd_algo);

            if (hash_equals("$pwd_algo:$raw_hash", $test_hash)) {
                $pass = ORM::for_table('ttrss_app_passwords')->find_one($row["id"]);
                $pass->last_used = Db::NOW();

                // Upgrade to password_hash() format
                $new_hash = UserHelper::hash_new_password($password);
                if ($new_hash) {
                    Logger::log(E_USER_NOTICE, "Upgrading app password of user $login to password_hash() format");
                    $pass->pwd_hash = $new_hash;
                }

                $pass->save();
                return $row['uid'];
            }
        }

        return false;
    }

    function api_version() {
        return 2;
    }

}
