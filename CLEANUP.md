# Backend cleanup workplan (`classes/`)

Review scope: backend code in `classes/` (plus `include/` where a fix touches it), with focus on the
May–Oct 2026 refactor window: routing / `Request` / `Response`, APIv2, `UrlFetcher` + SSRF,
multiprocess updater, sessions, auth throttling.

Baseline at time of writing: `npm run phpstan` clean (level 6), `npm run phpunit` → 847 tests pass
(2 skipped, header tests under CLI SAPI).

## How to use this file

- Work one item at a time. Each item is self-contained and independently reviewable.
- Tick the box, then append a line to **Progress log** at the bottom with the commit hash.
- Every code item needs a test or a repro snippet in `tests/` (unit) or `tests_integration/` (DB/HTTP).
- Commands: `npm run phpstan`, `npm run phpunit`, `npm run phpunit:integration`.
- Branch per item or per small batch off `dev`: `git checkout -b cleanup/<id> dev`, then
  `glab mr create --source-branch <branch> --target-branch master --fill --yes`.
  Work starts on `dev`, but merge requests go to `master`. `dev` trails `master`, so
  `git merge --ff-only origin/master` into the branch right after creating it.

Priority key: **P1** = broken behaviour reachable from a request or the daemon.
**P2** = wrong/inconsistent behaviour, no crash. **P3** = hardening, cheap. **P4** = hygiene/dead code.

---

## P1 — bugs

### [x] B1 — `Request::getArray()` fatals on nested arrays

- `classes/Request.php:198` — `array_map('trim', $value)`
- Reproduced: `TypeError: trim(): Argument #1 ($string) must be of type string, array given`.
- Reachable from any JSON body: `PATCH /api/v2/articles {"ids":[[1,2]]}` → uncaught `TypeError` → 500
  (`E_REQUEST_FAILED`). Also hits `Pref_Prefs::setplugins()` (`classes/Pref_Prefs.php:953`).
- Fix: skip or flatten non-scalars instead of calling `trim()` on them; keep the returned shape
  `array<int|string, mixed>` documented in the docblock.
- Test: `tests/RequestTest.php` — nested list, nested map, scalar, comma-separated string, empty string.

### [x] B2 — `Request::getString()/getInt()/getFloat()` on array params pollute the event log

- `classes/Request.php:131,146,160`
- `(string)$value` on an array emits `Array to string conversion` and yields `"Array"`.
- `ttrss_error_handler()` (`include/errorhandler.php:45`) writes the warning plus a full backtrace into
  `ttrss_eventlog`. `?x[]=1` on any handler is a cheap log-flooding primitive.
- Fix: in `getRaw()` consumers, treat `is_array($value)` as "not a scalar" and return `$default`
  (optionally `user_error(..., E_USER_NOTICE)` once per key).
- Test: `tests/RequestTest.php` — array value returns the default for string/int/float/bool.

### [x] B3 — `forgotpass` reset token parse

- `classes/Handler_Public.php:410` — `list($timestamp, $resetpass_token) = explode(":", $user->resetpass_token);`
- `resetpass_token` is NULL for every user who never requested a reset → `Undefined array key 1`
  warning per request (`public.php?op=forgotpass&hash=x&login=<existing user>`).
- Fix: `$parts = explode(":", (string)$user->resetpass_token, 2); if (count($parts) !== 2) → reject`.
- Related, same block: see S3 (`hash_equals`) below.
- Test: `tests_integration/` — user with NULL token, token with no colon, valid token, expired token.

### [x] B4 — update daemon dies when the pending-feeds subprocess fails

- `classes/UpdateDaemon.php:149` — `[$pending_feed_ids, $owners] = json_decode(implode("", $output));`
- If `update.php --pending-feed-ids` fails (DB down, OOM, php fatal), `json_decode` returns `null`,
  then `count($pending_feed_ids)` throws `TypeError` and the master loop exits.
- Fix: decode into a variable, check `is_array($decoded) && count($decoded) === 2`, log and `continue`
  on failure. Also check the `exec()` exit status.
- Test: extract the decode into a small pure method and unit test it with `""`, `"null"`, `"[[],[]]"`,
  `"[null,null]"`.

### [x] B5 — `APIv2::articlesUpdate()` reports the wrong update count

- `classes/APIv2.php:869,873` — `$total_updated = count($ids)` for `note`/`score` overwrites the
  `+=` accumulated from `marked`/`unread`/`published`, and ignores the real `rowCount()`.
- Fix: use `+=` and use the `rowCount()` returned by `updateArticleFieldNote/Score`.
- Test: `tests_integration/APIv2IntegrationTest.php` — body with both `marked` and `note`.

### [x] B6 — update daemon does not handle SIGINT/SIGTERM

- `classes/UpdateDaemon.php:318` — `sigint_handler()` exists but is never registered; only
  `SIGCHLD` is installed at `:127`.
- Result: stopping the daemon orphans running feed workers; the master exits without reaping.
- Fix: register `SIGINT` and `SIGTERM`; in the handler, `posix_kill` every tracked child, then exit.
  Keep the existing `sigchld_handler` behaviour.
- Test: manual smoke — start daemon, kill master with SIGTERM, confirm no orphan `update.php` workers.

### [x] B7 — `phpunit:integration` loses the database connection (flaky CI)

- Symptom: one or two of the last tests of the suite fail with
  `PDOException: SQLSTATE[HY000]: General error: 7 no connection to the server` in
  `classes/Db_Migrations.php:69`, reached through `Logger_SQL::log_error()`.
  Seen on this MR (jobs 155939, 155948) and on `master` long before it (job 150740).
- Cause: `UpdateDaemonIntegrationTest` forks children that share the test process' PDO socket.
  A child which exits normally (or drops its handle) makes `pdo_pgsql` send a terminate message on
  that socket, PostgreSQL closes the connection for the test process as well, and every later test
  fails. `test_check_child_runtime_does_not_affect_healthy_child` ended its child with `exit(0)`;
  which tests get hit depends purely on timing, which is why it looks intermittent.
- Fix: every forked child in that test now ends with `child_hard_exit()` (SIGKILL), the same
  pattern `UpdateDaemon` itself uses for workers. `DbTestCase::setUp()` additionally checks the
  connection and fails with a message naming this cause instead of a confusing SQL error.
- Repro (before the fix): `--filter '(UpdateDaemon|UpdateRssFeed|UserHelper)'` on a fresh database
  produced 23 errors, all of them connection errors after the healthy-child test.

---

## P2 — wrong or inconsistent behaviour

### [x] C1 — APIv2 writes feed URLs without validation

- `classes/APIv2.php:406` (`feedUpdateProperties`) assigns `feed_url` (and `site_url` indirectly)
  straight from the body.
- `Pref_Feeds::editSave()` (`classes/Pref_Feeds.php:757`) and `Feeds::_subscribe()`
  (`classes/Feeds.php:968`) both run `UrlHelper::validate()` on the same fields.
- `UrlFetcher` re-validates at fetch time, so this is not an open redirect/SSF hole, but the write path
  is inconsistent and stores junk.
- Fix: `UrlHelper::validate($body->getString('feed_url'))`; reject with `incorrectUsage()` on empty.
- Test: integration test — `PATCH /api/v2/feeds/{id}` with `feed_url=javascript:alert(1)` and with a
  valid URL.

### [x] C2 — `UrlHelper::resolve_redirects()` is dead and unguarded

- `classes/UrlHelper.php:361` — only callers are `tests/UrlHelperTest.php`.
- It performs a `HEAD` request with no SSRF check and no `CURLOPT_RESOLVE` pinning, unlike
  `UrlFetcher::fetchInstance()`.
- Decision needed: delete it (plus its 4 tests), or move it behind `UrlFetcher` so it inherits the
  SSRF checks. Recommendation: delete.

### [x] C3 — post-fetch DNS re-resolve in `UrlFetcher`

- `classes/UrlFetcher.php:343` — `gethostbyname(parse_url(...))` resolves the effective URL again
  after the body was already downloaded. For IPv6-only hosts `gethostbyname()` returns the hostname
  unchanged, so `effectiveIpAddr` contains a hostname, not an address.
- Fix: reuse the already resolved/pinned address instead of resolving again; fall back to
  `UrlHelper::resolve_host_ips()` if the effective host differs from the request host.
- Note (separate, larger): the initial request is pinned via `CURLOPT_RESOLVE`, but redirect targets
  are only checked in `on_redirect` (`:202-215`) and then re-resolved by curl. A DNS rebinding window
  remains on redirects. Track as C3b if we want to close it properly.

### [x] C4 — `Sessions::write()` SELECT→INSERT race

- `classes/Sessions.php:103-125`
- Two parallel requests for a new session id can both reach the INSERT and hit the unique key.
- Fix: single `INSERT INTO ttrss_sessions (id, data, expire) VALUES (?,?,?)
  ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, expire = EXCLUDED.expire`.
- Test: `tests_integration/SessionsIntegrationTest.php` — write twice for the same id, then read back.

### [x] C5 — materialized view name embeds a raw session id

- `classes/Feeds.php:1625` — `"ttrss_viewfeed_" . session_id() . "_" . sha1(...)`.
- With the default `session.sid_length=32`, the identifier is 88 bytes; PostgreSQL silently truncates
  identifiers to 63 bytes. It works today only because the sha1 prefix survives truncation.
- Also puts session-controlled text into a SQL identifier (used unquoted at `:1699-1703` and in
  `RSSUtils::cleanup_material_views()`).
- Fix: `sha1(session_id())` in the name; keep the quoted `view_session_id` column as the real session
  marker (`:1657`) so cleanup still works.
- Test: integration — `_get_headlines()` twice with different `order_by`, assert two distinct matviews
  and correct row order.

### [x] C6 — `Sanitizer::highlight_words()` mutates its loop variable

- `classes/Sanitizer.php:141` — `$word = mb_substr($text, (int)$pos, mb_strlen($word));` inside the
  `while` loop rewrites the search term for subsequent iterations.
- Works by accident (same length). Fix: keep the original `$word` in a separate variable.
- Test: `tests/SanitizerTest.php` — multiple occurrences of the same word plus a word that matches
  inside a previously highlighted span.

---

## P3 — security hardening (cheap)

### [x] S1 — `validate_csrf()` accepts an empty token

- `include/functions.php:233` — `hash_equals($_SESSION['csrf_token'] ?? "", $csrf_token)` returns
  `true` when the session has no token and the submitted token is `""`.
- Not exploitable today: every backend route is either `#[AuthRequired]`/`#[AdminRequired]` or
  `#[CsrfIgnored]`. Still, the guard should fail closed.
- Fix: require both sides to be non-empty.
- Test: `tests/FunctionsTest.php` — empty session token + empty submitted token → false.

### [x] S2 — metrics token compared with `===`

- `classes/Handler_Metrics.php:15`
- Fix: `hash_equals()`. Decide explicitly whether an unset `METRICS_SECRET_TOKEN` should expose
  metrics publicly or return 403; current behaviour is "public".

### [x] S3 — password reset link compared with `===`, no mail throttle

- `classes/Handler_Public.php:414` — use `hash_equals()`.
- `classes/Handler_Public.php:481` — no rate limit on reset mails; the arithmetic captcha is a
  one-shot session flag only. Consider reusing the `last_auth_attempt` style throttle or a simple
  per-user "reset requested at" check.

### [x] S4 — `unserialize()` without `allowed_classes`

- `classes/Sessions.php:86` (session payload) and `classes/Feeds.php:2244` (feed password payload).
- `PluginHost::load_data()` already got `['allowed_classes' => false]` in `4d5d0d1f1`; these two were
  missed. Both inputs are key-material protected, so this is defence in depth.

### [x] S5 — APIv2 method override via query string

- `classes/APIv2.php:149` — `$_SERVER['REQUEST_METHOD'] ?? ($_GET['_method'] ?? 'GET')`.
- `APIv2` is `#[CsrfIgnored]` and requires `X-Session-ID`, so this is not CSRF-exploitable, but the
  override buys nothing. Recommendation: drop the `$_GET['_method']` fallback.

### [x] S6 — missing null check on the auth module plugin

- `classes/Pref_Prefs.php:894-919` (`otpenable`, `otpdisable`) —
  `PluginHost::getInstance()->get_plugin($_SESSION["auth_module"])` can return `null`, then
  `->check_password()` is a fatal `Error`.

---

## P4 — hygiene and dead code

### [x] D1 — `Response::api()` ignores `$seq`

- `classes/Response.php:298` — docblock documents `{'seq','status','content'}` wrapping; the parameter
  is never used. Either implement it or drop the parameter and fix the docblock.

### [x] D2 — `Content-Disposition` filename is unquoted

- `classes/Response.php:143,178` — `"attachment; filename={$fileName}"`.
- Fix: quote and strip `"`/`\`/control characters, or use `filename*=UTF-8''` + `rawurlencode()`.

### [x] D3 — `Response::error()` is deprecated and nearly unused

- `classes/Response.php:74` — count call sites, migrate them to `Response::json(Errors::to_array(...))`
  and delete the method.

### [x] D4 — `RouterRegistry` inefficiency and fragile lifecycle

- `classes/RouterRegistry.php:77-167`
- `Router_Backend` calls `hasRoute()` and then `invoke()`, so the wildcard `fnmatch()` scan runs twice
  per request. Fix: let `invoke()` throw `RouteNotFoundException` and drop the `hasRoute()` pre-check
  (or cache the resolved route).
- `:109` + `:129` — `newInstanceWithoutConstructor()` followed by an explicit `$handler->__construct($args)`
  is fragile; document the contract in `IHandler` or use a normal `new $class($args)`.
- Auth attributes are only read at class level (`:132-145`); `AuthRequired`/`AdminRequired` are
  declared `TARGET_CLASS`, so add a phpstan-level assertion or a test that no method-level attribute
  is silently ignored.

### [x] D5 — APIv2 handler signatures do not match the dispatcher

- `classes/APIv2.php:216` calls `$this->$handler($resource, $id, $sub, $subId)`, but handlers are
  declared `private function x(string $method, ?string $id, ?string $sub)`.
- First parameter is misnamed (`$method` holds the resource) and the fourth argument is silently
  dropped. Fix: normalise all handlers to `(?string $id, ?string $sub, ?string $subId)`.

### [x] D6 — duplicate query in `APIv2::articleGet()`

- `classes/APIv2.php:773,793` — `Article::_get_enclosures($entry->id)` runs twice per article.
  Compute once, reuse for `attachments`.

### [ ] D7 — deprecated static fetch state in `UrlHelper`

- `classes/UrlHelper.php:35-48` — seven `@deprecated` static properties kept only for
  `UrlHelper::fetch()` (`:385`). Enumerate remaining readers (plugins included), then remove the shim
  in a separate release.
- Enumerated 2026-11-26 (`classes/`, `plugins/`, `plugins.local/`, `tests/`, `tests_integration/`;
  `UrlHelper::clean()` is already gone):
  - `UrlHelper::fetch()` readers: `plugins.local/post_delay` (2 calls),
    `plugins.local/api_resize_media` (2), `plugins.local/af_img_phash` (1). Nothing in `classes/`.
  - statics read from outside `UrlHelper`: `$fetch_last_error_code` (post_delay ×2,
    api_resize_media ×2) and `$fetch_last_error` (api_resize_media ×1).
  - unread from outside `UrlHelper`: `$fetch_last_error_content`, `$fetch_last_content_type`,
    `$fetch_last_modified`, `$fetch_effective_url`, `$fetch_effective_ip_addr`.
  - Migration for the three bundled plugins is small: call `UrlFetcher::fetch()` and read
    `FetchResult`. Once they are converted, the five unread properties can go first, the fetch()
    shim with the last two properties in the next major.

---

## Open questions (need a decision before coding)

1. `UrlHelper::validate($url, true)` hard-blocks every port except 80/443
   (`classes/UrlHelper.php:212-219`). Feeds on non-standard ports break silently. Make it a Config
   knob, or keep the hard rule?
2. C2: delete `resolve_redirects()` or move it behind `UrlFetcher`?
   **Decided (C2):** deleted, together with `UrlHelper::get_client()` and the public
   `UrlHelper::$client` — nothing but the four unit tests used them, and `UrlHelper::fetch()`
   already delegates to `UrlFetcher`. No caller in `classes/`, `plugins/` or `plugins.local/`.
3. S2: should `/metrics/*` return 403 when `METRICS_SECRET_TOKEN` is unset?
   **Decided (S2):** keep it public when no token is configured, that is the behaviour
   `docs/Metrics.md` describes and existing installs rely on. When a token is configured it is
   compared with `hash_equals()` and an empty submission never matches.
4. D7: schedule the removal of `UrlHelper::fetch()` + `clean()` for the next major, or keep the
   shims for plugin compatibility?
   **Not decided.** The reader list is recorded under D7. `clean()` is already gone. Nothing in
   `classes/` uses the shim, only three bundled plugins; converting those is the prerequisite.

## Progress log

<!-- append: YYYY-MM-DD <id> <commit> <note> -->
- 2026-11-25 B1 B2 `5d094dbc5` Request getters treat arrays as missing; `tests/RequestTest.php` +7 tests.
- 2026-11-25 B3 `9c2a1ad63` `Handler_Public::parse_resetpass_token()`; `tests/HandlerPublicTest.php`.
- 2026-11-25 B4 `d4d3a3f95` `UpdateDaemon::parse_pending_feeds()`; `tests/UpdateDaemonTest.php`.
- 2026-11-25 B6 `26590b9b1` SIGINT/SIGTERM + process group kill; 2 integration tests added.
- 2026-11-25 B5 `4e4a54064` articlesUpdate counter; 2 integration tests added.
- 2026-11-25 B7 (same branch, commit "integration tests: keep forked children off the shared DB connection") forked test children no longer tear down the shared DB connection; `DbTestCase` reports the cause.
- Branch `cleanup/backend-p1`, single MR. phpstan clean, 828 unit tests, 148 integration tests (APIv2 + UpdateDaemon subsets) pass.
- 2026-11-25 S1 S2 S3 S4 S5 S6 `b519216ac` security hardening batch:
  `validate_csrf()` fails closed; `Handler_Metrics::is_authorized()` uses `hash_equals()`;
  `Handler_Public` uses `hash_equals()` for the reset hash and throttles reset mails per account
  to one per 60 s (`reset_request_too_soon()`); `Sessions::read()` and `Feeds::decrypt_feed_pass()`
  pass `allowed_classes => false` and require an array payload; `$_GET['_method']` override removed
  from `APIv2::dispatch()` (docs updated); `Pref_Prefs::_session_authenticator()` guards the OTP
  handlers. Tests: +14 unit, +5 integration.
- Branch `cleanup/backend-security`. phpstan clean, 847 unit tests, 963 integration tests pass.
  `HandlerTestCase` now always puts a CSRF token in the session, because the router rejects
  requests without one.
- 2026-11-26 C1 `cleanup/backend-p2` `APIv2::feedUpdateProperties()` runs `UrlHelper::validate()` on
  `feed_url` and answers 400 `INCORRECT_USAGE` instead of storing junk; nothing is written when the
  URL is rejected. `docs/APIv2.md` documents it. Integration: +2 tests.
- 2026-11-26 C2 same branch: `UrlHelper::resolve_redirects()`, `UrlHelper::get_client()` and
  `UrlHelper::$client` deleted (4 unit tests removed with them).
- 2026-11-26 C3 same branch: `UrlFetcher` no longer calls `gethostbyname()` after the transfer.
  New `UrlFetcher::effective_ip_addr()` prefers the `primary_ip` curl reports through the
  `on_stats` handler option, otherwise reuses the pinned address, and only resolves again when a
  redirect changed the host. 6 unit tests. C3b (redirect targets are re-resolved by curl after
  `on_redirect` vetted them) stays open.
- 2026-11-26 C4 same branch: `Sessions::write()` is a single `INSERT ... ON CONFLICT (id) DO UPDATE`,
  `Sessions::read()` auto-create uses `ON CONFLICT (id) DO NOTHING`. Integration: +4 tests.
- 2026-11-26 C5 same branch: matview name is `ttrss_viewfeed_<sha1 of session id + query shape>`,
  55 bytes, hex only. `view_session_id` stays the session marker `RSSUtils::cleanup_material_views()`
  reads. Integration: +3 tests in `FeedsHeadlinesIntegrationTest`.
- 2026-11-26 C6 same branch: `Sanitizer::highlight_words()` keeps the search term in `$word` and
  uses `$match` for the highlighted text. The mutation itself was latent (same length, matching is
  case-insensitive), but an empty word made `mb_stripos()` match at position 0 forever: that now
  returns the input unchanged. Unit: +5 tests.
- Branch `cleanup/backend-p2`. phpstan clean, 854 unit tests, 971 integration tests pass.
- 2026-11-26 D1 D2 D3 `cleanup/backend-p4`:
  `Response::api()` loses the never-used `$seq` parameter (docblock corrected, 15 call sites in
  `API.php`/`Router_API.php` updated); `Response::error()` deleted — its single production caller
  (`RPC::sanityCheck`) now sends `Response::json(Errors::to_array(...), 0, 401)`, same body and
  status; both `Content-Disposition` users (`opml()`, `raw()`) go through
  `Response::attachment_disposition()`, which quotes the filename, strips `"`, `\` and control
  characters (the OPML export name embeds the user's display name) and adds `filename*=UTF-8''`
  for non-ASCII. Unit: +5 tests, 4 removed with `Response::error()`.
- 2026-11-26 D4 same branch: `Router_Backend`/`Router_Public`/`Router_API` no longer call
  `hasRoute()` before `invoke()` (the `fnmatch()` scan ran twice per request; `RouteNotFoundException`
  was already caught and produced the same answer). The two-step handler lifecycle is documented in
  `IHandler`. `AuthRequired`/`AdminRequired` are now `TARGET_CLASS | TARGET_METHOD` and
  `RouterRegistry::invoke()` reads them on the method as well, so a method-level attribute can no
  longer be ignored silently. Unit: +4 tests.
- 2026-11-26 D5 same branch: all 29 APIv2 route handlers are `(?string $id, ?string $sub,
  ?string $subId)`; `dispatch()` passes `$id, $sub, $subId` instead of `$resource, $id, $sub,
  $subId`. No handler used the misnamed first parameter.
- 2026-11-26 D6 same branch: `APIv2::articleGet()` reuses the enclosures it already fetched for
  `attachments` instead of querying twice per article.
- 2026-11-26 D7: not coded, reader list recorded under the item (see open question 4).
- Branch `cleanup/backend-p4`. phpstan clean, 860 unit tests, 971 integration tests pass.
