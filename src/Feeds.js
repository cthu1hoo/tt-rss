// @ts-check

'use strict'

/* eslint-disable-next-line no-unused-vars */
class Feeds {
     static FEED_ARCHIVED = 0;
     static FEED_STARRED = -1;
     static FEED_PUBLISHED = -2;
     static FEED_FRESH = -3;
     static FEED_ALL = -4;
     static FEED_RECENTLY_READ = -6;
     static FEED_ERROR = -7;

     static CATEGORY_UNCATEGORIZED = 0;
     static CATEGORY_SPECIAL = -1;
     static CATEGORY_LABELS = -2;
     static CATEGORY_ALL_EXCEPT_VIRTUAL = -3;
     static CATEGORY_ALL = -4;

     static _default_feed_id = -3;
     static counters_last_request = 0;
     static _active_feed_id = undefined;
     static _active_feed_is_cat = false;
     static infscroll_in_progress = 0;
     static infscroll_disabled = false;
     static _infscroll_timeout = -1;
     static _filter_query = ""; // TODO: figure out the UI for this
     static _search_query = {};
     static _last_search_query = [];
     static _viewfeed_wait_timeout = -1;

     static _feeds_holder_observer = new IntersectionObserver(
          (entries/*, observer*/) => {
                entries.forEach((entry) => {
                     //console.log('feeds',entry.target, entry.intersectionRatio);

                     if (entry.intersectionRatio == 0)
                          this.onHide();
                     else
                          this.onShow();
                });
          },
          {threshold: [0, 1], root: document.querySelector("body")}
     );

     static _counters_prev = [];

     static counterEquals(a, b) {
          // Create arrays of property names
          const aProps = Object.getOwnPropertyNames(a);
          const bProps = Object.getOwnPropertyNames(b);

          // If number of properties is different,
          // objects are not equivalent
          if (aProps.length != bProps.length) {
                return false;
          }

          for (let i = 0; i < aProps.length; i++) {
                const propName = aProps[i];

                // If values of same property are not equal,
                // objects are not equivalent
                if (a[propName] !== b[propName]) {
                     return false;
                }
          }

          // If we made it this far, objects
          // are considered equivalent
          return true;
     }

     static resetCounters() {
          this._counters_prev = [];
     }

     /**
      * @param {CounterEntry[]} elems
      */
     static parseCounters(elems) {
          PluginHost.run(PluginHost.HOOK_COUNTERS_RECEIVED, elems);

          for (let l = 0; l < elems.length; l++) {

                if (this._counters_prev[l] && this.counterEquals(elems[l], this._counters_prev[l])) {
                     continue;
                }

                const id = elems[l].id;
                const kind = elems[l].kind;
                const ctr = elems[l].counter;
                const error = elems[l].error;
                const ts = elems[l].ts;
                const updated = elems[l].updated;

                if (id == "global-unread") {
                     App.global_unread = ctr;
                     App.updateTitle();
                     continue;
                }

                if (id == "subscribed-feeds") {
                     /* feeds_found = ctr; */
                     continue;
                }

                /*if (this.getUnread(id, (kind == "cat")) != ctr ||
                          (kind == "cat")) {
                }*/

                this.setUnread(id, (kind == "cat"), ctr);
                this.setValue(id, (kind == "cat"), 'auxcounter', elems[l].auxcounter);
                this.setValue(id, (kind == "cat"), 'markedcounter', elems[l].markedcounter);
                this.setValue(id, (kind == "cat"), 'publishedcounter', elems[l].publishedcounter);

                if (kind != "cat") {
                     this.setValue(id, false, 'error', error);
                     this.setValue(id, false, 'updated', updated);

                     if (id > 0) {
                          if (ts) {
                                this.setIcon(id, false,
                                     App.getInitParam("icons_url") + '?' + dojo.objectToQuery({op: 'feed_icon', id: id, ts: ts}));
                          } else {
                                this.setIcon(id, false, 'images/blank_icon.gif');
                          }
                     }
                }
          }

          Headlines.updateCurrentUnread();

          this.hideOrShowFeeds(App.getInitParam("hide_read_feeds"));
          this._counters_prev = elems;

          PluginHost.run(PluginHost.HOOK_COUNTERS_PROCESSED, elems);
     }

     static reloadCurrent(method) {
          if (this.getActive() != undefined) {
                console.log("reloadCurrent", this.getActive(), this.activeIsCat(), method);

                this.open({feed: this.getActive(), is_cat: this.activeIsCat(), method: method});
          }
     }

     static openDefaultFeed() {
          this.open({feed: this._default_feed_id});
     }

    static onViewModeChanged() {
          // TODO: is this still needed?
        App.find("body").setAttribute("view-mode",
                String(/** @type {Toolbar} */ (dijit.byId("toolbar-main")).getValues().view_mode));

        return this.reloadCurrent('');
    }

     static openNextUnread() {
          const [feed, is_cat] = this.getNextUnread(this.getActive(), this.activeIsCat());

          if (feed !== false)
                this.open({feed: feed, is_cat: is_cat});
     }

     static toggle() {
          ElementUtils.toggle("feeds-holder");
     }

     static cancelFilter() {
          this._filter_query = "";
          this.reload();
     }

     static cancelSearch() {
          this._search_query = {};
          this.reloadCurrent();
     }

     // null = get all data, [] would give empty response for specific type
     static requestCounters(feed_ids = null, label_ids = null) {
          xhr.json("backend.php", {op: "RPC",
                                     method: "getAllCounters",
                                     "feed_ids[]": feed_ids,
                                     "feed_id_count": feed_ids ? feed_ids.length : -1,
                                     "label_ids[]": label_ids,
                                     "label_id_count": label_ids ? label_ids.length : -1,
                                     seq: App.next_seq()});
     }

     static reload() {
          try {
                ElementUtils.show("feedlistLoading");

                this.resetCounters();

                if (dijit.byId("feedTree")) {
                     dijit.byId("feedTree").destroyRecursive();
                }

                let query = {op: 'Pref_Feeds', method: 'getfeedtree', mode: 2};

                if (this._filter_query) {
                     query = Object.assign(query, this._filter_query);
                }

                const store = new dojo.data.ItemFileWriteStore({
                     url: "backend.php?" + dojo.objectToQuery(query)
                });

                // noinspection JSUnresolvedFunction
                const treeModel = new fox.FeedStoreModel({
                     store: store,
                     query: {
                          "type": App.getInitParam('enable_feed_cats') ? "category" : "feed"
                     },
                     rootId: "root",
                     rootLabel: "Feeds",
                     childrenAttrs: ["items"]
                });

                // noinspection JSUnresolvedFunction
                const tree = new fox.FeedTree({
                     model: treeModel,
                     onClick: (item/*, node*/) => {
                          const id = String(item.id);
                          const is_cat = id.match("^CAT:");
                          const feed = id.substr(id.indexOf(":") + 1);
                          this.open({feed: feed, is_cat: is_cat});
                          return false;
                     },
                     openOnClick: false,
                     showRoot: false,
                     persist: true,
                     id: "feedTree",
                }, "feedTree");

                const tmph = dojo.connect(dijit.byId('feedMenu'), '_openMyself', function (event) {
                     console.log(dijit.getEnclosingWidget(event.target));
                     dojo.disconnect(tmph);
                });

                App.byId("feeds-holder").appendChild(tree.domNode);

                const tmph2 = dojo.connect(tree, 'onLoad', () => {
                     dojo.disconnect(tmph2);
                     ElementUtils.hide("feedlistLoading");

                     try {
                          this.init();
                          App.setLoadingProgress(25);
                     } catch (e) {
                          App.Error.report(e);
                     }
                });

                tree.startup();
          } catch (e) {
                App.Error.report(e);
          }
     }

     static onHide() {
          App.byId("feeds-holder_splitter").hide();

          dijit.byId("main").resize();
          Headlines.updateCurrentUnread();
     }

     static onShow() {
          App.byId("feeds-holder_splitter").show();

          dijit.byId("main").resize();
          Headlines.updateCurrentUnread();
     }

     static init() {
          console.log("in feedlist init");

          this._feeds_holder_observer.observe(App.byId("feeds-holder"));

          App.setLoadingProgress(50);

          //document.onkeydown = (event) => { return App.hotkeyHandler(event) };
          //document.onkeypress = (event) => { return App.hotkeyHandler(event) };
          window.onresize = () => { Headlines.scrollHandler(); }

          const hash = App.Hash.get();

          console.log('got hash', hash);

          if (hash.query)
                this._search_query = {query: hash.query, search_language: hash.search_language};

          if (hash.f != undefined) {
                this.open({feed: parseInt(hash.f), is_cat: parseInt(hash.c)});
          } else {
                this.openDefaultFeed();
          }

          this.hideOrShowFeeds(App.getInitParam("hide_read_feeds"));

          if (App.getInitParam("is_default_pw")) {
                console.warn("user password is at default value");

                /** @type {DefaultPasswordDialog} */
                const dialog = new fox.SingleUseDialog({
                     title: __("Your password is at default value"),
                     content: `<div class='alert alert-error'>
                          ${__("You are using default tt-rss password. Please change it in the Preferences (Personal data / Authentication).")}
                     </div>

                     <footer class='text-center'>
                          <button dojoType='dijit.form.Button' class='alt-primary' onclick="document.location.href = 'prefs.php'">
                                ${__('Open Preferences')}
                          </button>
                          <button dojoType='dijit.form.Button' onclick="App.dialogOf(this).hide()">
                                ${__('Close this window')}
                          </button>
                     </footer>`
                });

                dialog.show();
          }

          dojo.connect(dijit.byId("main-catchup-dropdown"), 'onItemClick',
                (item) => this.catchupCurrent(item.option.value)
          );

          // bw_limit disables timeout() so we request initial counters separately
          if (App.getInitParam("bw_limit")) {
                this.requestCounters();
          } else {
                setTimeout(() => {
                     this.requestCounters();
                     setInterval(() => { this.requestCounters(); }, 60 * 1000)
                }, 250);
          }

          // Periodically refresh feed icon URLs to handle expired presigned URLs
          // (e.g. after long idle sessions or laptop suspend). Runs every 10 minutes
          // only when the sidebar is visible and the tree is loaded.
          setInterval(() => {
                const tree = /** @type {FeedTree} */ (dijit.byId("feedTree"));
                if (!tree || !tree.model || !tree.model.store) return;

                const items = tree.model.store._arrayOfAllItems;
                if (!items) return;

                const iconsUrl = App.getInitParam("icons_url");
                const now = Date.now();

                items.forEach((item) => {
                     const idStr = String(item.id);
                     if (!idStr.startsWith("FEED:")) return;

                     const feedId = parseInt(idStr.split(':')[1]);
                     if (feedId <= 0) return;

                     // Only refresh icons that are currently visible in the tree
                     const treeNode = tree._itemNodesMap[idStr];
                     if (!treeNode || !treeNode[0]) return;

                     const iconEl = /** @type {HTMLImageElement} */ (treeNode[0].iconNode?.querySelector?.('img.icon'));
                     if (!iconEl) return;

                     // Check if the current src is a feed_icon URL (not a material icon or blank)
                     if (!iconEl.src.includes('op=feed_icon')) return;

                     // Refresh only if the URL is older than 8 minutes (TTL is typically 15 min)
                     const tsMatch = iconEl.src.match(/[?&]ts=(\d+)/);
                     if (tsMatch && (now - parseInt(tsMatch[1])) < 8 * 60 * 1000) return;

                     iconEl.src = iconsUrl + '?op=feed_icon&id=' + feedId + '&ts=' + now;
                });
          }, 10 * 60 * 1000);
     }

     static activeIsCat() {
          return !!this._active_feed_is_cat;
     }

     static getActive() {
          return this._active_feed_id;
     }

     static setActive(id, is_cat) {
          console.log('setActive', id, is_cat);

          window.requestIdleCallback(() => {
                App.Hash.set({
                     f: id,
                     c: is_cat ? 1 : 0,
                     query: this._search_query.query,
                     search_language: this._search_query.search_language,
                });
          });

          this._active_feed_id = id;
          this._active_feed_is_cat = is_cat;

          const container = App.byId("headlines-frame");

          // TODO @deprecated: these two should be removed (replaced with data- attributes below)
          container.setAttribute("feed-id", id);
          container.setAttribute("is-cat", is_cat ? "1" : "0");
          // ^

          container.setAttribute("data-feed-id", id);
          container.setAttribute("data-is-cat", is_cat ? "true" : "false");

          this.select(id, is_cat);

          PluginHost.run(PluginHost.HOOK_FEED_SET_ACTIVE, [this._active_feed_id, this._active_feed_is_cat]);
     }

     static select(feed, is_cat) {
          /** @type {FeedTree} */
          const tree = dijit.byId("feedTree");

          if (tree) return tree.selectFeed(feed, is_cat);
     }

     static toggleUnread() {
          const hide = !App.getInitParam("hide_read_feeds");

          xhr.post("backend.php", {op: "RPC", method: "setpref", key: "HIDE_READ_FEEDS", value: hide}, () => {
                this.hideOrShowFeeds(hide);
                App.setInitParam("hide_read_feeds", hide);
          });
     }

     /**
      * @param {boolean} hide
      */
     static hideOrShowFeeds(hide) {
          App.findAll("body")[0].setAttribute("hide-read-feeds", String(!!hide));
          App.findAll("body")[0].setAttribute("hide-read-shows-special", String(!!App.getInitParam("hide_read_shows_special")));
     }

     static open(params) {
          const feed = params.feed;
          const is_cat = !!params.is_cat || false;
          const offset = params.offset || 0;
          const append = params.append || false;
          const method = params.method;
          // this is used to quickly switch between feeds, sets active but xhr is on a timeout
          const delayed = params.delayed || false;

          if (offset != 0) {
                if (this.infscroll_in_progress)
                     return;

                this.infscroll_in_progress = 1;

                window.clearTimeout(this._infscroll_timeout);
                this._infscroll_timeout = window.setTimeout(() => {
                     console.log('infscroll request timed out, aborting');
                     this.infscroll_in_progress = 0;

                     // call scroll handler to maybe repeat infscroll request
                     Headlines.scrollHandler();
                }, 10 * 1000);
          }

          /** @type {object} */
          let query = {...{op: "Feeds", method: "view", feed: feed}, ...dojo.formToObject("toolbar-main")};

          if (method) query.m = method;

          if (this._search_query) {
                query = Object.assign(query, this._search_query);
          }

          if (offset != 0) {
                query.skip = offset;
          } else if (!is_cat && feed == this.getActive() && !params.method) {
                query.m = "ForceUpdate";
          }

          query.cat = is_cat;

          this.setActive(feed, is_cat);

          window.clearTimeout(this._viewfeed_wait_timeout);
          this._viewfeed_wait_timeout = window.setTimeout(() => {

                this.showLoading(feed, is_cat, true);
                //Notify.progress("Loading, please wait...", true);*/

                xhr.json("backend.php", query, (/** @type{HeadlinesResponse} **/ reply) => {
                     try {
                          window.clearTimeout(this._infscroll_timeout);
                          this.showLoading(feed, is_cat, false);
                          Headlines.onLoaded(reply, offset, append);
                          PluginHost.run(PluginHost.HOOK_FEED_LOADED, [feed, is_cat]);
                     } catch (e) {
                          App.Error.report(e);
                     }
                });
          }, delayed ? 250 : 0);
     }

     static catchupAll() {
          const str = __("Mark all articles as read?");

          if (App.getInitParam("confirm_feed_catchup") != 1 || confirm(str)) {

                Notify.progress("Marking all feeds as read...");

                xhr.json("backend.php", {op: "Feeds", method: "catchupAll"}, () => {
                     this.reloadCurrent();
                });

                App.global_unread = 0;
                App.updateTitle();
          }
     }

     /**
      * @param {string | number} feed
      * @param {boolean} [is_cat]
      * @param {string} [mode]
      */
     static catchupFeed(feed, is_cat, mode) {
          is_cat = is_cat || false;

          let str = "";

          switch (mode) {
                case "1day":
                     str = __("Mark %w in %s older than 1 day as read?");
                     break;
                case "1week":
                     str = __("Mark %w in %s older than 1 week as read?");
                     break;
                case "2week":
                     str = __("Mark %w in %s older than 2 weeks as read?");
                     break;
                default:
                     str = __("Mark %w in %s as read?");
          }

          const mark_what = this._last_search_query && this._last_search_query[0] ? __("search results") : __("all articles");
          const fn = this.getName(feed, is_cat);

          str = str.replace("%s", fn)
                .replace("%w", mark_what);

          if (App.getInitParam("confirm_feed_catchup") && !confirm(str)) {
                return;
          }

          const catchup_query = {
                op: 'RPC', method: 'catchupFeed', feed_id: feed,
                is_cat: is_cat, mode: mode, search_query: this._last_search_query[0],
                search_lang: this._last_search_query[1]
          };

          Notify.progress("Loading, please wait...", true);

          xhr.json("backend.php", catchup_query, () => {
                const show_next_feed = App.getInitParam("on_catchup_show_next_feed");

                // only select next unread feed if catching up entirely (as opposed to last week etc)
                if (show_next_feed && !mode) {
                     const [next_feed, next_is_cat] = this.getNextUnread(feed, is_cat);

                     if (next_feed !== false) {
                          /** @type {number} */ const nf = next_feed;
                          this.open({feed: nf, is_cat: !!next_is_cat});
                     }
                } else if (feed == this.getActive() && is_cat == this.activeIsCat()) {
                     this.reloadCurrent();
                }

                Notify.close();
          });
     }

     /**
      * @param {string} [mode]
      */
     static catchupCurrent(mode) {
          this.catchupFeed(this.getActive(), this.activeIsCat(), mode);
     }

     /**
      * @param {string | number} feed
      * @param {boolean} is_cat
      */
     static getUnread(feed, is_cat) {
          try {
                /** @type {FeedTree} */
                const tree = dijit.byId("feedTree");

                if (tree && tree.model)
                     return tree.model.getFeedUnread(feed, is_cat);

          } catch (e) {
                //
          }

          return -1;
     }

     /**
      * @param {number} feed
      */
     static getCategory(feed) {
          try {
                /** @type {FeedTree} */
                const tree = dijit.byId("feedTree");

                if (tree && tree.model)
                     return tree.getFeedCategory(feed);

          } catch (e) {
                //
          }

          return false;
     }

     /**
      * @param {string | number} feed
      * @param {boolean} [is_cat]
      */
     static getName(feed, is_cat) {
          if (typeof feed === 'string') return feed; // it's a tag

          /** @type {FeedTree} */
          const tree = dijit.byId("feedTree");

          if (tree && tree.model)
                return tree.model.getFeedValue(feed, is_cat, 'name');
     }

     /**
      * @param {string | number} feed
      * @param {boolean} is_cat
      * @param {number} unread
      */
     static setUnread(feed, is_cat, unread) {
          /** @type {FeedTree} */
          const tree = dijit.byId("feedTree");

          if (tree && tree.model)
                return tree.model.setFeedUnread(feed, is_cat, unread);
     }

     /**
      * @param {string | number} feed
      * @param {boolean} is_cat
      * @param {string} key
      * @param {number | string} value
      */
     static setValue(feed, is_cat, key, value) {
          try {
                /** @type {FeedTree} */
                const tree = dijit.byId("feedTree");

                if (tree && tree.model)
                     return tree.model.setFeedValue(feed, is_cat, key, value);

          } catch (e) {
                //
          }
     }

     /**
      * @param {string | number} feed
      * @param {boolean} is_cat
      * @param {string} key
      */
     static getValue(feed, is_cat, key) {
          try {
                /** @type {FeedTree} */
                const tree = dijit.byId("feedTree");

                if (tree && tree.model)
                     return tree.model.getFeedValue(feed, is_cat, key);

          } catch (e) {
                //
          }
          return '';
     }

     /**
      * @param {number} feed
      * @param {boolean} is_cat
      * @param {string} src
      */
     static setIcon(feed, is_cat, src) {
          /** @type {FeedTree} */
          const tree = dijit.byId("feedTree");

          if (tree) return tree.setIcon(feed, is_cat, src);
     }

     /**
      * @param {number} feed
      * @param {boolean} is_cat
      * @param {boolean} show
      */
     static showLoading(feed, is_cat, show) {
          /** @type {FeedTree} */
          const tree = dijit.byId("feedTree");

          if (tree) return tree.showLoading(feed, is_cat, show);

          return false;
     }

     /**
      * @param {number} feed
      * @param {boolean} is_cat
      */
     static getNextFeed(feed, is_cat, unread_only = false) {
          /** @type {FeedTree} */
          const tree = dijit.byId("feedTree");

          if (tree) return tree.getNextFeed(feed, is_cat, unread_only);

          return [false, false];
     }

     /**
      * @param {number} feed
      * @param {boolean} is_cat
      */
     static getPreviousFeed(feed, is_cat, unread_only = false) {
          /** @type {FeedTree} */
          const tree = dijit.byId("feedTree");

          if (tree) return tree.getPreviousFeed(feed, is_cat, unread_only);

          return [false, false];
     }

     /**
      * @param {string | number} feed
      * @param {boolean} is_cat
      * @returns {[number | false, boolean] | [false, false]}
      */
     static getNextUnread(feed, is_cat) {
          /** @type {FeedTree} */
          const tree = dijit.byId("feedTree");

          if (tree) return tree.getNextUnread(Number(feed), is_cat);

          return [false, false];
     }

     static search() {
          xhr.json("backend.php",
                          {op: "Feeds", method: "search"},
                          (reply) => {
                                try {
                                     /** @type {SearchDialog} */
                                     const dialog = new fox.SingleUseDialog({
                                          content: `
                                                <form onsubmit='return false'>
                                                     <section>
                                                          <fieldset>
                                                                <input dojoType='dijit.form.ValidationTextBox' id='search_query'
                                                                     style='font-size : 16px; width : 540px;'
                                                                     placeHolder="${__("Search %s...").replace("%s", this.getName(this.getActive(), this.activeIsCat()))}"
                                                                     name='query' type='search' value=''>
                                                          </fieldset>

                                                          ${reply.show_language ?
                                                                `
                                                                <fieldset>
                                                                     <label class='inline'>${__("Language:")}</label>
                                                                     ${App.FormFields.select_tag("search_language", reply.default_language, reply.all_languages,
                                                                                {title: __('Used for word stemming')}, "search_language")}
                                                                </fieldset>
                                                                ` : ''}
                                                     </section>

                                                     <footer>
                                                          ${reply.show_syntax_help ?
                                                                `${App.FormFields.button_tag(__("Search syntax"), "", {icon: "help", class: 'alt-info pull-left', })}
                                                                     ` : ''}

                                                          ${App.FormFields.submit_tag(__('Search'), {icon: "search", onclick: "App.dialogOf(this).execute()"})}
                                                          ${App.FormFields.cancel_dialog_tag(__('Cancel'))}
                                                     </footer>
                                                </form>
                                          `,
                                          title: __("Search"),
                                          execute: function () {
                                                if (this.validate()) {
                                                     Feeds._search_query = this.attr('value');

                                                     // disallow empty queries
                                                     if (!Feeds._search_query.query)
                                                          Feeds._search_query = {};

                                                     this.hide();
                                                     Feeds.reloadCurrent();
                                                }
                                          },
                                     });

                                     const tmph = dojo.connect(dialog, 'onShow', () => {
                                          dojo.disconnect(tmph);

                                          if (this._search_query) {
                                                if (this._search_query.query)
                                                     dijit.byId('search_query')
                                                          .attr('value', this._search_query.query);

                                                if (this._search_query.search_language)
                                                     dijit.byId('search_language')
                                                          .attr('value', this._search_query.search_language);
                                          }
                                     });

                                     dialog.show();
                                } catch (e) {
                                     App.Error.report(e);
                                }
                          });

     }

     static filter() {
          /** @type {FilterDialog} */
          const dialog = new fox.SingleUseDialog({
                content: `
                     <form onsubmit='return false'>
                          <section>
                                <fieldset>
                                     <input dojoType='dijit.form.ValidationTextBox' id='filter_query'
                                          style='font-size : 16px; width : 540px;'
                                          placeHolder="${__("Show feeds matching...")}"
                                          name='search' type='search' value=''>
                                </fieldset>
                          </section>

                          <footer>
                                ${App.FormFields.submit_tag(__('Search'), {icon: "search", onclick: "App.dialogOf(this).execute()"})}
                                ${App.FormFields.cancel_dialog_tag(__('Cancel'))}
                          </footer>
                     </form>
                `,
                title: __("Search feeds"),
                execute: () => {
                     if (dialog.validate()) {
                          this._filter_query = dialog.attr('value');

                          dialog.hide();
                          this.reload();
                     }
                },
          });

          const tmph = dojo.connect(dialog, 'onShow', () => {
                dojo.disconnect(tmph);

                if (this._filter_query && this._filter_query.search) {
                     dijit.byId('filter_query')
                          .attr('value', this._filter_query.search);
                }
          });

          dialog.show();

     }

     /**
      * @param {number} feed_id
      */
     static renderIcon(feed_id) {
          const icon_url = App.getInitParam("icons_url") + '?' + dojo.objectToQuery({op: 'feed_icon', id: feed_id});

          return `<img class="icon" src="${App.escapeHtml(icon_url)}">`;
     }

     static setLastSearchQuery(lsq) {
          this._last_search_query = lsq;
     }
}
