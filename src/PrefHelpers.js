// @ts-check

'use strict';

/**
 * App password management.
 * @class
 */
class HelpersAppPasswords {
    /**
     * Get selected app password row IDs.
     * @returns {number[]}
     */
    static getSelected() {
        return Tables.getSelected("app-password-list");
    }

    /**
     * Refresh the app passwords UI content.
     * @param {string} data
     */
    static updateContent(data) {
        App.byId("app_passwords_holder").innerHTML = data;
        dojo.parser.parse("app_passwords_holder");
    }

    /**
     * Remove selected app passwords.
     */
    static removeSelected() {
        const rows = this.getSelected();

        if (rows.length == 0) {
            alert("No passwords selected.");
        } else if (confirm(__("Remove selected app passwords?"))) {

            xhr.post("backend.php", {op: "Pref_Prefs", method: "deleteAppPasswords", "ids[]": rows}, (reply) => {
                this.updateContent(reply);
                Notify.close();
            });

            Notify.progress("Loading, please wait...");
        }
    }

    /**
     * Generate a new app password.
     */
    static generate() {
        const title = prompt("Password description:")

        if (title) {
            xhr.post("backend.php", {op: "Pref_Prefs", method: "generateAppPassword", title: title}, (reply) => {
                this.updateContent(reply);
                Notify.close();
            });

            Notify.progress("Loading, please wait...");
        }
    }
}

/**
 * Feed-related helpers.
 * @class
 */
class HelpersFeeds {
    /**
     * Clear all feed access keys (private URLs).
     * @returns {boolean}
     */
    static clearFeedAccessKeys() {
        if (confirm(__("This will invalidate all previously generated feed URLs. Continue?"))) {
            Notify.progress("Clearing URLs...");

            xhr.post("backend.php", {op: "Pref_Feeds", method: "clearKeys"}, () => {
                Notify.info("Generated URLs cleared.");
            });
        }

        return false;
    }
}

/**
 * System helpers (reserved for future use).
 * @class
 */
class HelpersSystem {
    //
}

/**
 * Event log viewer.
 * @class
 */
class HelpersEventLog {
    /** @type {number} */
    static log_page = 0;

    /**
     * Reset and refresh the event log.
     */
    static refresh() {
        this.log_page = 0;
        this.update();
    }

    /**
     * Load and render the current page of the event log.
     */
    static update() {
        xhr.post("backend.php", {
                    op: "Pref_System",
                    severity: dijit.byId("severity").attr('value'),
                    page: this.log_page
                }, (reply) => {

            dijit.byId('systemTab').attr('content', reply);
            Notify.close();
        });
    }

    /**
     * Load the next page of the event log.
     */
    static nextPage()  {
        this.log_page += 1;
        this.update();
    }

    /**
     * Load the previous page of the event log.
     */
    static prevPage() {
        if (this.log_page > 0) this.log_page -= 1;

        this.update();
    }

    /**
     * Clear the event log.
     */
    static clear() {
        if (confirm(__("Clear event log?"))) {

            Notify.progress("Loading, please wait...");

            xhr.post("backend.php", {op: "Pref_System", method: "clearLog"}, () => {
                this.refresh();
            });
        }
    }
}

/**
 * Profile management.
 * @class
 */
class HelpersProfiles {
    /**
     * Open the profile management dialog.
     */
    static edit() {
        /** @type {ProfileEditDialog} */
        const dialog = new fox.SingleUseDialog({
            id: "profileEditDlg",
            title: __("Manage profiles"),
            getSelectedProfiles: function () {
                return Tables.getSelected("pref-profiles-list");
            },
            cloneSelected: function() {
                const sel_rows = dialog.getSelectedProfiles();

                if (sel_rows.length == 1) {
                    const new_title = prompt(__("Name for cloned profile:"));

                    if (new_title) {
                        xhr.post("backend.php", {op: "Pref_Prefs", method: "cloneprofile", "new_title": new_title, "old_profile": sel_rows[0]}, () => {
                            Notify.close();
                            dialog.refresh();
                        });
                    }

                } else {
                    alert(__("Please select a single profile to clone."));
                }

            },
            removeSelected: function () {
                const sel_rows = dialog.getSelectedProfiles();

                if (sel_rows.length > 0) {
                    if (confirm(__("Remove selected profiles? Active and default profiles will not be removed."))) {
                        Notify.progress("Removing selected profiles...", true);

                        xhr.post("backend.php", {op: "Pref_Prefs", method: "remprofiles", "ids[]": sel_rows}, () => {
                            Notify.close();
                            dialog.refresh();
                        });
                    }

                } else {
                    alert(__("No profiles selected."));
                }
            },
            addProfile: function () {
                if (this.validate()) {
                    Notify.progress("Creating profile...", true);

                    const query = {op: "Pref_Prefs", method: "addprofile", title: /** @type{Record<string, string>} */ (dialog.attr('value')).newprofile};

                    xhr.post("backend.php", query, () => {
                        Notify.close();
                        dialog.refresh();
                    });

                }
            },
            refresh: function() {
                xhr.json("backend.php", {op: 'Pref_Prefs', method: 'getprofiles'}, (reply) => {
                    dialog.attr('content', `
                        <div dojoType='fox.Toolbar'>
                            <div dojoType='fox.form.DropDownButton'>
                                <span>${__('Select')}</span>
                                <div dojoType='dijit.Menu' style='display: none'>
                                    <div onclick="Tables.select('pref-profiles-list', true)"
                                        dojoType='dijit.MenuItem'>${__('All')}</div>
                                    <div onclick="Tables.select('pref-profiles-list', false)"
                                        dojoType='dijit.MenuItem'>${__('None')}</div>
                                </div>
                            </div>

                            <div class="pull-right">
                                <input name='newprofile' dojoType='dijit.form.ValidationTextBox' required='1'>
                                ${App.FormFields.button_tag(__("Add"), "", {icon: "add_circle", onclick: 'App.dialogOf(this).addProfile()'})}
                            </div>
                        </div>

                        <form onsubmit='return false'>
                            <div class='panel panel-scrollable'>
                                <table width='100%' id='pref-profiles-list'>
                                    ${reply.map((profile) => `
                                        <tr data-row-id="${profile.id}">
                                            <td class='checkbox'>
                                                ${App.FormFields.checkbox_tag("", false, "", {onclick: 'Tables.onRowChecked(this)'})}
                                            </td>
                                            <td>
                                                ${profile.id > 0 ?
                                                    `<span dojoType='dijit.InlineEditBox' width='300px' autoSave='false'
                                                        profile-id='${profile.id}'>${App.escapeHtml(profile.title)}
                                                            <script type='dojo/method' event='onChange' args='value'>
                                                                xhr.post("backend.php",
                                                                    {op: 'Pref_Prefs', method: 'saveprofile', value: value, id: this.attr('profile-id')}, () => {
                                                                        //
                                                                    });
                                                            </script>
                                                    </span>` : `${App.escapeHtml(profile.title)}`}
                                                ${profile.active ? __("(active)") : ""}
                                                ${profile.initialized ? "" : __("(empty)")}
                                            </td>
                                        </tr>
                                    `).join("")}
                                </table>
                            </div>

                            <footer>
                                ${App.FormFields.button_tag(__("Remove selected"), "", {icon: "delete", class: 'pull-left alt-danger', onclick: 'App.dialogOf(this).removeSelected()'})}
                                ${App.FormFields.button_tag(__("Clone"), "", {icon: "content_copy", class: '', onclick: 'App.dialogOf(this).cloneSelected()'})}
                                ${App.FormFields.submit_tag(__('Activate'), {icon: "check", onclick: 'App.dialogOf(this).execute()'})}
                                ${App.FormFields.cancel_dialog_tag(__('Cancel'))}
                            </footer>
                        </form>
                    `);
                });
            },
            execute: function () {
                const sel_rows = dialog.getSelectedProfiles();

                if (sel_rows.length == 1) {
                    if (confirm(__("Activate selected profile?"))) {
                        Notify.progress("Loading, please wait...");

                        xhr.post("backend.php", {op: "Pref_Prefs", method: "activateprofile", id: sel_rows.toString()}, () => {
                            window.location.reload();
                        });
                    }

                } else {
                    alert(__("Please choose a profile to activate."));
                }
            },
            content: ""
        });

        dialog.refresh();
        dialog.show();
    }
}

/**
 * Preference settings helpers.
 * @class
 */
class HelpersPrefs {
    /**
     * Open the custom CSS editor dialog.
     */
    static customizeCSS() {
        /** @type {CustomizeCSSDialog} */
        const dialog = new fox.SingleUseDialog({
            title: __("Customize stylesheet"),
            apply: function() {
                xhr.post("backend.php", this.attr('value'), () => {
                    ElementUtils.show("css_edit_apply_msg");
                    App.byId("user_css_style").innerText = String(this.attr('value'));
                });
            },
            execute: function () {
                Notify.progress('Saving data...', true);

                xhr.post("backend.php", this.attr('value'), () => {
                    window.location.reload();
                });
            },
            content: `
                <div class='alert alert-info'>
                    ${__("You can override colors, fonts and layout of your currently selected theme with custom CSS declarations here.")}
                </div>

                ${App.FormFields.hidden_tag('op', 'RPC')}
                ${App.FormFields.hidden_tag('method', 'setpref')}
                ${App.FormFields.hidden_tag('key', 'USER_STYLESHEET')}

                <div id='css_edit_apply_msg' style='display : none'>
                    <div class='alert alert-warning'>
                        ${__("User CSS has been applied, you might need to reload the page to see all changes.")}
                    </div>
                </div>

                <textarea class='panel user-css-editor' disabled='true' dojoType='dijit.form.SimpleTextarea'
                    style='font-size : 12px;' name='value'>${__("Loading, please wait...")}</textarea>

                <footer>
                    <button dojoType='dijit.form.Button' class='alt-success' onclick="App.dialogOf(this).apply()">
                        ${App.FormFields.icon("check")}
                        ${__('Apply')}
                    </button>
                    <button dojoType='dijit.form.Button' class='alt-primary' type='submit'>
                        ${App.FormFields.icon("refresh")}
                        ${__('Save and reload')}
                    </button>
                    <button dojoType='dijit.form.Button' onclick="App.dialogOf(this).hide()">
                        ${__('Cancel')}
                    </button>
                </footer>
            `
        });

        const tmph = dojo.connect(dialog, 'onShow', function () {
            dojo.disconnect(tmph);

            xhr.json("backend.php", {op: "Pref_Prefs", method: "customizeCSS"}, (reply) => {

                const editor = dijit.getEnclosingWidget(dialog.domNode.querySelector(".user-css-editor"));

                editor.attr('value', reply.value);
                editor.attr('disabled', false);
            });

        });

        dialog.show();

    }

    /**
     * Show confirmation dialog and reset preferences to defaults.
     */
    static confirmReset() {
        if (confirm(__("Reset to defaults?"))) {
            xhr.post("backend.php", {op: "Pref_Prefs", method: "resetconfig"}, (reply) => {
                this.refresh();
                Notify.info(reply);
            });
        }
    }

    /**
     * Refresh the preferences tab content.
     */
    static refresh() {
        xhr.post("backend.php", { op: "Pref_Prefs" }, (reply) => {
            dijit.byId('prefsTab').attr('content', reply);
            Notify.close();
        });
    }
}

/**
 * Plugin management.
 * @class
 */
class HelpersPlugins {
    /** @type {PluginsListReply} */
    static _list_of_plugins = /** @type {PluginsListReply} */ ({});
    /** @type {string} */
    static _search_query = "";

    /**
     * Enable/disable selected plugins.
     */
    static enableSelected() {
        const form = dijit.byId("changePluginsForm");

        if (form.validate()) {
            xhr.post("backend.php", form.getValues(), () => {
                Notify.close();
                if (confirm(__('Selected plugins have been enabled. Reload?'))) {
                    window.location.reload();
                }
            })
        }
    }

    /**
     * Trigger a plugin search based on the current form value.
     */
    static search() {
        this._search_query = String(dijit.byId("changePluginsForm").getValues().search);
        this.render_contents();
    }

    /**
     * Reload the plugin list from the server.
     */
    static reload() {
        xhr.json("backend.php", {op: "Pref_Prefs", method: "getPluginsList"}, /** @param {PluginsListReply} reply */ (reply) => {
            this._list_of_plugins = reply;
            this.render_contents();
        }, (e) => {
            this.render_error(e);
        });
    }

    /**
     * Render an error message in the plugin list container.
     * @param {string} e
     */
    static render_error(e) {
        const container = document.querySelector(".prefs-plugin-list");

        container.innerHTML = `<li class='text-error'>${__("Error while loading plugins list: %s.").replace("%s", e)}</li>`;
    }

    /**
     * Render the plugin list based on the current search query.
     */
    static render_contents() {
        const container = document.querySelector(".prefs-plugin-list");

        container.innerHTML = "";
        let results_rendered = 0;

        const is_admin = this._list_of_plugins.is_admin;

        const search_tokens = this._search_query
                        .split(/ {1,}/)
                        .filter((stoken) => (stoken.length > 0 ? stoken : null));

        this._list_of_plugins.plugins.forEach((plugin) => {

            if (search_tokens.length == 0 ||
                Object.values(plugin).filter((pval) =>
                    search_tokens.filter((stoken) =>
                        (pval.toString().indexOf(stoken) != -1 ? stoken : null)
                    ).length == search_tokens.length).length > 0) {

                    ++results_rendered;

                    // only user-enabled actually counts in the checkbox when saving because system plugin checkboxes are disabled (see below)
                    container.innerHTML += `
                        <li data-row-value="${App.escapeHtml(plugin.name)}" data-plugin-local="${plugin.is_local}"
                            data-plugin-name="${App.escapeHtml(plugin.name)}" title="${plugin.is_system ? __("System plugins are enabled using global configuration.") : ""}">
                            <label class="checkbox ${plugin.is_system ? "system text-info" : ""}">
                                ${App.FormFields.checkbox_tag("plugins[]", plugin.user_enabled || plugin.system_enabled, plugin.name,
                                    {disabled: plugin.is_system})}</div>
                                <span class='name'>${App.escapeHtml(plugin.name)}:</span>
                                <span class="description ${plugin.is_system ? "text-info" : ""}">
                                    ${App.escapeHtml(plugin.description)}
                                </span>
                            </label>
                            <div class='actions'>
                                ${plugin.is_system ?
                                    App.FormFields.button_tag("", "", {icon: "security", disabled: true}) : ''}
                                ${plugin.more_info ?
                                        App.FormFields.button_tag("", "", {icon: "help", class: 'alt-info', "data-plugin-info-url": plugin.more_info}) : ''}
                                ${is_admin && plugin.has_data ?
                                    App.FormFields.button_tag("", "", {icon: "clear", title: __("Clear data"), "data-plugin-clear-name": plugin.name}) : ''}
                            </div>
                            <div class='version text-muted'>${App.escapeHtml(plugin.version)}</div>
                        </li>
                    `;
                } else {
                    // if plugin is outside of search scope, keep current value in case of saving (only user-enabled is needed)
                    container.innerHTML += App.FormFields.checkbox_tag("plugins[]", plugin.user_enabled, plugin.name, {style: 'display : none'});
                }
        });

        if (results_rendered == 0) {
            container.innerHTML += `<li class='text-center text-info'>${__("Could not find any plugins for this search query.")}</li>`;
        }

        dojo.parser.parse(container);

    }

    /**
     * Clear stored data for a plugin.
     * @param {string} name
     */
    static clearData(name) {
        if (confirm(__("Clear stored data for %s?").replace("%s", name))) {
            Notify.progress("Loading, please wait...");

            xhr.post("backend.php", {op: "Pref_Prefs", method: "clearPluginData", name: name}, () => {
                HelpersPrefs.refresh();
            });
        }
    }
}

/**
 * OPML import helper.
 * @class
 */
class HelpersOPML {
    /**
     * Import feeds from an OPML file.
     * @returns {boolean}
     */
    static import() {
        const opml_file = App.byId("opml_file");

        if (opml_file.value.length == 0) {
            alert(__("Please choose an OPML file first."));
            return false;
        } else {
            Notify.progress("Importing, please wait...", true);

            const xhr = new XMLHttpRequest();

            xhr.open( 'POST', 'backend.php', true );
            xhr.onload = function () {
                Notify.close();

                /** @type {OpmlImportDialog} */
                const dialog = new fox.SingleUseDialog({
                    title: __("OPML Import"),
                    onCancel: function () {
                        dialog.execute();
                    },
                    execute: function () {
                        const tree = dijit.byId('feedTree');

                        if (tree) tree.reload();
                    },
                    content: `
                        <div class='alert alert-info'>
                            ${__("If you have imported labels and/or filters, you might need to reload preferences to see your new data.")}
                        </div>
                        <div class='panel panel-scrollable'>
                            ${xhr.responseText}
                        </div>
                        <footer class='text-center'>
                            <button dojoType='dijit.form.Button' type='submit' class='alt-primary'>
                                ${__('Close this window')}
                            </button>
                        </footer>
                    `
                });

                dialog.show();
            };

            xhr.send(new FormData(/** @type {HTMLFormElement} */ (App.byId("opml_import_form"))));

            return false;
        }
    }
}

/**
 * Preferences helper utilities.
 * @class
 */
class Helpers {
    /** @type {typeof HelpersAppPasswords} */
    static AppPasswords = HelpersAppPasswords;

    /** @type {typeof HelpersFeeds} */
    static Feeds = HelpersFeeds;

    /** @type {typeof HelpersSystem} */
    static System = HelpersSystem;

    /** @type {typeof HelpersEventLog} */
    static EventLog = HelpersEventLog;

    /** @type {typeof HelpersProfiles} */
    static Profiles = HelpersProfiles;

    /** @type {typeof HelpersPrefs} */
    static Prefs = HelpersPrefs;

    /** @type {typeof HelpersPlugins} */
    static Plugins = HelpersPlugins;

    /** @type {typeof HelpersOPML} */
    static OPML = HelpersOPML;
}

// Delegated click handlers for plugin action buttons rendered by
// HelpersPlugins: info URL / plugin name ride in data-* attributes (plain HTML
// attribute context, escaped by FormFields.attributes_to_string) instead of
// inline onclick JS string literals, which App.escapeHtml() cannot protect.
// Registered here because the prefs bundle does not include Article.js.
// Capture phase for consistency with the other delegates and dijit buttons.
document.addEventListener("click", function(event) {
    const target = /** @type {HTMLElement | null} */ (event.target);

    // no tag prefix in selectors on purpose: dijit.form.Button rebuilds the
    // declarative <button> into a span/div tree and carries custom attributes
    // onto one of the generated nodes, so matching on the attribute alone is
    // what survives widget instantiation.
    const info_btn = /** @type {HTMLElement | null} */ (target.closest("[data-plugin-info-url]"));

    if (info_btn) {
        window.open(info_btn.dataset.pluginInfoUrl);
        return;
    }

    const clear_btn = /** @type {HTMLElement | null} */ (target.closest("[data-plugin-clear-name]"));

    if (clear_btn) {
        Helpers.Plugins.clearData(clear_btn.dataset.pluginClearName ?? "");
    }
}, true);
