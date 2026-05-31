// @ts-check

// based on http://www.velvetcache.org/2010/08/19/a-simple-javascript-hooks-system

/* eslint-disable-next-line no-unused-vars */
class PluginHost {
    static HOOK_ARTICLE_RENDERED = 1;
    static HOOK_ARTICLE_RENDERED_CDM = 2;
    static HOOK_ARTICLE_SET_ACTIVE = 3;
    static HOOK_FEED_SET_ACTIVE = 4;
    static HOOK_FEED_LOADED = 5;
    static HOOK_ARTICLE_EXPANDED = 6;
    static HOOK_ARTICLE_COLLAPSED = 7;
    static HOOK_PARAMS_LOADED = 8;
    static HOOK_RUNTIME_INFO_LOADED = 9;
    static HOOK_FLOATING_TITLE = 10;
    static HOOK_INIT_COMPLETE = 11;
    static HOOK_HEADLINE_RENDERED = 12;
    static HOOK_COUNTERS_RECEIVED = 13;
    static HOOK_COUNTERS_PROCESSED = 14;
    static HOOK_HEADLINE_MUTATIONS = 15;
    static HOOK_HEADLINE_MUTATIONS_SYNCED = 16;
    static HOOK_HEADLINES_RENDERED = 17;
    static HOOK_HEADLINES_SCROLL_HANDLER = 18;
    static HOOK_HEADLINE_TOOLBAR_SELECT_MENU_ITEM2 = 19;
    static hooks = {};

    static register(name, callback) {
        if (typeof(this.hooks[name]) == 'undefined')
            this.hooks[name] = [];

        this.hooks[name].push(callback);
    }

    static run(name, args) {
        //console.warn('PluginHost.run', name);

        if (typeof(this.hooks[name]) != 'undefined')
            for (let i = 0; i < this.hooks[name].length; i++) {
                this.hooks[name][i](args);
            }
    }

    static run_until(name, check, ...args) {
        //console.warn('PluginHost.run_until', name, check, args);

        if (typeof(this.hooks[name]) != 'undefined')
            for (let i = 0; i < this.hooks[name].length; i++) {
                if (this.hooks[name][i](args) == check)
                    return true;
            }

        return false;
    }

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
