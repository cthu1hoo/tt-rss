# Global Configuration

All global config options are set via environment variables prefixed with `TTRSS_`. The value of each env var overrides the compiled-in default.

## Mechanism

`Config::reload()` iterates all `const` names matching keys in `_DEFAULTS[]`, reads `TTRSS_<CONST_NAME>` from the environment, casts the value to the declared type (`T_BOOL`, `T_STRING`, `T_INT`), and stores it.

## Types

| Constant  | Casting rule |
|-----------|-------------|
| `T_BOOL`  | Passed through `sql_bool_to_bool()` (truthy strings → `true`) |
| `T_INT`   | Cast to `(int)` |
| `T_STRING`| Used as-is |

## Environment Variables

### Database

| Variable | Default | Type | Description |
|----------|---------|------|-------------|
| `TTRSS_DB_TYPE` | `pgsql` | string | Database driver (PostgreSQL only) |
| `TTRSS_DB_HOST` | `db` | string | Database server hostname |
| `TTRSS_DB_USER` | (empty) | string | Database user |
| `TTRSS_DB_NAME` | (empty) | string | Database name |
| `TTRSS_DB_PASS` | (empty) | string | Database password |
| `TTRSS_DB_PORT` | `5432` | string | Database server port |
| `TTRSS_DB_SSLMODE` | `prefer` | string | PostgreSQL SSL mode (`prefer`, `require`, `disabled`) |

### Application

| Variable | Default | Type | Description |
|----------|---------|------|-------------|
| `TTRSS_SELF_URL_PATH` | `https://example.com/tt-rss` | string | Fully-qualified tt-rss URL (fallback for CLI SAPI) |
| `TTRSS_SINGLE_USER_MODE` | (empty) | bool | Disable multi-user features; assume external auth (e.g. HTTP basic) |
| `TTRSS_PHP_EXECUTABLE` | `/usr/bin/php` | string | PHP CLI executable used by background tasks |
| `TTRSS_CACHE_DIR` | `cache` | string | Base directory for local cache (must be writable) |
| `TTRSS_AUTH_AUTO_CREATE` | `true` | bool | Auto-create users authenticated via external modules |
| `TTRSS_AUTH_AUTO_LOGIN` | `true` | bool | Auto-login users authenticated via external modules |
| `TTRSS_FORCE_ARTICLE_PURGE` | `0` | int | Unconditionally purge articles older than this many days (overrides user settings) |
| `TTRSS_SESSION_COOKIE_LIFETIME` | `86400` | int | Default session cookie lifetime in seconds (0 = browser close) |
| `TTRSS_PLUGINS` | `auth_internal` | string | Comma-separated list of system-wide plugins (keep at least one auth module) |
| `TTRSS_LOG_DESTINATION` | `sql` | string | Log destination: `sql`, `syslog`, or `stdout` |
| `TTRSS_LOCAL_OVERRIDE_STYLESHEET` | `local-overrides.css` | string | Local stylesheet path (place in `themes.local`) |
| `TTRSS_LOCAL_OVERRIDE_JS` | `local-overrides.js` | string | Local JavaScript file path (place in `themes.local`) |
| `TTRSS_FORBID_PASSWORD_CHANGES` | (empty) | bool | Prevent users from changing passwords |
| `TTRSS_SESSION_NAME` | `ttrss_sid` | string | Default session cookie name |
| `TTRSS_DISABLE_LOGIN_FORM` | (empty) | bool | Hide login form; only allow SSO via `HOOK_LOGINFORM_ADDITIONAL_BUTTONS` |
| `TTRSS_ENCRYPTION_KEY` | (empty) | string | 32-byte hex key for transparently encrypting sensitive data (sessions, feed passwords); generate with `update.php --gen-encryption-key` |
| `TTRSS_DEFAULT_LIGHT_THEME` | `light.css` | string | Default light theme path |
| `TTRSS_DEFAULT_DARK_THEME` | `night.css` | string | Default dark (night) theme path |
| `TTRSS_SERVICE_WORKER_ENABLED` | `true` | bool | Enable service worker for static asset pre-caching (disable if you encounter worker-related issues, e.g. mTLS) |

### SMTP

| Variable | Default | Type | Description |
|----------|---------|------|-------------|
| `TTRSS_SMTP_FROM_NAME` | `Tiny Tiny RSS` | string | Sender name for outgoing email |
| `TTRSS_SMTP_FROM_ADDRESS` | `noreply@localhost` | string | Sender address for outgoing email |

### Daemon / Feed Update

| Variable | Default | Type | Description |
|----------|---------|------|-------------|
| `TTRSS_DAEMON_MAX_CHILD_RUNTIME` | `300` | int | Max seconds a child update task may run before termination |
| `TTRSS_DAEMON_MAX_JOBS` | `5` | int | Max concurrent forked update jobs |
| `TTRSS_DAEMON_LOG_LEVEL` | `0` | int | Log level for the update daemon (`0` = normal, higher = more verbose) |
| `TTRSS_DAEMON_UPDATE_LOGIN_LIMIT` | `30` | int | Skip feed updates for users who haven't logged in for this many days |
| `TTRSS_DAEMON_FEED_LIMIT` | `50` | int | Number of feeds to update per batch |
| `TTRSS_DAEMON_SLEEP_INTERVAL` | `5` | int | Default sleep interval between feed updates (seconds) |
| `TTRSS_DAEMON_UNSUCCESSFUL_DAYS_LIMIT` | `30` | int | Auto-disable feeds that fail to update for this many days (0 = off) |

### Timeouts

| Variable | Default | Type | Description |
|----------|---------|------|-------------|
| `TTRSS_FEED_FETCH_TIMEOUT` | `45` | int | Max seconds to wait for a feed response from a site |
| `TTRSS_FEED_FETCH_NO_CACHE_TIMEOUT` | `15` | int | Max seconds to wait for an uncached feed response |
| `TTRSS_FILE_FETCH_TIMEOUT` | `45` | int | Default timeout when fetching files from remote sites |
| `TTRSS_FILE_FETCH_CONNECT_TIMEOUT` | `15` | int | Max seconds to wait for initial connection to a remote site |

### Cache / Limits

| Variable | Default | Type | Description |
|----------|---------|------|-------------|
| `TTRSS_MAX_CACHE_FILE_SIZE` | `67108864` (64 MiB) | int | Skip caching files larger than this (bytes) |
| `TTRSS_MAX_DOWNLOAD_FILE_SIZE` | `16777216` (16 MiB) | int | Skip downloading files larger than this (bytes) |
| `TTRSS_MAX_FAVICON_FILE_SIZE` | `1048576` (1 MiB) | int | Max file size for downloaded favicons (bytes) |
| `TTRSS_CACHE_MAX_DAYS` | `7` | int | Max age in days for automatically cached temporary files |
| `TTRSS_MAX_CONDITIONAL_INTERVAL` | `43200` (12h) | int | Max interval between forced unconditional updates for non-compliant servers (seconds) |

### HTTP

| Variable | Default | Type | Description |
|----------|---------|------|-------------|
| `TTRSS_HTTP_PROXY` | (empty) | string | HTTP proxy URL for outgoing requests |
| `TTRSS_HTTP_USER_AGENT` | `Tiny Tiny RSS/%s (https://codeberg.org/cthulhoo/tt-rss)` | string | HTTP user agent string (changing not recommended) |
| `TTRSS_HTTP_429_THROTTLE_INTERVAL` | `3600` | int | Base delay (seconds) when server returns HTTP 429; actual delay ranges from base to base×2 |
| `TTRSS_AUTH_MIN_INTERVAL` | `5` | int | Minimum seconds required between authentication attempts |

### Logging

| Variable | Default | Type | Description |
|----------|---------|------|-------------|
| `TTRSS_LOG_SENT_MAIL` | (empty) | bool | Log all sent emails in the event log |

### Scheduled Tasks (cron expressions)

| Variable | Default | Type | Description |
|----------|---------|------|-------------|
| `TTRSS_SCHEDULE_PURGE_ORPHANS` | `@daily` | string | Purge orphaned articles |
| `TTRSS_SCHEDULE_DISK_CACHE_EXPIRE_ALL` | `@daily` | string | Expire disk cache |
| `TTRSS_SCHEDULE_DISABLE_FAILED_FEEDS` | `@daily` | string | Disable feeds that have failed to update |
| `TTRSS_SCHEDULE_CLEANUP_FEED_ICONS` | `@daily` | string | Clean up feed icons |
| `TTRSS_SCHEDULE_LOG_DAEMON_UPDATE_LOGIN_LIMIT_USERS` | `@daily` | string | Log users past the login limit threshold |
| `TTRSS_SCHEDULE_EXPIRE_ERROR_LOG` | `@hourly` | string | Expire old error log entries |
| `TTRSS_SCHEDULE_CLEANUP_MATERIAL_VIEWS` | `@hourly` | string | Clean up old material views |

### Prometheus Metrics

| Variable | Default | Type | Description |
|----------|---------|------|-------------|
| `TTRSS_METRICS_ENABLED` | `true` | bool | Enable Prometheus metrics endpoint |
| `TTRSS_METRICS_SECRET_TOKEN` | (empty) | string | Secret token for the metrics endpoint (passed as `?token=...`) |
| `TTRSS_METRICS_PUSHGATEWAY_HOST` | (empty) | string | Pushgateway host for sending metrics (used by background processes, i.e. updater) |

## Adding Options

New options can be registered at runtime via:

```php
Config::add("OPTION_NAME", $default, Config::T_STRING);
```

This reads `TTRSS_OPTION_NAME` from the environment (falling back to `$default`) and adds it to the active config. The constant must also exist in `_DEFAULTS[]` for `reload()` to pick it up automatically.

## API

| Method | Description |
|--------|-------------|
| `Config::get(string $key)` | Retrieve a config value by its constant (e.g. `Config::DB_HOST`) |
| `Config::set(string $key, mixed $value)` | Override a value (tests only; warns if not in test mode) |
| `Config::add(string $param, string $default, int $type_hint)` | Register a new option at runtime |
| `Config::get_self_url()` | Return the external tt-rss URL |
| `Config::sanityCheck()` | Validate environment and print errors |
