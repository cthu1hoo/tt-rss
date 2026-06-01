<?php
/**
 * API handler for the Tiny Tiny RSS JSON API.
 *
 * Implements the tt-rss API v23 endpoint handler. All public methods
 * output JSON responses via Response::api() with seq/status/content wrapping.
 *
 *
 */
#[\CsrfIgnored]
class API extends Handler {

    /** API version level */
    const API_LEVEL  = 23;

    /** Response status: success */
    const STATUS_OK  = 0;
    /** Response status: error */
    const STATUS_ERR = 1;

    /** Error code: API access is disabled for this user */
    const E_API_DISABLED = "API_DISABLED";
    /** Error code: user is not logged in */
    const E_NOT_LOGGED_IN = "NOT_LOGGED_IN";
    /** Error code: login credentials are incorrect */
    const E_LOGIN_ERROR = "LOGIN_ERROR";
    /** Error code: incorrect usage of the API method */
    const E_INCORRECT_USAGE = "INCORRECT_USAGE";
    /** Error code: requested method does not exist */
    const E_UNKNOWN_METHOD = "UNKNOWN_METHOD";
    /** Error code: the requested operation failed */
    const E_OPERATION_FAILED = "E_OPERATION_FAILED";
    /** Error code: the requested resource was not found */
    const E_NOT_FOUND = "E_NOT_FOUND";
    /** Error code: access denied */
    const E_ACCESS_DENIED = "E_ACCESS_DENIED";

    /** Request sequence number for request-response correlation */
    private ?int $seq = null;

    /**
     * IHandler lifecycle hook: validate access and extract seq.
     *
     * @param string $method The API method name being called
     * @return bool True if processing should continue, false if response already sent
     */
    function before(string $method): bool {
        if (parent::before($method)) {
            header("Content-Type: application/json");

            $this->seq = $this->request->getInt('seq', 0);

            if (empty($_SESSION["uid"]) && $method != "login" && $method != "isLoggedIn") {
                Response::api(array("error" => self::E_NOT_LOGGED_IN), self::STATUS_ERR, $this->seq)->send();
                return false;
            }

            if (!empty($_SESSION["uid"]) && $method != "logout" && !Prefs::get(Prefs::ENABLE_API_ACCESS, $_SESSION["uid"])) {
                Response::api(array("error" => self::E_API_DISABLED), self::STATUS_ERR, $this->seq)->send();
                return false;
            }

            return true;
        }
        return false;
    }

    /**
     * Get the tt-rss server version.
     *
     * @return void
     */
    function getVersion(): void {
        $rv = array("version" => Config::get_version());
        Response::api($rv, self::STATUS_OK, $this->seq)->send();
    }

    /**
     * Get the API level (version) supported by this server.
     *
     * @return void
     */
    function getApiLevel(): void {
        $rv = array("level" => self::API_LEVEL);
        Response::api($rv, self::STATUS_OK, $this->seq)->send();
    }

    /**
     * Authenticate with the API and establish a session.
     *
     * Request parameters:
     *   - user (string): Username
     *   - password (string): Password
     *
     * Success response content:
     *   - session_id (string): PHP session ID
     *   - config (array): Server configuration
     *   - api_level (int): API level constant
     *
     * We don't need to call session_regenerate_id() here - handled by UserHelper::authenticate()
     *
     * @return void
     */
    function login(): void {

        if (session_status() == PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        session_start();

        $login = $this->request->getString('user');
        $password = $this->request->getString('password');

        if (Config::get(Config::SINGLE_USER_MODE)) $login = "admin";

        if ($uid = UserHelper::find_user_by_login($login)) {
            if (Prefs::get(Prefs::ENABLE_API_ACCESS, $uid)) {
                if (UserHelper::authenticate($login, $password, false,  Auth_Base::AUTH_SERVICE_API)) {

                    // needed for _get_config()
                    UserHelper::load_user_plugins($_SESSION['uid']);

                    Response::api(array("session_id" => session_id(),
                        "config" => $this->_get_config(),
                        "api_level" => self::API_LEVEL), self::STATUS_OK, $this->seq)->send();
                    return;
                } else {
                    Response::api(array("error" => self::E_LOGIN_ERROR), self::STATUS_ERR, $this->seq)->send();
                    return;
                }
            } else {
                Response::api(array("error" => self::E_API_DISABLED), self::STATUS_ERR, $this->seq)->send();
                return;
            }
        }
        Response::api(array("error" => self::E_LOGIN_ERROR), self::STATUS_ERR, $this->seq)->send();
    }

    /**
     * Terminate the current session.
     *
     * @return void
     */
    function logout(): void {
        UserHelper::logout();
        Response::api(array("status" => "OK"), self::STATUS_OK, $this->seq)->send();
    }

    /**
     * Check if the current session is authenticated.
     *
     * Success response content:
     *   - status (bool): True if logged in, false otherwise
     *
     * @return void
     */
    function isLoggedIn(): void {
        Response::api(array("status" => (bool)($_SESSION["uid"] ?? '')), self::STATUS_OK, $this->seq)->send();
    }

    /**
     * Get unread article counts for feeds or categories.
     *
     * Request parameters:
     *   - feed_id (string, optional): Feed ID or category ID
     *   - is_cat (bool, optional): Treat feed_id as category if true
     *
     * Success response content:
     *   - unread (int|array): Unread count or associative array of counts
     *
     * @return void
     */
    function getUnread(): void {
        $feed_id = $this->request->getString('feed_id');
        $is_cat = $this->request->getBool('is_cat');

        if ($feed_id) {
            Response::api(array("unread" => Feeds::_get_counters($feed_id, $is_cat, true)), self::STATUS_OK, $this->seq)->send();
        } else {
            Response::api(array("unread" => Feeds::_get_global_unread()), self::STATUS_OK, $this->seq)->send();
        }
    }

    /**
     * Get all unread counters (for ttrss-reader Android app).
     *
     * @return void
     */
    function getCounters(): void {
        Response::api(Counters::get_all(), self::STATUS_OK, $this->seq)->send();
    }

    /**
     * Get list of subscribed feeds.
     *
     * Request parameters:
     *   - cat_id (int, optional): Filter by category ID
     *   - unread_only (bool, optional): Only return feeds with unread articles
     *   - limit (int, optional): Maximum number of feeds to return
     *   - offset (int, optional): Number of feeds to skip
     *   - include_nested (bool, optional): Include subcategories
     *
     * Success response content:
     *   - array<int, array{feed_url: string, title: string, id: int, unread: int, has_icon: bool, cat_id: int, last_updated: int, order_id: int, last_error: string, update_interval: int}>
     *
     * @return void
     */
    function getFeeds(): void {
        $cat_id = $this->request->getInt('cat_id');
        $unread_only = $this->request->getBool('unread_only');
        $limit = $this->request->getInt('limit', 0);
        $offset = $this->request->getInt('offset', 0);
        $include_nested = $this->request->getBool('include_nested');

        $feeds = $this->_api_get_feeds($cat_id, $unread_only, $limit, $offset, $this->request, $include_nested);

        Response::api($feeds, self::STATUS_OK, $this->seq)->send();
    }

    /**
     * Get list of feed categories.
     *
     * Request parameters:
     *   - unread_only (bool, optional): Only return categories with unread articles
     *   - enable_nested (bool, optional): Return nested category structure
     *   - include_empty (bool, optional): Include empty categories
     *
     * Success response content:
     *   - array<int, array{id: int, title: string, unread: int, order_id?: int}>
     *
     * @return void
     */
    function getCategories(): void {
        $unread_only = $this->request->getBool('unread_only');
        $enable_nested = $this->request->getBool('enable_nested');
        $include_empty = $this->request->getBool('include_empty');

        // TODO do not return empty categories, return Uncategorized and standard virtual cats

        $categories = ORM::for_table('ttrss_feed_categories')
            ->select_many('id', 'title', 'order_id')
            ->select_many_expr([
                'num_feeds' => '(SELECT COUNT(id) FROM ttrss_feeds WHERE ttrss_feed_categories.id IS NOT NULL AND cat_id = ttrss_feed_categories.id)',
                'num_cats' => '(SELECT COUNT(id) FROM ttrss_feed_categories AS c2 WHERE c2.parent_cat = ttrss_feed_categories.id)',
            ])
            ->where('owner_uid', $_SESSION['uid']);

        if ($enable_nested) {
            $categories->where_null('parent_cat');
        }

        $cats = [];

        foreach ($categories->find_many() as $category) {
            if ($include_empty || $category->num_feeds > 0 || $category->num_cats > 0) {
                $unread = Feeds::_get_counters($category->id, true, true);

                if ($enable_nested)
                    $unread += Feeds::_get_cat_children_unread($category->id);

                if ($unread || !$unread_only) {
                    array_push($cats, [
                        'id' => (int) $category->id,
                        'title' => $category->title,
                        'unread' => (int) $unread,
                        'order_id' => (int) $category->order_id,
                    ]);
                }
            }
        }

        foreach ([Feeds::CATEGORY_LABELS, Feeds::CATEGORY_SPECIAL, Feeds::CATEGORY_UNCATEGORIZED] as $cat_id) {
            if ($include_empty || !$this->_is_cat_empty($cat_id)) {
                $unread = Feeds::_get_counters($cat_id, true, true);

                if ($unread || !$unread_only) {
                    array_push($cats, [
                        'id' => $cat_id,
                        'title' => Feeds::_get_cat_title($cat_id, $_SESSION['uid']),
                        'unread' => (int) $unread,
                    ]);
                }
            }
        }

        Response::api($cats, self::STATUS_OK, $this->seq)->send();
    }

    /**
     * Get articles (headlines) from feeds or categories.
     *
     * Request parameters:
     *   - feed_id (string|int): Feed or category ID
     *   - limit (int, optional): Max articles to return (default: 200)
     *   - skip (int, optional): Number of articles to skip (offset)
     *   - filter (string, optional): Article filter pattern
     *   - is_cat (bool, optional): Treat feed_id as category
     *   - show_excerpt (bool, optional): Include article excerpt
     *   - show_content (bool, optional): Include full article content
     *   - view_mode (string, optional): Display mode (all_articles, unread, etc.)
     *   - include_attachments (bool, optional): Include article attachments
     *   - since_id (int, optional): Only return articles newer than this ID
     *   - include_nested (bool, optional): Include child category articles
     *   - sanitize (bool, optional): Sanitize HTML content (default: true)
     *   - force_update (bool, optional): Force feed update before fetching
     *   - has_sandbox (bool, optional): Whether client supports sandbox
     *   - excerpt_length (int, optional): Max excerpt length
     *   - check_first_id (int, optional): Check article starting from this ID
     *   - include_header (bool, optional): Include header metadata
     *   - order_by (string, optional): Sort order
     *   - search (string, optional): Full-text search query
     *
     * Success response content:
     *   - array<int, array{id: int, guid: string, unread: bool, marked: bool, published: bool, updated: int, is_updated: bool, title: string, link: string, feed_id: int, tags: string[], excerpt?: string, content?: string, labels: mixed, feed_title: string, comments_count: int, comments_link: string, always_display_attachments: bool, author: string, score: int, note: string, lang: string, site_url: string, attachments?: array, flavor_image?: string, flavor_stream?: string, flavor_kind?: string}>
     *
     * @return void
     */
    function getHeadlines(): void {
        $feed_id = $this->request->getString('feed_id');

        if (!empty($feed_id) || is_numeric($feed_id)) { // is_numeric for feed_id "0"
            $limit = $this->request->getInt('limit', 0);

            if (!$limit || $limit >= 200) $limit = 200;

            $offset = $this->request->getInt('skip', 0);
            $filter = $this->request->getString('filter');
            $is_cat = $this->request->getBool('is_cat');
            $show_excerpt = $this->request->getBool('show_excerpt');
            $show_content = $this->request->getBool('show_content');
            /* all_articles, unread, adaptive, marked, updated */
            $view_mode = $this->request->getString('view_mode');
            $include_attachments = $this->request->getBool('include_attachments');
            $since_id = $this->request->getInt('since_id', 0);
            $include_nested = $this->request->getBool('include_nested');
            $sanitize_content = $this->request->getBool('sanitize', true);
            $force_update = $this->request->getBool('force_update');
            $has_sandbox = $this->request->getBool('has_sandbox');
            $excerpt_length = $this->request->getInt('excerpt_length', 0);
            $check_first_id = $this->request->getInt('check_first_id', 0);
            $include_header = $this->request->getBool('include_header');

            $_SESSION['hasSandbox'] = $has_sandbox;

            list($override_order, $skip_first_id_check) = Feeds::_order_to_override_query($this->request->getString('order_by'));

            /* do not rely on params below */

            $search = $this->request->getString('search');

            list($headlines, $headlines_header) = $this->_api_get_headlines($feed_id, $limit, $offset,
                $filter, $is_cat, $show_excerpt, $show_content, $view_mode, $override_order,
                $include_attachments, $since_id, $this->request, $search,
                $include_nested, $sanitize_content, $force_update, $excerpt_length, $check_first_id, $skip_first_id_check);

            if ($include_header) {
                Response::api(array($headlines_header, $headlines), self::STATUS_OK, $this->seq)->send();
            } else {
                Response::api($headlines, self::STATUS_OK, $this->seq)->send();
            }
        } else {
            Response::api(array("error" => self::E_INCORRECT_USAGE), self::STATUS_ERR, $this->seq)->send();
        }
    }

    /**
     * Update article flags (marked, published, unread, note, score).
     *
     * Request parameters:
     *   - article_ids (string): Comma-separated list of article IDs
     *   - mode (int): 0=off, 1=on, 2=toggle
     *   - field (int): 0=marked, 1=published, 2=unread, 3=note, 4=score
     *   - data (string, optional): Value for note/score fields
     *
     * Success response content:
     *   - status (string): "OK"
     *   - updated (int): Number of articles updated
     *
     * @return void
     */
    function updateArticle(): void {
        $article_ids = array_filter(explode(",", $this->request->getString('article_ids')));
        $mode = $this->request->getInt('mode');
        $data = $this->request->getString('data');
        $field_raw = $this->request->getInt('field');

        $field = "";
        $additional_fields = "";

        switch ($field_raw) {
            case 0:
                $field = "marked";
                $additional_fields = ",last_marked = NOW()";
                break;
            case 1:
                $field = "published";
                $additional_fields = ",last_published = NOW()";
                break;
            case 2:
                $field = "unread";
                $additional_fields = ",last_read = NOW()";
                break;
            case 3:
                $field = "note";
                break;
            case 4:
                $field = "score";
                break;
        };

        $set_to = match ($mode) {
            0 => 'false',
            1 => 'true',
            2 => "NOT $field",
            default => null,
        };

        if ($field == 'note')
            $set_to = $this->pdo->quote($data);
        elseif ($field == 'score')
            $set_to = (int) $data;

        if ($field && $set_to && count($article_ids) > 0) {

            $article_qmarks = arr_qmarks($article_ids);

            $sth = $this->pdo->prepare("UPDATE ttrss_user_entries SET
                $field = $set_to $additional_fields
                WHERE ref_id IN ($article_qmarks) AND owner_uid = ?");
            $sth->execute([...$article_ids, $_SESSION['uid']]);

            if ($field == 'marked')
                PluginHost::getInstance()->run_hooks(PluginHost::HOOK_ARTICLES_MARK_TOGGLED, $article_ids);

            if ($field == 'published')
                PluginHost::getInstance()->run_hooks(PluginHost::HOOK_ARTICLES_PUBLISH_TOGGLED, $article_ids);

            $num_updated = $sth->rowCount();

            Response::api(array("status" => "OK",
                "updated" => $num_updated), self::STATUS_OK, $this->seq)->send();

        } else {
            Response::api(array("error" => self::E_INCORRECT_USAGE), self::STATUS_ERR, $this->seq)->send();
        }
    }

    /**
     * Get full article details by ID.
     *
     * Request parameters:
     *   - article_id (string): Comma-separated list of article IDs
     *   - sanitize (bool, optional): Sanitize HTML content (default: true)
     *
     * Success response content:
     *   - array<int, array{id: string, guid: string, title: string, link: string, author: string, content: string, lang: string, comments: string, feed_id: string, int_id: int, marked: bool, unread: bool, published: bool, score: int, note: string, labels: array, unread: bool, marked: bool, published: bool, updated: int, feed_title: string, site_url: string, hide_images: bool, attachments: array}>
     *
     * @return void
     */
    function getArticle(): void {
        $article_ids = array_filter(explode(',', $this->request->getString('article_id')));
        $sanitize_content = $this->request->getBool('sanitize', true);

        if (count($article_ids)) {
            $entries = ORM::for_table('ttrss_entries')
                ->table_alias('e')
                ->select_many('e.id', 'e.guid', 'e.title', 'e.link', 'e.author', 'e.content', 'e.lang', 'e.comments',
                    'ue.feed_id', 'ue.int_id', 'ue.marked', 'ue.unread', 'ue.published', 'ue.score', 'ue.note')
                ->select_many_expr([
                    'updated' => 'SUBSTRING_FOR_DATE(updated,1,16)',
                    'feed_title' => '(SELECT title FROM ttrss_feeds WHERE id = ue.feed_id)',
                    'site_url' => '(SELECT site_url FROM ttrss_feeds WHERE id = ue.feed_id)',
                    'hide_images' => '(SELECT hide_images FROM ttrss_feeds WHERE id = feed_id)',
                ])
                ->join('ttrss_user_entries', [ 'ue.ref_id', '=', 'e.id'], 'ue')
                ->where_in('e.id', array_map('intval', $article_ids))
                ->where('ue.owner_uid', $_SESSION['uid'])
                ->find_many();

            $articles = [];

            foreach ($entries as $entry) {
                $article = [
                    'id' => $entry->id,
                    'guid' => $entry->guid,
                    'title' => $entry->title,
                    'link' => $entry->link,
                    'labels' => Article::_get_labels($entry->id),
                    'unread' => self::_param_to_bool($entry->unread),
                    'marked' => self::_param_to_bool($entry->marked),
                    'published' => self::_param_to_bool($entry->published),
                    'comments' => $entry->comments,
                    'author' => $entry->author,
                    'updated' => (int) strtotime($entry->updated ?? ''),
                    'feed_id' => $entry->feed_id,
                    'attachments' => Article::_get_enclosures($entry->id),
                    'score' => (int) $entry->score,
                    'feed_title' => $entry->feed_title,
                    'note' => $entry->note,
                    'lang' => $entry->lang,
                ];

                if ($sanitize_content) {
                    $article['content'] = Sanitizer::sanitize(
                        $entry->content,
                        self::_param_to_bool($entry->hide_images),
                        null, $entry->site_url, null, $entry->id);
                } else {
                    $article['content'] = $entry->content;
                }

                $hook_object = ['article' => &$article];

                PluginHost::getInstance()->chain_hooks_callback(PluginHost::HOOK_RENDER_ARTICLE_API,
                    function ($result) use (&$article) {
                        $article = $result;
                    },
                    $hook_object);

                $article['content'] = DiskCache::rewrite_urls($article['content']);

                array_push($articles, $article);
            }

            Response::api($articles, self::STATUS_OK, $this->seq)->send();
        } else {
            Response::api(['error' => self::E_INCORRECT_USAGE], self::STATUS_ERR, $this->seq)->send();
        }
    }

    /**
     * @see RPC::_make_init_params()
     * @see RPC::_make_runtime_info()
     * @return array<string, array<string, string>|bool|int|string>
     */
    private function _get_config(): array {
        return [
            'custom_sort_types' => $this->_get_custom_sort_types(),
            'daemon_is_running' => file_is_locked('update_daemon.lock'),
            'icons_url' => Config::get_self_url() . '/public.php',
            'num_feeds' => ORM::for_table('ttrss_feeds')
                ->where('owner_uid', $_SESSION['uid'])
                ->count(),
        ];
    }

    function getConfig(): void {
        $config = $this->_get_config();

        Response::api($config, self::STATUS_OK, $this->seq)->send();
    }

    /**
     * Force update a specific feed.
     *
     * Request parameters:
     *   - feed_id (int): Feed ID to update
     *
     * Success response content:
     *   - status (string): "OK"
     *
     * @return void
     */
    function updateFeed(): void {
        $feed_id = $this->request->getInt('feed_id');

        if (!ini_get("open_basedir")) {
            RSSUtils::update_rss_feed($feed_id);
        }

        Response::api(array("status" => "OK"), self::STATUS_OK, $this->seq)->send();
    }

    /**
     * Mark articles as read for a feed or category.
     *
     * Request parameters:
     *   - feed_id (string): Feed or category ID
     *   - is_cat (bool, optional): Treat feed_id as category
     *   - mode (string, optional): Time filter (all, 1day, 1week, 2week; default: all)
     *   - search_query (string, optional): Filter by search query
     *   - search_lang (string, optional): Filter by language
     *
     * Success response content:
     *   - status (string): "OK"
     *
     * @return void
     */
    function catchupFeed(): void {
        $feed_id = $this->request->getString('feed_id');
        $is_cat = $this->request->getBool('is_cat');
        $mode = $this->request->getString('mode', 'all');
        $search_query = $this->request->getString('search_query');
        $search_lang = $this->request->getString('search_lang');

        if (!in_array($mode, ["all", "1day", "1week", "2week"]))
            $mode = "all";

        Feeds::_catchup($feed_id, $is_cat, $this->request, $_SESSION["uid"], $mode, [$search_query, $search_lang]);

        Response::api(array("status" => "OK"), self::STATUS_OK, $this->seq)->send();
    }

    /**
     * Get a user preference value.
     *
     * Request parameters:
     *   - pref_name (string): Preference name to retrieve
     *
     * Success response content:
     *   - value (mixed): The preference value
     *
     * @return void
     */
    function getPref(): void {
        $pref_name = $this->request->getString('pref_name');

        Response::api(array("value" => Prefs::get($pref_name, $_SESSION["uid"], $_SESSION["profile"] ?? null)), self::STATUS_OK, $this->seq)->send();
    }

    /**
     * Get available labels for the current user.
     *
     * Request parameters:
     *   - article_id (int, optional): If provided, includes checked flag for labels assigned to this article
     *
     * Success response content:
     *   - array<int, array{id: int, caption: string, fg_color: string, bg_color: string, checked: bool}>
     *
     * @return void
     */
    function getLabels(): void {
        $article_id = $this->request->getInt('article_id', -1);

        $rv = [];

        $labels = ORM::for_table('ttrss_labels2')
            ->where('owner_uid', $_SESSION['uid'])
            ->order_by_asc('caption')
            ->find_many();

        if ($article_id)
            $article_labels = Article::_get_labels($article_id);
        else
            $article_labels = [];

        foreach ($labels as $label) {
            $checked = false;
            foreach ($article_labels as $al) {
                if (Labels::feed_to_label_id($al[0]) == $label->id) {
                    $checked = true;
                    break;
                }
            }

            array_push($rv, [
                'id' => (int) Labels::label_to_feed_id($label->id),
                'caption' => $label->caption,
                'fg_color' => $label->fg_color,
                'bg_color' => $label->bg_color,
                'checked' => $checked,
            ]);
        }

        Response::api($rv, self::STATUS_OK, $this->seq)->send();
    }

    /**
     * Assign or remove labels from articles.
     *
     * Request parameters:
     *   - article_ids (string): Comma-separated list of article IDs
     *   - label_id (int): Label ID to assign/remove
     *   - assign (bool): True to assign, false to remove
     *
     * Success response content:
     *   - status (string): "OK"
     *   - updated (int): Number of articles updated
     *
     * @return void
     */
    function setArticleLabel(): void {

        $article_ids = explode(",", $this->request->getString('article_ids'));
        $label_id = $this->request->getInt('label_id');
        $assign = $this->request->getBool('assign');

        $label = Labels::find_caption(Labels::feed_to_label_id($label_id), $_SESSION["uid"]);

        $num_updated = 0;

        if ($label) {

            foreach ($article_ids as $id) {

                if ($assign)
                    Labels::add_article((int)$id, $label, $_SESSION["uid"]);
                else
                    Labels::remove_article((int)$id, $label, $_SESSION["uid"]);

                ++$num_updated;

            }
        }

        Response::api(array("status" => "OK",
            "updated" => $num_updated), self::STATUS_OK, $this->seq)->send();

    }

    function index(string $method): void {
        $plugin = PluginHost::getInstance()->get_api_method(strtolower($method));

        if ($plugin && method_exists($plugin, $method)) {
            $reply = $plugin->$method();

            Response::api($reply[1], $reply[0], $this->seq)->send();

        } else {
            Response::api(array("error" => self::E_UNKNOWN_METHOD, "method" => $method), self::STATUS_ERR, $this->seq)->send();
        }
    }

    /**
     * @return array<int, array{'id': int, 'title': string, 'unread': int, 'cat_id': int}>
     */
    private static function _api_get_feeds(int $cat_id, bool $unread_only, int $limit, int $offset, Request $request, bool $include_nested = false): array {
            $feeds = [];

            /* Labels */

            /* API only: -4 (Feeds::CATEGORY_ALL) All feeds, including virtual feeds */
            if ($cat_id == Feeds::CATEGORY_ALL || $cat_id == Feeds::CATEGORY_LABELS) {
                $counters = Counters::get_labels();

                foreach (array_values($counters) as $cv) {
                    $unread = $cv['counter'];

                    if ($unread || !$unread_only) {
                        $row = [
                            'id' => (int) $cv['id'],
                            'title' => $cv['description'],
                            'unread' => $cv['counter'],
                            'cat_id' => Feeds::CATEGORY_LABELS,
                        ];

                        array_push($feeds, $row);
                    }
                }
            }

            /* Virtual feeds */

            foreach (PluginHost::getInstance()->get_feeds(Feeds::CATEGORY_SPECIAL) as $feed) {
                if (!implements_interface($feed['sender'], 'IVirtualFeed'))
                    continue;

                /** @var IVirtualFeed $feed['sender'] */
                $unread = $feed['sender']->get_unread($feed['id']);

                if ($unread || !$unread_only) {
                    $row = [
                        'id' => PluginHost::pfeed_to_feed_id($feed['id']),
                        'title' => $feed['title'],
                        'unread' => $unread,
                        'cat_id' => Feeds::CATEGORY_SPECIAL,
                    ];

                    array_push($feeds, $row);
                }
            }

            if ($cat_id == Feeds::CATEGORY_ALL || $cat_id == Feeds::CATEGORY_SPECIAL) {
                foreach ([Feeds::FEED_STARRED, Feeds::FEED_PUBLISHED, Feeds::FEED_FRESH,
                    Feeds::FEED_ALL, Feeds::FEED_RECENTLY_READ, Feeds::FEED_ARCHIVED] as $i) {
                    $unread = Feeds::_get_counters($i, false, true);

                    if ($unread || !$unread_only) {
                        $title = Feeds::_get_title($i, $_SESSION['uid']);

                        $row = [
                            'id' => $i,
                            'title' => $title,
                            'unread' => $unread,
                            'cat_id' => Feeds::CATEGORY_SPECIAL,
                        ];

                        array_push($feeds, $row);
                    }
                }
            }

            /* Child cats */

            if ($include_nested && $cat_id) {
                $categories = ORM::for_table('ttrss_feed_categories')
                    ->where(['parent_cat' => $cat_id, 'owner_uid' => $_SESSION['uid']])
                    ->order_by_asc('order_id')
                    ->order_by_asc('title')
                    ->find_many();

                foreach ($categories as $category) {
                    $unread = Feeds::_get_counters($category->id, true, true) +
                        Feeds::_get_cat_children_unread($category->id);

                    if ($unread || !$unread_only) {
                        $row = [
                            'id' => (int) $category->id,
                            'title' => $category->title,
                            'unread' => $unread,
                            'is_cat' => true,
                            'order_id' => (int) $category->order_id,
                        ];
                        array_push($feeds, $row);
                    }
                }
            }

            /* Real feeds */

            /* API only: -3 (Feeds::CATEGORY_ALL_EXCEPT_VIRTUAL) All feeds, excluding virtual feeds (e.g. Labels and such) */
            $feeds_obj = ORM::for_table('ttrss_feeds')
                ->select_many('id', 'feed_url', 'cat_id', 'title', 'order_id', 'last_error', 'update_interval')
                ->select_expr('SUBSTRING_FOR_DATE(last_updated,1,19)', 'last_updated')
                ->where('owner_uid', $_SESSION['uid'])
                ->order_by_asc('order_id')
                ->order_by_asc('title');

            if ($limit) $feeds_obj->limit($limit);
            if ($offset) $feeds_obj->offset($offset);

            if ($cat_id != Feeds::CATEGORY_ALL_EXCEPT_VIRTUAL && $cat_id != Feeds::CATEGORY_ALL) {
                $feeds_obj->where_raw('(cat_id = ? OR (? = 0 AND cat_id IS NULL))', [$cat_id, $cat_id]);
            }

            foreach ($feeds_obj->find_many() as $feed) {
                $unread = Feeds::_get_counters($feed->id, false, true);
                $has_icon = Feeds::_has_icon($feed->id);

                if ($unread || !$unread_only) {
                    $row = [
                        'feed_url' => $feed->feed_url,
                        'title' => $feed->title,
                        'id' => (int) $feed->id,
                        'unread' => (int) $unread,
                        'has_icon' => $has_icon,
                        'cat_id' => (int) $feed->cat_id,
                        'last_updated' => (int) strtotime($feed->last_updated ?? ''),
                        'order_id' => (int) $feed->order_id,
                        'last_error' => $feed->last_error,
                        'update_interval' => (int) $feed->update_interval,
                    ];

                    array_push($feeds, $row);
                }
            }

        return $feeds;
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: array<string, mixed>} $headlines, $headlines_header
     */
    private static function _api_get_headlines(int|string $feed_id, int $limit, int $offset,
                string $filter, bool $is_cat, bool $show_excerpt, bool $show_content, ?string $view_mode, string $order,
                bool $include_attachments, int $since_id, Request $request, string $search = "", bool $include_nested = false,
                bool $sanitize_content = true, bool $force_update = false, int $excerpt_length = 100, ?int $check_first_id = null,
                bool $skip_first_id_check = false): array {

            if ($force_update && is_numeric($feed_id) && $feed_id > 0) {
                // Update the feed if required with some basic flood control

                $feed = ORM::for_table('ttrss_feeds')
                    ->select_many('id', 'cache_images')
                    ->select_expr('SUBSTRING_FOR_DATE(last_updated,1,19)', 'last_updated')
                    ->find_one($feed_id);

                if ($feed) {
                    $last_updated = strtotime($feed->last_updated ?? '');
                    $cache_images = self::_param_to_bool($feed->cache_images);

                    if (!$cache_images && time() - $last_updated > 120) {
                        RSSUtils::update_rss_feed($feed_id, true);
                    } else {
                        $feed->last_updated = '1970-01-01';
                        $feed->last_update_started = '1970-01-01';
                        $feed->save();
                    }
                }
            }

            $qfh_ret = [];

            if (!$is_cat && is_numeric($feed_id) && $feed_id < PLUGIN_FEED_BASE_INDEX && $feed_id > LABEL_BASE_INDEX) {
                $pfeed_id = PluginHost::feed_to_pfeed_id($feed_id);

                $handler = PluginHost::getInstance()->get_feed_handler($pfeed_id);

                if ($handler) {
                    $params = array(
                        "feed" => $feed_id,
                        "limit" => $limit,
                        "view_mode" => $view_mode,
                        "cat_view" => $is_cat,
                        "search" => $search,
                        "override_order" => $order,
                        "offset" => $offset,
                        "since_id" => 0,
                        "include_children" => $include_nested,
                        "check_first_id" => $check_first_id,
                        "skip_first_id_check" => $skip_first_id_check
                    );

                    $qfh_ret = $handler->get_headlines($pfeed_id, $params);
                }

            } else {

                $params = array(
                    "feed" => $feed_id,
                    "limit" => $limit,
                    "view_mode" => $view_mode,
                    "cat_view" => $is_cat,
                    "search" => $search,
                    "override_order" => $order,
                    "offset" => $offset,
                    "since_id" => $since_id,
                    "include_children" => $include_nested,
                    "check_first_id" => $check_first_id,
                    "skip_first_id_check" => $skip_first_id_check
                );

                $qfh_ret = Feeds::_get_headlines($params, $request);
            }

            $result = $qfh_ret[0];
            $feed_title = $qfh_ret[1];
            $first_id = $qfh_ret[6];

            $headlines = array();

            $headlines_header = array(
                'id' => $feed_id,
                'first_id' => $first_id,
                'is_cat' => $is_cat);

            if (!is_numeric($result)) {
                while ($line = $result->fetch()) {
                    $line["content_preview"] = truncate_string(strip_tags($line["content"]), $excerpt_length);

                    PluginHost::getInstance()->chain_hooks_callback(PluginHost::HOOK_QUERY_HEADLINES,
                        function ($result) use (&$line) {
                            $line = $result;
                        },
                        $line, $excerpt_length);

                    $is_updated = ($line["last_read"] == "" &&
                        ($line["unread"] != "t" && $line["unread"] != "1"));

                    $tags = explode(",", $line["tag_cache"]);

                    $label_cache = $line["label_cache"];
                    $labels = false;

                    if ($label_cache) {
                        $label_cache = json_decode($label_cache, true);

                        if ($label_cache) {
                            if (($label_cache["no-labels"] ?? 0) == 1)
                                $labels = [];
                            else
                                $labels = $label_cache;
                        }
                    }

                    if (!is_array($labels)) $labels = Article::_get_labels($line["id"]);

                    $headline_row = array(
                        "id" => (int)$line["id"],
                        "guid" => $line["guid"],
                        "unread" => self::_param_to_bool($line["unread"]),
                        "marked" => self::_param_to_bool($line["marked"]),
                        "published" => self::_param_to_bool($line["published"]),
                        "updated" => (int)strtotime($line["updated"] ?? ''),
                        "is_updated" => $is_updated,
                        "title" => $line["title"],
                        "link" => $line["link"],
                        "feed_id" => $line["feed_id"] ? $line['feed_id'] : 0,
                        "tags" => $tags,
                    );

                    $enclosures = Article::_get_enclosures($line['id']);

                    if ($include_attachments)
                        $headline_row['attachments'] = $enclosures;

                    if ($show_excerpt)
                        $headline_row["excerpt"] = $line["content_preview"];

                    if ($show_content) {

                        if ($sanitize_content) {
                            $headline_row["content"] = Sanitizer::sanitize(
                                $line["content"],
                                self::_param_to_bool($line['hide_images']),
                                null, $line["site_url"], null, $line["id"]);
                        } else {
                            $headline_row["content"] = $line["content"];
                        }
                    }

                    // unify label output to ease parsing
                    if (($labels["no-labels"] ?? 0) == 1) $labels = [];

                    $headline_row["labels"] = $labels;

                    $headline_row["feed_title"] = $line["feed_title"] ?? $feed_title;

                    $headline_row["comments_count"] = (int)$line["num_comments"];
                    $headline_row["comments_link"] = $line["comments"];

                    $headline_row["always_display_attachments"] = self::_param_to_bool($line["always_display_enclosures"]);

                    $headline_row["author"] = $line["author"];

                    $headline_row["score"] = (int)$line["score"];
                    $headline_row["note"] = $line["note"];
                    $headline_row["lang"] = $line["lang"];

                    $headline_row["site_url"] = $line["site_url"];

                    if ($show_content) {
                        $hook_object = ["headline" => &$headline_row];

                        list ($flavor_image, $flavor_stream, $flavor_kind) = Article::_get_image($enclosures,
                                                                                                                $line["content"], // unsanitized
                                                                                                                $line["site_url"] ?? "", // could be null if archived article
                                                                                                                $headline_row);

                        $headline_row["flavor_image"] = $flavor_image;
                        $headline_row["flavor_stream"] = $flavor_stream;

                        /* optional */
                        if ($flavor_kind)
                            $headline_row["flavor_kind"] = $flavor_kind;

                        PluginHost::getInstance()->chain_hooks_callback(PluginHost::HOOK_RENDER_ARTICLE_API,
                            function ($result) use (&$headline_row) {
                                $headline_row = $result;
                            },
                            $hook_object);

                        $headline_row["content"] = DiskCache::rewrite_urls($headline_row['content']);
                    }

                    array_push($headlines, $headline_row);
                }
            } else if ($result == -1) {
                $headlines_header['first_id_changed'] = true;
            }

            return array($headlines, $headlines_header);
    }

    function unsubscribeFeed(): void {
        $feed_id = $this->request->getInt('feed_id');

        $feed_exists = ORM::for_table('ttrss_feeds')
            ->where(['id' => $feed_id, 'owner_uid' => $_SESSION['uid']])
            ->count();

        if ($feed_exists) {
            Pref_Feeds::remove_feed($feed_id, $_SESSION['uid']);
            Response::api(['status' => 'OK'], self::STATUS_OK, $this->seq)->send();
        } else {
            Response::api(['error' => self::E_OPERATION_FAILED], self::STATUS_ERR, $this->seq)->send();
        }
    }

    /**
     * Subscribe to an RSS/Atom feed.
     *
     * Request parameters:
     *   - feed_url (string): Feed URL to subscribe to
     *   - category_id (int, optional): Category ID to place feed in
     *   - login (string, optional): Authentication username for protected feeds
     *   - password (string, optional): Authentication password for protected feeds
     *
     * Success response content:
     *   - status (string): Subscription result message
     *
     * @return void
     */
    function subscribeToFeed(): void {
        $feed_url = $this->request->getString('feed_url');
        $category_id = $this->request->getInt('category_id');
        $login = $this->request->getString('login');
        $password = $this->request->getString('password');

        if ($feed_url) {
            $rc = Feeds::_subscribe($feed_url, $category_id, $login, $password);

            Response::api(array("status" => $rc), self::STATUS_OK, $this->seq)->send();
        } else {
            Response::api(array("error" => self::E_INCORRECT_USAGE), self::STATUS_ERR, $this->seq)->send();
        }
    }

    /**
     * Get the full feed tree structure (categories and feeds).
     *
     * Request parameters:
     *   - include_empty (bool, optional): Include empty categories
     *
     * Success response content:
     *   - categories (array): Feed tree data structure
     *
     * @return void
     */
    function getFeedTree(): void {
        $include_empty = $this->request->getBool('include_empty');

        $pf = new Pref_Feeds([...$this->request->all(), 'mode' => 2, 'force_show_empty' => $include_empty]);

        Response::api(array("categories" => $pf->_makefeedtree()), self::STATUS_OK, $this->seq)->send();
    }

    /**
     * Get a feed icon image by ID.
     *
     * Request parameters:
     *   - id (int): Feed icon ID
     *
     * @return void
     */
    function getFeedIcon(): void {
        $id = $this->request->getInt('id');
        $cache = DiskCache::instance('feed-icons');

        if ($cache->exists((string)$id)) {
            $cache->send((string)$id);
            return;
        } else {
            Response::api(array("error" => self::E_NOT_FOUND), self::STATUS_ERR, $this->seq)->send();
        }
    }

    // only works for labels or uncategorized for the time being
    private function _is_cat_empty(int $id): bool {
        if ($id == Feeds::CATEGORY_LABELS) {
            $label_count = ORM::for_table('ttrss_labels2')
                ->where('owner_uid', $_SESSION['uid'])
                ->count();

            return $label_count == 0;
        } else if ($id == Feeds::CATEGORY_UNCATEGORIZED) {
            $uncategorized_count = ORM::for_table('ttrss_feeds')
                ->where_null('cat_id')
                ->where('owner_uid', $_SESSION['uid'])
                ->count();

            return $uncategorized_count == 0;
        }

        return false;
    }

    /** @return array<string, string>  */
    private function _get_custom_sort_types(): array {
        $ret = [];

        PluginHost::getInstance()->run_hooks_callback(PluginHost::HOOK_HEADLINES_CUSTOM_SORT_MAP, function ($result) use (&$ret) {
            foreach ($result as $sort_value => $sort_title) {
                $ret[$sort_value] = $sort_title;
            }
        });

        return $ret;
    }
}
