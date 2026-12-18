// @ts-check

'use strict';

/* eslint-disable no-unused-vars */

/**
 * @typedef {Object} XhrCompleteCallback
 * @param {string} data - The response text body.
 * @param {XMLHttpRequest} xhr - The underlying XMLHttpRequest object.
 * @returns {void}
 * */

/**
 * @typedef {Object} XhrFailedCallback
 * @param {Error|Object} error - The error object or rejection value.
 * @returns {void}
 */

/**
 * Localization helper — delegates to App.l10n when available.
 * @param {string} msg - The message string to translate.
 * @returns {string} The localized string.
 */
/* eslint-disable-next-line no-unused-vars */
function __(msg) {
    if (typeof App != "undefined") {
        return App.l10n.__(msg);
    } else {
        return msg;
    }
}

/**
 * Pluralization helper.
 * @param {string} msg1 - Singular form.
 * @param {string} msg2 - Plural form.
 * @param {number} n - Count determining which form to use.
 * @returns {string} The localized plural form.
 */
/* eslint-disable-next-line no-unused-vars */
function ngettext(msg1, msg2, n) {
    return __((parseInt(String(n)) > 1) ? msg2 : msg1);
}

/**
 * DOM helper — deprecated, use App.byId() or document.getElementById() instead.
 * @param {string} id - Element ID.
 * @returns {HTMLElement|null}
 */
/* eslint-disable-next-line no-unused-vars */
function $(id) {
    console.warn("FIXME: please use App.byId() or document.getElementById() instead of $():", id);
    return document.getElementById(id);
}

/**
 * Query selector helper — deprecated, use App.findAll() or document.querySelectorAll() instead.
 * @param {string} query - CSS selector string.
 * @returns {NodeListOf<Element>}
 */
/* eslint-disable-next-line no-unused-vars */
function $$(query) {
    console.warn("FIXME: please use App.findAll() or document.querySelectorAll() instead of $$():", query);
    return document.querySelectorAll(query);
}

// polyfill for safari https://raw.githubusercontent.com/pladaria/requestidlecallback-polyfill/master/index.js
// @ts-ignore
window.requestIdleCallback =
    window.requestIdleCallback ||
        /** @param {(deadline: {didTimeout: boolean, timeRemaining: () => number}) => void} callback */
        function (callback) {
            const start = Date.now();
            return setTimeout(() => {
                callback({
                    didTimeout: false,
                    timeRemaining: () => Math.max(0, 50 - (Date.now() - start))
                    },
                );
            }, 1);
        };

window.cancelIdleCallback =
    window.cancelIdleCallback ||
        /** @param {number} id */
        function (id) {
            clearTimeout(id);
        };

Element.prototype.hasClassName = function(className) {
    return this.classList.contains(className);
};

Element.prototype.addClassName = function(className) {
    return this.classList.add(className);
};

Element.prototype.removeClassName = function(className) {
    return this.classList.remove(className);
};

Element.prototype.toggleClassName = function(className) {
    if (this.hasClassName(className))
        return this.removeClassName(className);
    else
        return this.addClassName(className);
};


/**
 * Sets multiple CSS style properties at once.
 * @param {Record<string, string>} args - Key-value pairs of style properties.
 */
Element.prototype.setStyle = function(args) {
    Object.keys(args).forEach((k) => {
        this.style[k] = args[k];
    });
};

/** Shows the element by resetting display. */
Element.prototype.show = function() {
    this.style.display = "";
};

/** Hides the element by setting display to none. */
Element.prototype.hide = function() {
    this.style.display = "none";
};

/** Toggles visibility between show and hide. */
Element.prototype.toggle = function() {
    if (this.visible())
        this.hide();
    else
        this.show();
};

// https://gist.github.com/alirezas/c4f9f43e9fe1abba9a4824dd6fc60a55
/** Fades out the element over ~1 second. */
Element.prototype.fadeOut = function() {
    this.style.opacity = 1;
    const self = this;

    (function fade() {
        if ((self.style.opacity -= 0.1) < 0) {
            self.style.display = "none";
        } else {
            requestAnimationFrame(fade);
        }
    }());
};

/** Fades in the element over ~1 second.
 * @param {string} [display] - The display value to restore after fade-in (default: "block").
 */
Element.prototype.fadeIn = function(display = undefined){
    this.style.opacity = 0;
    this.style.display = display == undefined ? "block" : display;
    const self = this;

    (function fade() {
        let val = parseFloat(self.style.opacity);
        if (!((val += 0.1) > 1)) {
            self.style.opacity = val;
            requestAnimationFrame(fade);
        }
    }());
};

/** Checks whether the element is visually visible (display != none).
 * @returns {boolean}
 */
Element.prototype.visible = function() {
    return window.getComputedStyle(this).display != "none"; //&& this.offsetHeight != 0 && this.offsetWidth != 0;
}

/* eslint-disable-next-line no-unused-vars */
class ElementUtils {
    /**
     * Checks if an element is visible.
     * @param {string|Element|ChildNode|ParentNode} elem - Element ID string or Element reference.
     * @returns {boolean}
     */
    static visible(elem) {
        if (typeof elem == "string")
            elem = document.getElementById(elem);
        return elem.visible();
    }

    /**
     * Shows an element.
     * @param {string|Element|ChildNode|ParentNode} elem - Element ID string or Element reference.
     */
    static show(elem) {
        if (typeof elem == "string")
            elem = document.getElementById(elem);

        elem.show();
    }

    /**
     * Hides an element.
     * @param {string|Element|ChildNode|ParentNode} elem - Element ID string or Element reference.
     */
    static hide(elem) {
        if (typeof elem == "string")
            elem = document.getElementById(elem);

        elem.hide();
    }

    /**
     * Toggles element visibility.
     * @param {string|Element|ChildNode|ParentNode} elem - Element ID string or Element reference.
     */
    static toggle(elem) {
        if (typeof elem == "string")
            elem = document.getElementById(elem);

        elem.toggle();
    }

    /**
     * Checks if an element has a given CSS class.
     * @param {string|Element|ChildNode} elem - Element ID string or Element reference.
     * @param {string} className - The CSS class name to check.
     * @returns {boolean}
     */
    static hasClassName(elem, className) {
        if (typeof elem == "string")
            elem = document.getElementById(elem);

        return elem.hasClassName(className);
    }
}

// @ts-ignore
Element.visible = ElementUtils.visible

// @ts-ignore
Element.show = ElementUtils.show

// @ts-ignore
Element.hide = ElementUtils.hide

// @ts-ignore
Element.toggle = ElementUtils.toggle

// @ts-ignore
Element.hasClassName = ElementUtils.hasClassName

/**
 * Removes the first occurrence of a value from the array in-place.
 * @template T
 * @param {T} s - The value to remove.
 */
Array.prototype.remove = function(s) {
    for (let i=0; i < this.length; i++) {
        if (s == this[i]) this.splice(i, 1);
    }
};

/**
 * Returns a new array with duplicate values removed.
 * @template T
 * @returns {T[]}
 */
Array.prototype.uniq = function() {
    return this.filter((v, i, a) => a.indexOf(v) === i);
};

/**
 * Strips all HTML/XML tags from the string.
 * @returns {string}
 */
String.prototype.stripTags = function() {
    return this.replace(/<\w+(\s+("[^"]*"|'[^']*'|[^>])+)?(\/)?>|<\/\w+>/gi, '');
}

/* eslint-disable-next-line no-unused-vars */
class xhr {
    /** Timestamp of the most recent request, used for logging duration. */
    static _ts = 0;

    /**
     * Sends a POST request with form-encoded data.
     * @param {string} url - The target URL.
     * @param {Record<string, string|number|boolean|(string|number)[]>} [params={}] - Key-value pairs sent as POST body.
     * @param {XhrCompleteCallback} [complete] - Success callback `(data, xhr) => void`.
     * @param {XhrFailedCallback} [failed] - Error callback `(error) => void`.
     * @returns {Promise<string>}
     */
    static post(url, params = {}, complete = undefined, failed = undefined) {
        this._ts = new Date().getTime();

        console.log('xhr.post', '>>', params);

        return new Promise((resolve, reject) => {
            params = {...params, ...{csrf_token: App.getInitParam("csrf_token")}};

            dojo.xhrPost({url: url,
                postData: dojo.objectToQuery(params),
                handleAs: "text",
                error: function(error) {
                    if (failed != undefined)
                        failed(error);

                    reject(error);
                },
                load: function(data, ioargs) {
                    console.log('xhr.post', '<<<', ioargs.xhr, (new Date().getTime() - xhr._ts) + " ms");

                    if (complete != undefined)
                        complete(data, ioargs.xhr);

                    resolve(data)
                }}
            );
        });
    }

    /**
     * Sends a POST request and parses the JSON response.
     * @param {string} url - The target URL.
     * @param {Record<string, string|number|boolean|(string|number)[]>} [params={}] - Key-value pairs sent as POST body.
     * @param {(obj: Object) => void} [complete] - Success callback receiving parsed JSON.
     * @param {XhrFailedCallback} [failed] - Error callback.
     * @returns {Promise<Object>}
     */
    static json(url, params = {}, complete = undefined, failed = undefined) {
        return new Promise((resolve, reject) =>
            this.post(url, params, null, failed).then((data) => {
                let obj = null;

                try {
                    obj = JSON.parse(data);
                } catch (e) {
                    console.error("xhr.json", e, xhr);

                    if (failed != undefined)
                        failed(e);

                    reject(e);
                    return;
                }

                console.log('xhr.json', '<<<', obj, (new Date().getTime() - xhr._ts) + " ms");

                if (obj && typeof App != "undefined")
                    if (!App.handleRpcJson(obj)) {

                        if (failed != undefined)
                            failed(obj);

                        reject(obj);
                        return;
                    }

                if (complete != undefined) complete(obj);

                resolve(obj);
            }
        ));
    }
}

/**
 * Standalone POST helper — delegates to dojo.xhrPost directly.
 * @param {string} url - The target URL.
 * @param {Record<string, string>} [params={}] - Key-value pairs sent as POST body.
 * @param {(xhr: XMLHttpRequest) => void} [complete] - Success callback receiving the XHR object.
 * @returns {Promise<XMLHttpRequest>}
 */
function xhrPost(url, params = {}, complete = undefined) {
    console.log("xhrPost:", params);

    return new Promise((resolve, reject) => {
        params = {...params, ...{csrf_token: App.getInitParam("csrf_token")}};

        dojo.xhrPost({url: url,
            postData: dojo.objectToQuery(params),
            handleAs: "text",
            error: function(error) {
                reject(error);
            },
            load: function(data, ioargs) {
                if (complete != undefined)
                    complete(ioargs.xhr);

                resolve(ioargs.xhr)
            }});
    });
}

/**
 * Standalone JSON helper — delegates to `xhr.json()`.
 * @param {string} url - The target URL.
 * @param {Record<string, string>} [params={}] - Key-value pairs sent as POST body.
 * @param {(obj: Object) => void} [complete] - Success callback receiving parsed JSON.
 * @returns {Promise<Object>}
 */
function xhrJson(url, params = {}, complete = undefined) {
    return xhr.json(url, params, complete);
}

/* common helpers not worthy of separate Dojo modules */

/**
 * Utilities for managing selection in list-based widgets (Dijit Tree, etc.).
 */
class Lists {
    /**
     * Toggles the "Selected" CSS class on a list item row based on checkbox state.
     * Handles both Dijit widgets and raw DOM elements.
     * @param {Element|Object} elem - A DOM element or Dijit widget with a `domNode` property.
     */
    static onRowChecked(elem) {
        const checked = elem.domNode ? elem.attr("checked") : elem.checked;
        // account for dojo checkboxes
        elem = elem.domNode || elem;

        const row = elem.closest("li");

        if (row)
            checked ? row.addClassName("Selected") : row.removeClassName("Selected");
    }

    /**
     * Sets the checked state of all checkboxes within a list.
     * @param {string|Element} elem - Container element ID string or Element reference.
     * @param {boolean} selected - Whether to check or uncheck all rows.
     */
    static select(elem, selected) {
        if (typeof elem == "string")
            elem = document.getElementById(elem);

        elem.querySelectorAll("li").forEach((row) => {
            /** @type{HTMLInputElement} */
            const checkNode = row.querySelector(".dijitCheckBox,input[type=checkbox]");
            if (checkNode) {
                const widget = dijit.getEnclosingWidget(checkNode);

                if (widget) {
                    widget.attr("checked", selected);
                } else {
                    checkNode.checked = selected;
                }

                this.onRowChecked(widget);
            }
        });
    }

    /**
     * Returns the IDs of all selected rows within a list container.
     * Reads `data-row-value` first, then falls back to `data-row-id` or the element's
     * own ID with a prefix-stripping regex.
     * @param {string|Element} elem - Container element ID string or Element reference.
     * @returns {Array<number>}
     */
    static getSelected(elem) {
        const rv = [];

        if (typeof elem == "string")
            elem = document.getElementById(elem);

        elem.querySelectorAll("li").forEach((row) => {
            if (row.hasClassName("Selected")) {
                const rowVal = row.getAttribute("data-row-value");

                if (rowVal) {
                    rv.push(rowVal);
                } else {
                    // either older prefix-XXX notation or separate attribute
                    const rowId = parseInt(row.getAttribute("data-row-id") || row.id.replace(/^[A-Z]*?-/, ""));

                    if (!isNaN(rowId))
                        rv.push(rowId);
                }
            }
        });

        return rv;
    }
}

/**
 * Utilities for managing selection in table-based widgets.
 */
class Tables {
    /**
     * Toggles the "Selected" CSS class on a table row based on checkbox state.
     * Handles both Dijit widgets and raw DOM elements.
     * @param {Element|Object} elem - A DOM element or Dijit widget with a `domNode` property.
     */
    static onRowChecked(elem) {
        // account for dojo checkboxes
        const checked = elem.domNode ? elem.attr("checked") : elem.checked;
        elem = elem.domNode || elem;

        const row = elem.closest("tr");

        if (row)
            checked ? row.addClassName("Selected") : row.removeClassName("Selected");

    }

    /**
     * Sets the checked state of all checkboxes within a table.
     * @param {string|Element} elem - Container element ID string or Element reference.
     * @param {boolean} selected - Whether to check or uncheck all rows.
     */
    static select(elem, selected) {
        if (typeof elem == "string")
            elem = document.getElementById(elem);

        elem.querySelectorAll("tr").forEach((row) => {
            /** @type{HTMLInputElement} */
            const checkNode = row.querySelector(".dijitCheckBox,input[type=checkbox]");
            if (checkNode) {
                const widget = dijit.getEnclosingWidget(checkNode);

                if (widget) {
                    widget.attr("checked", selected);
                } else {
                    checkNode.checked = selected;
                }

                this.onRowChecked(widget);
            }
        });
    }

    /**
     * Returns the IDs of all selected rows within a table.
     * Reads `data-row-value` first, then falls back to `data-row-id` or the element's
     * own ID with a prefix-stripping regex.
     * @param {string|Element} elem - Container element ID string or Element reference.
     * @returns {Array<number>}
     */
    static getSelected(elem) {
        const rv = [];

        if (typeof elem == "string")
            elem = document.getElementById(elem);

        elem.querySelectorAll("tr").forEach((row) => {
            if (row.hasClassName("Selected")) {
                const rowVal = row.getAttribute("data-row-value");

                if (rowVal) {
                    rv.push(rowVal);
                } else {
                    // either older prefix-XXX notation or separate attribute
                    const rowId = parseInt(row.getAttribute("data-row-id") || row.id.replace(/^[A-Z]*?-/, ""));

                    if (!isNaN(rowId))
                        rv.push(rowId);
                }
            }
        });

        return rv;
    }
}

/* eslint-disable-next-line no-unused-vars */
/**
 * Simple cookie storage helper.
 */
class Cookie {
    /**
     * Sets a cookie value.
     * @param {string} name - Cookie name.
     * @param {string} value - Cookie value (will be URL-encoded).
     * @param {number} lifetime - Lifetime in seconds.
     */
    static set(name, value, lifetime) {
        const d = new Date();
        d.setTime(d.getTime() + lifetime * 1000);
        const expires = "expires=" + d.toUTCString();
        document.cookie = name + "=" + encodeURIComponent(value) + "; " + expires;
    }

    /**
     * Reads a cookie value by name.
     * @param {string} name - Cookie name.
     * @returns {string} The decoded cookie value, or empty string if not found.
     */
    static get(name) {
        name = name + "=";
        const ca = document.cookie.split(';');
        for (let i=0; i < ca.length; i++) {
            let c = ca[i];
            while (c.charAt(0) == ' ') c = c.substring(1);
            if (c.indexOf(name) == 0) return decodeURIComponent(c.substring(name.length, c.length));
        }
        return "";
    }

    /**
     * Deletes a cookie by setting its expiration to the past.
     * @param {string} name - Cookie name.
     */
    static delete(name) {
        const expires = "expires=Thu, 01-Jan-1970 00:00:01 GMT";
        document.cookie = name + "=; " + expires;
    }
}

/* runtime notifications */
/* eslint-disable-next-line no-unused-vars */
/**
 * Displays brief, auto-dismissing notifications in the UI.
 */
class Notify {
    /** @type {0} Generic notification */
    static KIND_GENERIC = 0;
    /** @type {1} Informational notification */
    static KIND_INFO = 1;
    /** @type {2} Error notification */
    static KIND_ERROR = 2;
    /** @type {3} Progress notification */
    static KIND_PROGRESS = 3;

    /** Timeout handle, cleared before showing a new message. */
    static timeout = 0;
    /** Default auto-dismiss duration in milliseconds. */
    static default_timeout = 5 * 1000;

    /** Hides the notification bar. */
    static close() {
        this.msg("");
    }

    /**
     * Displays a notification message.
     * @param {string} msg - The message to display. Empty string hides the bar.
     * @param {boolean} [keep=false] - If true, prevents auto-dismiss.
     * @param {number} [kind] - One of KIND_GENERIC, KIND_INFO, KIND_ERROR, KIND_PROGRESS.
     */
    static msg(msg, keep, kind) {
        kind = kind || this.KIND_GENERIC;
        keep = keep || false;

        const notify = App.byId("notify");

        window.clearTimeout(this.timeout);

        if (!msg) {
            notify.removeClassName("visible");
            return;
        }

        let msgfmt = "<span class=\"msg\">%s</span>".replace("%s", __(msg));
        let icon = "";

        notify.className = "notify";

        console.warn('notify', msg, kind);

        switch (kind) {
            case this.KIND_INFO:
                notify.addClassName("notify_info")
                icon = "notifications";
                break;
            case this.KIND_ERROR:
                notify.addClassName("notify_error");
                icon = "error";
                break;
            case this.KIND_PROGRESS:
                notify.addClassName("notify_progress");
                icon = App.getInitParam("icon_oval")
                break;
            default:
                icon = "notifications";
        }

        if (icon)
            if (icon.indexOf("data:image") != -1)
                msgfmt = "<img src=\"%s\">".replace("%s", icon) + msgfmt;
            else
                msgfmt = "<i class='material-icons icon-notify'>%s</i>".replace("%s", icon) + msgfmt;

        msgfmt += "<i class='material-icons icon-close' title=\"" +
            __("Click to close") + "\" onclick=\"Notify.close()\">close</i>";

        notify.innerHTML = msgfmt;
        notify.addClassName("visible");

        if (!keep)
            this.timeout = window.setTimeout(() => {
                notify.removeClassName("visible");
            }, this.default_timeout);

    }

    /**
     * Shows an informational notification.
     * @param {string} msg - The message.
     * @param {boolean} [keep=false] - If true, prevents auto-dismiss.
     */
    static info(msg, keep) {
        keep = keep || false;
        this.msg(msg, keep, this.KIND_INFO);
    }

    /**
     * Shows a progress notification (persistent until closed).
     * @param {string} msg - The message.
     * @param {boolean} [keep=true] - Progress notifications stay visible by default.
     */
    static progress(msg, keep) {
        keep = keep || true;
        this.msg(msg, keep, this.KIND_PROGRESS);
    }

    /**
     * Shows an error notification (persistent until closed).
     * @param {string} msg - The message.
     * @param {boolean} [keep=true] - Error notifications stay visible by default.
     */
    static error(msg, keep) {
        keep = keep || true;
        this.msg(msg, keep, this.KIND_ERROR);
    }
}

/**
 * Theme css is authored relative to themes/ for the <link> case; when it is
 * inlined as a <style> in a page, ../ would escape the app root, so rebase
 * relative asset urls to the page directory (the app root under any subpath).
 *
 * @param {string} css
 * @returns {string}
 */
function rebaseThemeCssUrls(css) {
    const page = location.pathname;
    const segment = page.slice(page.lastIndexOf('/') + 1);
    const prefix = page.endsWith('/') || !segment.includes('.') ?
        page + (page.endsWith('/') ? '' : '/') :
        page.slice(0, page.lastIndexOf('/') + 1);

    // keep the css-relative prefixes and re-root at the page's themes/ dir;
    // the browser normalizes the resulting dot segments (../.. and beyond)
    return css.replace(
        /url\(\s*(['"]?)(\.\.\/|lib\/|vendor\/|images\/|fonts\/)/g,
        (_m, q, p) => `url(${q}${prefix}themes/${p}`,
    );
}
