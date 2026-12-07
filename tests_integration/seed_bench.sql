-- Large-scale synthetic seed data for benchmarking Counters::get_all()/get_conditional().
--
-- Profile:
--   1 user (uid=1, admin)
--   12 categories (3 top-level, 9 subcategories)
--   300 feeds (290 categorized, 10 uncategorized)
--   1,000,000 entries/user_entries
--     ~10% unread, ~5% marked, ~2% published
--     ~1% of articles entered within the last hour (relevant for FEED_FRESH)
--   50 labels, each assigned to ~4000 articles (200k user_labels2 rows total)
--
-- Designed for PostgreSQL; run after schema migration on an empty database.

-- ── Clear existing data (FK child → parent order) ────────────────────────────

DELETE FROM ttrss_tags;
DELETE FROM ttrss_user_labels2;
DELETE FROM ttrss_enclosures;
DELETE FROM ttrss_user_entries;
DELETE FROM ttrss_feeds;
DELETE FROM ttrss_feed_categories;
DELETE FROM ttrss_labels2;
DELETE FROM ttrss_entries;
DELETE FROM ttrss_user_prefs;

ALTER SEQUENCE ttrss_entries_id_seq RESTART WITH 1;
ALTER SEQUENCE ttrss_user_entries_int_id_seq RESTART WITH 1;
ALTER SEQUENCE ttrss_feeds_id_seq RESTART WITH 1;
ALTER SEQUENCE ttrss_feed_categories_id_seq RESTART WITH 1;
ALTER SEQUENCE ttrss_labels2_id_seq RESTART WITH 1;

-- ── Categories: 3 top-level, 9 sub ──────────────────────────────────────────

INSERT INTO ttrss_feed_categories (owner_uid, title, parent_cat)
SELECT 1,
    'cat-' || n,
    CASE WHEN n <= 3 THEN NULL ELSE 1 + (n % 3) END
FROM generate_series(1, 12) n;

-- ── Feeds: 300, distributed over categories, 10 uncategorized ────────────────

INSERT INTO ttrss_feeds (owner_uid, title, cat_id, feed_url, last_updated)
SELECT 1,
    'feed-' || n,
    CASE WHEN n % 30 = 0 THEN NULL ELSE 1 + (n % 12) END,
    'https://example.com/feed-' || n,
    now()
FROM generate_series(1, 300) n;

-- ── Entries: 1,000,000 ───────────────────────────────────────────────────────

INSERT INTO ttrss_entries (title, guid, link, updated, content, content_hash,
        date_entered, date_updated)
SELECT
    'article-' || i,
    'guid-' || i,
    'https://example.com/article-' || i,
    now() - make_interval(secs => i),
    'content-' || i,
    md5(i::text),
    CASE WHEN i % 100 = 0 THEN now() - interval '1 hour'
         ELSE now() - interval '180 days' END,
    now() - make_interval(secs => i)
FROM generate_series(1, 1000000) i;

-- ── User entries: 1,000,000 ──────────────────────────────────────────────────

INSERT INTO ttrss_user_entries (ref_id, uuid, feed_id, orig_feed_id, owner_uid,
        marked, published, unread, score, tag_cache, label_cache)
SELECT e.id,
    'uuid-' || e.id,
    1 + (e.id % 300),
    NULL,
    1,
    (e.id % 20 = 5),
    (e.id % 50 = 7),
    (e.id % 10 = 0),
    0,
    '',
    ''
FROM ttrss_entries e;

-- ── Labels: 50, assigned to ~4000 articles each ──────────────────────────────

INSERT INTO ttrss_labels2 (owner_uid, caption)
SELECT 1, 'label-' || n FROM generate_series(1, 50) n;

INSERT INTO ttrss_user_labels2 (label_id, article_id)
SELECT 1 + (a.id % 50), a.id
FROM ttrss_entries a
WHERE a.id <= 200000;

-- ── Verify counts ────────────────────────────────────────────────────────────

SELECT 'entries' AS what, count(*) FROM ttrss_entries
UNION ALL SELECT 'user_entries', count(*) FROM ttrss_user_entries
UNION ALL SELECT 'unread', count(*) FROM ttrss_user_entries WHERE unread
UNION ALL SELECT 'marked', count(*) FROM ttrss_user_entries WHERE marked
UNION ALL SELECT 'published', count(*) FROM ttrss_user_entries WHERE published
UNION ALL SELECT 'feeds', count(*) FROM ttrss_feeds
UNION ALL SELECT 'categories', count(*) FROM ttrss_feed_categories
UNION ALL SELECT 'labels', count(*) FROM ttrss_labels2
UNION ALL SELECT 'user_labels2', count(*) FROM ttrss_user_labels2;