<?php
/** @group integration */
final class PrefPrefsTest extends HandlerTestCase {

    // ── Helpers ──

    /**
     * @param array<string, mixed> $data
     */
    private function setPostData(array $data): void {
        $_POST = $data;
        $_REQUEST = $data;
    }

    /**
     * Create a settings profile for the current test user.
     */
    private function createProfile(string $title = 'test_profile'): int {
        return Prefs::create_profile($_SESSION['uid'], $title);
    }

    /**
     * @return string|null
     */
    private function getRawPref(string $prefName, ?int $profileId = null): ?string {
        $pdo = Db::pdo();
        $sth = $pdo->prepare(
            "SELECT value FROM ttrss_user_prefs2
             WHERE pref_name = :name AND owner_uid = :uid
               AND (profile = :profile OR (:profile IS NULL AND profile IS NULL))"
        );
        $sth->execute([
            'name'    => $prefName,
            'uid'     => $_SESSION['uid'],
            'profile' => $profileId,
        ]);
        $row = $sth->fetch(PDO::FETCH_ASSOC);
        return $row ? $row['value'] : null;
    }

    // ── saveconfig() — basic ──

    public function test_saveconfig_saves_boolean_pref(): void {
        $this->setPostData([
            "op"              => "Pref_Prefs",
            "method"          => "saveconfig",
            "boolean_prefs"   => [Prefs::REVERSE_HEADLINES],
            Prefs::REVERSE_HEADLINES => "true",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        $handler->saveconfig();

        $this->assertSame("1", $this->getRawPref(Prefs::REVERSE_HEADLINES));
    }

    public function test_saveconfig_saves_int_pref(): void {
        $this->setPostData([
            "op"             => "Pref_Prefs",
            "method"         => "saveconfig",
            Prefs::PURGE_OLD_DAYS => "120",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        $handler->saveconfig();

        $this->assertSame("120", $this->getRawPref(Prefs::PURGE_OLD_DAYS));
    }

    public function test_saveconfig_saves_string_pref(): void {
        $this->setPostData([
            "op"               => "Pref_Prefs",
            "method"           => "saveconfig",
            Prefs::SHORT_DATE_FORMAT => "Y-m-d",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        $handler->saveconfig();

        $this->assertSame("Y-m-d", $this->getRawPref(Prefs::SHORT_DATE_FORMAT));
    }

    public function test_saveconfig_saves_multiple_prefs_at_once(): void {
        $this->setPostData([
            "op"              => "Pref_Prefs",
            "method"          => "saveconfig",
            "boolean_prefs"   => [Prefs::REVERSE_HEADLINES, Prefs::HIDE_READ_FEEDS],
            Prefs::REVERSE_HEADLINES => "true",
            Prefs::HIDE_READ_FEEDS   => "true",
            Prefs::PURGE_OLD_DAYS    => "90",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        $handler->saveconfig();

        $this->assertSame("1", $this->getRawPref(Prefs::REVERSE_HEADLINES));
        $this->assertSame("1", $this->getRawPref(Prefs::HIDE_READ_FEEDS));
        $this->assertSame("90", $this->getRawPref(Prefs::PURGE_OLD_DAYS));
    }

    // ── saveconfig() — invalid pref filtering ──

    public function test_saveconfig_warns_on_invalid_pref_names(): void {
        // 'NONEXISTENT_PREF' is not in _DEFAULTS; should trigger a user_error warning.
        $this->setPostData([
            "op"               => "Pref_Prefs",
            "method"           => "saveconfig",
            "NONEXISTENT_PREF" => "malicious_value",
        ]);

        $handler = new Pref_Prefs($_REQUEST);

        // Capture the user_error warning
        $warningReceived = false;
        set_error_handler(
            function ($errno, $errstr) use (&$warningReceived): bool {
                $warningReceived = true;
                $this->assertStringContainsString("unknown pref 'NONEXISTENT_PREF'", $errstr);
                return true; // suppress the warning
            },
            E_USER_WARNING
        );

        $handler->saveconfig();
        restore_error_handler();

        $this->assertTrue($warningReceived, "user_error should be triggered for unknown pref");

        // No DB row should be created for the invalid pref.
        $this->assertNull($this->getRawPref('NONEXISTENT_PREF'));
    }

    public function test_saveconfig_ignores_form_metadata_keys(): void {
        // Keys like 'op', 'method', 'csrf_token' are not valid prefs.
        $this->generateCsrfToken();
        $this->setPostData([
            "op"           => "Pref_Prefs",
            "method"       => "saveconfig",
            "csrf_token"   => $this->csrfToken,
            "subop"        => "some_subop",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        ob_start();
        $handler->saveconfig();
        $body = ob_get_clean();

        // Should not throw — metadata keys are filtered by is_valid().
        $this->assertNotEmpty($body);
    }

    // ── saveconfig() — boolean_prefs handling ──

    public function test_saveconfig_defaults_missing_boolean_pref_to_false(): void {
        // REVERSE_HEADLINES is listed in boolean_prefs but not present in $_POST.
        // It should default to 'false'.
        // First set it to true so we can verify it changes to false.
        Prefs::set(Prefs::REVERSE_HEADLINES, true, $_SESSION['uid'], null);

        $this->setPostData([
            "op"              => "Pref_Prefs",
            "method"          => "saveconfig",
            "boolean_prefs"   => [Prefs::REVERSE_HEADLINES],
            // Note: Prefs::REVERSE_HEADLINES is NOT in $_POST
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        $handler->saveconfig();

        // Should be set to false (stored as empty string in DB)
        $this->assertSame("", $this->getRawPref(Prefs::REVERSE_HEADLINES));
    }

    public function test_saveconfig_sets_boolean_pref_to_true_when_present(): void {
        $this->setPostData([
            "op"              => "Pref_Prefs",
            "method"          => "saveconfig",
            "boolean_prefs"   => [Prefs::REVERSE_HEADLINES],
            Prefs::REVERSE_HEADLINES => "true",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        $handler->saveconfig();

        $this->assertSame("1", $this->getRawPref(Prefs::REVERSE_HEADLINES));
    }

    public function test_saveconfig_sets_boolean_pref_to_false_when_explicit(): void {
        // First set to true
        Prefs::set(Prefs::REVERSE_HEADLINES, true, $_SESSION['uid'], null);

        $this->setPostData([
            "op"              => "Pref_Prefs",
            "method"          => "saveconfig",
            "boolean_prefs"   => [Prefs::REVERSE_HEADLINES],
            Prefs::REVERSE_HEADLINES => "false",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        $handler->saveconfig();

        $this->assertSame("", $this->getRawPref(Prefs::REVERSE_HEADLINES));
    }

    // ── saveconfig() — BLACKLISTED_TAGS normalization ──

    public function test_saveconfig_normalizes_blacklisted_tags(): void {
        // normalize_categories + asort should reorder and deduplicate tags.
        $this->setPostData([
            "op"              => "Pref_Prefs",
            "method"          => "saveconfig",
            Prefs::BLACKLISTED_TAGS => "misc,main,generic",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        $handler->saveconfig();

        $stored = $this->getRawPref(Prefs::BLACKLISTED_TAGS);
        // normalize_categories maps raw tags to normalized names, then asort orders them.
        // The stored value should be the normalized, sorted, comma-joined list.
        $this->assertNotNull($stored);
        $this->assertStringContainsString("generic", $stored);
        $this->assertStringContainsString("main", $stored);
        $this->assertStringContainsString("misc", $stored);
    }

    // ── saveconfig() — need_reload flag ──

    public function test_saveconfig_returns_reload_for_user_stylesheet_change(): void {
        // Changing USER_STYLESHEET should trigger PREFS_NEED_RELOAD.
        $this->setPostData([
            "op"              => "Pref_Prefs",
            "method"          => "saveconfig",
            Prefs::USER_STYLESHEET => "body { background: #101010; }",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        ob_start();
        $handler->saveconfig();
        $body = ob_get_clean();

        $this->assertStringContainsString("PREFS_NEED_RELOAD", $body);
        $this->assertSame("body { background: #101010; }", $this->getRawPref(Prefs::USER_STYLESHEET));
    }

    public function test_saveconfig_returns_reload_for_user_language_change(): void {
        // Changing USER_LANGUAGE should trigger PREFS_NEED_RELOAD.
        $this->setPostData([
            "op"              => "Pref_Prefs",
            "method"          => "saveconfig",
            Prefs::USER_LANGUAGE => "de",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        ob_start();
        $handler->saveconfig();
        $body = ob_get_clean();

        $this->assertStringContainsString("PREFS_NEED_RELOAD", $body);
        $this->assertSame("de", $this->getRawPref(Prefs::USER_LANGUAGE));
    }

    public function test_saveconfig_no_reload_for_other_prefs(): void {
        // Changing PURGE_OLD_DAYS should NOT trigger reload.
        $this->setPostData([
            "op"              => "Pref_Prefs",
            "method"          => "saveconfig",
            Prefs::PURGE_OLD_DAYS => "120",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        ob_start();
        $handler->saveconfig();
        $body = ob_get_clean();

        $this->assertStringNotContainsString("PREFS_NEED_RELOAD", $body);
        $this->assertStringContainsString("saved", $body);
    }

    // ── saveconfig() — strip_tags ──

    public function test_saveconfig_strips_tags_from_string_prefs(): void {
        $this->setPostData([
            "op"               => "Pref_Prefs",
            "method"           => "saveconfig",
            Prefs::SHORT_DATE_FORMAT => "<script>alert(1)</script>M d, G:i",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        $handler->saveconfig();

        $result = $this->getRawPref(Prefs::SHORT_DATE_FORMAT);
        $this->assertSame("alert(1)M d, G:i", $result);
    }

    // ── saveconfig() — response body ──

    public function test_saveconfig_returns_success_message(): void {
        $this->setPostData([
            "op"              => "Pref_Prefs",
            "method"          => "saveconfig",
            Prefs::PURGE_OLD_DAYS => "45",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        ob_start();
        $handler->saveconfig();
        $body = ob_get_clean();

        // The success message is translated, so just check for a non-empty body.
        $this->assertNotEmpty($body);
    }

    // ── saveconfig() — profile handling ──

    public function test_saveconfig_saves_to_profile_when_set(): void {
        $profileId = $this->createProfile('test_save_to_profile');
        $_SESSION['profile'] = $profileId;

        $this->setPostData([
            "op"              => "Pref_Prefs",
            "method"          => "saveconfig",
            Prefs::REVERSE_HEADLINES => "true",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        $handler->saveconfig();

        // Should be stored with the profile ID
        $pdo = Db::pdo();
        $sth = $pdo->prepare(
            "SELECT value FROM ttrss_user_prefs2
             WHERE pref_name = :name AND owner_uid = :uid AND profile = :profile"
        );
        $sth->execute([
            'name'    => Prefs::REVERSE_HEADLINES,
            'uid'     => $_SESSION['uid'],
            'profile' => $profileId,
        ]);
        $row = $sth->fetch(PDO::FETCH_ASSOC);
        $this->assertNotNull($row, "Pref should be saved with profile=$profileId");
        $this->assertSame("1", $row['value']);
    }

    public function test_saveconfig_rejects_blacklisted_pref_for_profile(): void {
        // PURGE_OLD_DAYS is in _PROFILE_BLACKLIST — should not be saved with a profile.
        $profileId = $this->createProfile('test_blacklisted_for_profile');
        $_SESSION['profile'] = $profileId;

        $this->setPostData([
            "op"              => "Pref_Prefs",
            "method"          => "saveconfig",
            Prefs::PURGE_OLD_DAYS => "999",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        ob_start();
        $handler->saveconfig();
        ob_get_clean();

        // Should not exist under the profile
        $pdo = Db::pdo();
        $sth = $pdo->prepare(
            "SELECT COUNT(*) FROM ttrss_user_prefs2
             WHERE pref_name = :name AND owner_uid = :uid AND profile = :profile"
        );
        $sth->execute([
            'name'    => Prefs::PURGE_OLD_DAYS,
            'uid'     => $_SESSION['uid'],
            'profile' => $profileId,
        ]);
        $this->assertSame(0, (int) $sth->fetchColumn(),
            "Blacklisted pref should not be saved under a profile");
    }

    // ── saveconfig() — multiple pref changes with reload ──

    public function test_saveconfig_sets_reload_when_any_relevant_pref_changes(): void {
        // Changing both a reload-triggering pref and a non-reload pref.
        // Note: no profile set, so no FK issues.
        $this->setPostData([
            "op"              => "Pref_Prefs",
            "method"          => "saveconfig",
            "boolean_prefs"   => [Prefs::REVERSE_HEADLINES],
            Prefs::REVERSE_HEADLINES => "true",
            Prefs::USER_STYLESHEET => "body { background: #101010; }",
            Prefs::PURGE_OLD_DAYS => "120",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        ob_start();
        $handler->saveconfig();
        $body = ob_get_clean();

        // Should trigger reload because USER_STYLESHEET changed
        $this->assertStringContainsString("PREFS_NEED_RELOAD", $body);
    }

    // ── activateprofile() — default profile persistence ──

    public function test_activateprofile_persists_default_profile(): void {
        $profileId = $this->createProfile('test_activate_persist');

        $this->setPostData([
            "op"     => "Pref_Prefs",
            "method" => "activateprofile",
            "id"     => $profileId,
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        $handler->activateprofile();

        $this->assertSame($profileId, $_SESSION['profile']);
        $this->assertSame((string) $profileId, $this->getRawPref(Prefs::_DEFAULT_PROFILE));
    }

    public function test_activateprofile_back_to_default_profile_clears_persisted_value(): void {
        $profileId = $this->createProfile('test_activate_clear');

        // activate the profile first, so the persisted value is set
        $this->setPostData([
            "op"     => "Pref_Prefs",
            "method" => "activateprofile",
            "id"     => $profileId,
        ]);
        (new Pref_Prefs($_REQUEST))->activateprofile();

        $this->assertSame((string) $profileId, $this->getRawPref(Prefs::_DEFAULT_PROFILE));

        // switching back to the default profile (id=0) must clear the persisted value,
        // otherwise the profile is re-activated on next login
        $this->setPostData([
            "op"     => "Pref_Prefs",
            "method" => "activateprofile",
            "id"     => 0,
        ]);
        (new Pref_Prefs($_REQUEST))->activateprofile();

        $this->assertNull($_SESSION['profile'] ?? null);
        $persisted = $this->getRawPref(Prefs::_DEFAULT_PROFILE);
        $this->assertTrue($persisted === null || $persisted === '',
            "_DEFAULT_PROFILE should be cleared after switching back to the default profile, got: " . var_export($persisted, true));
    }

    public function test_activateprofile_nonexistent_profile_id_clears_persisted_value(): void {
        $profileId = $this->createProfile('test_activate_missing');

        $this->setPostData([
            "op"     => "Pref_Prefs",
            "method" => "activateprofile",
            "id"     => $profileId,
        ]);
        (new Pref_Prefs($_REQUEST))->activateprofile();

        // an id that doesn't exist for this user (e.g. deleted profile) hits the same
        // fallback path as id=0 and must clear the persisted value
        $this->setPostData([
            "op"     => "Pref_Prefs",
            "method" => "activateprofile",
            "id"     => $profileId + 100000,
        ]);
        (new Pref_Prefs($_REQUEST))->activateprofile();

        $this->assertNull($_SESSION['profile'] ?? null);
        $persisted = $this->getRawPref(Prefs::_DEFAULT_PROFILE);
        $this->assertTrue($persisted === null || $persisted === '',
            "_DEFAULT_PROFILE should be cleared for a nonexistent profile id, got: " . var_export($persisted, true));
    }

    // ── otpenable()/otpdisable() — session without a usable auth module ──

    public function test_otpenable_without_auth_module_returns_error_instead_of_fatal(): void {
        // the auth module plugin can be gone while the session still refers to it
        unset($_SESSION["auth_module"]);

        $this->setPostData([
            "op"     => "Pref_Prefs",
            "method" => "otpenable",
            "password" => "password",
            "otp"    => 123456,
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        ob_start();
        // the E_USER_NOTICE from the missing module is expected; silence it so the
        // test can look at the response body
        @$handler->otpenable();
        $body = ob_get_clean();

        $this->assertStringStartsWith("ERROR:", $body);
    }

    public function test_otpdisable_with_unknown_auth_module_returns_error_instead_of_fatal(): void {
        $_SESSION["auth_module"] = "auth_module_that_is_not_loaded";

        $this->setPostData([
            "op"     => "Pref_Prefs",
            "method" => "otpdisable",
            "password" => "password",
        ]);

        $handler = new Pref_Prefs($_REQUEST);
        ob_start();
        @$handler->otpdisable();
        $body = ob_get_clean();

        $this->assertStringStartsWith("ERROR:", $body);
    }
}
