<?php
#[\AuthRequired]
class Article extends Handler {
    const ARTICLE_KIND_ALBUM = 1;
    const ARTICLE_KIND_VIDEO = 2;
    const ARTICLE_KIND_YOUTUBE = 3;

    const CATCHUP_MODE_MARK_AS_READ = 0;
    const CATCHUP_MODE_MARK_AS_UNREAD = 1;
    const CATCHUP_MODE_TOGGLE = 2;

    function redirect(): void {
        $article = ORM::for_table('ttrss_entries')
            ->table_alias('e')
            ->join('ttrss_user_entries', [ 'ref_id', '=', 'e.id'], 'ue')
                ->where('ue.owner_uid', $_SESSION['uid'])
                ->find_one($this->request->getInt('id', 0));

        if ($article) {
            $article_url = UrlHelper::validate($article->link);

            if ($article_url) {
                Response::redirect($article_url)->send();
                return;
            }
        }

        Response::text("Article not found or has an empty URL.", 404)->send();
    }

    function printArticleTags(): void {
        $id = $this->request->getInt('id', 0);

        Response::json(["id" => $id,
            "tags" => self::_get_tags($id)])->send();
    }

    function setScore(): void {
        $ids = array_map("intval", $this->request->getArray('ids'));
        $score = $this->request->getInt('score');

        $ids_qmarks = arr_qmarks($ids);

        $sth = $this->pdo->prepare("UPDATE ttrss_user_entries SET
            score = ? WHERE ref_id IN ($ids_qmarks) AND owner_uid = ?");

        $sth->execute([$score, ...$ids, $_SESSION['uid']]);

        Response::json(["id" => $ids, "score" => $score])->send();
    }

    function setArticleTags(): void {

        $id = $this->request->getString('id');

        $tags = FeedItem_Common::normalize_categories(explode(",", $this->request->getString('tags_str', '')));

        $this->pdo->beginTransaction();

        $sth = $this->pdo->prepare("SELECT int_id FROM ttrss_user_entries WHERE
                ref_id = ? AND owner_uid = ? LIMIT 1");
        $sth->execute([$id, $_SESSION['uid']]);

        if ($row = $sth->fetch()) {

            $tags_to_cache = array();

            $int_id = $row['int_id'];

            $dsth = $this->pdo->prepare("DELETE FROM ttrss_tags WHERE
                post_int_id = ? AND owner_uid = ?");
            $dsth->execute([$int_id, $_SESSION['uid']]);

            $csth = $this->pdo->prepare("SELECT post_int_id FROM ttrss_tags
                WHERE post_int_id = ? AND owner_uid = ? AND tag_name = ?");

            $usth = $this->pdo->prepare("INSERT INTO ttrss_tags
                (post_int_id, owner_uid, tag_name)
                VALUES (?, ?, ?)");

            foreach ($tags as $tag) {
                $csth->execute([$int_id, $_SESSION['uid'], $tag]);

                if (!$csth->fetch()) {
                    $usth->execute([$int_id, $_SESSION['uid'], $tag]);
                }

                $tags_to_cache[] = $tag;
            }

            /* update tag cache */

            $tags_str = join(",", $tags_to_cache);

            $sth = $this->pdo->prepare("UPDATE ttrss_user_entries
                SET tag_cache = ? WHERE ref_id = ? AND owner_uid = ?");
            $sth->execute([$tags_str, $id, $_SESSION['uid']]);
        }

        $this->pdo->commit();

        // get latest tags from the database, original $tags is sometimes JSON-encoded as a hash ({}) - ???
        $article_id = (int) $id;
        Response::json(["id" => $article_id, "tags" => $this->_get_tags($article_id)])->send();
    }

    function completeTags(): void {
        $search = $this->request->getString('search');

        $sth = $this->pdo->prepare("SELECT DISTINCT tag_name FROM ttrss_tags
                WHERE owner_uid = ? AND
                tag_name LIKE ? ORDER BY tag_name
                LIMIT 10");

        $sth->execute([$_SESSION['uid'], "$search%"]);

        $results = [];

        while ($line = $sth->fetch()) {
            $results[] = $line["tag_name"];
        }

        Response::json($results)->send();
    }

    function assigntolabel(): void {
        $this->_label_ops(true);
    }

    function removefromlabel(): void {
        $this->_label_ops(false);
    }

    private function _label_ops(bool $assign): void {
        $reply = array();

        $ids = array_map("intval", array_filter($this->request->getArray('ids'), "strlen"));
        $label_id = (int) $this->request->getString('lid');

        $label = Labels::find_caption($label_id, $_SESSION["uid"]);

        $reply["labels-for"] = [];

        if ($label) {
            foreach ($ids as $id) {
                if ($assign)
                    Labels::add_article($id, $label, $_SESSION["uid"]);
                else
                    Labels::remove_article($id, $label, $_SESSION["uid"]);

                $reply["labels-for"][] =
                    ["id" => (int)$id, "labels" => $this->_get_labels($id)];
            }
        }

        $reply["message"] = "UPDATE_COUNTERS";

        Response::json($reply)->send();
    }

    /**
     * @param int $id article id
     * @return array{'formatted': string, 'entries': array<int, array<string, mixed>>}
     */
    static function _format_enclosures(int $id, bool $always_display_enclosures, string $article_content, bool $hide_images = false): array {
        $enclosures = self::_get_enclosures($id);
        $enclosures_formatted = "";

        PluginHost::getInstance()->chain_hooks_callback(PluginHost::HOOK_FORMAT_ENCLOSURES,
            function ($result) use (&$enclosures_formatted, &$enclosures) {
                if (is_array($result)) {
                    $enclosures_formatted = $result[0];
                    $enclosures = $result[1];
                } else {
                    $enclosures_formatted = $result;
                }
            },
            $enclosures_formatted, $enclosures, $id, $always_display_enclosures, $article_content, $hide_images);

        if (!empty($enclosures_formatted)) {
            return [
                    'formatted' => $enclosures_formatted,
                    'entries' => []
            ];
        }

        $rv = [
            'formatted' => '',
            'entries' => []
        ];

        $rv['can_inline'] = isset($_SESSION["uid"]) &&
                                    empty($_SESSION["bw_limit"]) &&
                                    !Prefs::get(Prefs::STRIP_IMAGES, $_SESSION["uid"], $_SESSION["profile"] ?? null) &&
                                    ($always_display_enclosures || !preg_match("/<img/i", $article_content));

        $rv['inline_text_only'] = $hide_images && $rv['can_inline'];

        foreach ($enclosures as $enc) {

            // this is highly approximate
            $enc["filename"] = basename($enc["content_url"]);

            $rendered_enc = "";
            PluginHost::getInstance()->chain_hooks_callback(PluginHost::HOOK_RENDER_ENCLOSURE,
                function ($result) use (&$rendered_enc) {
                    $rendered_enc = $result;
                },
                $enc, $id, $rv);

            if ($rendered_enc) {
                $rv['formatted'] .= $rendered_enc;
            } else {
                $rv['entries'][] = $enc;
            }
        }

        return $rv;
    }

    /**
     * @return array<int, string>
     */
    static function _get_tags(int $id, int $owner_uid = 0, ?string $tag_cache = null): array {
        $a_id = $id;

        if (!$owner_uid) $owner_uid = $_SESSION["uid"];

        $pdo = Db::pdo();

        $sth = $pdo->prepare("SELECT DISTINCT tag_name,
            owner_uid as owner FROM ttrss_tags
            WHERE post_int_id = (SELECT int_id FROM ttrss_user_entries WHERE
            ref_id = ? AND owner_uid = ? LIMIT 1) ORDER BY tag_name");

        $tags = array();

        /* check cache first */

        if (!$tag_cache) {
            $csth = $pdo->prepare("SELECT tag_cache FROM ttrss_user_entries
                WHERE ref_id = ? AND owner_uid = ?");
            $csth->execute([$id, $owner_uid]);

            if ($row = $csth->fetch()) {
                $tag_cache = $row["tag_cache"];
            }
        }

        if ($tag_cache) {
            $tags = explode(",", $tag_cache);
        } else {

            /* do it the hard way */

            $sth->execute([$a_id, $owner_uid]);

            while ($tmp_line = $sth->fetch()) {
                $tags[] = $tmp_line["tag_name"];
            }

            /* update the cache */

            $tags_str = join(",", $tags);

            $sth = $pdo->prepare("UPDATE ttrss_user_entries
                SET tag_cache = ? WHERE ref_id = ?
                AND owner_uid = ?");
            $sth->execute([$tags_str, $id, $owner_uid]);
        }

        return $tags;
    }

    /** @var array<string, mixed> per-request memo of _get_by_id() results */
    private static array $by_id_cache = [];

    /** drops _get_by_id() memo, e.g. between integration tests */
    static function clear_by_id_cache(): void {
        self::$by_id_cache = [];
    }

    /** @return mixed ORM object pointint to article (or false) */
    static function _get_by_id(int $id, int $owner_uid): mixed {
        $cache_key = "$owner_uid:$id";

        /* plugins can ask for the same article once per enclosure, which makes
           this a join on the hottest path of feeds/view() */
        if (array_key_exists($cache_key, self::$by_id_cache)) {
            return self::$by_id_cache[$cache_key];
        }

        $article = ORM::for_table('ttrss_entries')
            ->join('ttrss_user_entries', ['ref_id', '=', 'id'], 'ue')
            ->where('ue.owner_uid', $owner_uid)
            ->find_one($id);

        self::$by_id_cache[$cache_key] = $article;

        return $article;
    }

    function getmetadatabyid(): void {
        $article = self::_get_by_id($this->request->getInt('id', 0), $_SESSION["uid"]);

        if ($article) {
            echo json_encode(["link" => $article->link, "title" => $article->title]);
        } else {
            echo json_encode([]);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    static function _get_enclosures(int $id): array {
        $encs = ORM::for_table('ttrss_enclosures')
            ->where('post_id', $id)
            ->find_many();

        $rv = [];

        $cache = DiskCache::instance("images");

        // we pass enclosure as array to hooks so we need to drop ORM wrapper here
        foreach ($encs as $enc_orm) {
            $enc = $enc_orm->as_array();

            PluginHost::getInstance()->chain_hooks_callback(PluginHost::HOOK_ENCLOSURE_ENTRY,
                function ($result) use (&$enc) {
                    $enc = $result;
                },
                $enc, $id, $rv);

            $enc['content_url'] = $cache->get_redirect_url($enc['content_url']);

            $rv[] = $enc;
        }

        return $rv;

    }

    static function _purge_orphans(): void {

        $pdo = Db::pdo();
        $res = $pdo->query("DELETE FROM ttrss_entries WHERE
            NOT EXISTS (SELECT ref_id FROM ttrss_user_entries WHERE ref_id = id)");

        if (Debug::enabled()) {
            $rows = $res->rowCount();
            Debug::log("Purged $rows orphaned posts.");
        }
    }

    /**
     * @param array<int, int> $ids
     * @param int $cmode Article::CATCHUP_MODE_*
     */
    static function _catchup_by_id($ids, int $cmode, ?int $owner_uid = null): void {

        if (!$owner_uid) $owner_uid = $_SESSION["uid"];

        $pdo = Db::pdo();

        $ids_qmarks = arr_qmarks($ids);

        if ($cmode == Article::CATCHUP_MODE_MARK_AS_UNREAD) {
            $sth = $pdo->prepare("UPDATE ttrss_user_entries SET
                unread = true
                    WHERE ref_id IN ($ids_qmarks) AND owner_uid = ?");
        } else if ($cmode == Article::CATCHUP_MODE_TOGGLE) {
            $sth = $pdo->prepare("UPDATE ttrss_user_entries SET
                unread = NOT unread,last_read = NOW()
                    WHERE ref_id IN ($ids_qmarks) AND owner_uid = ?");
        } else {
            $sth = $pdo->prepare("UPDATE ttrss_user_entries SET
                unread = false,last_read = NOW()
                    WHERE ref_id IN ($ids_qmarks) AND owner_uid = ?");
        }

        $sth->execute([...$ids, $owner_uid]);
    }

    /**
     * @return array<int, array<int, int|string>>
     */
    static function _get_labels(int $id, ?int $owner_uid = null): array {
        $rv = array();

        if (!$owner_uid) $owner_uid = $_SESSION["uid"];

        $pdo = Db::pdo();

        $sth = $pdo->prepare("SELECT label_cache FROM
            ttrss_user_entries WHERE ref_id = ? AND owner_uid = ?");
        $sth->execute([$id, $owner_uid]);

        if ($row = $sth->fetch()) {
            $label_cache = $row["label_cache"];

            if ($label_cache) {
                $tmp = json_decode($label_cache, true);

                if (empty($tmp) || ($tmp["no-labels"] ?? 0) == 1)
                    return $rv;
                else
                    return $tmp;
            }
        }

        $sth = $pdo->prepare("SELECT DISTINCT label_id,caption,fg_color,bg_color
                FROM ttrss_labels2, ttrss_user_labels2
            WHERE id = label_id
                AND article_id = ?
                AND owner_uid = ?
            ORDER BY caption");
        $sth->execute([$id, $owner_uid]);

        while ($line = $sth->fetch()) {
            $rk = array(Labels::label_to_feed_id($line["label_id"]),
                $line["caption"], $line["fg_color"],
                $line["bg_color"]);
            $rv[] = $rk;
        }

        if (count($rv) > 0)
            // PHPStan has issues with the shape of $rv for some reason (array vs non-empty-array).
            // @phpstan-ignore-next-line
            Labels::update_cache($owner_uid, $id, $rv);
        else
            Labels::update_cache($owner_uid, $id, array("no-labels" => 1));

        return $rv;
    }

    /**
     * @param array<int, array<string, mixed>> $enclosures
     * @param array<string, mixed> $headline
     *
     * @return array<int, Article::ARTICLE_KIND_*|string>
     */
    static function _get_image(array $enclosures, string $content, string $site_url, array $headline): array {
        $article_image = "";
        $article_stream = "";
        $article_kind = 0;

        PluginHost::getInstance()->chain_hooks_callback(PluginHost::HOOK_ARTICLE_IMAGE,
            function ($result, $plugin) use (&$article_image, &$article_stream, &$content) {
                list ($article_image, $article_stream, $content) = $result;

                // run until first hard match
                return !empty($article_image);
            },
            $enclosures, $content, $site_url, $headline);

        // revalidate plugin-provided URLs
        $article_image = UrlHelper::validate($article_image);
        $article_stream = UrlHelper::validate($article_stream);

        if (!$article_image && !$article_stream) {
            $tmpdoc = new DOMDocument();

            if (@$tmpdoc->loadHTML('<?xml encoding="UTF-8">' . mb_substr($content, 0, 131070))) {
                $tmpxpath = new DOMXPath($tmpdoc);
                $media_elems = $tmpxpath->query('(//img[@src]|//video[@poster]|//iframe[contains(@src , "youtube.com/embed/")])');

                /** @var DOMElement $e */
                foreach ($media_elems as $e) {
                    if ($e->nodeName == "iframe") {
                        $matches = [];
                        if (preg_match("/\/embed\/([\w-]+)/", $e->getAttribute("src"), $matches)) {
                            $article_image = UrlHelper::validate("https://img.youtube.com/vi/" . $matches[1] . "/hqdefault.jpg");
                            $article_stream = UrlHelper::validate("https://youtu.be/" . $matches[1]);
                            $article_kind = Article::ARTICLE_KIND_YOUTUBE;
                            break;
                        }
                    } else if ($e->nodeName == "video") {
                        $article_image = UrlHelper::rewrite_relative($site_url, $e->getAttribute("poster"));

                        /** @var DOMElement|null $src */
                        $src = $tmpxpath->query("//source[@src]", $e)->item(0);

                        if ($src) {
                            $article_stream = UrlHelper::rewrite_relative($site_url, $src->getAttribute("src"));
                            $article_kind = Article::ARTICLE_KIND_VIDEO;
                        }

                        break;
                    } else if ($e->nodeName == 'img') {
                        if (parse_url($e->getAttribute("src"), PHP_URL_SCHEME) !== 'data') {
                            $article_image = UrlHelper::rewrite_relative($site_url, $e->getAttribute("src"));
                        }
                        break;
                    }
                }
            }

            // could not find anything in body, let's try enclosures
            if (!$article_image) {
                foreach ($enclosures as $enc) {
                    if (str_contains($enc["content_type"], "image/")) {
                        $article_image = UrlHelper::rewrite_relative($site_url, $enc["content_url"]);
                        break;
                    }
                }
            }

            // if there are multiple images and/or enclosures, let's assume this is an album
            // @todo shouldn't we detect based on amount of image enclosures?
            if (!$article_kind && (count($enclosures) > 1 || (isset($media_elems) && $media_elems->length > 1))) {
                $article_kind = Article::ARTICLE_KIND_ALBUM;
            }
        }

        $cache = DiskCache::instance("images");

        if ($article_image)
            $article_image = $cache->get_redirect_url($article_image);

        if ($article_stream)
            $article_stream = $cache->get_redirect_url($article_stream);

        return [$article_image, $article_stream, $article_kind];
    }

    /**
     * only cached, returns label ids (not label feed ids)
     *
     * @param array<int, int> $article_ids
     * @return array<int, int>
     */
    static function _labels_of(array $article_ids) {
        if (count($article_ids) == 0)
            return [];

        $entries = ORM::for_table('ttrss_entries')
            ->table_alias('e')
            ->select('ue.label_cache')
            ->join('ttrss_user_entries', ['ue.ref_id', '=', 'e.id'], 'ue')
            ->where_in('e.id', $article_ids)
            ->where('ue.owner_uid', $_SESSION['uid'])
            ->find_many();

        $rv = [];

        foreach ($entries as $entry) {
            $labels = json_decode($entry->label_cache, true);

            if (is_array($labels) && !array_key_exists("no-labels", $labels)) {
                foreach ($labels as $label) {
                    $rv[] = Labels::feed_to_label_id($label[0]);
                }
            }
        }

        return array_unique($rv);
    }

    /**
     * @param array<int, int> $article_ids
     * @return array<int, int>
     */
    static function _feeds_of(array $article_ids) {
        if (count($article_ids) == 0)
            return [];

        $entries = ORM::for_table('ttrss_entries')
            ->table_alias('e')
            ->select('ue.feed_id')
            ->join('ttrss_user_entries', ['ue.ref_id', '=', 'e.id'], 'ue')
            ->where_in('e.id', $article_ids)
            ->where('ue.owner_uid', $_SESSION['uid'])
            ->find_many();

        $rv = [];

        foreach ($entries as $entry) {
            $rv[] = $entry->feed_id;
        }

        return array_unique($rv);
    }
}
