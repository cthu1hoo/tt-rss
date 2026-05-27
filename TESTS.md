# tt-rss PHP Codebase & Test Coverage Analysis

## Current State

| Metric | Value |
|---|---|
| **Total PHP source files** | ~70 files in `classes/`, `lib/`, `include/` (~25K lines) |
| **Unit tests** | 3 test files, 23 tests, 68 assertions (3 skipped) |
| **Integration tests** | 11 test files, 110 tests, 722 assertions (6 errors due to read-only filesystem) |
| **Test coverage** | Very low — only ~4-5% of the codebase has tests |

---

## Well-Tested Areas

| Class | Test File | Coverage |
|---|---|---|
| `Config` | `ConfigTest.php` | Good — `get_self_url()`, `cast_to()`, `get_self_dir()` |
| `Feeds` | `FeedsTest.php`, `FeedsIntegrationTest.php`, `FeedsCountersIntegrationTest.php`, `FeedsHeadlinesIntegrationTest.php`, `FeedsSearchIntegrationTest.php` | Excellent — titles, counters, headlines, search SQL |
| `UrlHelper` | `UrlHelperTest.php` | Good — `rewrite_relative()`, `fetch()` with mocking |
| `RPC` | `RPCTest.php` | Good — `mark()`, `publ()`, `delete()`, `markSelected()`, `publishSelected()` |
| `UserHelper` | `UserHelperTest.php` | Good — `authenticate()`, password hashing |
| `Sanitizer` | `SanitizerTest.php` | Minimal — only 2 assertions |

---

## Priority Recommendations: Where to Add Tests Next

### P0 — High-Impact, Low-Hanging Fruit (Pure Logic, No DB)

These classes have pure logic methods that are easy to test without a database:

1. **`Crypt.php`** (2.1 KB, 1 class)
   - Methods: `encrypt()`, `decrypt()` — critical security class with no tests
   - Test: symmetric encryption/decryption roundtrip, invalid key handling

2. **`Errors.php`** (1.1 KB, 1 class)
   - Methods: `to_json()`, `libxml_last_error()`, `format_libxml_error()`
   - Test: JSON error serialization, libxml error formatting

3. **`TimeHelper.php`** (3.1 KB)
   - Methods: `format()`, `parse()`, `humanize()` — date formatting logic
   - Test: various date formats, timezone handling, human-readable output

4. **`Config::cast_to()` edge cases** — already partially tested, but missing:
   - `T_FLOAT` casting
   - `T_ARRAY` casting
   - Invalid type codes

5. **`include/controls_compat.php`** utility functions
   - `stylesheet_tag()`, `javascript_tag()`, `format_warning()`, `format_notice()`, `format_error()`
   - Test: HTML output correctness, attribute escaping

6. **`MiniTemplator.class.php`** (921 lines)
   - Template parsing engine — critical for rendering
   - Test: variable substitution, loop constructs, conditionals, nested templates

---

### P1 — Core Business Logic (Needs DB, but high value)

These are critical path classes with complex logic:

7. **`Article.php`** (15.4 KB, 24 methods)
   - Methods: `_catchup_by_id()`, `_catchup_by_feed()`, `get_headline()`, `get_content()`
   - Test: catchup operations, headline retrieval, content extraction

8. **`OPML.php`** (20.5 KB, 5 private methods)
   - Methods: `opml_export()`, `opml_import()` — import/export is a major feature
   - Test: export correctness, import with nested categories, malformed OPML handling

9. **`Pref_Filters.php`** (33.6 KB, 11 private methods)
   - Methods: `_save_rules_and_actions()`, `_optimize()`, `_clone_rules_and_actions()`
   - Test: filter rule persistence, optimization, cloning

10. **`Pref_Prefs.php`** (48.5 KB) — the largest class
    - Methods: `save_prefs()`, `get_prefs()`, preference validation
    - Test: preference save/load roundtrip, validation rules

11. **`Sanitizer.php`** (8.7 KB) — only 2 assertions currently
    - Methods: `sanitize()` — XSS prevention
    - Test: XSS payload blocking, allowed elements, attribute stripping, entity encoding

12. **`FeedParser.php`** (6.5 KB)
    - Methods: `parse()`, `get_feed()` — RSS/Atom parsing
    - Test: RSS 2.0 parsing, Atom parsing, malformed feed handling

---

### P2 — Important Classes with No Tests

13. **`Scheduler.php`** (5.3 KB)
    - Methods: `getInstance()`, `set_name()`, `purge_orphaned_tasks()`
    - Test: singleton pattern, task management, orphan cleanup

14. **`Sessions.php`** (4.9 KB)
    - Methods: `validate_session()`, `extend_session()`, `write()`, `destroy()`, `gc()`
    - Test: session validation, extension, garbage collection

15. **`DiskCache.php`** (472 lines)
    - Methods: `download()`, `get_url()`, `get_redirect_url()`, `rewrite_urls()`, `touch()`
    - Test: file operations, URL rewriting, download with mocking

16. **`Debug.php`** (3.6 KB)
    - Methods: `log()`, `set_enabled()`, `set_loglevel()`, `enable_html()`
    - Test: logging levels, output formatting, HTML mode

17. **`Mailer.php`** (2.1 KB)
    - Methods: `send()` — email delivery
    - Test: email formatting, attachment handling (mock SMTP)

18. **`OtelInstrumentation.php`** (3.8 KB)
    - Methods: OpenTelemetry tracing setup
    - Test: span creation, attribute propagation

---

### P3 — Plugin System & Complex Classes

19. **`Plugin.php`** (7.5 KB) — abstract base class
    - Methods: `flags()`, `csrf_ignore()`, `api_version()`, `is_public_method()`
    - Test: method visibility checks, API versioning

20. **`PluginHost.php`** (948 lines) — plugin lifecycle management
    - Methods: `getInstance()`, `register_plugin()`, `load_data()`, `save_data()`
    - Test: plugin registration, data persistence, hook dispatching

21. **`RSSUtils.php`** (2 KB, 68 KB total) — feed update logic
    - Already partially tested via `UpdateRssFeedIntegrationTest.php`
    - Missing: `update_rss_feed()` error paths, `update_feeds()` batching logic

22. **`Feeds.php`** (2.4 KB, 74 KB total) — the biggest class
    - Already well-tested for `get_headlines()`, `_get_counters()`, `_search_to_sql()`
    - Missing: `_catchup()`, `_refresh_feeds()`, `_update_article_cache()`, `get_feed_by_url()`

---

### P4 — Handler/Router Classes (HTTP Layer)

23. **`Handler.php`** + **`Handler_Public.php`** (920 lines)
    - Methods: `pluginhandler()`, `healthcheck()`, `generate_syndicated_feed()`
    - Test: syndication feed generation, health check endpoint

24. **`Router_Index.php`** (13 KB)
    - Test: route matching, request dispatching

25. **`API.php`** (920 lines, 28.5 KB) — the main API
    - Test: API endpoint parameter validation, response format

---

## Recommended Test File Structure

```
tests/
├── ConfigTest.php              # ✓ existing
├── CryptTest.php               # NEW: encryption roundtrip
├── ErrorsTest.php              # NEW: error serialization
├── TimeHelperTest.php          # NEW: date formatting
├── MiniTemplatorTest.php       # NEW: template parsing
├── SanitizerTest.php           # NEW: XSS prevention (expand from 2 assertions)
├── FeedParserTest.php          # NEW: RSS/Atom parsing
├── OPMLTest.php                # NEW: import/export
├── SessionsTest.php            # NEW: session management
├── DebugTest.php               # NEW: logging

tests_integration/
├── ArticleIntegrationTest.php  # NEW: catchup, headline, content
├── PrefFiltersIntegrationTest.php  # NEW: filter CRUD
├── PrefPrefsIntegrationTest.php  # NEW: preference management
├── DiskCacheIntegrationTest.php  # NEW: caching operations
├── PluginIntegrationTest.php   # NEW: plugin lifecycle
├── RSSUtilsIntegrationTest.php # NEW: feed update edge cases
├── HandlerPublicIntegrationTest.php  # NEW: syndication, healthcheck
└── APIIntegrationTest.php      # NEW: endpoint validation
```

---

## Quick Wins (Highest ROI)

1. **Expand `SanitizerTest.php`** from 2 → 20+ assertions (XSS prevention is critical)
2. **Add `CryptTest.php`** — small class, security-critical, pure logic
3. **Add `TimeHelperTest.php`** — pure logic, many formatting edge cases
4. **Add `ErrorsTest.php`** — tiny class, simple assertions
5. **Add `MiniTemplatorTest.php`** — critical rendering engine, pure logic

These 5 would add ~100+ new assertions with minimal infrastructure (no database needed).
