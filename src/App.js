// @ts-check

'use strict';

/* global rebaseThemeCssUrls */

class Hash {
     static get() {
          return dojo.queryToObject(window.location.hash.substring(1));
     }

     /**
      * @param {Record<string, string|number>} params
      */
     static set(params) {
          const obj = dojo.queryToObject(window.location.hash.substring(1));
          window.location.hash = dojo.objectToQuery({...obj, ...params});
     }
}

class L10N {
     static _translations = [];

     static ngettext(msg1, msg2, n) {
          return this.__((parseInt(n) > 1) ? msg2 : msg1);
     }

     /**
      * @param {string} msg
      */
     static __(msg) {
          return this._translations[msg] ? this._translations[msg] : msg;
     }

     static setTranslations(translations) {
          this._translations = translations;
     }
}

/**
 * Factory class for generating HTML form elements as strings.
 * Each method produces a self-contained HTML tag string suitable for
 * injection into the DOM or Dijit widget templates.
 */
class FormFields {
     /** @type {typeof App} */
     _app;

     /**
      * @param {typeof App} app
      */
     constructor(app) {
          this._app = app;
     }

     /**
      * Serialize an object of attribute key-value pairs into a
      * HTML attribute string. Values are HTML-escaped.
      *
      * @param {Record<string, string|number|boolean>} attributes
      * @return {string}
      */
     attributes_to_string(attributes) {
          return Object.keys(attributes).map((k) =>
                `${this._app.escapeHtml(k)}="${this._app.escapeHtml(attributes[k])}"`)
                .join(" ");
     }

     /**
      * Generate a hidden <input> element.
      *
      * @param {string} name
      * @param {string} value
      * @param {Record<string, string|number>} [attributes]
      * @param {string} [id]
      * @return {string}
      */
     hidden_tag(name, value, attributes = {}, id = "") {
          return `<input id="${this._app.escapeHtml(id)}" dojoType="dijit.form.TextBox" ${this.attributes_to_string(attributes)}
                style="display : none" name="${this._app.escapeHtml(name)}" value="${this._app.escapeHtml(value)}"></input>`
     }

     /**
      * Generate a <button> element with optional icon support.
      *
      * @param {string} value
      * @param {string} type
      * @param {Record<string, string|number|boolean>} [attributes]
      * @return {string}
      */
     button_tag(value, type, attributes = {}) {
          const icon = attributes.icon;
          delete attributes.icon;

          let inner = '';
          if (icon !== undefined) {
                inner += `<i class="material-icons">${this._app.escapeHtml(icon)}</i>`;
          }
          inner += this._app.escapeHtml(value);

          return `<button dojoType="dijit.form.Button" ${this.attributes_to_string(attributes)}
                type="${this._app.escapeHtml(type)}">${inner}</button>`
     }

     /**
      * Generate a material-icons <i> element.
      *
      * @param {string} icon
      * @param {Record<string, string|number>} [attributes]
      * @return {string}
      */
     icon(icon, attributes = {}) {
          return `<i class="material-icons" ${this.attributes_to_string(attributes)}>${this._app.escapeHtml(icon)}</i>`;
     }

     /**
      * Generate a submit <button> with the "alt-primary" class.
      *
      * @param {string} value
      * @param {Record<string, string|number>} [attributes]
      * @return {string}
      */
     submit_tag(value, attributes = {}) {
          return this.button_tag(value, "submit", {...{class: "alt-primary"}, ...attributes});
     }

     /**
      * Generate a button that hides the enclosing dialog.
      *
      * @param {string} value
      * @param {Record<string, string|number>} [attributes]
      * @return {string}
      */
     cancel_dialog_tag(value, attributes = {}) {
          return this.button_tag(value, "", {...{onclick: "App.dialogOf(this).hide()"}, ...attributes});
     }

     /**
      * Generate a checkbox <input> element.
      *
      * @param {string} name
      * @param {boolean} [checked]
      * @param {string} [value]
      * @param {Record<string, string|number|boolean>} [attributes]
      * @param {string} [id]
      * @return {string}
      */
     checkbox_tag(name, checked = false, value = "", attributes = {}, id = "") {
          return `<input dojoType="dijit.form.CheckBox" type="checkbox" name="${this._app.escapeHtml(name)}"
                                ${checked ? "checked" : ""}
                                ${value ? `value="${this._app.escapeHtml(value)}"` : ""}
                                ${this.attributes_to_string(attributes)} id="${this._app.escapeHtml(id)}">`
     }

     /**
      * Generate a <select> from an array of string options.
      *
      * @param {string} name
      * @param {string} value         - the value to mark as selected
      * @param {string[]} values     - array of option values
      * @param {Record<string, string|number>} [attributes]
      * @param {string} [id]
      * @return {string}
      */
     select_tag(name, value, values = [], attributes = {}, id = "") {
          return `
                <select name="${this._app.escapeHtml(name)}" dojoType="fox.form.Select" id="${this._app.escapeHtml(id)}" ${this.attributes_to_string(attributes)}>
                     ${values.map((v) =>
                          `<option ${v == value ? 'selected="selected"' : ''} value="${this._app.escapeHtml(v)}">${this._app.escapeHtml(v)}</option>`
                     ).join("")}
                </select>
          `
     }

     /**
      * Generate a <select> from a key-value map, where keys are option
      * values and values are option labels. Supports numeric sorting.
      *
      * @param {string} name
      * @param {string | number} value         - the value to mark as selected
      * @param {Record<string, string>} values - key-value map (key = value, value = label)
      * @param {Record<string, string|number|boolean>} [attributes]
      * @param {string} [id]
      * @param {{numeric_sort?: boolean}} [params]
      * @return {string}
      */
     select_hash(name, value, values = {}, attributes = {}, id = "", params = {}) {
          let keys = Object.keys(values);

          if (params.numeric_sort)
                keys = keys.sort((a,b) => parseInt(a) - parseInt(b));

          return `
                <select name="${this._app.escapeHtml(name)}" dojoType="fox.form.Select" id="${this._app.escapeHtml(id)}" ${this.attributes_to_string(attributes)}>
                     ${keys.map((vk) =>
                                `<option ${vk == value ? 'selected="selected"' : ''} value="${this._app.escapeHtml(vk)}">${this._app.escapeHtml(values[vk])}</option>`
                     ).join("")}
                </select>
          `
     }
}

class Scrollable {
     /**
      * @param {HTMLElement} elem
      * @param {number} page_offset
      */
     static scrollByPages(elem, page_offset) {
          if (!elem) return;

          /* keep a line or so from the previous page  */
          const offset = (elem.offsetHeight - (page_offset > 0 ? 50 : -50)) * page_offset;

          this.scroll(elem, offset);
     }

     /**
      * @param {HTMLElement} elem
      * @param {number} offset
      */
     static scroll(elem, offset) {
          if (!elem) return;

          elem.scrollTop += offset;
     }

     /**
      * @param {HTMLElement} elem
      * @param {HTMLElement} ctr
      */
     static isChildVisible(elem, ctr) {
          if (!elem) return;

          const ctop = ctr.scrollTop;
          const cbottom = ctop + ctr.offsetHeight;

          const etop = elem.offsetTop;
          const ebottom = etop + elem.offsetHeight;

          return etop >= ctop && ebottom <= cbottom ||
                etop < ctop && ebottom > ctop || ebottom > cbottom && etop < cbottom;
     }

     /**
      * @param {HTMLElement} elem
      * @param {HTMLElement} ctr
      */
     static fitsInContainer(elem, ctr) {
          if (!elem) return;

          return elem.offsetTop + elem.offsetHeight <= ctr.scrollTop + ctr.offsetHeight &&
                elem.offsetTop >= ctr.scrollTop;
     }

     /**
      * @param {HTMLElement} elem
      * @param {HTMLElement} ctr
      */
     static scrollTo(elem, ctr, params = {}) {
          const force_to_top = params.force_to_top || false;

          if (!elem || !ctr) return;

          if (force_to_top || !App.Scrollable.fitsInContainer(elem, ctr)) {
                ctr.scrollTop = elem.offsetTop;
          }
     }
}

class AppError {
     static E_SUCCESS = "E_SUCCESS";
     static E_UNAUTHORIZED = "E_UNAUTHORIZED";
     static E_SCHEMA_MISMATCH = "E_SCHEMA_MISMATCH";
     static E_URL_SCHEME_MISMATCH = "E_URL_SCHEME_MISMATCH";

     constructor() {
          const self = this;

          // called without context (this) from window.onerror
          window.onerror = (message, filename, lineno, colno, error) => {
                self.report(error,
                     {message: message, filename: filename, lineno: lineno, colno: colno});
          };
     }

     fatal(error, params = {}) {
          if (error == AppError.E_UNAUTHORIZED) {
                window.location.href = "index.php";
                return;
          } else if (error == AppError.E_SCHEMA_MISMATCH) {
                window.location.href = "public.php?op=dbupdate";
                return;
          } else if (error == AppError.E_URL_SCHEME_MISMATCH) {
                params.description = __("URL scheme reported by your browser (%a) doesn't match server-configured SELF_URL_PATH (%b), check X-Forwarded-Proto.")
                     .replace("%a", params.client_scheme)
                     .replace("%b", params.server_scheme);
                params.info = `SELF_URL_PATH: ${params.self_url_path}\nCLIENT_LOCATION: ${document.location.href}`
          }

          return this.report(error,
                {...{title: __("Fatal error")}, ...params});
     }

     report(error, params = {}) {
          if (!error) return;

          console.error("error.report:", error, params);

          const message = params.message ? params.message : error.toString();

          try {
                xhr.post("backend.php",
                     {op: "RPC", method: "log",
                          file: params.filename ? params.filename : error.fileName,
                          line: params.lineno ? params.lineno : error.lineNumber,
                          msg: message,
                          context: error.stack},
                     (reply) => {
                          console.warn("[Error.report] log response", reply);
                     });
          } catch (re) {
                console.error("[Error.report] exception while saving logging error on server", re);
          }

          try {
                /** @type {ErrorDialog} */
                const dialog = new fox.SingleUseDialog({
                     title: params.title || __("Unhandled exception"),
                     content: `
                     <div class='exception-contents'>
                          <h3>${message}</h3>

                          ${params.description ? `<p>${params.description}</p>` : ''}

                          ${error.stack ?
                          `<header>${__('Stack trace')}</header>
                          <section>
                                <textarea readonly='readonly'>${error.stack}</textarea>
                          </section>` : ''}

                          ${params && params.info ?
                                `
                                <header>${__('Additional information')}</header>
                                <section>
                                     <textarea readonly='readonly'>${params.info}</textarea>
                                </section>
                                ` : ''}
                     </div>
                     <footer class='text-center'>
                          <button dojoType="dijit.form.Button" class='alt-primary' type='submit'>
                                ${__('Close this window')}
                          </button>
                     </footer>
                </div>`
                });

                dialog.show();
          } catch (de) {
                console.error("[Error.report] exception while showing error dialog", de);

                alert(error.stack ? error.stack : message);
          }
     }

}

class App {
    static _initParams = [];
    static hotkey_prefix = 0;
    static hotkey_prefix_pressed = false;
    static hotkey_prefix_timeout = 0;
    static global_unread = -1;
    static _widescreen_mode = false;
    static _loading_progress = 0;
    static _night_mode_retry_timeout = false;
    static _current_applied_css = null;
    static hotkey_actions = {};
    static is_prefs = false;
    static LABEL_BASE_INDEX = -1024;

    static UserAccessLevels = {
        ACCESS_LEVEL_READONLY: -1
    };

    static Hash = Hash;
    static l10n = L10N;
    static FormFields = new FormFields(this);
    static Scrollable = Scrollable;
    static Error = new AppError();

     /** @type{string} */
     static cacheVersion = BUILD_CACHE_VERSION;

     /** @type{string} */
     static version = BUILD_VERSION;

     static async getActiveCacheName(timeoutMs = 1000) {
          const registration = await navigator.serviceWorker.ready;
          const worker = registration.active;

          // Fast exit if no worker is active
          if (!worker) return null;

          return new Promise((resolve, reject) => {
                const channel = new MessageChannel();
                let timeoutId = null;

                channel.port1.onmessage = (event) => {
                     clearTimeout(timeoutId); // Clean up the timeout
                     resolve(event.data?.cacheName || null);
                };

                // 1. Set a timeout so it never gets stuck forever
                timeoutId = setTimeout(() => {
                     channel.port1.onmessage = null; // Clean up listener
                     console.warn('Service worker did not respond to GET_CACHE_NAME');
                     resolve(null);
                }, timeoutMs);

                // 2. Send the message and transfer the port
                worker.postMessage({ type: 'GET_CACHE_NAME' }, [channel.port2]);
          });
     }

     static async getActiveCacheVersion(timeoutMs = 1000) {
          const registration = await navigator.serviceWorker.ready;
          const worker = registration.active;

          // Fast exit if no worker is active
          if (!worker) return null;

          return new Promise((resolve, reject) => {
                const channel = new MessageChannel();
                let timeoutId = null;

                channel.port1.onmessage = (event) => {
                     clearTimeout(timeoutId); // Clean up the timeout
                     resolve(event.data?.cacheName || null);
                };

                // 1. Set a timeout so it never gets stuck forever
                timeoutId = setTimeout(() => {
                     channel.port1.onmessage = null; // Clean up listener
                     console.warn('Service worker did not respond to GET_CACHE_VERSION');
                     resolve(null);
                }, timeoutMs);

                // 2. Send the message and transfer the port
                worker.postMessage({ type: 'GET_CACHE_VERSION' }, [channel.port2]);
          });
     }

    /**
      * @param {string} id
      */
    static byId(id) {
        return document.getElementById(id);
    }

    /**
      * @param {string} query
      *
      * @return {HTMLElement}
      */
    static find(query) {
        return document.querySelector(query);
    }

    /**
      * @param {string} query
      *
      * @return {NodeListOf<HTMLElement>}
      */
    static findAll(query) {
        return document.querySelectorAll(query);
    }

    static dialogOf(elem) {
        // elem could be a Dijit widget
        elem = elem.domNode ? elem.domNode : elem;

        return dijit.getEnclosingWidget(elem.closest('.dijitDialog'));
    }

    /**
      * @param {string} plugin
      * @param {string} method
      */
    static getPhArgs(plugin, method, args = {}) {
        return {...{op: "PluginHandler", plugin: plugin, method: method}, ...args};
    }

    /**
      * @param {number} label
      */
    static label_to_feed_id(label) {
        return this.LABEL_BASE_INDEX - 1 - Math.abs(label);
    }

    /**
      * @param {number} feed
      */
    static feed_to_label_id(feed) {
        return this.LABEL_BASE_INDEX - 1 + Math.abs(feed);
    }

    /**
      * @param {keyof InitParams | keyof RuntimeInfo | keyof DarkLightThemeParams } k
      */
    static getInitParam(k) {
        return this._initParams[k];
    }

    /**
      * @param {keyof InitParams | keyof RuntimeInfo | keyof DarkLightThemeParams } k
      * @param {string | boolean | number | Label[]} v
      */
    static setInitParam(k, v) {
        this._initParams[k] = v;
    }

    /**
      * @param {boolean} is_night
      * @param {HTMLStyleElement} style
      */
    static nightModeChanged(is_night, style) {

        if (document.getElementById("theme_css")) {
            // explicit theme choice in settings wins over the OS color scheme;
            // the theme link in head is the only stylesheet that applies
            style.textContent = "";
            return;
        }

        const theme_css = is_night ? this.getInitParam("dark_theme_css") : this.getInitParam("light_theme_css");
        if (theme_css === this._current_applied_css) {
            return; // no-op if the same CSS is already applied
        }
        this._current_applied_css = theme_css;
        // theme css is authored relative to themes/ for the <link> case; here it
        // is inlined as a <style> in the page, where ../ would escape the app
        // root - rebase to the page directory (the app root under any subpath)
        style.textContent = rebaseThemeCssUrls(theme_css);
    }

    static async setupNightModeDetection() {
        const mql = window.matchMedia('(prefers-color-scheme: dark)');
        const ts = new Date().getTime();

        const style = document.createElement("style");
        style.type = "text/css";

        const darkResp = await fetch(this.getInitParam("default_dark_theme") + "?" + ts);

        if (!darkResp.ok) {
            alert("Fatal error while fetching application stylesheet: " + darkResp.url);
            return;
        }

        const lightResp = await fetch(this.getInitParam("default_light_theme") + "?" + ts);

        if (!lightResp.ok) {
            alert("Fatal error while fetching application stylesheet: " + lightResp.url);
            return;
        }

        this.setInitParam("dark_theme_css", await darkResp.text());
        this.setInitParam("light_theme_css", await lightResp.text());


        try {
            mql.addEventListener("change", () => {
                this.nightModeChanged(mql.matches, style);
            });
        } catch (e) {
            console.warn("exception while trying to set MQL event listener", e);
        }

        this.nightModeChanged(mql.matches, style);

        document.querySelector("head").appendChild(style);
        document.querySelector("body").removeClassName("css_loading");

    }

    /**
      * @param {string} target
      * @param {Record<string,string|number|boolean>} params
      *
      * @deprecated something must be done with keeping this *only* for logout
      */
    static postCurrentWindow(target, params) {
        const form = document.createElement("form");

        form.setAttribute("method", "post");
        form.setAttribute("action", this.getInitParam("self_url_prefix") + "/" + target);

        for (const [k,v] of Object.entries(params)) {
            const field = document.createElement("input");

            field.setAttribute("name", k);
            field.setAttribute("value", String(v));
            field.setAttribute("type", "hidden");

            form.appendChild(field);
        }

        document.body.appendChild(form);

        form.submit();

        form.parentNode.removeChild(form);
    }

    /**
      * @param {string} target
      * @param {Record<string,string|number|boolean>} params
      */
    static postOpenWindow(target, params) {
        const w = window.open("");

        if (w) {
            w.opener = null;

            const form = document.createElement("form");

            form.setAttribute("method", "post");
            form.setAttribute("action", App.getInitParam("self_url_prefix") + "/" + target);

            for (const [k,v] of Object.entries(params)) {
                const field = document.createElement("input");

                field.setAttribute("name", k);
                field.setAttribute("value", String(v));
                field.setAttribute("type", "hidden");

                form.appendChild(field);
            }

            w.document.body.appendChild(form);
            form.submit();
        }
    }

    /**
      * @param {string} name
      */
    static urlParam(name) {
        try {
            const results = new RegExp('[?&]' + name + '=([^&#]*)').exec(window.location.href);
            return decodeURIComponent(results[1].replace(/\+/g, " ")) || 0;
        } catch (e) {
            return 0;
        }
    }

    static setLoadingProgress(p) {
        this._loading_progress += p;

        if (dijit.byId("loading_bar"))
            dijit.byId("loading_bar").update({progress: this._loading_progress});

        if (this._loading_progress >= 90) {
            this.byId("overlay").hide();
        }
    }

    static isCombinedMode() {
        return !!this.getInitParam("combined_display_mode");
    }

    static setCombinedMode(combined) {
        const value = combined ? "true" : "false";

        xhr.post("backend.php", {op: "RPC", method: "setpref", key: "COMBINED_DISPLAY_MODE", value: value}, () => {
            this.setInitParam("combined_display_mode",
                !this.getInitParam("combined_display_mode"));

            Article.close();
            Headlines.renderAgain();
        })
    }

    static isExpandedMode() {
        return !!this.getInitParam("cdm_expanded");
    }
    static setExpandedMode(expand) {
        if (this.isCombinedMode()) {
            const value = expand ? "true" : "false";

            xhr.post("backend.php", {op: "RPC", method: "setpref", key: "CDM_EXPANDED", value: value}, () => {
                this.setInitParam("cdm_expanded", !this.getInitParam("cdm_expanded"));
                Headlines.renderAgain();
            });
        } else {
            alert(__("This function is only available in combined mode."));
        }
    }
    static getActionByHotkeySequence(sequence) {
        const hotkeys_map = this.getInitParam("hotkeys");

        for (const seq in hotkeys_map[1]) {
            if (Object.hasOwn(hotkeys_map[1], seq)) {
                if (seq == sequence) {
                    return hotkeys_map[1][seq];
                }
            }
        }
    }
    static keyeventToAction(event) {

        const hotkeys_map = this.getInitParam("hotkeys");
        const keycode = event.which;
        const keychar = String.fromCharCode(keycode);

        if (keycode == 27) { // escape and drop prefix
            this.hotkey_prefix = 0;
        }

        if (!this.hotkey_prefix && hotkeys_map[0].indexOf(keychar) != -1) {

            // @ts-ignore
            this.hotkey_prefix = keychar;
            this.byId("cmdline").innerHTML = keychar;
            ElementUtils.show("cmdline");

            window.clearTimeout(this.hotkey_prefix_timeout);
            this.hotkey_prefix_timeout = window.setTimeout(() => {
                this.hotkey_prefix = 0;
                ElementUtils.hide("cmdline");
            }, 3 * 1000);

            event.stopPropagation();

            return false;
        }

        ElementUtils.hide("cmdline");

        let hotkey_name = "";

        if (event.type == "keydown") {
            hotkey_name = "(" + keycode + ")";

            // ensure ^*char notation
            if (event.shiftKey) hotkey_name = "*" + hotkey_name;
            if (event.ctrlKey) hotkey_name = "^" + hotkey_name;
            if (event.altKey) hotkey_name = "+" + hotkey_name;
            if (event.metaKey) hotkey_name = "%" + hotkey_name;
        } else {
            hotkey_name = keychar ? keychar : "(" + keycode + ")";
        }

        let hotkey_full = this.hotkey_prefix ? this.hotkey_prefix + " " + hotkey_name : hotkey_name;
        this.hotkey_prefix = 0;

        let action_name = this.getActionByHotkeySequence(hotkey_full);

        // check for mode-specific hotkey
        if (!action_name) {
            hotkey_full = (this.isCombinedMode() ? "{C}" : "{3}") + hotkey_full;

            action_name = this.getActionByHotkeySequence(hotkey_full);
        }

        console.log('keyeventToAction', hotkey_full, '=>', action_name);

        return action_name;
    }

    static cleanupMemory(root) {
        const dijits = dojo.query("[widgetid]", dijit.byId(root).domNode).map(dijit.byNode);

        dijits.forEach(function (d) {
            dojo.destroy(d.domNode);
        });

        this.findAll("#" + root + " *").forEach(function (i) {
            i.parentNode ? i.parentNode.removeChild(i) : true;
        });
    }

    /** htmlspecialchars()-alike.
      *
      * Use for HTML *text nodes* and *plain attribute values* only
      * (title="…", href="…", data-*="…", etc.).
      *
      * WARNING: NOT safe inside inline event handler attributes
      * (onclick="…"), javascript: URLs or <script> blocks: those embed a
      * second (JavaScript) language layer which the HTML parser decodes
      * entities into BEFORE the code is compiled, so entity escaping cannot
      * prevent JS string breakout there. Put values in data-* attributes and
      * bind handlers with addEventListener instead (see the delegated capture
      * listeners in Article.js, Headlines.js, PrefHelpers.js).
      *
      * @param {string | number | boolean} p
      *
      * @return {string}
      */
    static escapeHtml(p) {
        if (p === null || p === undefined) {
            return '';
        }

        if (typeof p !== "string") {
            return String(p);
        } else {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                '/': '&#x2F;',
                "'": '&#039;',
                '`': '&#x60;'
            };

            return p.replace(/[&<>"'`/]/g, function(m) { return map[m]; });
        }
    }

    // http://stackoverflow.com/questions/6251937/how-to-get-selecteduser-highlighted-text-in-contenteditable-element-and-replac
    static getSelectedText() {
        let text = "";

        if (typeof window.getSelection != "undefined") {
            const sel = window.getSelection();
            if (sel.rangeCount) {
                const container = document.createElement("div");
                for (let i = 0, len = sel.rangeCount; i < len; ++i) {
                    container.appendChild(sel.getRangeAt(i).cloneContents());
                }
                text = container.innerHTML;
            }
        }

        return text.stripTags();
    }

    /**
      * @param {HTMLInputElement} checkbox
      * @param {string | ChildNode} elemId
      */
    static displayIfChecked(checkbox, elemId) {
        if (checkbox.checked) {
            ElementUtils.show(elemId);
        } else {
            ElementUtils.hide(elemId);
        }
    }

    static hotkeyHelp() {
        xhr.post("backend.php", {op: "RPC", method: "hotkeyHelp"}, (reply) => {
            /** @type {HotkeyHelpDialog} */
            const dialog = new fox.SingleUseDialog({
                title: __("Keyboard shortcuts"),
                content: reply,
            });

            dialog.show();
        });
    }

    /**
      * @param {RpcResponse} reply
      */
    static handleRpcJson(reply) {

        const netalert = this.find(".net-alert");

        if (reply) {
            const error = reply['error'];
            const message = reply['message'];
            const counters = reply['counters'];
            const runtime_info = reply['runtime-info'];

            if (error && error.code && error.code != AppError.E_SUCCESS) {
                console.warn("handleRpcJson: fatal error", error);
                this.Error.fatal(error.code, error.params);
                return false;
            }

            if (!App.isPrefs()) {
                if (message == "UPDATE_COUNTERS") {
                    console.log("need to refresh counters for", reply.feeds);
                    Feeds.requestCounters(reply.feeds);
                }

                if (counters)
                    Feeds.parseCounters(counters);
            }

            if (runtime_info)
                this.parseRuntimeInfo(runtime_info);

            if (netalert) netalert.hide();

            return true;
        } else {
            if (netalert) netalert.show();

            Notify.error("Communication problem with server.");

            return false;
        }
    }

    /**
     * @param {RuntimeInfo} data -- this gets added to _initParams and is accessible by getInitParam()
     * */
    static parseRuntimeInfo(data) {
        const keys = /** @type {(keyof RuntimeInfo)[]} */ (Object.keys(data));

        keys.forEach((k) => {
            const v = data[k];

            console.log("RI:", k, "=>", v);

            if (k == "recent_log_events") {
                const alert = this.find(".log-alert");

                if (alert) {
                    Number(v) > 0 ? alert.show() : alert.hide();
                }
            }

            if (typeof Feeds != "undefined") {
                if (k == "max_feed_id" || k == "num_feeds") {
                    if (this.getInitParam(k) && this.getInitParam(k) != v) {
                        console.log("feed count changed, need to reload feedlist:", this.getInitParam(k), v);
                        Feeds.reload();
                    }
                }
            }

            this.setInitParam(k, v);
        });

        PluginHost.run(PluginHost.HOOK_RUNTIME_INFO_LOADED, data);
    }

    /**
      * @param {SanityCheckResponse} reply
      */
    static backendSanityCallback(reply) {
        console.log("sanity check ok");

        const params = reply['init-params'];

        if (params) {
            console.log('reading init-params...');

            const keys = /** @type {(keyof RuntimeInfo | keyof InitParams)[]} */ (Object.keys(params));

            keys.forEach((k) => {
                switch (k) {
                    case "label_base_index":
                        this.LABEL_BASE_INDEX = params[k];
                        break;
                    case "cdm_auto_catchup":
                        {
                            const headlines = this.byId("headlines-frame");

                            // we could be in preferences
                            if (headlines)
                                headlines.setAttribute("data-auto-catchup", params[k] ? "true" : "false");
                        }
                        break;
                    case "hotkeys":
                        // filter mnemonic definitions (used for help panel) from hotkeys map
                        // i.e. *(191)|Ctrl-/ -> *(191)
                        {
                            const tmp = [];

                            Object.keys(params[k][1]).forEach((sequence) => {
                                const filtered = sequence.replace(/\|.*$/, "");
                                tmp[filtered] = params[k][1][sequence];
                            });

                            params[k][1] = tmp;
                        }
                        break;
                }

                console.log("IP:", k, "=>", params[k]);
                this.setInitParam(k, params[k]);
            });

            // PluginHost might not be available on non-index pages
            if (typeof PluginHost !== 'undefined')
                PluginHost.run(PluginHost.HOOK_PARAMS_LOADED, this._initParams);
        }

        const translations = reply['translations'];

        if (translations) {
            console.log('reading translations...');
            this.l10n.setTranslations(translations);
        }

        this.initSecondStage();
    }

    static isPrefs() {
        return this.is_prefs;
    }

    /**
      * @param {string} ctype content type
      */
    static audioCanPlay(ctype) {
        const a = document.createElement('audio');
        return a.canPlayType(ctype);
    }

    static async init(parser, is_prefs, require) {

        require(["dojo/aspect"], function(aspect) {
            aspect.before(dojo, "xhrPost", function(args){
                    args = args || {};
                    args.content = args.content || {};
                    args.content.csrf_token = App.getInitParam("csrf_token");
                    return [args];
            });
        });

        this.is_prefs = is_prefs;

        const appVersion = App.byId("app_version");

        if (appVersion != null) {
            appVersion.innerText = App.version;
            appVersion.title = (new Date(parseInt(App.cacheVersion.replace('v', '')))).toLocaleString();
        }

        this.setInitParam("default_light_theme", __default_light_theme);
        this.setInitParam("default_dark_theme", __default_dark_theme);

        await this.setupNightModeDetection();

        parser.parse();

        console.log('cache version, current:', this.cacheVersion, 'worker:', await this.getActiveCacheVersion());
        console.log('is_prefs', this.is_prefs);

        if (!this.checkBrowserFeatures())
            return;

        this.setLoadingProgress(30);
        this.initHotkeyActions();

        const params = {
            op: "RPC",
            method: "sanityCheck",
            clientTzOffset: new Date().getTimezoneOffset() * 60,
            hasSandbox: "sandbox" in document.createElement("iframe"),
            clientLocation: window.location.href
        };

        xhr.json("backend.php", params, (reply) => {
            try {
                this.backendSanityCallback(reply);
            } catch (e) {
                this.Error.report(e);
            }
        });
    }

    static checkBrowserFeatures() {
        let errorMsg = "";

        ['MutationObserver', 'requestIdleCallback'].forEach((t) => {
            if (!(t in window)) {
                errorMsg = `Browser check failed: <code>window.${t}</code> not found.`;
                throw new Error(errorMsg);
            }
        });

        if (typeof Promise.allSettled == "undefined") {
            errorMsg = `Browser check failed: <code>Promise.allSettled</code> is not defined.`;
            throw new Error(errorMsg);
        }

        return errorMsg == "";
    }

    static updateRuntimeInfo() {
        xhr.json("backend.php", {op: "RPC", method: "getruntimeinfo"}, () => {
            // handled by xhr.json()
        });
    }

    static initSecondStage() {

        document.onkeydown = (event) => this.hotkeyHandler(event);
        document.onkeypress = (event) => this.hotkeyHandler(event);

        if (this.isPrefs()) {

            this.setLoadingProgress(70);
            Notify.close();

            const tab_id = this.urlParam('tab');

            if (tab_id) {
                const tab = dijit.byId(tab_id + "Tab");

                if (tab) {
                    dijit.byId("pref-tabs").selectChild(tab);
                }
            } else {
                const tab_id = localStorage.getItem("ttrss:prefs-tab");

                if (tab_id) {
                    const tab = dijit.byId(tab_id);
                    if (tab) {
                        dijit.byId("pref-tabs").selectChild(tab);
                    }
                }
            }

            dojo.connect(dijit.byId("pref-tabs"), "selectChild", (elem) => {
                localStorage.setItem("ttrss:prefs-tab", elem.id);
                this.updateRuntimeInfo();
            });

        } else {

            Feeds.reload();
            Article.close();

            if (parseInt(Cookie.get("ttrss_fh_width")) > 0) {
                dijit.byId("feeds-holder").domNode.setStyle(
                    {width: Cookie.get("ttrss_fh_width") + "px"});
            }

            dijit.byId("main").resize();

            dojo.connect(dijit.byId('feeds-holder'), 'resize',
                (args) => {
                    if (args && args.w >= 0) {
                        Cookie.set("ttrss_fh_width", args.w, this.getInitParam("cookie_lifetime"));
                    }
                });

            dojo.connect(dijit.byId('content-insert'), 'resize',
                (args) => {
                    if (args && args.w >= 0 && args.h >= 0) {
                        const cookie_suffix = this._widescreen_mode ? "wide" : "normal";

                        Cookie.set("ttrss_ci_width:" + cookie_suffix, args.w, this.getInitParam("cookie_lifetime"));
                        Cookie.set("ttrss_ci_height:" + cookie_suffix, args.h, this.getInitParam("cookie_lifetime"));
                    }
                });

            dijit.byId('toolbar-main').setValues({
                view_mode: this.getInitParam("default_view_mode"),
                order_by: this.getInitParam("default_view_order_by")
            });

            this.setLoadingProgress(50);

            this._widescreen_mode = this.getInitParam("widescreen");
            this.setWideScreenMode(this.isWideScreenMode(), true);

            Headlines.initScrollHandler();

            PluginHost.run(PluginHost.HOOK_INIT_COMPLETE, null);
        }

        App.byId("updates-available").onclick = function() {
            window.location.reload();
        };

        if (!this.getInitParam("bw_limit"))
            window.setInterval(() => {
                this.updateRuntimeInfo();
            }, 60 * 1000)

        console.log("second stage ok");

    }

    static updateTitle() {
        let tmp = "Tiny Tiny RSS";

        if (this.global_unread > 0) {
            tmp = "(" + this.global_unread + ") " + tmp;
        }

        document.title = tmp;
    }

    static hotkeyHandler(event) {
        if (event.target.nodeName == "INPUT" || event.target.nodeName == "TEXTAREA") return;

        // Arrow buttons and escape are not reported via keypress, handle them via keydown.
        // escape = 27, left = 37, up = 38, right = 39, down = 40, pgup = 33, pgdn = 34, insert = 45, delete = 46
        if (event.type == "keydown" && event.which != 27 && (event.which < 33 || event.which > 46)) return;

        const action_name = this.keyeventToAction(event);

        if (action_name) {
            const action_func = this.hotkey_actions[action_name];

            if (action_func != null) {
                action_func(event);
                event.stopPropagation();
                return false;
            }
        }
    }

    static isWideScreenMode() {
        return !!this._widescreen_mode;
    }

    /**
      * @param {boolean} wide
      */
    static setWideScreenMode(wide, quiet = false) {

        if (this.isCombinedMode() && !quiet) {
            alert(__("Widescreen is not available in combined mode."));
            return;
        }

        this._widescreen_mode = wide;

        const article_id = Article.getActive();
        const headlines_frame = this.byId("headlines-frame");
        const content_insert = dijit.byId("content-insert");

        // TODO: setStyle stuff should probably be handled by CSS

        if (wide) {
            dijit.byId("headlines-wrap-inner").attr("design", 'sidebar');
            content_insert.attr("region", "trailing");

            content_insert.domNode.setStyle({width: '50%',
                height: 'auto',
                borderTopWidth: '0px' });

            if (parseInt(Cookie.get("ttrss_ci_width:wide")) > 0) {
                content_insert.domNode.setStyle(
                    {width: Cookie.get("ttrss_ci_width:wide") + "px" });
            }

            headlines_frame.setStyle({ borderBottomWidth: '0px' });

        } else {

            content_insert.attr("region", "bottom");

            content_insert.domNode.setStyle({width: 'auto',
                height: '50%',
                borderTopWidth: '0px'});

            if (parseInt(Cookie.get("ttrss_ci_height:normal")) > 0) {
                content_insert.domNode.setStyle(
                    {height: Cookie.get("ttrss_ci_height:normal") + "px" });
            }

            headlines_frame.setStyle({ borderBottomWidth: '1px' });
        }

        headlines_frame.setAttribute("data-is-wide-screen", wide ? "true" : "false");

        Article.close();

        if (article_id) Article.view(article_id);

        xhr.post("backend.php", {op: "RPC", method: "setWidescreen", wide: wide ? 1 : 0});
    }

    static initHotkeyActions() {
        if (this.isPrefs()) {

            this.hotkey_actions["feed_subscribe"] = () => {
                CommonDialogs.subscribeToFeed();
            };

            this.hotkey_actions["create_label"] = () => {
                CommonDialogs.addLabel();
            };

            this.hotkey_actions["create_filter"] = () => {
                Filters.edit();
            };

            this.hotkey_actions["help_dialog"] = () => {
                this.hotkeyHelp();
            };

        } else {

            this.hotkey_actions["next_feed"] = () => {
                const [feed, is_cat] = Feeds.getNextFeed(
                    Feeds.getActive(), Feeds.activeIsCat());

                if (feed !== false)
                    Feeds.open({feed: feed, is_cat: is_cat, delayed: true})
            };
            this.hotkey_actions["next_unread_feed"] = () => {
                const [feed, is_cat] = Feeds.getNextFeed(
                    Feeds.getActive(), Feeds.activeIsCat(), true);

                if (feed !== false)
                    Feeds.open({feed: feed, is_cat: is_cat, delayed: true})
            };
            this.hotkey_actions["prev_feed"] = () => {
                const [feed, is_cat] = Feeds.getPreviousFeed(
                    Feeds.getActive(), Feeds.activeIsCat());

                if (feed !== false)
                    Feeds.open({feed: feed, is_cat: is_cat, delayed: true})
            };
            this.hotkey_actions["prev_unread_feed"] = () => {
                const [feed, is_cat] = Feeds.getPreviousFeed(
                    Feeds.getActive(), Feeds.activeIsCat(), true);

                if (feed !== false)
                    Feeds.open({feed: feed, is_cat: is_cat, delayed: true})
            };
            this.hotkey_actions["next_article_or_scroll"] = () => {
                if (App.isCombinedMode())
                    Headlines.scroll(Headlines.line_scroll_offset);
                else
                    Headlines.move('next');
            };
            this.hotkey_actions["prev_article_or_scroll"] = () => {
                if (this.isCombinedMode())
                    Headlines.scroll(-Headlines.line_scroll_offset);
                else
                    Headlines.move('prev');
            };
            this.hotkey_actions["next_article_noscroll"] = () => {
                Headlines.move('next');
            };
            this.hotkey_actions["prev_article_noscroll"] = () => {
                Headlines.move('prev');
            };
            this.hotkey_actions["next_article_noexpand"] = () => {
                Headlines.move('next', {no_expand: true});
            };
            this.hotkey_actions["prev_article_noexpand"] = () => {
                Headlines.move('prev', {no_expand: true});
            };
            this.hotkey_actions["search_dialog"] = () => {
                Feeds.search();
            };
            this.hotkey_actions["cancel_search"] = () => {
                Feeds.cancelSearch();
            };
            this.hotkey_actions["toggle_mark"] = () => {
                Headlines.selectionToggleMarked();
            };
            this.hotkey_actions["toggle_publ"] = () => {
                Headlines.selectionTogglePublished();
            };
            this.hotkey_actions["toggle_unread"] = () => {
                Headlines.selectionToggleUnread({no_error: true});
            };
            this.hotkey_actions["edit_tags"] = () => {
                const id = Article.getActive();
                if (id) {
                    Article.editTags(id);
                }
            };
            this.hotkey_actions["open_in_new_window"] = () => {
                if (Article.getActive()) {
                    Article.openInNewWindow(Article.getActive());
                }
            };
            this.hotkey_actions["catchup_below"] = () => {
                Headlines.catchupRelativeTo(true);
            };
            this.hotkey_actions["catchup_above"] = () => {
                Headlines.catchupRelativeTo(false);
            };
            this.hotkey_actions["article_scroll_down"] = () => {
                if (this.isCombinedMode())
                    Headlines.scroll(Headlines.line_scroll_offset);
                else
                    Article.scroll(Headlines.line_scroll_offset);
            };
            this.hotkey_actions["article_scroll_up"] = () => {
                if (this.isCombinedMode())
                    Headlines.scroll(-Headlines.line_scroll_offset);
                else
                    Article.scroll(-Headlines.line_scroll_offset);
            };
            this.hotkey_actions["next_headlines_page"] = () => {
                Headlines.scrollByPages(1);
            };
            this.hotkey_actions["prev_headlines_page"] = () => {
                Headlines.scrollByPages(-1);
            };
            this.hotkey_actions["article_page_down"] = () => {
                if (this.isCombinedMode())
                    Headlines.scrollByPages(1);
                else
                    Article.scrollByPages(1);
            };
            this.hotkey_actions["article_page_up"] = () => {
                if (this.isCombinedMode())
                    Headlines.scrollByPages(-1);
                else
                    Article.scrollByPages(-1);
            };
            this.hotkey_actions["close_article"] = () => {
                if (this.isCombinedMode()) {
                    Article.cdmUnsetActive();
                } else {
                    Article.close();
                }
            };
            this.hotkey_actions["email_article"] = () => {
                if (typeof Plugins.Mail != "undefined") {
                    Plugins.Mail.onHotkey(Headlines.getSelected());
                } else {
                    alert(__("Please enable mail or mailto plugin first."));
                }
            };
            this.hotkey_actions["select_all"] = () => {
                Headlines.select('all');
            };
            this.hotkey_actions["select_unread"] = () => {
                Headlines.select('unread');
            };
            this.hotkey_actions["select_marked"] = () => {
                Headlines.select('marked');
            };
            this.hotkey_actions["select_published"] = () => {
                Headlines.select('published');
            };
            this.hotkey_actions["select_invert"] = () => {
                Headlines.select('invert');
            };
            this.hotkey_actions["select_none"] = () => {
                Headlines.select('none');
            };
            this.hotkey_actions["feed_refresh"] = () => {
                if (typeof Feeds.getActive() != "undefined") {
                    Feeds.open({feed: Feeds.getActive(), is_cat: Feeds.activeIsCat()});
                }
            };
            this.hotkey_actions["feed_unhide_read"] = () => {
                Feeds.toggleUnread();
            };
            this.hotkey_actions["feed_subscribe"] = () => {
                CommonDialogs.subscribeToFeed();
            };
            this.hotkey_actions["feed_debug_update"] = () => {
                if (!Feeds.activeIsCat() && Feeds.getActive() > 0) {

                    this.postOpenWindow("backend.php", {op: "Feeds", method: "updatedebugger",
                        feed_id: Feeds.getActive(), csrf_token: App.getInitParam("csrf_token")});

                } else {
                    alert("You can't debug this kind of feed.");
                }
            };

            this.hotkey_actions["feed_debug_viewfeed"] = () => {

                let query = {
                    ...{op: "Feeds", method: "view", feed: Feeds.getActive(), timestamps: 1,
                        debug: 1, cat: Feeds.activeIsCat(), csrf_token: App.getInitParam("csrf_token")},
                    ...dojo.formToObject("toolbar-main")
                };

                if (Feeds._search_query) {
                    query = Object.assign(query, Feeds._search_query);
                }

                console.log('debug_viewfeed', query);

                this.postOpenWindow("backend.php", query);
            };

            this.hotkey_actions["feed_edit"] = () => {
                if (Feeds.activeIsCat())
                    alert(__("You can't edit this kind of feed."));
                else
                    CommonDialogs.editFeed(Feeds.getActive());
            };
            this.hotkey_actions["feed_catchup"] = () => {
                if (typeof Feeds.getActive() != "undefined") {
                    Feeds.catchupCurrent();
                }
            };
            this.hotkey_actions["feed_reverse"] = () => {
                Headlines.reverse();
            };
            this.hotkey_actions["feed_toggle_grid"] = () => {
                xhr.json("backend.php", {op: "RPC", method: "togglepref", key: "CDM_ENABLE_GRID"}, (reply) => {
                    this.setInitParam("cdm_enable_grid", reply.value);
                    Headlines.renderAgain();
                })
            };
            this.hotkey_actions["catchup_all"] = () => {
                Feeds.catchupAll();
            };
            this.hotkey_actions["cat_toggle_collapse"] = () => {
                if (Feeds.activeIsCat()) {
                          /** @type {FeedTree} */ (dijit.byId("feedTree")).collapseCat(Feeds.getActive());
                }
            };
            this.hotkey_actions["goto_read"] = () => {
                Feeds.open({feed: Feeds.FEED_RECENTLY_READ});
            };
            this.hotkey_actions["goto_all"] = () => {
                Feeds.open({feed: Feeds.FEED_ALL});
            };
            this.hotkey_actions["goto_fresh"] = () => {
                Feeds.open({feed: Feeds.FEED_FRESH});
            };
            this.hotkey_actions["goto_marked"] = () => {
                Feeds.open({feed: Feeds.FEED_STARRED});
            };
            this.hotkey_actions["goto_published"] = () => {
                Feeds.open({feed: Feeds.FEED_PUBLISHED});
            };
            this.hotkey_actions["goto_prefs"] = () => {
                this.openPreferences();
            };
            this.hotkey_actions["select_article_cursor"] = () => {
                const id = Article.getUnderPointer();
                if (id) {
                    const row = this.byId(`RROW-${id}`);

                    if (row)
                        row.toggleClassName("Selected");
                }
            };
            this.hotkey_actions["create_label"] = () => {
                CommonDialogs.addLabel();
            };
            this.hotkey_actions["create_filter"] = () => {
                Filters.edit();
            };
            this.hotkey_actions["collapse_sidebar"] = () => {
                Feeds.toggle();
            };
            this.hotkey_actions["toggle_full_text"] = () => {
                if (typeof Plugins.Af_Readability != "undefined") {
                    if (Article.getActive())
                        Plugins.Af_Readability.embed(Article.getActive());
                } else {
                    alert(__("Please enable af_readability first."));
                }
            };
            this.hotkey_actions["toggle_widescreen"] = () => {
                this.setWideScreenMode(!this.isWideScreenMode());
            };
            this.hotkey_actions["help_dialog"] = () => {
                this.hotkeyHelp();
            };
            this.hotkey_actions["toggle_combined_mode"] = () => {
                this.setCombinedMode(!this.isCombinedMode());
            };
            this.hotkey_actions["toggle_cdm_expanded"] = () => {
                this.setExpandedMode(!this.isExpandedMode());
            };
            this.hotkey_actions["article_span_grid"] = () => {
                Article.cdmToggleGridSpan(Article.getActive());
            };
        }
    }

    /**
      * @param {string} [tab]
      */
    static openPreferences(tab) {
        document.location.href = "prefs.php" + (tab ? "?tab=" + tab : "");
    }

    /**
      * @param {string} opid
      */
    static onActionSelected(opid) {
        switch (opid) {
            case "qmcPrefs":
                this.openPreferences();
                break;
            case "qmcLogout":
                this.postCurrentWindow("backend.php", {op: "pref_prefs", method: "logout", csrf_token: App.getInitParam("csrf_token")});
                break;
            case "qmcSearch":
                Feeds.search();
                break;
            case "qmcFilterFeeds":
                Feeds.filter();
                break;
            case "qmcAddFeed":
                CommonDialogs.subscribeToFeed();
                break;
            case "qmcEditFeed":
                if (Feeds.activeIsCat())
                    alert(__("You can't edit this kind of feed."));
                else
                    CommonDialogs.editFeed(Feeds.getActive());
                break;
            case "qmcRemoveFeed":
                {
                    const actid = Feeds.getActive();

                    if (!actid) {
                        alert(__("Please select some feed first."));
                        return;
                    }

                    if (Feeds.activeIsCat()) {
                        alert(__("You can't unsubscribe from the category."));
                        return;
                    }

                    const fn = Feeds.getName(actid);

                    if (confirm(__("Unsubscribe from %s?").replace("%s", fn))) {
                        CommonDialogs.unsubscribeFeed(actid);
                    }
                }
                break;
            case "qmcCatchupAll":
                Feeds.catchupAll();
                break;
            case "qmcShowOnlyUnread":
                Feeds.toggleUnread();
                break;
            case "qmcToggleWidescreen":
                this.setWideScreenMode(!this.isWideScreenMode());
                break;
            case "qmcToggleCombined":
                this.setCombinedMode(!this.isCombinedMode());
                break;
            case "qmcToggleExpanded":
                this.setExpandedMode(!this.isExpandedMode());
                break;
            case "qmcHKhelp":
                this.hotkeyHelp()
                break;
            default:
                console.log("quickMenuGo: unknown action: " + opid);
        }
    }
}
