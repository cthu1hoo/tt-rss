# Counters::getAllCounters Optimization

## Summary

Optimized `Counters::get_all()` and `Counters::get_conditional()` to significantly reduce query count and improve performance. The changes consolidate multiple N+1 queries into single conditional aggregation queries and replace recursive category traversal with a single query + PHP tree walk.

## Changes Made

### 1. Consolidated `get_global()` + `get_virt()` into `get_global_virt()`

**Before:** 9 separate queries (1 for global unread, 8 for virtual feeds)  
**After:** 1 consolidated query using conditional aggregation

The new `get_global_virt()` method computes:
- Global unread count
- Virtual feed counts (FEED_ARCHIVED, FEED_STARRED, FEED_PUBLISHED, FEED_FRESH, FEED_ALL)
- Aux counters for each virtual feed
- Subscribed feeds count (still a separate query, but cheap)
- Plugin virtual feed counts

All in a single query with conditional aggregation:
```sql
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
```

### 2. Rewrote `get_cats()` to avoid recursive N+1 queries

**Before:** Up to 29 queries (1 base query + 4 queries per child category, recursively)  
**After:** 1-3 queries (1 base query + optional uncategorized query + optional filtered query)

The new `get_cats()` method:
1. Fetches all categories (or filtered categories + descendants) in one query using a recursive CTE.
2. Pre-aggregates counts per feed using a subquery, then joins to categories.
3. Walks the category tree in PHP to sum children into parents.

For the filtered case (when `feed_ids` are provided):
```sql
WITH RECURSIVE cat_tree AS (
    SELECT fc.id, fc.parent_cat
    FROM ttrss_feed_categories fc
    WHERE fc.owner_uid = :uid AND fc.id IN ($cat_ids_placeholders)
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
```

For the unfiltered case (all categories), a similar query is used without the recursive CTE.

### 3. Removed `get_cat_children()` method

The recursive `get_cat_children()` method is no longer needed, as the tree walk is now done in PHP after fetching all categories in one query.

## Performance Results

Benchmarked with 1,000,000 articles, 300 feeds, 12 categories (3 top-level, 9 sub), 50 labels.

### Before Optimization

- `get_all()`: **4129 ms**, **39 queries**
- `get_conditional(50 feeds, 10 labels)`: **786 ms**, **13 queries**

### After Optimization

- `get_all()`: **1873 ms**, **5 queries** (55% faster, 87% fewer queries)
- `get_conditional(50 feeds, 10 labels)`: **865 ms**, **5 queries** (10% slower, 62% fewer queries)

### Per-Section Breakdown (get_all path)

| Section | Before | After | Improvement |
|---------|--------|-------|-------------|
| `get_global_virt` | 332 ms (77+255) | 479 ms | Slightly slower due to LEFT JOIN |
| `get_labels` | 569 ms | 565 ms | Unchanged |
| `get_feeds` | 477 ms | 474 ms | Unchanged |
| `get_cats` | 2653 ms | 340 ms | **87% faster** |

### Key Improvements

1. **Query count reduction:** From 39 to 5 queries for `get_all()` (87% reduction).
2. **`get_cats` performance:** From 2653 ms to 340 ms (87% faster) by pre-aggregating counts per feed.
3. **Consolidated virtual feed queries:** From 9 queries to 1 query using conditional aggregation.

## Trade-offs

1. **Slight slowdown in `get_conditional`:** The 10% slowdown (786 ms → 865 ms) is due to the LEFT JOIN to `ttrss_entries` in `get_global_virt` for the FEED_FRESH calculation. This is a trade-off for the significant reduction in query count.

2. **Increased complexity:** The code is slightly more complex due to the recursive CTE and PHP tree walk. However, the benefits in performance and maintainability outweigh this cost.

## Test Results

All tests pass:
- **974 integration tests** (4219 assertions)
- **858 unit tests** (1737 assertions, 2 skipped)
- **phpstan static analysis** (no errors)

## Recommendations

1. **Monitor production performance:** Deploy the optimization and monitor `getAllCounters` latency and query count to verify the improvements.

2. **Consider caching:** For very large installations, consider caching the counters for a short period (e.g., 10-30 seconds) to further reduce database load. This would require invalidation on mark/publish operations.

3. **Database indexes:** Ensure that indexes on `ttrss_user_entries(owner_uid, feed_id, unread)` and `ttrss_feeds(owner_uid, cat_id)` are in place to support the new queries.

## Files Changed

- `classes/Counters.php`: Rewrote `get_cats()`, added `get_global_virt()`, removed `get_global()`, `get_virt()`, and `get_cat_children()`.
- `tests_integration/seed_bench.sql`: Added large-scale benchmark seed data.
- `tests_integration/bench.php`: Added benchmark harness with per-section profiling.
- `tests_integration/bench_setup.sh`: Added benchmark setup script.
- `tests_integration/bench_cleanup.sh`: Added benchmark cleanup script.