<?php
use OTPHP\TOTP;

class UserHelper {

    /** @var ?\Prometheus\CollectorRegistry */
    private static ?\Prometheus\CollectorRegistry $authRegistry = null;

    /** @var ?\Prometheus\Storage\APCng */
    private static ?\Prometheus\Storage\APCng $authAdapter = null;

    const HASH_ALGO_SSHA512 = 'SSHA-512';
    const HASH_ALGO_SSHA256 = 'SSHA-256';
    const HASH_ALGO_MODE2   = 'MODE2';
    const HASH_ALGO_SHA1X   = 'SHA1X';
    const HASH_ALGO_SHA1    = 'SHA1';

    const HASH_ALGOS = [
        self::HASH_ALGO_SSHA512,
        self::HASH_ALGO_SSHA256,
        self::HASH_ALGO_MODE2,
        self::HASH_ALGO_SHA1X,
        self::HASH_ALGO_SHA1
    ];

    const ACCESS_LEVELS = [
        self::ACCESS_LEVEL_DISABLED,
        self::ACCESS_LEVEL_READONLY,
        self::ACCESS_LEVEL_USER,
        self::ACCESS_LEVEL_POWERUSER,
        self::ACCESS_LEVEL_ADMIN,
        self::ACCESS_LEVEL_KEEP_CURRENT
    ];

    /** forbidden to login */
    const ACCESS_LEVEL_DISABLED         = -2;

    /** can't subscribe to new feeds, feeds are not updated */
    const ACCESS_LEVEL_READONLY     = -1;

    /** no restrictions, regular user */
    const ACCESS_LEVEL_USER             = 0;

    /** not used, same as regular user */
    const ACCESS_LEVEL_POWERUSER        = 5;

    /** has administrator permissions */
    const ACCESS_LEVEL_ADMIN            = 10;

    /** used by self::user_modify() to keep current access level */
    const ACCESS_LEVEL_KEEP_CURRENT = -1024;

    /**
     * Detect if a hash string is in PHP's password_hash() format.
     * Legacy tt-rss hashes start with algorithm names (SSHA-512, SHA1X, etc.).
     * password_hash() output always starts with '$'.
     */
    static function is_password_hash_format(string $hash): bool {
        return str_starts_with($hash, '$');
    }

    /**
     * Hash a password using PHP's built-in password_hash().
     * Returns the hash string suitable for storage in pwd_hash column.
     */
    static function hash_new_password(string $pass): string {
        return password_hash($pass, PASSWORD_DEFAULT);
    }

    /**
     * @param int $level integer loglevel value
     * @return UserHelper::ACCESS_LEVEL_* if valid, warn and return ACCESS_LEVEL_KEEP_CURRENT otherwise
     */
    public static function map_access_level(int $level) : int {
        if (in_array($level, self::ACCESS_LEVELS)) {
            /** @phpstan-ignore return.type (yes it is a UserHelper::ACCESS_LEVEL_* value) */
            return $level;
        } else {
            user_error("Passed invalid user access level: $level", E_USER_WARNING);
            return self::ACCESS_LEVEL_KEEP_CURRENT;
        }
    }

    /**
     * Authenticate a user against the active auth module chain.
     *
     * Triggers HOOK_AUTH_USER hooks (auth_internal, auth_remote, auth_oidc, etc.)
     * to find a matching user. On success and when check_only=false, a session
     * is established and the user is logged in.
     *
     * When check_only=true, auth hooks are still triggered (allowing plugins to
     * perform side effects like logging or cleanup), but no session is created
     * and no failed-attempt logging occurs. The return value indicates whether
     * a user was found by any auth plugin.
     *
     * In SINGLE_USER_MODE, the user is always auto-logged in as admin regardless
     * of credentials.
     *
     * @param string|null $login    Username to authenticate
     * @param string|null $password Password to verify
     * @param bool        $check_only If true, validate without creating a session
     * @param string|null $service  Optional service identifier (used for app passwords)
     * @return bool true if authentication succeeded (user found), false otherwise
     */
    static function authenticate(?string $login = null, ?string $password = null, bool $check_only = false, ?string $service = null): bool {
        if (!Config::get(Config::SINGLE_USER_MODE)) {
            $user_id = false;
            $auth_module = false;
            $login = mb_strtolower($login);

            PluginHost::getInstance()->chain_hooks_callback(PluginHost::HOOK_AUTH_USER,
                function ($result, $plugin) use (&$user_id, &$auth_module) {
                    if ($result) {
                        $user_id = (int)$result;
                        $auth_module = strtolower(get_class($plugin));
                        return true;
                    }
                },
                $login, $password, $service);

            if ($user_id && !$check_only) {

                if (session_status() != PHP_SESSION_ACTIVE)
                    session_start();

                session_regenerate_id(true);

                $user = ORM::for_table('ttrss_users')->find_one($user_id);

                if ($user && $user->access_level != self::ACCESS_LEVEL_DISABLED) {
                    self::set_session_for_user($user_id);
                    $_SESSION["auth_module"] = $auth_module;
                    $_SESSION["name"] = $user->login;
                    $_SESSION["access_level"] = $user->access_level;
                    $_SESSION["pwd_hash"] = $user->pwd_hash;

                    // Auto-activate the user's default profile
                    $default_profile = Prefs::get(Prefs::_DEFAULT_PROFILE, $_SESSION['uid'], null);

                    if ($default_profile !== null && is_numeric($default_profile)) {
                        $profile_id = (int) $default_profile;

                        $profile_obj = ORM::for_table('ttrss_settings_profiles')
                            ->where(['id' => $profile_id, 'owner_uid' => $_SESSION['uid']])
                            ->find_one();

                        if ($profile_obj) {
                            $_SESSION["profile"] = $profile_id;
                        }
                    }

                    $user->last_login = Db::NOW();
                    $user->save();

                    self::record_auth_metrics('successes', $auth_module ?: 'unknown');

                    return true;
                }

                self::record_auth_metrics('failures', $auth_module ?: 'unknown');

                return false;
            }

            if ($login && $password && !$user_id && !$check_only) {
                Logger::log(E_USER_WARNING, "Failed login attempt for $login (service: $service) from " . UserHelper::get_user_ip());
                self::record_auth_metrics('failures', 'unknown');
            }

            return (bool)$user_id;

        } else {
            self::set_session_for_user(1);
            $_SESSION["name"] = "admin";
            $_SESSION["access_level"] = self::ACCESS_LEVEL_ADMIN;

            $_SESSION["hide_hello"] = true;
            $_SESSION["hide_logout"] = true;

            $_SESSION["auth_module"] = false;

            self::record_auth_metrics('successes', 'single_user');

            return true;
        }
    }

    static function set_session_for_user(int $owner_uid): void {
        $_SESSION["uid"] = $owner_uid;
        $_SESSION["last_login_update"] = time();
        $_SESSION["ip_address"] = UserHelper::get_user_ip();

        if (empty($_SESSION["csrf_token"]))
            $_SESSION["csrf_token"] = bin2hex(get_random_bytes(16));
    }

    static function load_user_plugins(int $owner_uid, ?PluginHost $pluginhost = null): void {

        if (!$pluginhost) $pluginhost = PluginHost::getInstance();

        if ($owner_uid && Config::get_schema_version() >= 100) {
            $profile = isset($_SESSION['uid']) && $owner_uid == $_SESSION['uid'] && isset($_SESSION['profile']) ? $_SESSION['profile'] : null;
            $plugins = Prefs::get(Prefs::_ENABLED_PLUGINS, $owner_uid, $profile);

            $pluginhost->load((string)$plugins, PluginHost::KIND_USER, $owner_uid);

            /*if (get_schema_version() > 100) {
                $pluginhost->load_data();
            }*/
        }
    }

    static function login_sequence(): void {
        if (Config::get(Config::SINGLE_USER_MODE)) {
            if (session_status() != PHP_SESSION_ACTIVE)
                    session_start();

            self::authenticate("admin", null);
            startup_gettext();
            self::load_user_plugins($_SESSION["uid"]);
        } else {
            if (!Sessions::validate_session())
                $_SESSION["uid"] = null;

            if (empty($_SESSION["uid"])) {

                if (Config::get(Config::AUTH_AUTO_LOGIN) && self::authenticate(null, null)) {
                    $_SESSION["ref_schema_version"] = Config::get_schema_version();
                } else {
                    // check_only=true: trigger auth hooks without creating a session or logging
                    // failed attempts. Return value is irrelevant — we check $_SESSION["uid"]
                // afterwards to decide whether to show the login form.
                    self::authenticate(null, null, true);
                }

                if (empty($_SESSION["uid"])) {
                    UserHelper::logout();

                    Handler_Public::_render_login_form();
                    exit;
                }

            } else {
                /* bump login timestamp */
                $user = ORM::for_table('ttrss_users')->find_one($_SESSION["uid"]);
                $user->last_login = Db::NOW();
                $user->save();

                $_SESSION["last_login_update"] = time();
            }

            startup_gettext();
            self::load_user_plugins($_SESSION["uid"]);
        }
    }

    static function get_user_stylesheet(): string {
        $value = Prefs::get(Prefs::USER_STYLESHEET, $_SESSION['uid'], $_SESSION['profile'] ?? null);

        if ($value) {
            return "<style type='text/css' id='user_css_style'>" . str_replace("<br/>", "\n", $value) . "</style>";
        }

        return "";
    }

    static function get_user_ip(): ?string {
        foreach (["HTTP_X_REAL_IP", "REMOTE_ADDR"] as $hdr) {
            if (isset($_SERVER[$hdr]))
                return $_SERVER[$hdr];
        }

        return null;
    }

    static function get_login_by_id(int $id): ?string {
        $user = ORM::for_table('ttrss_users')
            ->find_one($id);

        if ($user)
            return $user->login;
        else
            return null;
    }

    static function find_user_by_login(string $login): ?int {
        $user = ORM::for_table('ttrss_users')
            ->where_raw('LOWER(login) = LOWER(?)', [$login])
            ->find_one();

        if ($user)
            return $user->id;
        else
            return null;
    }

    static function logout(): void {
        if (session_status() === PHP_SESSION_ACTIVE)
            session_destroy();

        if (isset($_COOKIE[session_name()])) {
           setcookie(session_name(), '', time()-42000, '/');

        }
        session_commit();
    }

    /**
     * @deprecated No longer needed — password_hash() embeds its own salt.
     * Kept for backwards compatibility with external auth plugins.
     */
    static function get_salt(): string {
        return substr(bin2hex(get_random_bytes(125)), 0, 250);
    }

    /** TODO: this should invoke UserHelper::user_modify() */
    static function reset_password(int $uid, bool $format_output = false, string $new_password = ""): void {

        $user = ORM::for_table('ttrss_users')->find_one($uid);

        if ($user) {

            $login = $user->login;

            $tmp_user_pwd = $new_password ? $new_password : make_password();

            $pwd_hash = self::hash_new_password($tmp_user_pwd);

            $user->pwd_hash = $pwd_hash;
            $user->save();

            $message = T_sprintf("Changed password of user %s to %s", "<strong>$login</strong>", "<strong>$tmp_user_pwd</strong>");
        } else {
            $message = __("User not found");
        }

        if ($format_output)
            print_notice($message);
        else
            print $message;
    }

    /**
     * Verifies a TOTP code for a user. Zero leeway: only the current time window
     * validates, which keeps the guessable code space at one value per window.
     * @param int $owner_uid
     * @param int|string $otp_check
     */
    static function check_otp(int $owner_uid, int|string $otp_check) : bool {
        $otp = TOTP::create(self::get_otp_secret($owner_uid, true));

        return self::otp_code_equals($otp->now(), $otp_check);
    }

    /**
     * Constant-time comparison of a submitted TOTP code against the current one.
     * Submitted codes often arrive as int (leading zeros lost), so they are
     * padded back to the generator's digit count before comparing.
     * @param string $now current code as reported by TOTP::now()
     * @param int|string $otp_check submitted code
     */
    static function otp_code_equals(string $now, int|string $otp_check) : bool {
        $submitted = is_int($otp_check)
            ? sprintf("%0" . strlen($now) . "u", $otp_check)
            : (string) $otp_check;

        return hash_equals($now, $submitted);
    }

    static function disable_otp(int $owner_uid) : bool {
        $user = ORM::for_table('ttrss_users')->find_one($owner_uid);

        if ($user) {
            $user->otp_enabled = false;

            // force new OTP secret when next enabled
            if (Config::get_schema_version() >= 143) {
                $user->otp_secret = null;
            }

            $user->save();

            return true;
        } else {
            return false;
        }
    }

    static function enable_otp(int $owner_uid, int $otp_check) : bool {
        $secret = self::get_otp_secret($owner_uid);

        if ($secret) {
            $otp = TOTP::create($secret);
            $user = ORM::for_table('ttrss_users')->find_one($owner_uid);

            if (self::otp_code_equals($otp->now(), $otp_check) && $user) {

                $user->otp_enabled = true;
                $user->save();

                return true;
            }
        }
        return false;
    }


    static function is_otp_enabled(int $owner_uid) : bool {
        $user = ORM::for_table('ttrss_users')->find_one($owner_uid);

        if ($user) {
            return $user->otp_enabled;
        } else {
            return false;
        }
    }

    static function get_otp_secret(int $owner_uid, bool $show_if_enabled = false): ?string {
        $user = ORM::for_table('ttrss_users')->find_one($owner_uid);

        if ($user) {

            $salt_based_secret = mb_substr(sha1($user->salt), 0, 12);

            if (Config::get_schema_version() >= 143) {
                $secret = $user->otp_secret;

                if (empty($secret)) {

                    /* migrate secret if OTP is already enabled, otherwise make a new one */
                    if ($user->otp_enabled) {
                        $user->otp_secret = $salt_based_secret;
                    } else {
                        $user->otp_secret = bin2hex(get_random_bytes(10));
                    }

                    $user->save();

                    $secret = $user->otp_secret;
                }
            } else {
                $secret = $salt_based_secret;
            }

            if (!$user->otp_enabled || $show_if_enabled) {
                return \ParagonIE\ConstantTime\Base32::encodeUpperUnpadded($secret);
            }
        }

        return null;
    }

    /**
     * @param null|int $owner_uid if null, checks current user via session-specific auth module, if set works on internal database only
     * @throws PDOException
     * @throws Exception
     */
    static function is_default_password(?int $owner_uid = null): bool {
        return self::user_has_password($owner_uid, 'password');
    }

    /**
     * Record authentication metrics in APCu for Prometheus scraping.
     *
     * Metrics recorded:
     *   - auth_attempts_total (counter): total authentication attempts
     *   - auth_successes_total (counter): successful authentications
     *   - auth_failures_total (counter): failed authentications
     *
     * Labels: `service` — auth module name (e.g. "auth_internal", "auth_oidc"),
     *         or "unknown" when not determinable.
     */
    static function record_auth_metrics(string $outcome, string $service = 'unknown'): void {
        if (!function_exists('apcu_enabled') || !apcu_enabled() || !Config::get(Config::METRICS_ENABLED)) {
            return;
        }

        try {
            self::$authAdapter ??= new \Prometheus\Storage\APCng();
            self::$authRegistry ??= new \Prometheus\CollectorRegistry(self::$authAdapter);

            $labels = [$service];

            // Increment the outcome counter
            $counter = self::$authRegistry->getOrRegisterCounter(
                '',
                'auth_' . $outcome . '_total',
                'Authentication ' . $outcome . ' count',
                ['service']
            );
            $counter->inc($labels);

            // Always increment attempts
            $attempts = self::$authRegistry->getOrRegisterCounter(
                '',
                'auth_attempts_total',
                'Total authentication attempts',
                ['service']
            );
            $attempts->inc($labels);

        } catch (\Throwable $e) {
            user_error("UserHelper auth metrics error: " . $e->getMessage() .
                    " (" . get_class($e) . ") in " . $e->getFile() . ":" . $e->getLine(), E_USER_WARNING);
        }
    }

    /**
     * @param string $algo should be one of UserHelper::HASH_ALGO_*
     *
     * @return false|string False if the password couldn't be hashed, otherwise the hash string.
     *
     * @deprecated should only be used to check legacy hashes before upgrading to new format (password_hash/password_verify)
     */
    static function hash_password(string $pass, string $salt, string $algo = self::HASH_ALGOS[0]): false|string {
        $pass_hash = match ($algo) {
            self::HASH_ALGO_SHA1 => sha1($pass),
            self::HASH_ALGO_SHA1X => sha1("$salt:$pass"),
            self::HASH_ALGO_MODE2, self::HASH_ALGO_SSHA256 => hash('sha256', $salt . $pass),
            self::HASH_ALGO_SSHA512 => hash('sha512', $salt . $pass),
            default => null,
        };

        if ($pass_hash === null)
            user_error("hash_password: unknown hash algo: $algo", E_USER_ERROR);

        return $pass_hash ? "$algo:$pass_hash" : false;
    }

    /**
     * @param string $login Login for new user (case-insensitive)
     * @param string $password Password for new user (may not be blank)
     * @param UserHelper::ACCESS_LEVEL_* $access_level Access level for new user
     * @return bool true if user has been created
     */
    static function user_add(string $login, string $password, int $access_level) : bool {
        $login = trim($login);

        if ($login &&
            $password &&
            !self::find_user_by_login($login) &&
            self::map_access_level((int)$access_level) != self::ACCESS_LEVEL_KEEP_CURRENT) {

            $user = ORM::for_table('ttrss_users')->create();

            $user->login = mb_strtolower($login);
            $user->pwd_hash = self::hash_new_password($password);
            $user->access_level = $access_level;
            $user->created = Db::NOW();

            return $user->save();
        }

        return false;
    }

    /**
     * @param int $uid User ID to modify
     * @param string $new_password set password to this value if its not blank
     * @param UserHelper::ACCESS_LEVEL_* $access_level set user access level to this value if it is set (default ACCESS_LEVEL_KEEP_CURRENT)
     * @return bool true if user record has been saved
     *
     * NOTE: $access_level is of mixed type because of intellephense
     */
    static function user_modify(int $uid, string $new_password = '', $access_level = self::ACCESS_LEVEL_KEEP_CURRENT) : bool {
        $user = ORM::for_table('ttrss_users')->find_one($uid);

        if ($user) {
            if ($new_password != '') {
                $pwd_hash = self::hash_new_password($new_password);

                $user->pwd_hash = $pwd_hash;
            }

            if ($access_level != self::ACCESS_LEVEL_KEEP_CURRENT) {
                $user->access_level = (int)$access_level;
            }

            return $user->save();
        }

        return false;
    }

    /**
     * @param int $uid user ID to delete (this won't delete built-in admin user with UID 1)
     * @return bool true if user has been deleted
     */
    static function user_delete(int $uid) : bool {
        if ($uid != 1) {

            $user = ORM::for_table('ttrss_users')->find_one($uid);

            if ($user) {
                // TODO: is it still necessary to split those queries?

                ORM::for_table('ttrss_tags')
                    ->where('owner_uid', $uid)
                    ->delete_many();

                ORM::for_table('ttrss_feeds')
                    ->where('owner_uid', $uid)
                    ->delete_many();

                return $user->delete();
            }
        }

        return false;
    }

    /**
     * @param null|int $owner_uid if null, checks current user via session-specific auth module, if set works on internal database only
     * @param string $password password to compare hash against
     */
    static function user_has_password(?int $owner_uid, string $password) : bool {
        if ($owner_uid) {
            $authenticator = new Auth_Internal();

            return $authenticator->check_password($owner_uid, $password);
        } else {
            $authenticator = PluginHost::getInstance()->get_plugin($_SESSION["auth_module"]);

            if ($authenticator &&
                        method_exists($authenticator, "check_password") &&
                        $authenticator->check_password($_SESSION["uid"], $password)) {

                return true;
            }
        }

        return false;
    }

}
