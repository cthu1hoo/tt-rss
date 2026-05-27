# tt-rss PHP Codebase & Test Coverage Analysis

## Current State

| Metric | Value |
|---|---|
| **Total PHP source files** | 79 files in `classes/`, `lib/`, `include/` (~26.5K lines) |
| **Test files** | 16 files (15 test classes + 2 bootstrap files), ~6,500 lines of test code |
| **Unit tests** | 5 test classes, 49 tests, 117 assertions |
| **Integration tests** | 11 test classes, 340 tests, 1,137 assertions (6 errors due to read-only filesystem) |
| **Total** | 389 tests, 1,254 assertions |
| **Test coverage** | Low — ~4-5% of the codebase has tests (no xdebug/pcov available for line-level measurement) |

---

## Well-Tested Areas

| Class | Test File(s) | Coverage |
|---|---|---|
| `Config` | `ConfigTest.php` | Good — `get_self_url()`, `cast_to()`, `get_self_dir()` (15 tests, 34 assertions) |
| `Crypt` | `CryptTest.php` | Good — key generation, encrypt/decrypt roundtrip, tamper detection, unicode, large payloads (18 tests, 34 assertions) |
| `Feeds` | `FeedsTest.php`, `FeedsIntegrationTest.php`, `FeedsCountersIntegrationTest.php`, `FeedsHeadlinesIntegrationTest.php`, `FeedsSearchIntegrationTest.php` | Excellent — titles, counters, headlines, search SQL (83 tests, ~500+ assertions) |
| `UrlHelper` | `UrlHelperTest.php` | Good — `rewrite_relative()`, `fetch()` with mocking (2 tests, 26 assertions) |
| `RPC` | `RPCTest.php` | Good — `mark()`, `publ()`, `delete()`, `markSelected()`, `publishSelected()` (10 tests) |
| `UserHelper` | `UserHelperTest.php` | Good — `authenticate()`, password hashing (9 tests, 6 errors from read-only fs) |
| `Sanitizer` | `SanitizerTest.php` (unit), `SanitizerTest.php` (integration) | Expanded — 11 unit + 161 integration assertions covering XSS payloads, allowed tags, attribute handling |
| `API` | `ApiTest.php` | Good — endpoint parameter validation, response formats (10 tests) |
| `RSSUtils` | `UpdateRssFeedIntegrationTest.php` | Partial — feed update logic (10 tests) |
| `Sessions` | `SessionsIntegrationTest.php` | Growing — CRUD lifecycle, encryption roundtrip, session validation (29 tests, 53 assertions) |
| `TimeHelper` | `TimeHelperTest.php` | Good — date formatting, parsing, humanization (42 tests, 46 assertions) |

---

## Priority Recommendations: Where to Add Tests Next

### P0 — High-Impact, Low-Hanging Fruit (Pure Logic, No DB)

These classes have pure logic methods that are easy to test without a database:

1. **`Errors.php`** (1.1 KB, 1 class)
   - Methods: `to_json()`, `libxml_last_error()`, `format_libxml_error()`
   - Test: JSON error serialization, libxml error formatting

2. **`Config::cast_to()` edge cases** — already partially tested, but missing:
   - `T_FLOAT` casting
   - `T_ARRAY` casting
   - Invalid type codes

3. **`include/controls_compat.php`** utility functions
   - `stylesheet_tag()`, `javascript_tag()`, `format_warning()`, `format_notice()`, `format_error()`
   - Test: HTML output correctness, attribute escaping

4. **`MiniTemplator.class.php`** (921 lines)
   - Template parsing engine — critical for rendering
   - Test: variable substitution, loop constructs, conditionals, nested templates

---

### P1 — Core Business Logic (Needs DB, but high value)

These are critical path classes with complex logic:

5. **`Article.php`** (15.4 KB, 24 methods)
   - Methods: `_catchup_by_id()`, `_catchup_by_feed()`, `get_headline()`, `get_content()`
   - Test: catchup operations, headline retrieval, content extraction

6. **`OPML.php`** (20.5 KB, 5 private methods)
   - Methods: `opml_export()`, `opml_import()` — import/export is a major feature
   - Test: export correctness, import with nested categories, malformed OPML handling

7. **`Pref_Filters.php`** (33.6 KB, 11 private methods)
   - Methods: `_save_rules_and_actions()`, `_optimize()`, `_clone_rules_and_actions()`
   - Test: filter rule persistence, optimization, cloning

8. **`Pref_Prefs.php`** (48.5 KB) — the largest class
    - Methods: `save_prefs()`, `get_prefs()`, preference validation
    - Test: preference save/load roundtrip, validation rules

9. **`Sanitizer.php`** (8.7 KB) — 161 integration assertions already exist
    - Methods: `sanitize()` — XSS prevention (see integration `SanitizerTest.php`)
    - Remaining gaps: edge cases in allowed element handling, attribute value encoding

10. **`FeedParser.php`** (6.5 KB)
    - Methods: `parse()`, `get_feed()` — RSS/Atom parsing
    - Test: RSS 2.0 parsing, Atom parsing, malformed feed handling

---

### P2 — Important Classes with No Tests

11. **`Scheduler.php`** (5.3 KB)
    - Methods: `getInstance()`, `set_name()`, `purge_orphaned_tasks()`
    - Test: singleton pattern, task management, orphan cleanup

12. **`DiskCache.php`** (472 lines)
    - Methods: `download()`, `get_url()`, `get_redirect_url()`, `rewrite_urls()`, `touch()`
    - Test: file operations, URL rewriting, download with mocking

13. **`Debug.php`** (3.6 KB)
    - Methods: `log()`, `set_enabled()`, `set_loglevel()`, `enable_html()`
    - Test: logging levels, output formatting, HTML mode

14. **`Mailer.php`** (2.1 KB)
    - Methods: `send()` — email delivery
    - Test: email formatting, attachment handling (mock SMTP)

15. **`OtelInstrumentation.php`** (3.8 KB)
    - Methods: OpenTelemetry tracing setup
    - Test: span creation, attribute propagation

---

### P3 — Plugin System & Complex Classes

16. **`Plugin.php`** (7.5 KB) — abstract base class
    - Methods: `flags()`, `csrf_ignore()`, `api_version()`, `is_public_method()`
    - Test: method visibility checks, API versioning

17. **`PluginHost.php`** (948 lines) — plugin lifecycle management
    - Methods: `getInstance()`, `register_plugin()`, `load_data()`, `save_data()`
    - Test: plugin registration, data persistence, hook dispatching

18. **`RSSUtils.php`** (2 KB, 68 KB total) — feed update logic
    - Already partially tested via `UpdateRssFeedIntegrationTest.php`
    - Missing: `update_rss_feed()` error paths, `update_feeds()` batching logic

19. **`Feeds.php`** (2.4 KB, 74 KB total) — the biggest class
    - Already well-tested for `get_headlines()`, `_get_counters()`, `_search_to_sql()`
    - Missing: `_catchup()`, `_refresh_feeds()`, `_update_article_cache()`, `get_feed_by_url()`

---

### P4 — Handler/Router Classes (HTTP Layer)

20. **`Handler.php`** + **`Handler_Public.php`** (920 lines)
    - Methods: `pluginhandler()`, `healthcheck()`, `generate_syndicated_feed()`
    - Test: syndication feed generation, health check endpoint

21. **`Router_Index.php`** (13 KB)
    - Test: route matching, request dispatching

22. **`API.php`** (920 lines, 28.5 KB) — the main API
    - Test: API endpoint parameter validation, response format

---

## Recommended Test File Structure

```
tests/
├── ConfigTest.php              # ✓ existing (15 tests)
├── CryptTest.php               # ✓ existing (18 tests)
├── FeedsTest.php               # ✓ existing (3 tests)
├── SanitizerTest.php           # ✓ existing (11 tests)
├── UrlHelperTest.php           # ✓ existing (2 tests)
├── ErrorsTest.php              # NEW: error serialization
├── MiniTemplatorTest.php       # NEW: template parsing
├── FeedParserTest.php          # NEW: RSS/Atom parsing
├── OPMLTest.php                # NEW: import/export
├── DebugTest.php               # NEW: logging

tests_integration/
├── DbTestCase.php              # ✓ existing (base class)
├── IntegrationTestCase.php     # ✓ existing (base class)
├── FeedsIntegrationTest.php    # ✓ existing (14 tests)
├── FeedsCountersIntegrationTest.php  # ✓ existing (29 tests)
├── FeedsHeadlinesIntegrationTest.php # ✓ existing (20 tests)
├── FeedsSearchIntegrationTest.php    # ✓ existing (6 tests)
├── RPCTest.php                 # ✓ existing (10 tests)
├── ApiTest.php                 # ✓ existing (10 tests)
├── UpdateRssFeedIntegrationTest.php  # ✓ existing (10 tests)
├── UserHelperTest.php          # ✓ existing (9 tests, 6 errors)
├── SanitizerTest.php           # ✓ existing (161 tests)
├── SessionsIntegrationTest.php # ✓ existing (29 tests)
├── TimeHelperTest.php          # ✓ existing (42 tests)
├── ArticleIntegrationTest.php  # NEW: catchup, headline, content
├── PrefFiltersIntegrationTest.php  # NEW: filter CRUD
├── PrefPrefsIntegrationTest.php  # NEW: preference management
├── DiskCacheIntegrationTest.php  # NEW: caching operations
├── PluginIntegrationTest.php   # NEW: plugin lifecycle
├── HandlerPublicIntegrationTest.php  # NEW: syndication, healthcheck
└── HandlerAdministrativeIntegrationTest.php  # NEW: admin endpoints
```

---

## Quick Wins (Highest ROI)

1. **Add `ErrorsTest.php`** — tiny class (1.1 KB), simple assertions (JSON error serialization, libxml error formatting)
2. **Add `MiniTemplatorTest.php`** — critical rendering engine, pure logic (921 lines)
3. **Add `DebugTest.php`** — logging levels, output formatting (3.6 KB)
4. **Add `FeedParserTest.php`** — RSS/Atom parsing logic (6.5 KB)
5. **Add `OPMLTest.php`** — import/export is a major feature (20.5 KB)

These 5 would add ~80+ new assertions with minimal infrastructure (no database needed).

---

## Notes

- **No code coverage driver available**: xdebug and pcov are not installed, so line-level coverage cannot be measured. Coverage estimates are based on manual inspection of test classes vs. source classes.
- **Integration test errors**: 6 tests in `UserHelperTest` fail due to a read-only filesystem (`/var/lib/php/sessions`). These tests work in writable environments.
- **Sanitizer coverage expanded**: The integration `SanitizerTest.php` covers 161 assertions across XSS payloads, allowed tags, and attribute handling.
- **Sessions integration tests added** (May 2026): `SessionsIntegrationTest.php` covers CRUD lifecycle, encryption roundtrip, and session validation (29 tests, 53 assertions).
- **TimeHelper integration tests added** (May 2026): `TimeHelperTest.php` covers date formatting, parsing, and humanization (42 tests, 46 assertions).
