// @ts-check

// based on http://www.velvetcache.org/2010/08/19/a-simple-javascript-hooks-system

/* eslint-disable no-unused-vars */

/**
 * tt-rss JavaScript plugin hook system.
 *
 * Plugins register callbacks for named hooks via `PluginHost.register()`.
 * The core code invokes these callbacks at various points during the UI lifecycle
 * via `PluginHost.run()` or `PluginHost.run_until()`.
 *
 * Hook constants are numeric IDs. Each hook receives one or more arguments
 * depending on the context. Callbacks may return a value; for `run_until()`
 * a return value equal to `check` short-circuits further invocation.
 *
 * @see {@link https://tt-rss.org/wiki/PluginApi} Official plugin API documentation
 */
class PluginHost {
    /**
     * Article rendered in the expanded view pane (content-insert iframe).
     * @arg {HTMLElement} domNode - The rendered DOM node of the article content pane.
     */
    static HOOK_ARTICLE_RENDERED = 1;

    /**
     * Article rendered in Combined Display Mode (CDM) after content is inserted.
     * Fired after `HOOK_ARTICLE_RENDERED` for each unpacked headline row.
     * @arg {HTMLElement} row - The CDM headline row element (e.g. `div.RROW-123`).
     */
    static HOOK_ARTICLE_RENDERED_CDM = 2;

    /**
     * A different article has been set as active (selected/viewed).
     * @arg {number|string} articleId - The data-article-id of the newly active article.
     */
    static HOOK_ARTICLE_SET_ACTIVE = 3;

    /**
     * A different feed or category has been activated.
     * @arg {[number, boolean]} args - `[feedId, isCategory]` tuple.
     */
    static HOOK_FEED_SET_ACTIVE = 4;

    /**
     * Headlines have been loaded and rendered after opening a feed.
     * @arg {[number, boolean]} args - `[feedId, isCategory]` tuple.
     */
    static HOOK_FEED_LOADED = 5;

    /**
     * An article row has been expanded (CDM). Not invoked from JS core.
     * @arg {HTMLElement} row - The expanded CDM headline row.
     */
    static HOOK_ARTICLE_EXPANDED = 6;

    /**
     * An article row has been collapsed (CDM). Not invoked from JS core.
     * @arg {HTMLElement} row - The collapsed CDM headline row.
     */
    static HOOK_ARTICLE_COLLAPSED = 7;

    /**
     * Initialisation parameters have been loaded from the server.
     * @arg {object} params - The tt-rss init parameters object.
     */
    static HOOK_PARAMS_LOADED = 8;

    /**
     * Runtime information (debug info, server version, etc.) has been loaded.
     * @arg {object} data - The runtime info payload.
     */
    static HOOK_RUNTIME_INFO_LOADED = 9;

    /**
     * Modify the floating (tab) title. Not invoked from JS core.
     * @arg {string} title - The current document title.
     * @returns {string} - Modified title.
     */
    static HOOK_FLOATING_TITLE = 10;

    /**
     * All initialisation is complete and the UI is ready.
     * @arg {null} _ - Always null.
     */
    static HOOK_INIT_COMPLETE = 11;

    /**
     * A single headline row has been rendered into the DOM.
     * @arg {HTMLElement} row - The rendered CDM headline row element.
     */
    static HOOK_HEADLINE_RENDERED = 12;

    /**
     * Raw counters have been received from the server (before processing).
     * @arg {Array<object>} elems - Array of counter objects from `getAllCounters`.
     */
    static HOOK_COUNTERS_RECEIVED = 13;

    /**
     * Counters have been fully processed and UI updated.
     * @arg {Array<object>} elems - The same counter objects as `HOOK_COUNTERS_RECEIVED`.
     */
    static HOOK_COUNTERS_PROCESSED = 14;

    /**
     * DOM mutations on headline rows detected via MutationObserver.
     * @arg {MutationRecord[]} mutations - Array of MutationRecord objects.
     */
    static HOOK_HEADLINE_MUTATIONS = 15;

    /**
     * Async mark/read/publish/score requests have completed.
     * @arg {PromiseSettledResult<string>[]} results - Results from `Promise.allSettled`.
     */
    static HOOK_HEADLINE_MUTATIONS_SYNCED = 16;

    /**
     * All headlines have been rendered (initial load or re-render).
     * @arg {null} _ - Always null.
     */
    static HOOK_HEADLINES_RENDERED = 17;

    /**
     * Headlines scroll handler has finished its cycle.
     * @arg {null} _ - Always null.
     */
    static HOOK_HEADLINES_SCROLL_HANDLER = 18;

    /**
     * Headline toolbar select-menu action not handled by built-in cases.
     * Used by `run_until` to allow plugins to intercept toolbar actions.
     * @arg {string} action - The action identifier string.
     * @returns {boolean} - Return `true` to prevent the default action.
     */
    static HOOK_HEADLINE_TOOLBAR_SELECT_MENU_ITEM2 = 19;

    /** @type {Record<number, Function[]>} */
    static hooks = {};

    /**
     * Register a callback for a named hook.
     *
     * @param {number} name - The hook constant (e.g. `PluginHost.HOOK_ARTICLE_RENDERED`).
     * @param {Function} callback - The callback to invoke. Receives the hook's argument(s).
     */
    static register(name, callback) {
        if (typeof(this.hooks[name]) == 'undefined')
            this.hooks[name] = [];

        this.hooks[name].push(callback);
    }

    /**
     * Invoke all registered callbacks for a hook, passing `args` to each.
     *
     * @param {number} name - The hook constant.
     * @param {*} args - Argument(s) to pass to each callback.
     */
    static run(name, args) {
        //console.warn('PluginHost.run', name);

        if (typeof(this.hooks[name]) != 'undefined')
            for (let i = 0; i < this.hooks[name].length; i++) {
                this.hooks[name][i](args);
            }
    }

    /**
     * Invoke callbacks until one returns `check`. Stops on first match.
     *
     * @template T
     * @param {number} name - The hook constant.
     * @param {T} check - Value that causes short-circuit (return `true` to stop on any truthy callback).
     * @param {...*} args - Arguments passed to each callback.
     * @returns {boolean} `true` if a callback returned `check`, `false` otherwise.
     */
    static run_until(name, check, ...args) {
        //console.warn('PluginHost.run_until', name, check, args);

        if (typeof(this.hooks[name]) != 'undefined')
            for (let i = 0; i < this.hooks[name].length; i++) {
                if (this.hooks[name][i](args) == check)
                    return true;
            }

        return false;
    }

    /**
     * Remove a previously registered callback for a hook.
     *
     * @param {number} name - The hook constant.
     * @param {Function} callback - The exact callback function to remove.
     */
    static unregister(name, callback) {
        for (let i = 0; i < this.hooks[name].length; i++)
            if (this.hooks[name][i] == callback)
                this.hooks[name].splice(i, 1);
    }
}

/* PluginHost.register(PluginHost.HOOK_ARTICLE_RENDERED,
        function (args) { console.log('ARTICLE_RENDERED: ' + args); return true; });

PluginHost.register(PluginHost.HOOK_ARTICLE_RENDERED_CDM,
        function (args) { console.log('ARTICLE_RENDERED_CDM: ' + args); return true; }); */
