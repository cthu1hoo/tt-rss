# tt-rss PHP Codebase & Test Coverage Analysis

## Current State

| Metric | Value |
|---|---|
| **Total PHP source files** | 65 files in `classes/`, `lib/`, `include/` (~26.5K lines) |
| **Test files** | 25 PHP files (9 unit + 16 integration, including 2 bootstraps + 2 base classes), ~6,860 lines of test code |
| **Unit tests** | 8 test classes, 70 tests, ~178 assertions |
| **Integration tests** | 13 test classes, 410 tests, ~888 assertions |
| **Total** | 480 tests, ~1,052 assertions |
| **Test coverage** | Low — ~4-5% of the codebase has tests (no xdebug/pcov available for line-level measurement) |

---

## Well-Tested Areas

| Class | Test File(s) | Coverage |
|---|---|---|
| `Config` | `ConfigTest.php` | Good — `get_self_url()`, `cast_to()` (T_INT, T_STRING, T_BOOL), `get_self_dir()` (15 tests, 34 assertions) |
| `Crypt` | `CryptTest.php` | Good — key generation, encrypt/decrypt roundtrip, tamper detection, unicode, large payloads (18 tests, 23 assertions) |
| `Errors` | `ErrorsTest.php` | Good — error constants, JSON serialization, libxml error formatting (6 tests, 15 assertions) |
| `ControlsCompat` | `ControlsCompatTest.php` | Good — `stylesheet_tag()`, `javascript_tag()`, `format_*` helpers (15 tests, 39 assertions) |
| `Feeds` | `FeedsTest.php`, `FeedsIntegrationTest.php`, `FeedsCountersIntegrationTest.php`, `FeedsHeadlinesIntegrationTest.php`, `FeedsSearchIntegrationTest.php` | Excellent — titles, counters, headlines, search SQL (72 tests, ~150+ assertions) |
| `UrlHelper` | `UrlHelperTest.php` | Good — `rewrite_relative()`, `fetch()` with Guzzle mocking (2 tests, 21 assertions) |
| `RPC` | `RPCTest.php` | Good — `mark()`, `publ()`, `delete()`, `markSelected()`, `publishSelected()` (10 tests) |
| `UserHelper` | `UserHelperTest.php` | Good — `authenticate()`, password hashing (9 tests) |
| `Sanitizer` | `SanitizerTest.php` (unit + integration) | Excellent — 11 unit + 161 integration assertions covering XSS payloads, allowed tags, attribute handling |
| `API` | `ApiTest.php` | Good — endpoint parameter validation, response formats (10 tests) |
| `RSSUtils` | `UpdateRssFeedIntegrationTest.php` | Partial — feed update logic (10 tests) |
| `Sessions` | `SessionsIntegrationTest.php` | Good — CRUD lifecycle, encryption roundtrip, session validation (29 tests, 53 assertions) |
| `TimeHelper` | `TimeHelperTest.php` | Good — date formatting, parsing, humanization (42 tests, 46 assertions) |
| `Templator` | `TemplatorTest.php` | Good — template file resolution (templates.local priority, fallback to templates/, full paths, nonexistent files) (4 tests, 8 assertions) |
| `DiskCache` | `DiskCacheTest.php` | Good — singleton pattern, CRUD operations, MIME types, URL rewriting, filename sanitization (55 tests, 97 assertions) |
| `Scheduler` | `SchedulerIntegrationTest.php` | Good — singleton pattern, task management, orphan cleanup, scheduling (15 tests, 25 assertions) |

---

## Priority Recommendations: Where to Add Tests Next

### P0 — High-Impact, Low-Hanging Fruit (Pure Logic, No DB)

These classes have pure logic methods that are easy to test without a database:

1. **`Debug.php`** (3.6 KB)
   - Methods: `log()`, `set_enabled()`, `set_loglevel()`, `get_loglevel()`, `map_loglevel()`, `enable_html()`, `set_quiet()`
   - Test: log level constants, `map_loglevel()` valid/invalid inputs, `enabled()` getter/setter, HTML vs plain output formatting, file logging with temp files
   - Pattern: mock `$_SERVER`, use temp files, assert output buffers

2. **`FeedParser.php`** (249 lines, 6.5 KB)
   - Methods: `init()`, `get_type()`, `get_title()`, `get_link()`, `get_items()`, `get_links()`, `error()`, `errors()`
   - Test: RSS 2.0 parsing, Atom 1.0 parsing, Atom 0.3 parsing, RDF parsing, malformed XML handling, unknown feed types, link extraction with rel attributes
   - Pattern: create DOMDocument from XML strings, assert parsed properties

3. **`FeedItem_RSS.php` / `FeedItem_Atom.php`** (combined ~350 lines)
   - Methods: `get_id()`, `get_date()`, `get_link()`, `get_title()`, `get_content()`, `get_description()`, `get_categories()`, `get_enclosures()`, `get_author()`, `get_language()`
   - Test: various date formats (pubDate, dc:date, updated, published), content types (xhtml, html, text), category normalization, enclosure parsing, language detection
   - Pattern: construct DOMElement from XML fragments, pass to FeedItem constructors

4. **`FeedEnclosure.php`** — simple data class, test construction and property access

5. **`UrlHelper::url_to_youtube_vid()`** — URL pattern matching for various YouTube URL formats

6. **`Config::cast_to()` edge cases** — already partially tested, but missing:
   - `T_FLOAT` casting (if applicable)
   - `T_ARRAY` casting
   - Invalid/null type codes
   - Edge cases for bool casting ("on", "off", "y", "n")

7. **`MiniTemplator` variable substitution** — TemplatorTest only covers file resolution; parent class needs tests for:
   - Variable substitution (`$var`, `$var.subvar`)
   - Block loops (`<!-- BEGIN block -->`, `<!-- END block -->`)
   - Conditional blocks (`<!-- IF condition -->`)
   - Nested blocks and subtemplates

---

### P1 — Core Business Logic (Needs DB, but high value)

These are critical path classes with complex logic:

8. **`OPML.php`** (657 lines, 20.5 KB)
   - Methods: `opml_export()`, `opml_import()`, `export()`, `get_feed_category()`
   - Test: export with nested categories, export with settings, import with feeds/categories/labels/filters, malformed OPML handling, duplicate detection
   - Pattern: use DbTestCase, verify database state after import/export

9. **`Article.php`** (575 lines, 15.4 KB)
   - Methods: `_catchup_by_id()`, `_catchup_by_feed()`, `get_headline()`, `get_content()`, `_get_labels()`
   - Test: catchup operations, headline retrieval, content extraction with CDATA, label caching
   - Pattern: use DbTestCase, manipulate articles in DB, assert state changes

10. **`Pref_Filters.php`** (1073 lines, 33.6 KB)
    - Methods: `_save_rules_and_actions()`, `_optimize()`, `_clone_rules_and_actions()`, filter matching
    - Test: filter rule persistence, optimization of redundant rules, cloning filters, match_on JSON parsing
    - Pattern: use DbTestCase, insert filter rules, verify DB state

11. **`Pref_Prefs.php`** (1547 lines, 48.5 KB) — the largest class
    - Methods: `save_prefs()`, `get_prefs()`, preference validation, profile support
    - Test: preference save/load roundtrip, validation rules, profile-based preferences, type coercion
    - Pattern: use DbTestCase, set prefs, reload, assert values

12. **`Pref_Feeds.php`** (1301 lines, 40+ KB)
    - Methods: feed management operations, category operations, feed addition/removal
    - Test: feed CRUD, category nesting, feed URL uniqueness, order management
    - Pattern: use DbTestCase, manipulate feeds and categories

13. **`Prefs.php`** (393 lines)
    - Methods: `get()`, `set()`, `get_all()`, preference retrieval and storage
    - Test: preference get/set roundtrip, type handling, profile scoping
    - Pattern: use DbTestCase, simple get/set assertions

---

### P2 — Important Classes with No Tests

14. **`Labels.php`** (233 lines)
    - Methods: `find_id()`, `find_caption()`, `get_all()`, `get_as_hash()`, `create()`, `remove()`, `add_article()`, `remove_article()`, `update_cache()`, `clear_cache()`, `label_to_feed_id()`, `feed_to_label_id()`
    - Test: label CRUD, label-to-feed ID conversion, cache operations, duplicate prevention
    - Pattern: use DbTestCase, verify label state and cache consistency

15. **`Counters.php`** (327 lines)
    - Methods: `get_all()`, `get_conditional()`, `get_feeds()`, `get_cats()`, `get_labels()`, `get_global()`, `get_virt()`
    - Test: counter aggregation, feed/category/label counter accuracy, virtual feed counters
    - Pattern: use DbTestCase, manipulate articles, verify counter values

16. **`CLI.php`** (593 lines)
    - Methods: CLI argument parsing, command dispatching, OPML import/export via CLI
    - Test: argument parsing, command routing, error handling for missing arguments
    - Pattern: mock `$_SERVER['argv']`, capture output

17. **`Debug.php`** — see P0 #1 above

18. **`Mailer.php`** (2.1 KB)
    - Methods: `mail()`, `set_error()`, `error()`
    - Test: email formatting, hook dispatching (mock PluginHost), error handling
    - Pattern: mock PluginHost, capture mail headers

19. **`OtelInstrumentation.php`** (3.8 KB)
    - Methods: OpenTelemetry tracing setup
    - Test: span creation, attribute propagation (requires OpenTelemetry SDK mock)

---

### P3 — Plugin System & Complex Classes

20. **`Plugin.php`** (753 lines) — abstract base class
    - Methods: `flags()`, `csrf_ignore()`, `api_version()`, `is_public_method()`
    - Test: method visibility checks, API versioning, flag handling

21. **`PluginHost.php`** (948 lines) — plugin lifecycle management
    - Methods: `getInstance()`, `register_plugin()`, `load_data()`, `save_data()`, `run_hooks()`, `get_hooks()`
    - Test: plugin registration, data persistence, hook dispatching, hook priority
    - Pattern: use DbTestCase, register mock plugins, verify hook execution

22. **`RSSUtils.php`** (2056 lines, 68 KB) — feed update logic
    - Already partially tested via `UpdateRssFeedIntegrationTest.php`
    - Missing: `update_rss_feed()` error paths, `update_feeds()` batching logic, feed refresh scheduling

23. **`Feeds.php`** (2404 lines, 74 KB) — the biggest class
    - Already well-tested for `get_headlines()`, `_get_counters()`, `_search_to_sql()`
    - Missing: `_catchup()`, `_refresh_feeds()`, `_update_article_cache()`, `get_feed_by_url()`, `_add_feed()`

---

### P4 — Handler/Router Classes (HTTP Layer)

24. **`Handler.php`** + **`Handler_Public.php`** (920 lines)
    - Methods: `pluginhandler()`, `healthcheck()`, `generate_syndicated_feed()`
    - Test: syndication feed generation, health check endpoint, route dispatching

25. **`Handler_Administrative.php`**
    - Methods: administrative endpoint handlers
    - Test: admin operations, permission checks

26. **`Handler_Protected.php`**
    - Methods: protected endpoint base logic
    - Test: CSRF handling, authentication checks

27. **`Router_Index.php`** (371 lines)
    - Test: route matching, request dispatching

28. **`Router_Prefs.php`**, **`Router_Public.php`**, **`Router_Backend.php`**
    - Test: route matching for each router

---

### P5 — Include Files & Helper Functions

29. **`include/functions.php`** (494 lines)
    - Functions: `truncate_string()`, `with_trailing_slash()`, `arr_qmarks()`, `bool_to_sql_bool()`, `clean()`, `init_plugins()`
    - Test: string truncation, SQL qmark generation, boolean-to-SQL conversion, URL path normalization, HTML cleaning

30. **`include/colors.php`** (404 lines, namespace `Colors`)
    - Functions: `_color_rgb2hsl()`, `_color_hsl2rgb()`, `_color_unpack()`, `_color_pack()`, `rgb2hsl()`, `hsl2rgb()`, `_resolve_htmlcolor()`, `colorPalette()`, `calculate_avg_color()`
    - Test: RGB↔HSL roundtrip conversion, hex color parsing, named color resolution, palette extraction
    - Pattern: pure logic, test color math with known values

31. **`Db_Migrations.php`** — database migration logic
    - Test: migration version tracking, migration execution order

32. **`Db_Prefs.php`** — preference storage abstraction
    - Test: preference get/set through DB layer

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
│
├── DebugTest.php               # NEW: log levels, output formatting, file logging
├── FeedParserTest.php          # NEW: RSS/Atom/RDF parsing
├── FeedItemTest.php            # NEW: RSS/Atom item extraction
├── ColorsTest.php              # NEW: color conversion (Colors namespace)
├── FunctionsTest.php           # NEW: truncate_string, arr_qmarks, clean, etc.
├── MiniTemplatorTest.php       # NEW: variable substitution, blocks, conditionals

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
│
├── OPMLIntegrationTest.php     # NEW: import/export lifecycle
├── ArticleIntegrationTest.php  # NEW: catchup, headline, content
├── PrefFiltersIntegrationTest.php  # NEW: filter CRUD
├── PrefPrefsIntegrationTest.php  # NEW: preference management
├── PrefFeedsIntegrationTest.php    # NEW: feed/category management
├── LabelsIntegrationTest.php   # NEW: label CRUD and cache
├── CountersIntegrationTest.php # NEW: counter accuracy
├── PluginIntegrationTest.php   # NEW: plugin lifecycle
├── PrefsIntegrationTest.php    # NEW: preference layer
├── HandlerPublicIntegrationTest.php    # NEW: syndication, healthcheck
├── HandlerAdministrativeIntegrationTest.php # NEW: admin endpoints
├── RouterTest.php              # NEW: route matching
└── CliTest.php                 # NEW: CLI argument parsing
```

---

## Quick Wins (Highest ROI)

1. ~~**Add `ErrorsTest.php`**~~ ✅ **DONE** — 6 tests, JSON error serialization, libxml error formatting
2. ~~**Add `TemplatorTest.php`**~~ ✅ **DONE** — 4 tests, template file resolution
3. ~~**Add `DiskCacheTest.php`**~~ ✅ **DONE** — 55 tests, caching operations
4. ~~**Add `SchedulerIntegrationTest.php`**~~ ✅ **DONE** — 15 tests, scheduler lifecycle
5. ~~**Add `ControlsCompatTest.php`**~~ ✅ **DONE** — 15 tests, HTML helper functions
6. **Add `DebugTest.php`** — logging levels, output formatting, file logging (~30 tests)
7. **Add `FeedParserTest.php`** — RSS/Atom/RDF parsing logic (~40 tests)
8. **Add `MiniTemplatorTest.php`** — variable substitution, blocks, conditionals (~20 tests)
9. **Add `ColorsTest.php`** — RGB↔HSL conversion, hex parsing (~15 tests)
10. **Add `FunctionsTest.php`** — truncate_string, arr_qmarks, clean, bool_to_sql_bool (~15 tests)

Remaining quick wins (6-10) would add ~120+ new assertions with minimal infrastructure.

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
