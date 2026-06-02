<?php
#[\AuthRequired]
class Pref_Prefs extends Handler {
    /** @var array<Prefs::*, array<int, string>> */
    private array $pref_help = [];

    /** @var array<string, array<int, string>> pref items are Prefs::*|Pref_Prefs::BLOCK_SEPARATOR (PHPStan was complaining) */
    private array $pref_item_map = [];

    /** @var array<string, string> */
    private array $pref_help_bottom = [];

    /** @var array<int, string> */
    private array $pref_blacklist = [];

    private const BLOCK_SEPARATOR = 'BLOCK_SEPARATOR';

    function __construct($args) {
        parent::__construct($args);

        $this->pref_item_map = [
            __('General') => [
                Prefs::USER_LANGUAGE,
                Prefs::USER_TIMEZONE,
                self::BLOCK_SEPARATOR,
                Prefs::USER_CSS_THEME,
                self::BLOCK_SEPARATOR,
                Prefs::ENABLE_API_ACCESS,
            ],
            __('Feeds') => [
                Prefs::DEFAULT_UPDATE_INTERVAL,
                Prefs::FRESH_ARTICLE_MAX_AGE,
                Prefs::DEFAULT_SEARCH_LANGUAGE,
                self::BLOCK_SEPARATOR,
                Prefs::ENABLE_FEED_CATS,
                self::BLOCK_SEPARATOR,
                Prefs::CONFIRM_FEED_CATCHUP,
                Prefs::ON_CATCHUP_SHOW_NEXT_FEED,
                self::BLOCK_SEPARATOR,
                Prefs::HIDE_READ_FEEDS,
                Prefs::HIDE_READ_SHOWS_SPECIAL,
            ],
            __('Articles') => [
                Prefs::PURGE_OLD_DAYS,
                Prefs::PURGE_UNREAD_ARTICLES,
                self::BLOCK_SEPARATOR,
                Prefs::COMBINED_DISPLAY_MODE,
                Prefs::CDM_EXPANDED,
                Prefs::CDM_ENABLE_GRID,
                self::BLOCK_SEPARATOR,
                Prefs::CDM_AUTO_CATCHUP,
                Prefs::VFEED_GROUP_BY_FEED,
                self::BLOCK_SEPARATOR,
                Prefs::SHOW_CONTENT_PREVIEW,
                Prefs::STRIP_IMAGES,
            ],
            __('Advanced') => [
                Prefs::BLACKLISTED_TAGS,
                self::BLOCK_SEPARATOR,
                Prefs::LONG_DATE_FORMAT,
                Prefs::SHORT_DATE_FORMAT,
                self::BLOCK_SEPARATOR,
                Prefs::DISABLE_CONDITIONAL_COUNTERS,
                Prefs::HEADLINES_NO_DISTINCT,
            ],
            __('Debugging') => [
                Prefs::DEBUG_HEADLINE_IDS,
            ],
        ];

        $this->pref_help_bottom = [
            Prefs::BLACKLISTED_TAGS => __("Never apply these tags automatically (comma-separated list)."),
        ];

        $this->pref_help = [
            Prefs::BLACKLISTED_TAGS => array(__("Blacklisted tags"), ""),
            Prefs::DEFAULT_SEARCH_LANGUAGE => array(__("Default language"), __("Used for full-text search")),
            Prefs::CDM_AUTO_CATCHUP => array(__("Mark read on scroll"), __("Mark articles as read as you scroll past them")),
            Prefs::CDM_EXPANDED => array(__("Always expand articles")),
            Prefs::COMBINED_DISPLAY_MODE => array(__("Combined mode"), __("Show flat list of articles instead of separate panels")),
            Prefs::CONFIRM_FEED_CATCHUP => array(__("Confirm marking feeds as read")),
            Prefs::DEFAULT_UPDATE_INTERVAL => array(__("Default update interval")),
            Prefs::ENABLE_API_ACCESS => array(__("Enable API"), __("Allows accessing this account through the API")),
            Prefs::ENABLE_FEED_CATS => array(__("Enable categories")),
            Prefs::FRESH_ARTICLE_MAX_AGE => array(__("Maximum age of fresh articles"), "<strong>" . __("hours") . "</strong>"),
            Prefs::HIDE_READ_FEEDS => array(__("Hide read feeds")),
            Prefs::HIDE_READ_SHOWS_SPECIAL => array(__("Always show special feeds"), __("While hiding read feeds")),
            Prefs::LONG_DATE_FORMAT => array(__("Long date format"), __("Syntax is identical to PHP <a href='http://php.net/manual/function.date.php'>date()</a> function.")),
            Prefs::ON_CATCHUP_SHOW_NEXT_FEED => array(__("Automatically show next feed"), __("After marking one as read")),
            Prefs::PURGE_OLD_DAYS => array(__("Purge articles older than"), __("<strong>days</strong> (0 disables)")),
            Prefs::PURGE_UNREAD_ARTICLES => array(__("Purge unread articles")),
            Prefs::SHORT_DATE_FORMAT => array(__("Short date format")),
            Prefs::SHOW_CONTENT_PREVIEW => array(__("Show content preview in headlines")),
            Prefs::STRIP_IMAGES => array(__("Do not embed media")),
            Prefs::USER_TIMEZONE => array(__("Time zone")),
            Prefs::VFEED_GROUP_BY_FEED => array(__("Group by feed"), __("Group multiple-feed output by originating feed")),
            Prefs::USER_LANGUAGE => array(__("Language")),
            Prefs::USER_CSS_THEME => array(__("Theme")),
            Prefs::HEADLINES_NO_DISTINCT => array(__("Don't enforce DISTINCT headlines"), __("May produce duplicate entries")),
            Prefs::DEBUG_HEADLINE_IDS => array(__("Show article and feed IDs"), __("In the headlines buffer")),
            Prefs::DISABLE_CONDITIONAL_COUNTERS => array(__("Disable conditional counter updates"), __("May increase server load")),
            Prefs::CDM_ENABLE_GRID => array(__("Grid view"), __("On wider screens, if always expanded")),
        ];

        // hidden in the main prefs UI (use to hide things that have description set above)
        $this->pref_blacklist = [
            //
        ];
    }

    function changepassword(): void {

        if (Config::get(Config::FORBID_PASSWORD_CHANGES)) {
            Response::html("ERROR: ".format_error("Access forbidden."))->send();
            return;
        }

        $post = $this->request->fromPost();
        $old_pw = $post->getString('old_password');
        $new_pw = $post->getString('new_password');
        $new_unclean_pw = $_POST["new_password"];
        $con_pw = $post->getString('confirm_password');

        if ($new_unclean_pw != $new_pw) {
            Response::html("ERROR: ".format_error("New password contains disallowed characters."))->send();
            return;
        }

        if ($old_pw == $new_pw) {
            Response::html("ERROR: ".format_error("New password must be different from the old one."))->send();
            return;
        }

        if ($old_pw == "") {
            Response::html("ERROR: ".format_error("Old password cannot be blank."))->send();
            return;
        }

        if ($new_pw == "") {
            Response::html("ERROR: ".format_error("New password cannot be blank."))->send();
            return;
        }

        if ($new_pw != $con_pw) {
            Response::html("ERROR: ".format_error("Entered passwords do not match."))->send();
            return;
        }

        $authenticator = PluginHost::getInstance()->get_plugin($_SESSION["auth_module"]);

        if (implements_interface($authenticator, "IAuthModule2")) {
            /** @var Plugin&IAuthModule2 $authenticator */
            Response::html(format_notice($authenticator->change_password($_SESSION["uid"], $old_pw, $new_pw)))->send();
        } else {
            Response::html("ERROR: ".format_error("Function not supported by authentication module."))->send();
        }
    }

    function saveconfig(): void {
        $profile = $_SESSION['profile'] ?? null;

        $post = $this->request->fromPost();
        $boolean_prefs = $post->getArray('boolean_prefs');

        foreach ($boolean_prefs as $pref) {
            $_POST[$pref] ??= 'false';
        }

        $need_reload = false;

        // TODO: switch to $request->fromPost()->all() instead of directly iterating $_POST
        // (requires tests for saveconfig before migration)
        $known_keys = ['op', 'method', 'subop', 'csrf_token', 'boolean_prefs'];

        foreach (array_keys($_POST) as $pref_name) {

            $value = $_POST[$pref_name];

            switch ($pref_name) {
                case Prefs::USER_CSS_THEME:
                case Prefs::USER_LANGUAGE:
                    if (!$need_reload) $need_reload = Prefs::get($pref_name, $_SESSION['uid'], $profile) != $value;
                    break;
                case Prefs::BLACKLISTED_TAGS:
                    $cats = FeedItem_Common::normalize_categories(explode(",", $value));
                    asort($cats);
                    $value = implode(", ", $cats);
                    break;
            }

            if (Prefs::is_valid($pref_name)) {
                Prefs::set($pref_name, $value, $_SESSION['uid'], $profile);
            } elseif (!in_array($pref_name, $known_keys, true)) {
                user_error("saveconfig: unknown pref '$pref_name' ignored", E_USER_WARNING);
            }
        }

        if ($need_reload) {
            Response::text("PREFS_NEED_RELOAD")->send();
        } else {
            Response::text(__("The configuration was saved."))->send();
        }
    }

    function changePersonalData(): void {

        $user = ORM::for_table('ttrss_users')->find_one($_SESSION['uid']);
        $post = $this->request->fromPost();
        $new_email = $post->getString('email');

        if ($user) {
            $user->full_name = $post->getString('full_name');

            if ($user->email != $new_email) {
                Logger::log(E_USER_NOTICE, "Email address of user {$user->login} has been changed to {$new_email}.");

                if ($user->email) {
                    $mailer = new Mailer();

                    $tpl = new Templator();

                    $tpl->readTemplateFromFile("mail_change_template.txt");

                    $tpl->setVariable('LOGIN', $user->login);
                    $tpl->setVariable('NEWMAIL', $new_email);
                    $tpl->setVariable('TTRSS_HOST', Config::get_self_url());

                    $tpl->addBlock('message');

                    $tpl->generateOutputToString($message);

                    $mailer->mail(["to_name" => $user->login,
                        "to_address" => $user->email,
                        "subject" => "[tt-rss] Email address change notification",
                        "message" => $message]);
                }

                $user->email = $new_email;
            }

            $user->save();
        }

        Response::text(__("Your personal data has been saved."))->send();
    }

    function resetconfig(): void {
        Prefs::reset($_SESSION["uid"], $_SESSION["profile"] ?? null);

        Response::text("PREFS_NEED_RELOAD")->send();
    }

    private function index_auth_personal(): void {

        $user = ORM::for_table('ttrss_users')->find_one($_SESSION['uid']);

        ?>
        <form dojoType='dijit.form.Form'>

            <?= \Controls\hidden_tag("op", "Pref_Prefs") ?>
            <?= \Controls\hidden_tag("method", "changePersonalData") ?>

            <script type="dojo/method" event="onSubmit" args="evt">
                    evt.preventDefault();
                    if (this.validate()) {
                        Notify.progress('Saving data...', true);
                        xhr.post("backend.php", this.getValues(), (reply) => {
                            Notify.info(reply);
                        })
                    }
            </script>

            <fieldset>
                <label><?= __('Full name:') ?></label>
                <input dojoType='dijit.form.ValidationTextBox' name='full_name' required='1' value="<?= htmlspecialchars($user->full_name) ?>">
            </fieldset>

            <fieldset>
                <label><?= __('E-mail:') ?></label>
                <input dojoType='dijit.form.ValidationTextBox' name='email' required='1' value="<?= htmlspecialchars($user->email) ?>">
            </fieldset>

            <hr/>

            <button dojoType='dijit.form.Button' type='submit' class='alt-primary'>
                <?= \Controls\icon("save") ?>
                <?= __("Save") ?>
            </button>
        </form>
        <?php
    }

    private function index_auth_password(): void {
        if ($_SESSION["auth_module"]) {
            $authenticator = PluginHost::getInstance()->get_plugin($_SESSION["auth_module"]);
        } else {
            $authenticator = false;
        }

        if ($authenticator && implements_interface($authenticator, "IAuthModule2")) {
            ?>

            <div style='display : none' id='pwd_change_infobox'></div>

            <form dojoType='dijit.form.Form'>

                <?= \Controls\hidden_tag("op", "Pref_Prefs") ?>
                <?= \Controls\hidden_tag("method", "changepassword") ?>

                <!-- TODO: return JSON the backend call -->
                <script type="dojo/method" event="onSubmit" args="evt">
                    evt.preventDefault();
                    if (this.validate()) {
                        Notify.progress('Saving data...', true);
                        xhr.post("backend.php", this.getValues(), (reply) => {
                            Notify.close();
                            if (reply.indexOf('ERROR: ') == 0) {

                                App.byId('pwd_change_infobox').innerHTML =
                                reply.replace('ERROR: ', '');

                            } else {
                                App.byId('pwd_change_infobox').innerHTML =
                                reply.replace('ERROR: ', '');

                                const warn = App.byId('default_pass_warning');
                                if (warn) Element.hide(warn);
                            }

                            Element.show('pwd_change_infobox');
                        })
                    }
                </script>

                <fieldset>
                    <label><?= __("Old password:") ?></label>
                    <input dojoType='dijit.form.ValidationTextBox' type='password' required='1' name='old_password'>
                </fieldset>

                <fieldset>
                    <label><?= __("New password:") ?></label>
                    <input dojoType='dijit.form.ValidationTextBox' type='password' regexp='^[^<>]+' required='1' name='new_password'>
                </fieldset>

                <fieldset>
                    <label><?= __("Confirm password:") ?></label>
                    <input dojoType='dijit.form.ValidationTextBox' type='password' regexp='^[^<>]+' required='1' name='confirm_password'>
                </fieldset>

                <hr/>

                <button dojoType='dijit.form.Button' type='submit' class='alt-primary'>
                    <?= \Controls\icon("security") ?>
                    <?= __("Change password") ?>
                </button>
            </form>

            <?php

        } else {
            print_notice(T_sprintf("Authentication module used for this session (<b>%s</b>) does not provide an ability to set passwords.",
                $_SESSION["auth_module"]));
        }
    }

    private function index_auth_app_passwords(): void {
        ob_start();

        print_notice("Separate passwords used for API clients. Required if you enable OTP.");
        ?>

        <div id='app_passwords_holder'>
            <?php $this->appPasswordList() ?>
        </div>

        <hr>

        <button style='float : left' class='alt-primary' dojoType='dijit.form.Button' onclick="Helpers.AppPasswords.generate()">
        <?= \Controls\icon("add") ?>
            <?= __('Generate password') ?>
        </button>

        <button style='float : left' class='alt-danger' dojoType='dijit.form.Button'
            onclick="Helpers.AppPasswords.removeSelected()">
            <?= \Controls\icon("delete") ?>
            <?= __('Remove selected') ?>
        </button>

        <?php

        Response::html(ob_get_clean())->send();
    }

    private function index_auth_2fa(): void {
        ob_start();

        $otp_enabled = UserHelper::is_otp_enabled($_SESSION["uid"]);

        if ($_SESSION["auth_module"] == "auth_internal") {
            if ($otp_enabled) {
                print_warning("One time passwords are currently enabled. Enter your current password below to disable.");
                ?>

                <form dojoType='dijit.form.Form'>
                    <?= \Controls\hidden_tag("op", "Pref_Prefs") ?>
                    <?= \Controls\hidden_tag("method", "otpdisable") ?>

                    <!-- TODO: return JSON from the backend call -->
                    <script type="dojo/method" event="onSubmit" args="evt">
                        evt.preventDefault();
                        if (this.validate()) {
                            Notify.progress('Saving data...', true);
                            xhr.post("backend.php", this.getValues(), (reply) => {
                                Notify.close();

                                if (reply.indexOf('ERROR: ') == 0) {
                                    Notify.error(reply.replace('ERROR: ', ''));
                                } else {
                                    window.location.reload();
                                }
                            })
                        }
                    </script>

                    <fieldset>
                        <label><?= __("Your password:") ?></label>
                        <input dojoType='dijit.form.ValidationTextBox' type='password' required='1' name='password'>
                    </fieldset>

                    <hr/>

                    <button dojoType='dijit.form.Button' type='submit' class='alt-danger'>
                        <?= \Controls\icon("lock_open") ?>
                        <?= __("Disable OTP") ?>
                    </button>

                </form>

                <?php

            } else {

                print "<img src='{$this->_get_otp_qrcode_img()}' style='width: 25%'>";

                print_notice("You will need to generate app passwords for API clients if you enable OTP.");

                $otp_secret = UserHelper::get_otp_secret($_SESSION["uid"]);
                ?>

                <form dojoType='dijit.form.Form'>

                    <?= \Controls\hidden_tag("op", "Pref_Prefs") ?>
                    <?= \Controls\hidden_tag("method", "otpenable") ?>

                    <fieldset>
                        <label><?= __("OTP secret:") ?></label>
                        <code><?= $this->format_otp_secret($otp_secret) ?></code>
                    </fieldset>

                    <!-- TODO: return JSON from the backend call -->
                    <script type="dojo/method" event="onSubmit" args="evt">
                        evt.preventDefault();
                        if (this.validate()) {
                            Notify.progress('Saving data...', true);
                            xhr.post("backend.php", this.getValues(), (reply) => {
                                Notify.close();

                                if (reply.indexOf('ERROR:') == 0) {
                                    Notify.error(reply.replace('ERROR:', ''));
                                } else {
                                    window.location.reload();
                                }
                            })
                        }
                    </script>

                    <fieldset>
                        <label><?= __("Your password:") ?></label>
                        <input dojoType='dijit.form.ValidationTextBox' type='password' required='1' name='password'>
                    </fieldset>

                    <fieldset>
                        <label><?= __("Verification code:") ?></label>
                        <input dojoType='dijit.form.ValidationTextBox' autocomplete='off' required='1' name='otp'>
                    </fieldset>

                    <hr/>

                    <button dojoType='dijit.form.Button' type='submit' class='alt-primary'>
                        <?= \Controls\icon("lock") ?>
                        <?= __("Enable OTP") ?>
                    </button>

                </form>
                <?php

                Response::html(ob_get_clean())->send();
            }
        } else {
            print_notice("OTP is only available when using <b>auth_internal</b> authentication module.");
        }
    }

    function index_auth(): void {
        ob_start();

        ?>
        <div dojoType='dijit.layout.TabContainer'>
            <div dojoType='dijit.layout.ContentPane' title="<?= __('Personal data') ?>">
                <?php $this->index_auth_personal() ?>
            </div>
            <div dojoType='dijit.layout.ContentPane' title="<?= __('Password') ?>">
                <?php $this->index_auth_password() ?>
            </div>
            <div dojoType='dijit.layout.ContentPane' title="<?= __('App passwords') ?>">
                <?php if (PluginHost::getInstance()->get_plugin('auth_internal')) { ?>
                    <?php $this->index_auth_app_passwords() ?>
                <?php } else { ?>
                    <?= format_warning("App passwords are only available if <b>auth_internal<b> plugin is enabled."); ?>
                <?php } ?>
            </div>
            <div dojoType='dijit.layout.ContentPane' title="<?= __('Authenticator (OTP)') ?>">
                <?php $this->index_auth_2fa() ?>
            </div>
        </div>
        <?php

        Response::html(ob_get_clean())->send();
    }

    private function index_prefs_list(): void {
        ob_start();

        $profile = $_SESSION["profile"] ?? null;

        if ($profile) {
            print_notice(__("Some preferences are only available in default profile."));
        }

        /** @var array<string, array{'type_hint': Config::T_*, 'value': bool|int|string, 'help_text': string, 'short_desc': string}> */
        $prefs_available = [];

        /** @var array<int, string> */
        $listed_boolean_prefs = [];

        foreach (Prefs::get_all($_SESSION["uid"], $profile) as $pref) {

            if (in_array($pref["pref_name"], $this->pref_blacklist)) {
                continue;
            }

            if ($profile && in_array($pref["pref_name"], Prefs::_PROFILE_BLACKLIST)) {
                continue;
            }

            $pref_name = $pref["pref_name"];
            $short_desc = $this->_get_short_desc($pref_name);

            if (!$short_desc)
                continue;

            $prefs_available[$pref_name] = [
                'type_hint' => $pref['type_hint'],
                'value' => $pref['value'],
                'help_text' => $this->_get_help_text($pref_name),
                'short_desc' => $short_desc
            ];
        }

        foreach (array_keys($this->pref_item_map) as $section) {

            print "<h2>$section</h2>";

            foreach ($this->pref_item_map[$section] as $pref_name) {

                if ($pref_name == self::BLOCK_SEPARATOR && !$profile) {
                    print "<hr/>";
                    continue;
                }

                if (isset($prefs_available[$pref_name])) {

                    $item = $prefs_available[$pref_name];

                    print "<fieldset class='prefs'>";

                    print "<label for='CB_$pref_name'>";
                    print $item['short_desc'] . ":";
                    print "</label>";

                    $value = $item['value'];
                    $type_hint = $item['type_hint'];

                    if ($pref_name == Prefs::USER_LANGUAGE) {
                        print \Controls\select_hash($pref_name, $value, get_translations(),
                            ["style" => 'width : 220px; margin : 0px']);

                    } else if ($pref_name == Prefs::USER_TIMEZONE) {

                        $timezones = explode("\n", file_get_contents("lib/timezones.txt"));

                        print \Controls\select_tag($pref_name, $value, $timezones, ["dojoType" => "dijit.form.FilteringSelect"]);

                    } else if ($pref_name == Prefs::BLACKLISTED_TAGS) { # TODO: other possible <textarea> prefs go here

                        print "<div>";

                        print "<textarea dojoType='dijit.form.SimpleTextarea' rows='4'
                            style='width: 500px; font-size : 12px;'
                            name='$pref_name'>$value</textarea><br/>";

                        print "<div class='help-text-bottom text-muted'>" . $this->pref_help_bottom[$pref_name] . "</div>";

                        print "</div>";

                    } else if ($pref_name == Prefs::USER_CSS_THEME) {

                        $theme_files = array_map("basename", [
                            ...glob("themes/*.php") ?: [],
                            ...glob("themes/*.css") ?: [],
                            ...glob("themes.local/*.css") ?: [],
                        ]);

                        asort($theme_files);

                        $themes = [ "" => __("default") ];

                        foreach ($theme_files as $file) {
                            $themes[$file] = basename($file, ".css");
                        }
                        ?>

                        <?= \Controls\select_hash($pref_name, $value, $themes) ?>
                        <?= \Controls\button_tag("Customize", "", ["icon" => "palette",
                                                                    "onclick" => "Helpers.Prefs.customizeCSS()"]) ?>

                        <?php

                    } else if ($pref_name == Prefs::DEFAULT_UPDATE_INTERVAL) {

                        $update_intervals_nodefault = Config::get_update_intervals_nodefault();

                        print \Controls\select_hash($pref_name, $value, $update_intervals_nodefault);

                    } else if ($pref_name == Prefs::DEFAULT_SEARCH_LANGUAGE) {

                        print \Controls\select_tag($pref_name, $value, Pref_Feeds::get_ts_languages());

                    } else if ($type_hint == Config::T_BOOL) {

                        array_push($listed_boolean_prefs, $pref_name);

                        if ($pref_name == Prefs::PURGE_UNREAD_ARTICLES && Config::get(Config::FORCE_ARTICLE_PURGE) != 0) {
                            $is_disabled = true;
                            $is_checked = true;
                        } else {
                            $is_disabled = false;
                            $is_checked = ($value == "true");
                        }

                        print \Controls\checkbox_tag($pref_name, $is_checked, "true",
                            ["disabled" => $is_disabled], "CB_$pref_name");

                    } else if (in_array($pref_name, [Prefs::FRESH_ARTICLE_MAX_AGE,
                            Prefs::PURGE_OLD_DAYS, Prefs::LONG_DATE_FORMAT, Prefs::SHORT_DATE_FORMAT])) {

                        if ($pref_name == Prefs::PURGE_OLD_DAYS && Config::get(Config::FORCE_ARTICLE_PURGE) != 0) {
                            $attributes = ["disabled" => true, "required" => true];
                            $value = Config::get(Config::FORCE_ARTICLE_PURGE);
                        } else {
                            $attributes = ["required" => true];
                        }

                        if ($type_hint == Config::T_INT)
                            print \Controls\number_spinner_tag($pref_name, $value, $attributes);
                        else
                            print \Controls\input_tag($pref_name, $value, "text", $attributes);

                    } else {
                        $regexp = ($type_hint == Config::T_INT) ? 'regexp="^\d*$"' : '';

                        print "<input dojoType=\"dijit.form.ValidationTextBox\" $regexp name=\"$pref_name\" value=\"$value\">";
                    }

                    if ($item['help_text'])
                        print "<div class='help-text text-muted'><label for='CB_$pref_name'>".$item['help_text']."</label></div>";

                    print "</fieldset>";
                }
            }
        }
        print \Controls\hidden_tag("boolean_prefs", htmlspecialchars(join(",", $listed_boolean_prefs)));

        Response::html(ob_get_clean())->send();
    }

    private function index_prefs(): void {
        ob_start();

        ?>
        <form dojoType='dijit.form.Form' id='changeSettingsForm'>
            <?= \Controls\hidden_tag("op", "Pref_Prefs") ?>
            <?= \Controls\hidden_tag("method", "saveconfig") ?>

            <script type="dojo/method" event="onSubmit" args="evt, quit">
                if (evt) evt.preventDefault();
                if (this.validate()) {
                    xhr.post("backend.php", this.getValues(), (reply) => {
                        if (quit) {
                            document.location.href = 'index.php';
                        } else {
                            if (reply == 'PREFS_NEED_RELOAD') {
                                window.location.reload();
                            } else {
                                Notify.info(reply);
                            }
                        }
                    })
                }
            </script>

            <div dojoType="dijit.layout.BorderContainer" gutters="false">
                <div dojoType="dijit.layout.ContentPane" region="center" style="overflow-y : auto">
                    <?php $this->index_prefs_list() ?>
                    <?php PluginHost::getInstance()->run_hooks(PluginHost::HOOK_PREFS_TAB_SECTION, "prefPrefsPrefsInside") ?>
                </div>
                <div dojoType="dijit.layout.ContentPane" region="bottom">

                    <div dojoType="fox.form.ComboButton" type="submit" class="alt-primary">
                        <span>  <?= __('Save configuration') ?></span>
                        <div dojoType="dijit.DropDownMenu">
                            <div dojoType="dijit.MenuItem" onclick="dijit.byId('changeSettingsForm').onSubmit(null, true)">
                                <?= __("Save and exit") ?>
                            </div>
                        </div>
                    </div>

                    <button dojoType="dijit.form.Button" onclick="return Helpers.Profiles.edit()">
                        <?= \Controls\icon("settings") ?>
                        <?= __('Manage profiles') ?>
                    </button>

                    <button dojoType="dijit.form.Button" class="alt-danger" onclick="return Helpers.Prefs.confirmReset()">
                        <?= \Controls\icon("clear") ?>
                        <?= __('Reset to defaults') ?>
                    </button>

                    <?php PluginHost::getInstance()->run_hooks(PluginHost::HOOK_PREFS_TAB_SECTION, "prefPrefsPrefsOutside") ?>
                </div>
            </div>
        </form>
        <?php

        Response::html(ob_get_clean())->send();
    }

    function getPluginsList(): void {
        $system_enabled = array_map("trim", explode(",", (string)Config::get(Config::PLUGINS)));
        $user_enabled = array_map('trim', explode(',', Prefs::get(Prefs::_ENABLED_PLUGINS, $_SESSION['uid'], $_SESSION['profile'] ?? null)));

        $tmppluginhost = new PluginHost();
        $tmppluginhost->load_all($tmppluginhost::KIND_ALL, $_SESSION["uid"], true);

        $rv = [];

        foreach ($tmppluginhost->get_plugins() as $name => $plugin) {
            $about = $plugin->about();
            $is_local = $tmppluginhost->is_local($plugin);
            $version = htmlspecialchars($this->_get_plugin_version($plugin));

            array_push($rv, [
                "name" => $name,
                "is_local" => $is_local,
                "system_enabled" => in_array($name, $system_enabled),
                "user_enabled" => in_array($name, $user_enabled),
                "has_data" => count($tmppluginhost->get_all($plugin)) > 0,
                "is_system" => (bool)($about[3] ?? false),
                "version" => $version,
                "author" => $about[2] ?? "",
                "description" => $about[1] ?? "",
                "more_info" => $about[4] ?? "",
            ]);
        }

        usort($rv, function($a, $b) { return strcmp($a["name"], $b["name"]); });

        Response::json(['plugins' => $rv, 'is_admin' => $_SESSION['access_level'] >= UserHelper::ACCESS_LEVEL_ADMIN])->send();
    }

    function index_plugins(): void {
        ob_start();

        ?>
        <form dojoType="dijit.form.Form" id="changePluginsForm">

            <?= \Controls\hidden_tag("op", "Pref_Prefs") ?>
            <?= \Controls\hidden_tag("method", "setplugins") ?>

            <div dojoType="dijit.layout.BorderContainer" gutters="false">
                <div region="top" dojoType='fox.Toolbar'>
                    <div class='pull-right'>
                        <input name="search" type="search" onkeyup='Helpers.Plugins.search()' dojoType="dijit.form.TextBox">
                        <button dojoType='dijit.form.Button' onclick='Helpers.Plugins.search()'>
                            <?= __('Search') ?>
                        </button>
                    </div>

                    <div dojoType='fox.form.DropDownButton'>
                        <span><?= __('Select') ?></span>
                        <div dojoType='dijit.Menu' style='display: none'>
                            <div onclick="Lists.select('prefs-plugin-list', true)"
                                dojoType='dijit.MenuItem'><?= __('All') ?></div>
                            <div onclick="Lists.select('prefs-plugin-list', false)"
                                dojoType='dijit.MenuItem'><?= __('None') ?></div>
                        </div>
                    </div>
                </div>

                <div dojoType="dijit.layout.ContentPane" region="center" style="overflow-y : auto">

                    <script type="dojo/method" event="onShow">
                        Helpers.Plugins.reload();
                    </script>

                    <!-- <?php
                        if (!empty($_SESSION["safe_mode"])) {
                            print_error("You have logged in using safe mode, no user plugins will be actually enabled until you login again.");
                        }

                        $feed_handler_whitelist = [ "Af_Comics" ];

                        $feed_handlers = [
                            ...PluginHost::getInstance()->get_hooks(PluginHost::HOOK_FEED_FETCHED),
                            ...PluginHost::getInstance()->get_hooks(PluginHost::HOOK_FEED_PARSED),
                            ...PluginHost::getInstance()->get_hooks(PluginHost::HOOK_FETCH_FEED),
                        ];

                        $feed_handlers = array_filter($feed_handlers,
                            fn($plugin) => in_array(get_class($plugin), $feed_handler_whitelist) === false);

                        if (count($feed_handlers) > 0) {
                            print_error(
                                T_sprintf("The following plugins use per-feed content hooks. This may cause excessive data usage and origin server load resulting in a ban of your instance: <b>%s</b>" ,
                                    implode(", ", array_map(fn($plugin) => get_class($plugin), $feed_handlers))
                                ) . " (<a href='#' target='_blank'>".__("More info...")."</a>)"
                            );
                        }
                    ?> -->

                    <ul id="prefs-plugin-list" class="prefs-plugin-list list-unstyled">
                        <li class='text-center'><?= __("Loading, please wait...") ?></li>
                    </ul>

                </div>
                <div dojoType="dijit.layout.ContentPane" region="bottom">

                    <button dojoType='dijit.form.Button' class="alt-info pull-right" >
                        <i class='material-icons'>help</i>
                        <?= __("More info") ?>
                    </button>

                    <?= \Controls\button_tag("Enable selected", "", ["icon" => "check", "class" => "alt-primary",
                                                    "onclick" => "Helpers.Plugins.enableSelected()"]) ?>

                    <?= \Controls\button_tag("Reload", "", ["icon" => "refresh", "onclick" => "Helpers.Plugins.reload()"]) ?>

                </div>
            </div>
        </form>
        <?php

        Response::html(ob_get_clean())->send();
    }

    #[\CsrfIgnored]
    function index(): void {
        ob_start();

        ?>
            <div dojoType='dijit.layout.AccordionContainer' region='center'>
                <div dojoType='dijit.layout.AccordionPane' title="<i class='material-icons'>person</i> <?= __('Personal data / Authentication')?>">
                    <script type='dojo/method' event='onSelected' args='evt'>
                        if (this.domNode.querySelector('.loading'))
                            window.setTimeout(() => {
                                xhr.post("backend.php", {op: 'Pref_Prefs', method: 'index_auth'}, (reply) => {
                                    this.attr('content', reply);
                                });
                            }, 100);
                    </script>
                    <span class='loading'><?= __("Loading, please wait...") ?></span>
                </div>
                <div dojoType='dijit.layout.AccordionPane' selected='true' title="<i class='material-icons'>settings</i> <?= __('Preferences') ?>">
                    <?php $this->index_prefs() ?>
                </div>
                <div dojoType='dijit.layout.AccordionPane' style='padding : 0' title="<i class='material-icons'>extension</i> <?= __('Plugins') ?>">
                <?php $this->index_plugins() ?>
                </div>
                <?php PluginHost::getInstance()->run_hooks(PluginHost::HOOK_PREFS_TAB, "prefPrefs") ?>
            </div>
        <?php

        Response::html(ob_get_clean())->send();
    }

    function _get_otp_qrcode_img(): ?string {
        $secret = UserHelper::get_otp_secret($_SESSION["uid"]);
        $login = UserHelper::get_login_by_id($_SESSION["uid"]);

        if ($secret && $login) {
            $qrcode = new \chillerlan\QRCode\QRCode();

            $otpurl = "otpauth://totp/".urlencode($login)."?secret=$secret&issuer=".urlencode("Tiny Tiny RSS");

            return $qrcode->render($otpurl);
        }

        return null;
    }

    // TODO this should return JSON
    function otpenable(): void {
        $password = $this->request->getString('password');
        $otp_check = $this->request->getInt('otp');

        $authenticator = PluginHost::getInstance()->get_plugin($_SESSION["auth_module"]);

        /** @var Auth_Internal|null $authenticator -- this is only here to make check_password() visible to static analyzer */
        if ($authenticator->check_password($_SESSION["uid"], $password)) {
            if (UserHelper::enable_otp($_SESSION["uid"], $otp_check)) {
                Response::text("OK")->send();
            } else {
                Response::text("ERROR:".__("Incorrect one time password"))->send();
            }
        } else {
            Response::text("ERROR:".__("Incorrect password"))->send();
        }
    }

    // TODO this should return JSON
    function otpdisable(): void {
        $password = $this->request->getString('password');

        /** @var Auth_Internal|null $authenticator -- this is only here to make check_password() visible to static analyzer */
        $authenticator = PluginHost::getInstance()->get_plugin($_SESSION["auth_module"]);

        if ($authenticator->check_password($_SESSION["uid"], $password)) {

            $sth = $this->pdo->prepare("SELECT email, login FROM ttrss_users WHERE id = ?");
            $sth->execute([$_SESSION['uid']]);

            if ($row = $sth->fetch()) {
                $mailer = new Mailer();

                $tpl = new Templator();

                $tpl->readTemplateFromFile("otp_disabled_template.txt");

                $tpl->setVariable('LOGIN', $row["login"]);
                $tpl->setVariable('TTRSS_HOST', Config::get_self_url());

                $tpl->addBlock('message');

                $tpl->generateOutputToString($message);

                $mailer->mail(["to_name" => $row["login"],
                    "to_address" => $row["email"],
                    "subject" => "[tt-rss] OTP change notification",
                    "message" => $message]);
            }

            UserHelper::disable_otp($_SESSION["uid"]);

            Response::text("OK")->send();
        } else {
            Response::text("ERROR: ".__("Incorrect password"))->send();
        }

    }

    function setplugins(): void {
        $plugins = array_filter($this->request->getArray("plugins"), 'clean');

        Prefs::set(Prefs::_ENABLED_PLUGINS, implode(',', $plugins), $_SESSION['uid'], $_SESSION['profile'] ?? null);
    }

    function _get_plugin_version(Plugin $plugin): string {
        $about = $plugin->about();

        if (!empty($about[0])) {
            return T_sprintf("v%.2f, by %s", $about[0], $about[2]);
        }

        $ref = new ReflectionClass(get_class($plugin));

        $plugin_dir = dirname($ref->getFileName());

        if (basename($plugin_dir) == "plugins") {
            return "";
        }

        if (is_dir("$plugin_dir/.git")) {
            $ver = Config::get_version_from_git($plugin_dir);

            return $ver["status"] == 0 ? T_sprintf("v%s, by %s", $ver["version"], $about[2]) : $ver["version"];
        }

        return "";
    }

        function clearplugindata(): void {
        $name = $this->request->getString('name');

        PluginHost::getInstance()->clear_data(PluginHost::getInstance()->get_plugin($name));
    }

    function customizeCSS(): void {
        $value = Prefs::get(Prefs::USER_STYLESHEET, $_SESSION['uid'], $_SESSION['profile'] ?? null);
        $value = str_replace("<br/>", "\n", $value);

        Response::json(["value" => $value])->send();
    }

    function activateprofile(): void {
        $id = $this->request->getInt('id');

        if (Prefs::profile_exists($_SESSION["uid"], $id)) {
            $_SESSION["profile"] = $id;
        } else {
            $_SESSION["profile"] = null;
        }
    }

    function cloneprofile(): void {
        $old_profile = $this->request->getInt("old_profile");
        $new_title = $this->request->getString('new_title');

        if ($old_profile && $new_title) {
            Prefs::clone_profile($_SESSION["uid"], $old_profile, $new_title);
        }
    }

    function remprofiles(): void {
        $ids = $this->request->getArray("ids");

        Prefs::remove_profiles($_SESSION["uid"], $ids, $_SESSION["profile"] ?? 0);
    }

    function addprofile(): void {
        $title = $this->request->getString('title');

        if ($title && Prefs::get_profile_id($_SESSION["uid"], $title) == -1) {
            Prefs::create_profile($_SESSION["uid"], $title);
        }
    }

    function saveprofile(): void {
        $id = $this->request->getInt("id");
        $title = $this->request->getString('value');

        if ($title && $id) {
            $profile = ORM::for_table('ttrss_settings_profiles')
                                ->where('owner_uid', $_SESSION['uid'])
                                ->find_one($id);

            if ($profile) {
                $profile->title = $title;
                $profile->save();
            }
        }
    }

    // TODO: this maybe needs to be unified with Public::getProfiles()
    function getProfiles(): void {
        $rv = [];

        $profiles = ORM::for_table('ttrss_settings_profiles')
                            ->where('owner_uid', $_SESSION['uid'])
                            ->order_by_expr('title')
                            ->find_many();

        array_push($rv, ["title" => __("Default profile"),
                "id" => 0,
                "initialized" => true,
                "active" => empty($_SESSION["profile"])
            ]);

        foreach ($profiles as $profile) {
            $profile['active'] = ($_SESSION["profile"] ?? 0) == $profile->id;

            $num_settings = ORM::for_table('ttrss_user_prefs2')
                ->where('profile', $profile->id)
                ->count();

            $profile['initialized'] = $num_settings > 0;

            array_push($rv, $profile->as_array());
        };

        Response::json($rv)->send();
    }

    private function _get_short_desc(string $pref_name): string {
        return $this->pref_help[$pref_name][0] ?? "";
    }

    private function _get_help_text(string $pref_name): string {
        return $this->pref_help[$pref_name][1] ?? "";
    }

    private function appPasswordList(): void {
        ob_start();

        ?>
        <div dojoType='fox.Toolbar'>
            <div dojoType='fox.form.DropDownButton'>
                <span><?= __('Select') ?></span>
                <div dojoType='dijit.Menu' style='display: none'>
                    <div onclick="Tables.select('app-password-list', true)"
                        dojoType="dijit.MenuItem"><?= __('All') ?></div>
                    <div onclick="Tables.select('app-password-list', false)"
                        dojoType="dijit.MenuItem"><?= __('None') ?></div>
                </div>
            </div>
        </div>

        <div class='panel panel-scrollable'>
            <table width='100%' id='app-password-list'>
                <tr>
                    <th class="checkbox"> </th>
                    <th width='50%'><?= __("Description") ?></th>
                    <th><?= __("Created") ?></th>
                    <th><?= __("Last used") ?></th>
                </tr>
                <?php

                $passwords = ORM::for_table('ttrss_app_passwords')
                    ->where('owner_uid', $_SESSION['uid'])
                    ->order_by_asc('title')
                    ->find_many();

                foreach ($passwords as $pass) { ?>
                    <tr data-row-id='<?= $pass['id'] ?>'>
                        <td class="checkbox">
                            <input onclick='Tables.onRowChecked(this)' dojoType='dijit.form.CheckBox' type='checkbox'>
                        </td>
                        <td>
                            <?= htmlspecialchars($pass["title"]) ?>
                        </td>
                        <td class='text-muted'>
                            <?= TimeHelper::make_local_datetime($pass['created']) ?>
                        </td>
                        <td class='text-muted'>
                            <?= TimeHelper::make_local_datetime($pass['last_used']) ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
        <?php

        Response::html(ob_get_clean())->send();
    }

    function deleteAppPasswords(): void {
        ORM::for_table('ttrss_app_passwords')
            ->where('owner_uid', $_SESSION['uid'])
            ->where_in('id', $this->request->getArray('ids'))
            ->delete_many();

        $this->appPasswordList();
    }

    function generateAppPassword(): void {
        $title = $this->request->getString('title');
        $new_password = make_password(16);
        $new_salt = UserHelper::get_salt();
        $new_password_hash = UserHelper::hash_password($new_password, $new_salt, UserHelper::HASH_ALGOS[0]);

        print_warning(T_sprintf("Generated password <strong>%s</strong> for %s. Please remember it for future reference.", $new_password, $title));

        $password = ORM::for_table('ttrss_app_passwords')->create();

        $password->title = $title;
        $password->owner_uid = $_SESSION['uid'];
        $password->pwd_hash = "$new_password_hash:$new_salt";
        $password->service = Auth_Base::AUTH_SERVICE_API;
        $password->created = Db::NOW();

        $password->save();

        $this->appPasswordList();
    }

    private function format_otp_secret(string $secret): string {
        return implode(" ", str_split($secret, 4));
    }

    function logout(): void {
        $login = $_SESSION["name"];
        $user_id = $_SESSION["uid"];

        UserHelper::logout();

        $redirect_url = "";

        PluginHost::getInstance()->run_hooks_callback(PluginHost::HOOK_POST_LOGOUT,
            function ($result) use (&$redirect_url) {
                if (!empty($result[0]))
                    $redirect_url = UrlHelper::validate($result[0]);
            },
            $login, $user_id);

        if (!$redirect_url)
            $redirect_url = Config::get_self_url() . "/index.php";

        header("Location: " . $redirect_url);
    }
}
