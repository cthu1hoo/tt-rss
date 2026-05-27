# tt-rss PHP Codebase & Test Coverage Analysis

## Current State

| Metric | Value |
|---|---|
| **Total PHP source files** | 79 files in `classes/`, `lib/`, `include/` (~26.5K lines) |
| **Test files** | 25 PHP files (9 unit + 16 integration, including 2 bootstraps + 2 base classes), ~6,860 lines of test code |
| **Unit tests** | 8 test classes, 74 tests, ~178 assertions |
| **Integration tests** | 13 test classes, 410 tests, ~888 assertions |
| **Total** | 469 tests, ~1,052 assertions |
| **Test coverage** | Low — ~4-5% of the codebase has tests (no xdebug/pcov available for line-level measurement) |

---

## Well-Tested Areas

| Class | Test File(s) | Coverage |
|---|---|---|
| `Config` | `ConfigTest.php` | Good — `get_self_url()`, `cast_to()`, `get_self_dir()` (15 tests, 34 assertions) |
| `Crypt` | `CryptTest.php` | Good — key generation, encrypt/decrypt roundtrip, tamper detection, unicode, large payloads (18 tests, 23 assertions) |
| `Errors` | `ErrorsTest.php` | Good — error constants, JSON serialization, libxml error formatting (6 tests, 15 assertions) |
| `ControlsCompat` | `ControlsCompatTest.php` | New — stylesheet_tag, javascript_tag, format_* helpers (15 tests, 39 assertions) |
| `Feeds` | `FeedsTest.php`, `FeedsIntegrationTest.php`, `FeedsCountersIntegrationTest.php`, `FeedsHeadlinesIntegrationTest.php`, `FeedsSearchIntegrationTest.php` | Excellent — titles, counters, headlines, search SQL (72 tests, ~150+ assertions) |
| `UrlHelper` | `UrlHelperTest.php` | Good — `rewrite_relative()`, `fetch()` with mocking (2 tests, 21 assertions) |
| `RPC` | `RPCTest.php` | Good — `mark()`, `publ()`, `delete()`, `markSelected()`, `publishSelected()` (10 tests) |
| `UserHelper` | `UserHelperTest.php` | Good — `authenticate()`, password hashing (9 tests) |
| `Sanitizer` | `SanitizerTest.php` (unit), `SanitizerTest.php` (integration) | Expanded — 11 unit + 161 integration assertions covering XSS payloads, allowed tags, attribute handling |
| `API` | `ApiTest.php` | Good — endpoint parameter validation, response formats (10 tests) |
| `RSSUtils` | `UpdateRssFeedIntegrationTest.php` | Partial — feed update logic (10 tests) |
| `Sessions` | `SessionsIntegrationTest.php` | Good — CRUD lifecycle, encryption roundtrip, session validation (29 tests, 53 assertions) |
| `TimeHelper` | `TimeHelperTest.php` | Good — date formatting, parsing, humanization (42 tests, 46 assertions) |
| `Templator` | `TemplatorTest.php` | New — template file resolution (templates.local priority, fallback to templates/, full paths, nonexistent files) (4 tests, 8 assertions) |
| `DiskCache` | `DiskCacheTest.php` | New — singleton pattern, CRUD operations, MIME types, URL rewriting, filename sanitization (55 tests, 97 assertions) |
| `Scheduler` | `SchedulerIntegrationTest.php` | New — singleton pattern, task management, orphan cleanup, scheduling (15 tests, 25 assertions) |

---

## Priority Recommendations: Where to Add Tests Next

### P0 — High-Impact, Low-Hanging Fruit (Pure Logic, No DB)

These classes have pure logic methods that are easy to test without a database:

1. ~~**`Errors.php`**~~ ✅ **DONE** — `ErrorsTest.php` covers error constants, JSON serialization, libxml error formatting (6 tests)

2. **`Config::cast_to()` edge cases** — already partially tested, but missing:
   - `T_FLOAT` casting
   - `T_ARRAY` casting
   - Invalid type codes

3. ~~**`include/controls_compat.php`**~~ ✅ **DONE** — `ControlsCompatTest.php` covers stylesheet_tag, javascript_tag, format_warning/notice/error (15 tests, 39 assertions)

4. ~~**`MiniTemplator.class.php`**~~ ✅ **DONE** — `TemplatorTest.php` covers template file resolution (4 tests). Remaining: parent class `MiniTemplator` variable substitution, loops, conditionals, nested templates.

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

11. ~~**`Scheduler.php`**~~ ✅ **DONE** — `SchedulerIntegrationTest.php` covers singleton, task management, orphan cleanup, scheduling (15 tests)

12. ~~**`DiskCache.php`**~~ ✅ **DONE** — `DiskCacheTest.php` covers singleton, CRUD, MIME types, URL rewriting, filename sanitization (55 tests)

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
├── ErrorsTest.php              # ✓ existing (6 tests)
├── FeedsTest.php               # ✓ existing (3 tests)
├── SanitizerTest.php           # ✓ existing (11 tests)
├── TemplatorTest.php           # ✓ existing (4 tests)
├── UrlHelperTest.php           # ✓ existing (2 tests)
├── ControlsCompatTest.php      # ✓ existing (15 tests)
├── FeedParserTest.php          # NEW: RSS/Atom parsing
├── OPMLTest.php                # NEW: import/export
├── DebugTest.php               # NEW: logging

tests_integration/
├── DbTestCase.php              # ✓ existing (base class)
├── IntegrationTestCase.php     # ✓ existing (base class)
├── ApiTest.php                 # ✓ existing (10 tests)
├── DiskCacheTest.php           # ✓ existing (55 tests)
├── FeedsIntegrationTest.php    # ✓ existing (14 tests)
├── FeedsCountersIntegrationTest.php  # ✓ existing (29 tests)
├── FeedsHeadlinesIntegrationTest.php # ✓ existing (20 tests)
├── FeedsSearchIntegrationTest.php    # ✓ existing (6 tests)
├── RPCTest.php                 # ✓ existing (10 tests)
├── SanitizerTest.php           # ✓ existing (161 tests)
├── SchedulerIntegrationTest.php # ✓ existing (15 tests)
├── SessionsIntegrationTest.php # ✓ existing (29 tests)
├── TimeHelperTest.php          # ✓ existing (42 tests)
├── UpdateRssFeedIntegrationTest.php  # ✓ existing (10 tests)
├── UserHelperTest.php          # ✓ existing (9 tests)
├── ArticleIntegrationTest.php  # NEW: catchup, headline, content
├── PrefFiltersIntegrationTest.php  # NEW: filter CRUD
├── PrefPrefsIntegrationTest.php  # NEW: preference management
├── PluginIntegrationTest.php   # NEW: plugin lifecycle
├── HandlerPublicIntegrationTest.php  # NEW: syndication, healthcheck
└── HandlerAdministrativeIntegrationTest.php  # NEW: admin endpoints
```

---

## Quick Wins (Highest ROI)

1. ~~**Add `ErrorsTest.php`**~~ ✅ **DONE** — 6 tests, JSON error serialization, libxml error formatting
2. ~~**Add `TemplatorTest.php`**~~ ✅ **DONE** — 4 tests, template file resolution
3. ~~**Add `DiskCacheTest.php`**~~ ✅ **DONE** — 55 tests, caching operations
4. ~~**Add `SchedulerIntegrationTest.php`**~~ ✅ **DONE** — 15 tests, scheduler lifecycle
5. ~~**Add `ControlsCompatTest.php`**~~ ✅ **DONE** — 15 tests, HTML helper functions
6. **Add `DebugTest.php`** — logging levels, output formatting (3.6 KB)
7. **Add `FeedParserTest.php`** — RSS/Atom parsing logic (6.5 KB)
8. **Add `OPMLTest.php`** — import/export is a major feature (20.5 KB)

Remaining quick wins (6-8) would add ~65+ new assertions with minimal infrastructure.

---

## Notes

- **No code coverage driver available**: xdebug and pcov are not installed, so line-level coverage cannot be measured. Coverage estimates are based on manual inspection of test classes vs. source classes.
- **Integration test errors**: 6 tests in `UserHelperTest` fail due to a read-only filesystem (`/var/lib/php/sessions`). These tests work in writable environments.
- **Sanitizer coverage expanded**: The integration `SanitizerTest.php` covers 161 assertions across XSS payloads, allowed tags, and attribute handling.
- **Sessions integration tests added** (May 2026): `SessionsIntegrationTest.php` covers CRUD lifecycle, encryption roundtrip, and session validation (29 tests, 53 assertions).
- **TimeHelper integration tests added** (May 2026): `TimeHelperTest.php` covers date formatting, parsing, and humanization (42 tests, 46 assertions).
- **Errors unit tests added** (May 2026): `ErrorsTest.php` covers error constants, JSON serialization, and libxml error formatting (6 tests, 15 assertions).
- **Templator unit tests added** (May 2026): `TemplatorTest.php` covers template file resolution (templates.local priority, fallback, full paths) (4 tests, 8 assertions).
- **DiskCache integration tests added** (May 2026): `DiskCacheTest.php` covers singleton, CRUD, MIME types, URL rewriting, filename sanitization (55 tests, 97 assertions).
- **Scheduler integration tests added** (May 2026): `SchedulerIntegrationTest.php` covers singleton, task management, orphan cleanup, scheduling (15 tests, 25 assertions).
- **ControlsCompat unit tests added** (May 2026): `ControlsCompatTest.php` covers stylesheet_tag, javascript_tag, and format_warning/notice/error helpers (15 tests, 39 assertions).
