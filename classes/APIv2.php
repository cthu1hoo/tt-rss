<?php
/**
 * APIv2 handler — RESTful wrapper over existing tt-rss backend logic.
 *
 * Routes through RouterRegistry_Backend wildcard `api_v2/*` → catchall().
 * All private handler methods delegate to existing API/Feeds/Article helpers.
 * No business-logic duplication.
 *
 * Response format: {"status": 0|1, "content": ...} (same as v1).
 * Auth: session_id via X-Session-ID header (required for non-public endpoints).
 *
 * Parameter resolution: all handlers use ->request() (query string + form-encoded POST).
 * POST/PATCH body readers (->fromBody()) accept JSON or form-encoded body,
 * falling back: JSON -> urlencoded body.
 */
#[\CsrfIgnored]
class APIv2 extends Handler {

    /**
     * Parse REST path and dispatch to resource handlers.
     *
     * @param string $path The path after "api_v2/" (e.g. "feeds/123/articles")
     */
    function catchall(string $path): void {

        $parts = explode('/', $path);

        // Convert all empty string elements to null
        $parts = array_map(fn($value) => $value === '' ? null : $value, $parts);

        $resource = $parts[0];
        $id       = $parts[1] ?? null;
        $sub      = $parts[2] ?? null;
        $subId    = $parts[3] ?? null;

        // Block requests explicitly initiated by a web browser environment
        if (isset($_SERVER['HTTP_SEC_FETCH_MODE'])) {
            Response::api(array("error" => API::E_ACCESS_DENIED), API::STATUS_ERR, -1, 0, 401)
                ->send();
            return;
        }

        // HTTP method: $_SERVER for proxied requests, $_GET['_method'] for dev fallback
        $method = $_SERVER['REQUEST_METHOD'] ?? ($_GET['_method'] ?? 'GET');

        $isPublic = $this->isPublicEndpoint($resource, $id, $sub, $subId);

        // Auth check — skip for public endpoints
        if (!$isPublic) {
            $sessionId = $_SERVER['HTTP_X_SESSION_ID'] ?? null;

            if ($sessionId) {
                session_id($sessionId);
                session_start();
            }

            if (!$sessionId || empty($_SESSION['uid'])) {
                // If a session was somehow started via cookie/auto-start, wipe it out
                if (session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION = [];
                    session_destroy();
                }

                $this->error(API::E_NOT_LOGGED_IN, 401);
                return;
            }
        }

        // Dispatch to the appropriate handler
        match ($resource) {
            'auth' => $this->handleAuth($method, $id, $sub),
            'feeds' => $this->handleFeeds($method, $id, $sub),
            'categories' => $this->handleCategories($method, $id, $sub),
            'articles' => $this->handleArticles($method, $id, $sub, $subId),
            'labels' => $this->handleLabels($method, $id, $sub),
            'unread' => $this->handleUnread($method),
            'counters' => $this->handleCounters($method),
            'feed-tree' => $this->handleFeedTree($method),
            'version' => $this->handleVersion($method),
            'config' => $this->handleConfig($method),
            'preferences' => $this->handlePreferences($method, $id, $sub),
            default => $this->error(API::E_UNKNOWN_METHOD, 404),
        };
    }

    /**
     * Check if a handler method is public.
     */
    private function isPublicEndpoint(string $resource, ?string $id, ?string $sub, ?string $subId): bool {
        return $resource === "auth" && in_array($id, ["login", "session"]);
    }

    // ── New declarative routing (not yet wired up) ─────────────────────

    /**
     * Route table: "METHOD /path" → handler method name.
     * Path params: {id} is a placeholder for the second segment.
     * Handlers receive $parts (array of path segments) and extract what they need.
     */
    private array $routes = [
        // ── Auth ──────────────────────────────────────────────
        'POST /auth/login'         => 'authLogin',
        'POST /auth/logout'        => 'authLogout',
        'GET /auth/session'        => 'authSession',

        // ── Feeds ─────────────────────────────────────────────
        'GET /feeds'               => 'feedsList',
        'POST /feeds'              => 'feedsCreate',
        'GET /feeds/{id}'          => 'feedGet',
        'PATCH /feeds/{id}'        => 'feedUpdateProperties',
        'DELETE /feeds/{id}'       => 'feedDelete',
        'POST /feeds/{id}/update'  => 'feedRefresh',
        'PATCH /feeds/{id}/catchup'=> 'feedCatchup',

        // ── Categories ────────────────────────────────────────
        'GET /categories'          => 'categoriesList',
        'POST /categories'         => 'categoryCreate',
        'GET /categories/{id}'     => 'categoryGet',
        'PATCH /categories/{id}'   => 'categoryUpdate',
        'DELETE /categories/{id}'  => 'categoryDelete',

        // ── Articles ──────────────────────────────────────────
        'GET /articles'            => 'articlesList',
        'PATCH /articles'          => 'articlesUpdate',
        'GET /articles/{id}'       => 'articleGet',
        'PATCH /articles/{id}/unread'      => 'articleFlag',
        'PATCH /articles/{id}/marked'      => 'articleFlag',
        'PATCH /articles/{id}/published'   => 'articleFlag',
        'PATCH /articles/{id}/note'        => 'articleNote',
        'PATCH /articles/{id}/score'       => 'articleScore',

        // ── Labels ────────────────────────────────────────────
        'GET /labels'              => 'labelsList',
        'POST /labels/{id}/articles'   => 'labelAssign',
        'DELETE /labels/{id}/articles' => 'labelDelete',

        // ── Simple (collection-level only) ────────────────────
        'GET /unread'              => 'handleUnread',
        'GET /counters'            => 'handleCounters',
        'GET /feed-tree'           => 'handleFeedTree',
        'GET /version'             => 'handleVersion',
        'GET /config'              => 'handleConfig',

        // ── Preferences ───────────────────────────────────────
        'GET /preferences/{id}'    => 'handlePreferences',
    ];

    /**
     * Dispatch $path → handler via $routes table.
     *
     * @param string $path The path after "api_v2/" (same as catchall's $path)
     */
    private function dispatch(string $path): void {
        $parts = explode('/', $path);
        $parts = array_map(fn($v) => $v === '' ? null : $v, $parts);

        // Build lookup key: "METHOD /resource[/id[/sub[/subId]]]"
        $method = $_SERVER['REQUEST_METHOD'] ?? ($_GET['_method'] ?? 'GET');
        $pathKey = implode('/', array_filter($parts, fn($v) => $v !== null));
        $lookupKey = "$method /$pathKey";

        $handler = $this->routes[$lookupKey] ?? null;

        if (!$handler) {
            $this->error(API::E_UNKNOWN_METHOD, 404);
            return;
        }

        // Call handler with $parts; each handler extracts what it needs
        $this->$handler($parts);
    }

    // ─── Auth ──────────────────────────────────────────────────────────

    private function handleAuth(string $method, ?string $id, ?string $sub): void {
        match ($method) {
            'POST' => match ($id) {
                'login' => $this->authLogin(),
                'logout' => $this->authLogout(),
                default => $this->error(API::E_UNKNOWN_METHOD, 404),
            },
            'GET' => match ($id) {
                'session' => $this->authSession(),
                default => $this->error(API::E_UNKNOWN_METHOD, 404),
            },
            default => $this->methodNotAllowed(),
        };
    }

    /**
     * POST /api/v2/auth/login — authenticate and start session.
     *
     * Body (JSON or form-encoded POST, fallback: JSON -> urlencoded):
     * string $user     Username (required)
     * string $password Password (required)
     */
    private function authLogin(): void {
        if (session_status() == PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        session_start();

        $body = $this->request->fromBody();

        $login = $body->getString('user');
        $password = $body->getString('password');

        if ($uid = UserHelper::find_user_by_login($login)) {
            if (Prefs::get(Prefs::ENABLE_API_ACCESS, $uid)) {
                if (UserHelper::authenticate($login, $password, false, Auth_Base::AUTH_SERVICE_API)) {
                    UserHelper::load_user_plugins($_SESSION['uid']);

                    Response::api(array(
                        "session_id" => session_id(),
                        "api_level" => API::API_LEVEL,
                    ), API::STATUS_OK)->send();
                    return;
                }
            }
        }

        $this->error(API::E_LOGIN_ERROR, 401);
    }

    /**
     * POST /api/v2/auth/logout — end session.
     */
    private function authLogout(): void {
        UserHelper::logout();
        Response::api([], API::STATUS_OK)->send();
    }

    private function authSession(): void {
        Response::api(
            array("status" => ($_SESSION["uid"] ?? '') ? API::STATUS_OK : API::STATUS_ERR),
            API::STATUS_OK
        )->send();
    }

    // ─── Feeds ─────────────────────────────────────────────────────────

    private function handleFeeds(string $method, ?string $id, ?string $sub): void {
        if (!$id) {
            match ($method) {
                'GET'   => $this->feedsList(),
                'POST'  => $this->feedsCreate(),
                default => $this->methodNotAllowed(),
            };
            return;
        }

        match ([$method, $sub]) {
            ['GET',    null]      => $this->feedGet($id),
            ['PATCH',  null]      => $this->feedUpdateProperties($id),
            ['DELETE', null]      => $this->feedDelete($id),

            ['POST',   'update']  => $this->feedRefresh($id),
            ['PATCH',  'catchup'] => $this->feedCatchup($id),

            // This catches invalid methods on valid paths, and entirely invalid paths
            default               => $this->handleFeedError($sub),
        };
    }

    private function handleFeedError(?string $sub): void {
        // If they typed a sub-resource that exists on other methods, return 405
        if (in_array($sub, ['update', 'catchup'], true)) {
            $this->methodNotAllowed();
            return;
        }
        // If they typed /feeds/123/something-completely-wrong, return 404
        $this->notFound();
    }


    /**
     * GET /api/v2/feeds — list feeds. Unless cat_id is specified, returns flat list of all feeds except
     * for virtual feeds (Feeds::CATEGORY_ALL_EXCEPT_VIRTUAL).
     *
     * Parameters (query string):
     * int   $cat_id         Filter by category ID
     * bool  $unread_only    Only include feeds with unread articles
     * int   $limit          Max feeds to return (default 0 = no limit)
     * int   $offset         Offset for pagination (default 0)
     * bool  $include_nested Include nested subcategories
     * @todo feedsList passes $this->request to API::_api_get_feeds() which may
     *       read additional parameters not documented here.
     */
    private function feedsList(): void {
        $cat_id = $this->request->getString('cat_id');

        if ($cat_id === '')
            $cat_id = Feeds::CATEGORY_ALL_EXCEPT_VIRTUAL;

        $unread_only = $this->request->getBool('unread_only');
        $limit = $this->request->getInt('limit', 0);
        $offset = $this->request->getInt('offset', 0);
        $include_nested = $this->request->getBool('include_nested');

        $feeds = API::_api_get_feeds(
            $cat_id, $unread_only, $limit, $offset,
            $this->request, $include_nested
        );

        Response::api($feeds, API::STATUS_OK)->send();
    }

    /**
     * GET /api/v2/feeds/{id} — get feed details.
     *
     * Path parameters:
     * @param string $feed_id Feed ID (required)
     */
    private function feedGet(string $feed_id): void {
        $feed = ORM::for_table('ttrss_feeds')
            ->where(['id' => (int) $feed_id, 'owner_uid' => $_SESSION['uid']])
            ->find_one();

        if (!$feed) {
            $this->error(API::E_NOT_FOUND, 404);
            return;
        }

        $unread = Feeds::_get_counters($feed->id, false, true);
        $has_icon = Feeds::_has_icon($feed->id);

        Response::api(array(
            'id' => (int) $feed->id,
            'feed_url' => $feed->feed_url,
            'title' => $feed->title,
            'unread' => (int) $unread,
            'has_icon' => $has_icon,
            'cat_id' => (int) $feed->cat_id,
            'last_updated' => $feed->last_updated ?? '',
            'order_id' => (int) $feed->order_id,
            'last_error' => $feed->last_error,
            'update_interval' => (int) $feed->update_interval,
        ), API::STATUS_OK)->send();
    }

    /**
     * POST /api/v2/feeds — subscribe to a feed.
     *
     * Parameters (form-encoded POST):
     * string $feed_url       Feed URL (required)
     * int    $category_id    Target category ID
     * string $login          Feed username (if auth required)
     * string $password       Feed password (if auth required)
     *
     * Response: {"status": true/false}
     */
    private function feedsCreate(): void {
        $feed_url = $this->request->getString('feed_url');
        $category_id = $this->request->getInt('category_id');
        $login = $this->request->getString('login');
        $password = $this->request->getString('password');

        if (!$feed_url) {
            $this->error(API::E_INCORRECT_USAGE, 400);
            return;
        }

        $rc = Feeds::_subscribe($feed_url, $category_id, $login, $password);

        Response::api($rc, API::STATUS_OK)->send();
    }

    /**
     * PATCH /api/v2/feeds/{id} — update feed properties.
     *
     * Body (JSON or form-encoded POST, fallback: JSON -> urlencoded —
     * only fields present are updated):
     * int    $category_id     New category ID
     * int    $update_interval New update interval in seconds
     * string $title           New feed title
     * string $feed_url        New feed URL
     * string $login           New username
     * string $password        New password
     */
    private function feedUpdateProperties(string $feed_id): void {
        $body = $this->request->fromBody();

        $feed = ORM::for_table('ttrss_feeds')
            ->where(['id' => (int) $feed_id, 'owner_uid' => $_SESSION['uid']])
            ->find_one();

        if (!$feed) {
            $this->error(API::E_NOT_FOUND, 404);
            return;
        }

        $updated = false;

        if ($body->has('category_id')) {
            // falsy leads to Uncategorized is a special case (null)
            $feed->cat_id = $body->getInt('category_id') ? $body->getInt('category_id') : null;
            $updated = true;
        }
        if ($body->has('update_interval')) {
            $feed->update_interval = $body->getInt('update_interval');
            $updated = true;
        }
        if ($body->has('title')) {
            $feed->title = $body->getString('title');
            $updated = true;
        }
        if ($body->has('feed_url')) {
            $feed->feed_url = $body->getString('feed_url');
            $updated = true;
        }
        if ($body->has('login')) {
            $feed->auth_login = $body->getString('login');
            $updated = true;
        }
        if ($body->has('password')) {
            $feed->auth_pass = $body->getString('password');
            $updated = true;
        }

        if ($updated) {
            $feed->save();
        }

        Response::api(array("updated" => $updated), API::STATUS_OK)->send();
    }

    /**
     * POST /api/v2/feeds/{id} — refresh a feed.
     *
     * Path parameters:
     * @param string $feed_id Feed ID (required)
     */
    private function feedRefresh(string $feed_id): void {
        // Check feed exists and belongs to user
        $feed = ORM::for_table('ttrss_feeds')
            ->where(['id' => (int) $feed_id, 'owner_uid' => $_SESSION['uid']])
            ->find_one();

        if (!$feed) {
            $this->error(API::E_NOT_FOUND, 404);
            return;
        }

        RSSUtils::update_rss_feed((int) $feed_id);

        Response::api([], API::STATUS_OK)->send();
    }

    /**
     * DELETE /api/v2/feeds/{id} — delete a feed.
     *
     * Path parameters:
     * @param string $feed_id Feed ID (required)
     */
    private function feedDelete(string $feed_id): void {
        $feed_exists = ORM::for_table('ttrss_feeds')
            ->where(['id' => (int) $feed_id, 'owner_uid' => $_SESSION['uid']])
            ->count();

        if ($feed_exists) {
            Pref_Feeds::remove_feed((int) $feed_id, $_SESSION['uid']);
            Response::api([], API::STATUS_OK)->send();
        } else {
            $this->error(API::E_OPERATION_FAILED, 400);
        }
    }

    /**
     * PATCH /api/v2/feeds/{id}/catchup — mark articles as read.
     *
     * Body (JSON or form-encoded POST, fallback: JSON -> urlencoded):
     * string $mode          Catchup mode: "all", "1day", "1week", "2week" (default "all")
     * string $search_query  Filter articles by search query before catching up
     * string $search_lang   Language for search query (must be given if search_query is set)
     */
    private function feedCatchup(string $feed_id): void {
        $body = $this->request->fromBody();

        $mode = $body->getString('mode', 'all');
        $search_query = $body->getString('search_query');
        $search_lang = $body->getString('search_lang');

        if (!in_array($mode, ["all", "1day", "1week", "2week"])) {
            $mode = "all";
        }

        $res = Feeds::_catchup(
            $feed_id, false, $_SESSION["uid"],
            $mode, [$search_query, $search_lang]
        );

        Response::api(["updated" => $res], API::STATUS_OK)->send();
    }

    // ─── Categories ────────────────────────────────────────────────────

    private function handleCategories(string $method, ?string $id, ?string $sub): void {
        // truthy is not enough here because uncategorized is '0' which is falsy
        if ($id || $id === '0') {
            match ($method) {
                'GET' => $this->categoryGet($id),
                'PATCH' => $this->categoryUpdate($id),
                'DELETE' => $this->categoryDelete($id),
                default => $this->methodNotAllowed(),
            };
        } else {
            match ($method) {
                'GET' => $this->categoriesList(),
                'POST' => $this->categoryCreate(),
                default => $this->methodNotAllowed(),
            };
        }
    }

    /**
     * GET /api/v2/categories — list categories.
     *
     * Parameters (query string):
     * bool $unread_only   Only include categories with unread articles
     * bool $include_empty Include empty categories (defaults to true)
     */
    private function categoriesList(): void {
        $unread_only = $this->request->getBool('unread_only');
        $include_empty = $this->request->getBool('include_empty', true);

        $categories = ORM::for_table('ttrss_feed_categories')
            ->select_many('id', 'title', 'order_id')
            ->select_many_expr([
                'num_feeds' => '(SELECT COUNT(id) FROM ttrss_feeds WHERE ttrss_feed_categories.id IS NOT NULL AND cat_id = ttrss_feed_categories.id)',
                'num_cats' => '(SELECT COUNT(id) FROM ttrss_feed_categories AS c2 WHERE c2.parent_cat = ttrss_feed_categories.id)',
            ])
            ->where('owner_uid', $_SESSION['uid'])
            ->find_many();

        $cats = [];

        foreach ($categories as $category) {
            if ($include_empty || $category->num_feeds > 0 || $category->num_cats > 0) {
                $unread = Feeds::_get_counters($category->id, true, true);
                $unread += Feeds::_get_cat_children_unread($category->id);

                if ($unread || !$unread_only) {
                    $cats[] = [
                        'id' => (int) $category->id,
                        'title' => $category->title,
                        'unread' => (int) $unread,
                        'order_id' => (int) $category->order_id,
                    ];
                }
            }
        }

        // Add virtual categories
        foreach ([Feeds::CATEGORY_LABELS, Feeds::CATEGORY_SPECIAL, Feeds::CATEGORY_UNCATEGORIZED] as $cat_id) {
            if ($include_empty || !$this->_is_cat_empty($cat_id)) {
                $unread = Feeds::_get_counters($cat_id, true, true);
                if ($unread || !$unread_only) {
                    $cats[] = [
                        'id' => $cat_id,
                        'title' => Feeds::_get_cat_title($cat_id, $_SESSION['uid']),
                        'unread' => (int) $unread,
                    ];
                }
            }
        }

        Response::api($cats, API::STATUS_OK)->send();
    }

    /**
     * GET /api/v2/categories/{id} — get category details.
     *
     * Path parameters:
     * string $cat_id Category ID (required); '0' for uncategorized
     */
    private function categoryGet(string $cat_id): void {
        if ($cat_id !== '0') {
            $category = ORM::for_table('ttrss_feed_categories')
                ->where(['id' => (int) $cat_id, 'owner_uid' => $_SESSION['uid']])
                ->find_one();

            if (!$category) {
                $this->error(API::E_NOT_FOUND, 404);
                return;
            }

            $unread = Feeds::_get_counters($category->id, true, true);
            $unread += Feeds::_get_cat_children_unread($category->id);

            Response::api(array(
                'id' => (int) $category->id,
                'title' => $category->title,
                'unread' => (int) $unread,
                'order_id' => (int) $category->order_id,
            ), API::STATUS_OK)->send();
        } else {
            $unread = Feeds::_get_counters(0, true, true);

            Response::api(array(
                'id' => 0,
                'title' => __("Uncategorized"),
                'unread' => (int) $unread,
                'order_id' => (int) 0,
            ), API::STATUS_OK)->send();
        }
    }

    /**
     * POST /api/v2/categories — create a category.
     *
     * Parameters (form-encoded POST):
     * string $title Category title (required)
     */
    private function categoryCreate(): void {
        $title = $this->request->getString('title');

        if (!$title) {
            $this->error(API::E_INCORRECT_USAGE, 400);
            return;
        }

        if (Feeds::_add_cat($title, $_SESSION['uid'])) {
            // _add_cat returns bool, but we need the ID. Query it back.
            $cat = ORM::for_table('ttrss_feed_categories')
                ->where(['owner_uid' => $_SESSION['uid'], 'title' => $title])
                ->order_by_desc('id')
                ->find_one();
            Response::api(array('id' => (int) $cat->id), API::STATUS_OK)->send();
        } else {
            $this->error(API::E_OPERATION_FAILED, 400);
        }
    }

    /**
     * PATCH /api/v2/categories/{id} — update a category.
     *
     * Body (JSON or form-encoded POST, fallback: JSON -> urlencoded —
     * only if present):
     * string $title New category title
     */
    private function categoryUpdate(string $cat_id): void {
        $body = $this->request->fromBody();

        // allow for setting empty title but not default to it
        $title = $body->has('title') ? $body->getString('title') : null;

        $category = ORM::for_table('ttrss_feed_categories')
            ->where(['id' => (int) $cat_id, 'owner_uid' => $_SESSION['uid']])
            ->find_one();

        if (!$category) {
            $this->error(API::E_NOT_FOUND, 404);
            return;
        }

        if ($title !== null) {
            $category->title = $title;
            $category->save();
        }

        Response::api([], API::STATUS_OK)->send();
    }

    /**
     * DELETE /api/v2/categories/{id} — delete a category.
     *
     * Path parameters:
     * @param string $cat_id Category ID (required)
     */
    private function categoryDelete(string $cat_id): void {

        if (Feeds::_remove_cat((int) $cat_id, $_SESSION["uid"])) {
            Response::api([], API::STATUS_OK)->send();
        } else {
            $this->error(API::E_NOT_FOUND, 404);
        }
    }

    // ─── Articles ──────────────────────────────────────────────────────

    private function handleArticles(string $method, ?string $id, ?string $sub, ?string $subId): void {
        if ($id && $sub) {
            // /articles/{id}/unread, /articles/{id}/marked, /articles/{id}/published
            match ($sub) {
                'unread', 'marked', 'published' => $this->articleFlag($id, $sub),
                'note' => $this->articleNote($id),
                'score' => $this->articleScore($id),
                default => $this->error(API::E_UNKNOWN_METHOD, 404),
            };
        } elseif ($id) {
            match ($method) {
                'GET' => $this->articleGet($id),
                default => $this->methodNotAllowed(),
            };
        } else {
            match ($method) {
                'GET' => $this->articlesList(),
                'PATCH' => $this->articlesUpdate(),
                default => $this->methodNotAllowed(),
            };
        }
    }

    /**
     * GET /api/v2/articles — list articles from feed.
     *
     * Parameters (query string):
     * string $feed_id             Either ID of a feed/virtual feed/category (integer)
     *                             or tag (string) - defaults to all articles if not given
     * bool   $is_cat              If feed_id refers to the category
     * int    $limit               Max articles (default 200, capped)
     * int    $offset              Skip N articles (default 0)
     * string $filter              Article filter pattern
     * string $view_mode           "unread", "marked", "updated", or empty
     * int    $since_id            Articles newer than ID (default 0)
     * string $search              Full-text search
     * bool   $include_attachments Include article attachments
     * bool   $include_nested      Include nested feed data
     * bool   $sanitize            Sanitize content (default true)
     * bool   $show_excerpt        Show article excerpt
     * bool   $show_content        Show full article content
     * string $order               Sort order
     * @todo articlesList passes $this->request to API::_api_get_headlines() which may
     *       read additional parameters not documented here.
     */
    private function articlesList(): void {

        $feed_id = $this->request->getString('feed_id');

        if ($feed_id === '')
            $feed_id = Feeds::FEED_ALL;

        $limit = min(200, $this->request->getInt('limit', 200));
        $offset = $this->request->getInt('offset', 0);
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
        $search = $this->request->getString('search');

        $_SESSION['hasSandbox'] = $has_sandbox;

        list($override_order, $skip_first_id_check) = Feeds::_order_to_override_query($this->request->getString('order_by'));

        list($headlines, $headlines_header) = API::_api_get_headlines($feed_id, $limit, $offset,
            $filter, $is_cat, $show_excerpt, $show_content, $view_mode, $override_order,
            $include_attachments, $since_id, $this->request, $search,
            $include_nested, $sanitize_content, $force_update, $excerpt_length, $check_first_id, $skip_first_id_check);

        if ($include_header) {
            Response::api(array($headlines_header, $headlines), API::STATUS_OK)->send();
        } else {
            Response::api($headlines, API::STATUS_OK)->send();
        }
    }

    /**
     * GET /api/v2/articles/{id} — get article(s) by ID.
     *
     * Path parameters:
     * @param string $article_id Article ID(s), comma-separated (required)
     *
     * Query parameters:
     * bool $sanitize Sanitize content (default true)
     */
    private function articleGet(string $article_id): void {
        $article_ids = array_filter(explode(',', $article_id));
        $sanitize_content = $this->request->getBool('sanitize', true);

        if (!count($article_ids)) {
            $this->error(API::E_INCORRECT_USAGE, 400);
            return;
        }

        $entries = ORM::for_table('ttrss_entries')
            ->table_alias('e')
            ->select_many(
                'e.id', 'e.guid', 'e.title', 'e.link', 'e.author',
                'e.content', 'e.lang', 'e.comments',
                'ue.feed_id', 'ue.int_id', 'ue.marked', 'ue.unread',
                'ue.published', 'ue.score', 'ue.note'
            )
            ->select_many_expr([
                'updated' => 'SUBSTRING_FOR_DATE(updated,1,16)',
                'feed_title' => '(SELECT title FROM ttrss_feeds WHERE id = ue.feed_id)',
                'site_url' => '(SELECT site_url FROM ttrss_feeds WHERE id = ue.feed_id)',
                'hide_images' => '(SELECT hide_images FROM ttrss_feeds WHERE id = feed_id)',
            ])
            ->join('ttrss_user_entries', ['ue.ref_id', '=', 'e.id'], 'ue')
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
                'unread' => API::_param_to_bool($entry->unread),
                'marked' => API::_param_to_bool($entry->marked),
                'published' => API::_param_to_bool($entry->published),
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
                    API::_param_to_bool($entry->hide_images),
                    null, $entry->site_url, null, $entry->id
                );
            } else {
                $article['content'] = $entry->content;
            }

            $articles[] = $article;
        }

        Response::api($articles, API::STATUS_OK)->send();
    }

    /**
     * PATCH /api/v2/articles — batch update article flags.
     *
     * Body (JSON or form-encoded POST, fallback: JSON -> urlencoded —
     * only fields present are applied):
     * int[]  $ids       Article IDs to update (required)
     * bool   $marked    Set marked flag
     * bool   $unread    Set unread flag
     * bool   $published Set published flag
     * string $note      Set article note
     * int    $score     Set article score
     * @todo articlesUpdate passes $this->request to API::_api_get_headlines() which may
     *       read additional parameters not documented here.
     */
    private function articlesUpdate(): void {
        $body = $this->request->fromBody();

        $ids = $body->getArray('ids', []);
        $ids = array_map('intval', $ids);

        if (!count($ids)) {
            $this->error(API::E_INCORRECT_USAGE, 400);
            return;
        }

        $total_updated = 0;

        // Apply each present field
        if ($body->has('marked')) {
            $mode = $body->getBool('marked') ? 1 : 0;
            $total_updated += $this->updateArticleField($ids, 0, $mode);
        }
        if ($body->has('unread')) {
            $mode = $body->getBool('unread') ? 1 : 0;
            $total_updated += $this->updateArticleField($ids, 2, $mode);
        }
        if ($body->has('published')) {
            $mode = $body->getBool('published') ? 1 : 0;
            $total_updated += $this->updateArticleField($ids, 1, $mode);
        }
        if ($body->has('note')) {
            $this->updateArticleFieldNote($ids, $body->getString('note'));
            $total_updated = count($ids);
        }
        if ($body->has('score')) {
            $this->updateArticleFieldScore($ids, $body->getInt('score'));
            $total_updated = count($ids);
        }

        Response::api(array("updated" => $total_updated), API::STATUS_OK)->send();
    }

    /**
     * Update a single boolean flag on multiple articles.
     *
     * @param int[] $ids
     * @param int $field 0=marked, 1=published, 2=unread
     * @param int $mode 0=off, 1=on
     */
    private function updateArticleField(array $ids, int $field, int $mode): int {
        $field_names = [0 => 'marked', 1 => 'published', 2 => 'unread'];

        if (!array_key_exists($field, $field_names) || $mode < 0 || $mode > 1) {
            return 0;
        }

        $field_name = $field_names[$field];

        $set_to = $mode ? 'true' : 'false';
        $additional_fields = '';

        if ($field_name === 'marked') {
            $additional_fields = ',last_marked = NOW()';
        } elseif ($field_name === 'published') {
            $additional_fields = ',last_published = NOW()';
        } elseif ($field_name === 'unread') {
            $additional_fields = ',last_read = NOW()';
        }

        $article_qmarks = arr_qmarks($ids);

        $sth = $this->pdo->prepare("UPDATE ttrss_user_entries SET
            $field_name = $set_to $additional_fields
            WHERE ref_id IN ($article_qmarks) AND owner_uid = ?");
        $sth->execute([...$ids, $_SESSION['uid']]);

        return $sth->rowCount();
    }

    /**
     * @param int[] $ids
     */
    private function updateArticleFieldNote(array $ids, string $note): int {
        $article_qmarks = arr_qmarks($ids);

        $sth = $this->pdo->prepare("UPDATE ttrss_user_entries SET
            note = ?
            WHERE ref_id IN ($article_qmarks) AND owner_uid = ?");
        $sth->execute([$note, ...$ids, $_SESSION['uid']]);

        return $sth->rowCount();
    }

    /**
     * @param int[] $ids
     */
    private function updateArticleFieldScore(array $ids, int $score): int {
        $article_qmarks = arr_qmarks($ids);

        $sth = $this->pdo->prepare("UPDATE ttrss_user_entries SET
            score = ?
            WHERE ref_id IN ($article_qmarks) AND owner_uid = ?");
        $sth->execute([$score, ...$ids, $_SESSION['uid']]);

        return $sth->rowCount();
    }

    /**
     * PATCH /api/v2/articles/{id}/{flag} — toggle a single article flag.
     *
     * Path parameters:
     * @param string $article_id Article ID (required)
     * @param string $flag       Flag type: "unread", "marked", or "published"
     *
     * Body (JSON or form-encoded POST, fallback: JSON -> urlencoded):
     * bool $value Flag value (true/false)
     */
    private function articleFlag(string $article_id, string $flag): void {
        $body = $this->request->fromBody();
        $value = $body->getBool('value');

        $field_map = [
            'unread' => 2,
            'marked' => 0,
            'published' => 1,
        ];

        $field = $field_map[$flag] ?? null;
        if ($field === null) {
            $this->error(API::E_INCORRECT_USAGE, 400);
            return;
        }

        $mode = $value ? 1 : 0;
        $updated = $this->updateArticleField([(int) $article_id], $field, $mode);

        Response::api(array("updated" => $updated), API::STATUS_OK)->send();
    }

    /**
     * PATCH /api/v2/articles/{id}/note — set article note.
     *
     * Body (JSON or form-encoded POST, fallback: JSON -> urlencoded):
     * string $value Note text
     */
    private function articleNote(string $article_id): void {
        $body = $this->request->fromBody();
        $note = $body->has('value') ? $body->getString('value') : null;

        if ($note !== null) {
            $res = $this->updateArticleFieldNote([(int) $article_id], (string) $note);
            Response::api(array("updated" => $res), API::STATUS_OK)->send();
        } else {
            $this->error(API::E_INCORRECT_USAGE, 400);
        }
    }

    /**
     * PATCH /api/v2/articles/{id}/score — set article score.
     *
     * Body (JSON or form-encoded POST, fallback: JSON -> urlencoded):
     * int $value Score value
     */
    private function articleScore(string $article_id): void {
        $body = $this->request->fromBody();
        $score = $body->has('value') ? $body->getInt('value', 0) : null;

        if ($score !== null) {
            $res = $this->updateArticleFieldScore([(int) $article_id], $score);
            Response::api(array("updated" => $res), API::STATUS_OK)->send();
        } else {
            $this->error(API::E_INCORRECT_USAGE, 400);
        }
    }

    // ─── Labels ────────────────────────────────────────────────────────

    /** Label IDs are accepted AND returned in feed format i.e. negative integers;
     * Positive IDs are internal indexing for the database
     *
     * @see Labels::label_to_feed_id()
     * @see Labels::feed_to_label_id()
    */
    private function handleLabels(string $method, ?string $id, ?string $sub): void {
        if ($id && $sub === 'articles') {
            match ($method) {
                'POST' => $this->labelAssign($id),
                'DELETE' => $this->labelDelete($id),
                default => $this->methodNotAllowed(),
            };
        } else {
            match ($method) {
                'GET' => $this->labelsList(),
                default => $this->methodNotAllowed(),
            };
        }
    }

    /**
     * GET /api/v2/labels — list labels.
     *
     * Parameters (query string):
     * string $article_id If set, include "checked" flag for labels on this article
     */
    private function labelsList(): void {
        $article_id = $this->request->getInt('article_id', -1);

        $rv = [];
        $labels = ORM::for_table('ttrss_labels2')
            ->where('owner_uid', $_SESSION['uid'])
            ->order_by_asc('caption')
            ->find_many();

        if ($article_id) {
            $article_labels = Article::_get_labels($article_id);
        } else {
            $article_labels = [];
        }

        foreach ($labels as $label) {
            $checked = false;
            foreach ($article_labels as $al) {
                if (Labels::feed_to_label_id($al[0]) == $label->id) {
                    $checked = true;
                    break;
                }
            }

            $rv[] = [
                'id' => (int) Labels::label_to_feed_id($label->id),
                'caption' => $label->caption,
                'fg_color' => $label->fg_color,
                'bg_color' => $label->bg_color,
                'checked' => $checked,
            ];
        }

        Response::api($rv, API::STATUS_OK)->send();
    }

    /**
     * POST /api/v2/labels/{id}/articles — assign a label to articles.
     *
     * Path parameters:
     * @param string $label_id Label ID in feed format (negative int, required)
     *
     * Parameters (form-encoded POST):
     * int[] $article_ids Article IDs to label
     */
    private function labelAssign(string $label_id): void {
        $article_ids = $this->request->getArray('article_ids', []);
        $article_ids = array_map('intval', $article_ids);

        $label = Labels::find_caption(Labels::feed_to_label_id((int) $label_id), $_SESSION["uid"]);

        $num_updated = 0;
        if ($label) {
            foreach ($article_ids as $id) {
                if (Labels::add_article($id, $label, $_SESSION["uid"]))
                    ++$num_updated;
            }
        }

        Response::api(array("updated" => $num_updated), API::STATUS_OK)->send();
    }

    /**
     * DELETE /api/v2/labels/{id}/articles — remove a label from articles.
     *
     * Path parameters:
     * @param string $label_id Label ID in feed format (negative int, required)
     *
     * Body (JSON or form-encoded POST, fallback: JSON -> urlencoded):
     * int[] $article_ids Article IDs to unlabel
     */
    private function labelDelete(string $label_id): void {
        $body = $this->request->fromBody();

        $article_ids = $body->getArray('article_ids', []);
        $article_ids = array_map('intval', $article_ids);

        $label = Labels::find_caption(Labels::feed_to_label_id((int) $label_id), $_SESSION["uid"]);

        $num_updated = 0;
        if ($label) {
            foreach ($article_ids as $id) {
                if (Labels::remove_article($id, $label, $_SESSION["uid"]))
                    ++$num_updated;
            }
        }

        Response::api(array("updated" => $num_updated), API::STATUS_OK)->send();
    }

    // ─── Unread / Counters / Feed Tree ─────────────────────────────────

    /**
     * GET /api/v2/unread — get unread article count.
     *
     * Parameters (query string):
     * string $feed_id Feed ID to get unread count for (omitted for global count)
     * bool   $is_cat  Whether feed_id refers to a category
     */
    private function handleUnread(string $method): void {
        if ($method !== 'GET') {
            $this->methodNotAllowed();
            return;
        }

        $feed_id = $this->request->getString('feed_id');
        $is_cat = $this->request->getBool('is_cat');

        if ($feed_id) {
            Response::api(
                array("unread" => Feeds::_get_counters($feed_id, $is_cat, true)),
                API::STATUS_OK
            )->send();
        } else {
            Response::api(
                array("unread" => Feeds::_get_global_unread()),
                API::STATUS_OK
            )->send();
        }
    }

    /**
     * GET /api/v2/counters — get unread/published counters.
     */
    private function handleCounters(string $method): void {
        if ($method !== 'GET') {
            $this->methodNotAllowed();
            return;
        }

        Response::api(Counters::get_all(), API::STATUS_OK)->send();
    }

    /**
     * GET /api/v2/feed-tree — get the feed category tree.
     *
     * Parameters (query string):
     * bool $include_empty Include empty categories
     * @todo handleFeedTree passes $this->request->all() to Pref_Feeds constructor,
     *       which may accept additional query parameters beyond $include_empty.
     */
    private function handleFeedTree(string $method): void {
        if ($method !== 'GET') {
            $this->methodNotAllowed();
            return;
        }

        $include_empty = $this->request->getBool('include_empty');
        $pf = new Pref_Feeds([
            ...$this->request->all(),
            'mode' => 2,
            'force_show_empty' => $include_empty,
        ]);

        Response::api(array("categories" => $pf->_makefeedtree()), API::STATUS_OK)->send();
    }

    // ─── Version / Config ──────────────────────────────────────────────

    /**
     * GET /api/v2/version — get API version.
     */
    private function handleVersion(string $method): void {
        if ($method !== 'GET') {
            $this->methodNotAllowed();
            return;
        }

        Response::api(array("version" => Config::get_version()), API::STATUS_OK)->send();
    }

    /**
     * GET /api/v2/config — get system configuration.
     */
    private function handleConfig(string $method): void {
        if ($method !== 'GET') {
            $this->methodNotAllowed();
            return;
        }

        $config = [
            'custom_sort_types' => $this->_get_custom_sort_types(),
            'daemon_is_running' => file_is_locked('update_daemon.lock'),
            'icons_url' => Config::get_self_url() . '/public.php',
            'num_feeds' => ORM::for_table('ttrss_feeds')
                ->where('owner_uid', $_SESSION['uid'])
                ->count(),
        ];

        Response::api($config, API::STATUS_OK)->send();
    }

    // ─── Preferences ───────────────────────────────────────────────────

    /**
     * GET /api/v2/preferences/{id} — get a single user preference.
     *
     * Path parameters:
     * string $id Preference name (required, case-insensitive)
     */
    private function handlePreferences(string $method, ?string $id, ?string $sub): void {
        if ($id) {
            if ($method !== 'GET') {
                $this->methodNotAllowed();
                return;
            }

            // this is transformed to lowercase by router but config keys are uppercase
            // TODO we also need to check if preference name is valid instead of always sending STATUS_OK
            $id = strtoupper($id);

            Response::api(
                array('id' => $id, "value" => Prefs::get($id, $_SESSION["uid"], $_SESSION["profile"] ?? null)),
                API::STATUS_OK
            )->send();
        } else {
            $this->methodNotAllowed();
        }
    }

    // ─── Helpers ───────────────────────────────────────────────────────

    /**
     * Send a standard API error response.
     */
    private function error(string $code, int $httpStatus): void {
        Response::api(
            array("error" => $code),
            API::STATUS_ERR,
            null, 0, $httpStatus
        )->send();
    }

    /**
     * Send 405 Method Not Allowed.
     */
    private function methodNotAllowed(): void {
        Response::api(
            array("error" => "METHOD_NOT_ALLOWED"),
            API::STATUS_ERR,
            null, 0, 405
        )->send();
    }

    /**
     * Send 404 Not Found
     */
    private function notFound(): void {
        Response::api(
            array("error" => API::E_NOT_FOUND),
            API::STATUS_ERR,
            null, 0, 404
        )->send();
    }

    /**
     * Check if a virtual category is empty.
     */
    private function _is_cat_empty(int $id): bool {
        if ($id == Feeds::CATEGORY_LABELS) {
            return ORM::for_table('ttrss_labels2')
                ->where('owner_uid', $_SESSION['uid'])
                ->count() == 0;
        } else if ($id == Feeds::CATEGORY_UNCATEGORIZED) {
            return ORM::for_table('ttrss_feeds')
                ->where_null('cat_id')
                ->where('owner_uid', $_SESSION['uid'])
                ->count() == 0;
        }
        return false;
    }

    /**
     * Get custom sort types from plugins.
     *
     * @return array<string, string>
     */
    private function _get_custom_sort_types(): array {
        $ret = [];

        PluginHost::getInstance()->run_hooks_callback(
            PluginHost::HOOK_HEADLINES_CUSTOM_SORT_MAP,
            function ($result) use (&$ret) {
                foreach ($result as $sort_value => $sort_title) {
                    $ret[$sort_value] = $sort_title;
                }
            }
        );

        return $ret;
    }
}
