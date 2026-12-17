<?php
class Counters {

    /**
     * @return array<int, array<string, int|string>>
     */
    static function get_all(): array {
        return [
            ...self::get_global_virt(),
            ...self::get_labels(),
            ...self::get_feeds(),
            ...self::get_cats(),
        ];
    }

    /**
     * @param array<int>|null $feed_ids
     * @param array<int>|null $label_ids
     * @return array<int, array<string, int|string>>
     */
    static function get_conditional(?array $feed_ids = null, ?array $label_ids = null): array {
        return [
            ...self::get_global_virt(),
            ...self::get_labels($label_ids),
            ...self::get_feeds($feed_ids),
            ...self::get_cats(is_array($feed_ids) ? Feeds::_cats_of($feed_ids, $_SESSION["uid"], true) : null)
        ];
    }

    /**
     * Consolidates global unread, subscribed feeds, and virtual feed counters
     * into a single query to avoid N+1 patterns.
     *
     * @return array<int, array<string, int|string>>
     */
    static private function get_global_virt(): array {
        $ret = [];
        $pdo = Db::pdo();
        $owner_uid = $_SESSION['uid'];
        $profile = isset($_SESSION['uid']) && $owner_uid == $_SESSION['uid'] && isset($_SESSION['profile']) ? $_SESSION['profile'] : null;

        // Get FRESH_ARTICLE_MAX_AGE for FEED_FRESH calculation
        $intl = (int) Prefs::get(Prefs::FRESH_ARTICLE_MAX_AGE, $owner_uid, $profile);

        // Consolidated query: global unread + 5 virtual feeds + aux counters
        // Requires LEFT JOIN to ttrss_entries for FEED_FRESH (date_entered)
        $sth = $pdo->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN ue.unread THEN 1 ELSE 0 END), 0) AS unread_all,
                COALESCE(SUM(CASE WHEN ue.unread AND ue.marked THEN 1 ELSE 0 END), 0) AS unread_starred,
                COALESCE(SUM(CASE WHEN ue.marked THEN 1 ELSE 0 END), 0) AS marked_starred,
                COALESCE(SUM(CASE WHEN ue.unread AND ue.published THEN 1 ELSE 0 END), 0) AS unread_published,
                COALESCE(SUM(CASE WHEN ue.published THEN 1 ELSE 0 END), 0) AS published_all,
                COALESCE(SUM(CASE WHEN ue.feed_id IS NULL AND ue.unread THEN 1 ELSE 0 END), 0) AS unread_archived,
                COALESCE(SUM(CASE WHEN ue.feed_id IS NULL THEN 1 ELSE 0 END), 0) AS archived_all,
                COALESCE(SUM(CASE WHEN ue.unread AND ue.score >= 0 AND e.date_entered > NOW() - INTERVAL '$intl hour' THEN 1 ELSE 0 END), 0) AS fresh_unread
            FROM ttrss_user_entries ue
            LEFT JOIN ttrss_entries e ON e.id = ue.ref_id
            WHERE ue.owner_uid = :uid
        ");
        $sth->execute(['uid' => $owner_uid]);
        $line = $sth->fetch();

        if ($line) {
            // Global unread
            $ret[] = [
                "id" => "global-unread",
                "counter" => (int) $line['unread_all']
            ];

            // Virtual feeds
            $virtual_feeds = [
                Feeds::FEED_ARCHIVED => ['counter' => 'unread_archived', 'auxcounter' => 'archived_all'],
                Feeds::FEED_STARRED => ['counter' => 'unread_starred', 'auxcounter' => 'marked_starred'],
                Feeds::FEED_PUBLISHED => ['counter' => 'unread_published', 'auxcounter' => 'published_all'],
                Feeds::FEED_FRESH => ['counter' => 'fresh_unread', 'auxcounter' => 0],
                Feeds::FEED_ALL => ['counter' => 'unread_all', 'auxcounter' => 0]
            ];

            foreach ($virtual_feeds as $feed_id => $counts) {
                $cv = [
                    "id" => $feed_id,
                    "counter" => (int) $line[$counts['counter']],
                    "auxcounter" => (int) $counts['auxcounter']
                ];

                if ($feed_id == Feeds::FEED_STARRED)
                    $cv["markedcounter"] = (int) $line['marked_starred'];

                if ($feed_id == Feeds::FEED_PUBLISHED)
                    $cv["publishedcounter"] = (int) $line['published_all'];

                $ret[] = $cv;
            }
        }

        // Subscribed feeds count (separate query, cheap)
        $subscribed_feeds = ORM::for_table('ttrss_feeds')
            ->where('owner_uid', $owner_uid)
            ->count();

        $ret[] = [
            "id" => "subscribed-feeds",
            "counter" => $subscribed_feeds
        ];

        // Virtual feeds from plugins
        foreach (PluginHost::getInstance()->get_feeds(Feeds::CATEGORY_SPECIAL) as $feed) {
            if (!implements_interface($feed['sender'], 'IVirtualFeed'))
                continue;

            /** @var Plugin&IVirtualFeed $feed['sender'] */

            $cv = [
                "id" => PluginHost::pfeed_to_feed_id($feed['id']),
                "counter" => $feed['sender']->get_unread($feed['id'])
            ];

            if (method_exists($feed['sender'], 'get_total'))
                $cv["auxcounter"] = $feed['sender']->get_total($feed['id']);

            $ret[] = $cv;
        }

        return $ret;
    }

    /**
     * Rewritten to avoid recursive N+1 queries.
     * Fetches all category counts in one query, then walks the tree in PHP.
     *
     * @param array<int>|null $cat_ids
     * @return array<int, array<string, int|string>>
     */
    private static function get_cats(?array $cat_ids = null): array {
        $ret = [];

        /* Labels category */

        $cv = array("id" => Feeds::CATEGORY_LABELS, "kind" => "cat",
            "counter" => Feeds::_get_cat_unread(Feeds::CATEGORY_LABELS));

        $ret[] = $cv;

        $pdo = Db::pdo();
        $owner_uid = $_SESSION['uid'];

        if (is_array($cat_ids)) {
            if (count($cat_ids) == 0)
                return [];

            // Build named parameters for cat_ids
            $cat_id_params = [];
            $cat_id_placeholders = [];
            foreach ($cat_ids as $i => $cat_id) {
                $param_name = "cat_id_$i";
                $cat_id_params[$param_name] = $cat_id;
                $cat_id_placeholders[] = ":$param_name";
            }
            $cat_ids_placeholders_str = implode(', ', $cat_id_placeholders);

            // Recursive CTE to fetch filtered cats + descendants
            // Pre-aggregate counts per feed, then join to categories
            $sth = $pdo->prepare("
                WITH RECURSIVE cat_tree AS (
                    SELECT fc.id, fc.parent_cat
                    FROM ttrss_feed_categories fc
                    WHERE fc.owner_uid = :uid AND fc.id IN ($cat_ids_placeholders_str)
                    UNION
                    SELECT parent.id, parent.parent_cat
                    FROM ttrss_feed_categories parent
                    JOIN cat_tree ct ON parent.id = ct.parent_cat
                ),
                feed_counts AS (
                    SELECT ue.feed_id,
                        COALESCE(SUM(CASE WHEN ue.unread THEN 1 ELSE 0 END), 0) AS count,
                        COALESCE(SUM(CASE WHEN ue.marked THEN 1 ELSE 0 END), 0) AS count_marked,
                        COALESCE(SUM(CASE WHEN ue.published THEN 1 ELSE 0 END), 0) AS count_published
                    FROM ttrss_user_entries ue
                    WHERE ue.owner_uid = :uid
                    GROUP BY ue.feed_id
                )
                SELECT fc.id, fc.parent_cat,
                    COALESCE(SUM(fc_count.count), 0) AS count,
                    COALESCE(SUM(fc_count.count_marked), 0) AS count_marked,
                    COALESCE(SUM(fc_count.count_published), 0) AS count_published
                FROM cat_tree ct
                JOIN ttrss_feed_categories fc ON fc.id = ct.id
                LEFT JOIN ttrss_feeds f ON f.cat_id = fc.id AND f.owner_uid = :uid
                LEFT JOIN feed_counts fc_count ON fc_count.feed_id = f.id
                GROUP BY fc.id, fc.parent_cat
            ");

            // Use Db::execute for consistent parameter binding
            Db::execute($sth, array_merge(['uid' => $owner_uid], $cat_id_params));
        } else {
            // Fetch all cats in one query
            // Pre-aggregate counts per feed, then join to categories
            $sth = $pdo->prepare("
                WITH feed_counts AS (
                    SELECT ue.feed_id,
                        COALESCE(SUM(CASE WHEN ue.unread THEN 1 ELSE 0 END), 0) AS count,
                        COALESCE(SUM(CASE WHEN ue.marked THEN 1 ELSE 0 END), 0) AS count_marked,
                        COALESCE(SUM(CASE WHEN ue.published THEN 1 ELSE 0 END), 0) AS count_published
                    FROM ttrss_user_entries ue
                    WHERE ue.owner_uid = :uid
                    GROUP BY ue.feed_id
                )
                SELECT fc.id, fc.parent_cat,
                    COALESCE(SUM(fc_count.count), 0) AS count,
                    COALESCE(SUM(fc_count.count_marked), 0) AS count_marked,
                    COALESCE(SUM(fc_count.count_published), 0) AS count_published
                FROM ttrss_feed_categories fc
                LEFT JOIN ttrss_feeds f ON f.cat_id = fc.id AND f.owner_uid = :uid
                LEFT JOIN feed_counts fc_count ON fc_count.feed_id = f.id
                WHERE fc.owner_uid = :uid
                GROUP BY fc.id, fc.parent_cat
            ");

            Db::execute($sth, ['uid' => $owner_uid]);
        }

        $cat_map = [];
        $children_map = [];

        while ($line = $sth->fetch()) {
            $cat_map[$line['id']] = [
                'count' => (int)$line['count'],
                'count_marked' => (int)$line['count_marked'],
                'count_published' => (int)$line['count_published'],
                'parent_cat' => $line['parent_cat'] ? (int)$line['parent_cat'] : null
            ];

            if ($line['parent_cat']) {
                $children_map[$line['parent_cat']][] = $line['id'];
            }
        }

        // Handle uncategorized (cat_id IS NULL) - only if getting all cats
        if (!is_array($cat_ids)) {
            $uncat_sth = $pdo->prepare("
                SELECT
                    COALESCE(SUM(CASE WHEN ue.unread THEN 1 ELSE 0 END), 0) AS count,
                    COALESCE(SUM(CASE WHEN ue.marked THEN 1 ELSE 0 END), 0) AS count_marked,
                    COALESCE(SUM(CASE WHEN ue.published THEN 1 ELSE 0 END), 0) AS count_published
                FROM ttrss_feeds f
                LEFT JOIN ttrss_user_entries ue ON ue.feed_id = f.id AND ue.owner_uid = :uid
                WHERE f.cat_id IS NULL AND f.owner_uid = :uid
            ");
            $uncat_sth->execute(['uid' => $owner_uid]);
            $uncat_line = $uncat_sth->fetch();

            if ($uncat_line && ($uncat_line['count'] > 0 || $uncat_line['count_marked'] > 0 || $uncat_line['count_published'] > 0)) {
                $cv = [
                    "id" => 0,
                    "kind" => "cat",
                    "markedcounter" => (int)$uncat_line['count_marked'],
                    "publishedcounter" => (int)$uncat_line['count_published'],
                    "counter" => (int)$uncat_line['count']
                ];
                $ret[] = $cv;
            }
        }

        // Recursively sum children into parents
        $compute_totals = function($cat_id) use (&$compute_totals, &$cat_map, &$children_map) {
            $total = $cat_map[$cat_id]['count'];
            $marked = $cat_map[$cat_id]['count_marked'];
            $published = $cat_map[$cat_id]['count_published'];

            if (isset($children_map[$cat_id])) {
                foreach ($children_map[$cat_id] as $child_id) {
                    list($child_total, $child_marked, $child_published) = $compute_totals($child_id);
                    $total += $child_total;
                    $marked += $child_marked;
                    $published += $child_published;
                }
            }

            return [$total, $marked, $published];
        };

        foreach ($cat_map as $cat_id => $data) {
            list($total, $marked, $published) = $compute_totals($cat_id);

            $cv = [
                "id" => $cat_id,
                "kind" => "cat",
                "markedcounter" => $marked,
                "publishedcounter" => $published,
                "counter" => $total
            ];

            $ret[] = $cv;
        }

        return $ret;
    }

    /**
     * @param array<int>|null $feed_ids
     * @return array<int, array<string, int|string>>
     */
    private static function get_feeds(?array $feed_ids = null): array {
        $ret = [];

        if (is_array($feed_ids) && count($feed_ids) === 0)
            return $ret;

        $feeds = ORM::for_table('ttrss_feeds')
            ->table_alias('f')
            ->select_many('f.id', 'f.title', 'f.last_error')
            ->select_many_expr([
                'count' => 'SUM(CASE WHEN ue.unread THEN 1 ELSE 0 END)',
                'count_marked' => 'SUM(CASE WHEN ue.marked THEN 1 ELSE 0 END)',
                'count_published' => 'SUM(CASE WHEN ue.published THEN 1 ELSE 0 END)',
                'last_updated' => 'SUBSTRING_FOR_DATE(f.last_updated,1,19)',
            ])
            ->join('ttrss_user_entries', [ 'ue.feed_id', '=', 'f.id'], 'ue')
            ->where('ue.owner_uid', $_SESSION['uid'])
            ->group_by('f.id');

        if (is_array($feed_ids))
            $feeds->where_in('f.id', $feed_ids);

        foreach ($feeds->find_many() as $feed) {
            $ret[] = [
                'id' => $feed->id,
                'title' => truncate_string($feed->title, 30),
                'error' => $feed->last_error,
                'updated' => TimeHelper::make_local_datetime($feed->last_updated),
                'counter' => (int) $feed->count,
                'markedcounter' => (int) $feed->count_marked,
                'publishedcounter' => (int) $feed->count_published,
                'ts' => time(),
            ];
        }

        return $ret;
    }

    /**
     * @param array<int>|null $label_ids
     * @return array<int, array<string, int|string>>
     */
    static function get_labels(?array $label_ids = null): array {
        $ret = [];

        $pdo = Db::pdo();

        if (is_array($label_ids)) {
            if (count($label_ids) == 0)
                return [];

            $label_ids_qmarks = arr_qmarks($label_ids);

            $sth = $pdo->prepare("SELECT id,
                        caption,
                        SUM(CASE WHEN u1.unread = true THEN 1 ELSE 0 END) AS count_unread,
                        SUM(CASE WHEN u1.marked = true THEN 1 ELSE 0 END) AS count_marked,
                        SUM(CASE WHEN u1.published = true THEN 1 ELSE 0 END) AS count_published,
                        COUNT(u1.unread) AS total
                FROM ttrss_labels2 LEFT JOIN ttrss_user_labels2 ON
                    (ttrss_labels2.id = label_id)
                        LEFT JOIN ttrss_user_entries AS u1 ON u1.ref_id = article_id AND u1.owner_uid = ?
                            WHERE ttrss_labels2.owner_uid = ? AND ttrss_labels2.id IN ($label_ids_qmarks)
                                GROUP BY ttrss_labels2.id, ttrss_labels2.caption");
            $sth->execute([$_SESSION["uid"], $_SESSION["uid"], ...$label_ids]);
        } else {
            $sth = $pdo->prepare("SELECT id,
                        caption,
                        SUM(CASE WHEN u1.unread = true THEN 1 ELSE 0 END) AS count_unread,
                        SUM(CASE WHEN u1.marked = true THEN 1 ELSE 0 END) AS count_marked,
                        SUM(CASE WHEN u1.published = true THEN 1 ELSE 0 END) AS count_published,
                        COUNT(u1.unread) AS total
                FROM ttrss_labels2 LEFT JOIN ttrss_user_labels2 ON
                    (ttrss_labels2.id = label_id)
                        LEFT JOIN ttrss_user_entries AS u1 ON u1.ref_id = article_id AND u1.owner_uid = :uid
                            WHERE ttrss_labels2.owner_uid = :uid
                                GROUP BY ttrss_labels2.id, ttrss_labels2.caption");
            $sth->execute([":uid" => $_SESSION['uid']]);
        }

        while ($line = $sth->fetch()) {

            $id = Labels::label_to_feed_id($line["id"]);

            $cv = [
                "id" => $id,
                "counter" => (int) $line["count_unread"],
                "auxcounter" => (int) $line["total"],
                "markedcounter" => (int) $line["count_marked"],
                "publishedcounter" => (int) $line["count_published"],
                "description" => $line["caption"]
            ];

            $ret[] = $cv;
        }

        return $ret;
    }
}
