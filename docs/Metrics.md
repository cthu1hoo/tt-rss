# Prometheus Metrics — tt-rss

## Architecture Overview

tt-rss exposes Prometheus metrics through **two distinct mechanisms**, each serving a different purpose:

| Mechanism | Storage | Direction | Class |
|---|---|---|---|
| **APCu-backed scrape** | APCu (shared memory) | Prometheus scrapes `/backend.php?op=metrics/*` | `Router` |
| **PushGateway push** | In-memory registry | tt-rss pushes to a PushGateway | `UpdateDaemon`, `RSSUtils`, `PluginHost` |

Both mechanisms are gated behind configuration:

| Config Key | Type | Default | Purpose |
|---|---|---|---|
| `METRICS_ENABLED` | bool | `true` | Master switch for APCu-based metrics (FPM/HTTP) |
| `METRICS_SECRET_TOKEN` | string | `""` | Optional token (`?token=...`) required to access the `/metrics` endpoint |
| `METRICS_PUSHGATEWAY_HOST` | string | `""` | PushGateway URL; when set, enables PushGateway-based metrics across all subsystems |

> **Note:** The two mechanisms are independent. Enabling `METRICS_ENABLED` does not affect PushGateway metrics, and vice versa.

[Sample dashboard](grafana_dashboard.json).

---

## 1. HTTP Request Metrics (APCu-backed)

**Source:** `classes/Router.php` — `record_metrics()`

These metrics are recorded on every HTTP request processed through `Router_Backend` or `Router_Public`. They are stored in APCu and scraped by Prometheus via the `/backend.php?op=metrics/*` endpoint (handled by `Handler_Metrics`).

### `http_requests_total` (Counter)

| Property | Value |
|---|---|
| **Type** | Counter |
| **Labels** | `method`, `router`, `route`, `status` |
| **Description** | Total number of HTTP requests processed |

- `router` — the concrete router class (e.g. `Router_Backend`, `Router_Public`)
- `route` — the requested route name
- `status` — HTTP response status code as a string

### `http_request_duration_seconds` (Histogram)

| Property | Value |
|---|---|
| **Type** | Histogram |
| **Labels** | `method`, `router`, `route`, `status` |
| **Description** | Application response times in seconds |
| **Buckets** | `[0.1, 0.25, 0.5, 1.0, 3.0]` |

---

## 2. Feed Update Metrics (PushGateway)

**Source:** `classes/UpdateDaemon.php` — `collect_metrics()` and child process metrics

These metrics are pushed by the update daemon master process and child processes to the PushGateway. Each child pushes under its own instance label (`update-feed-{feed_id}`), while the master pushes under `master`.

### Master Process Gauges

| Metric Name | Type | Labels | Description |
|---|---|---|---|
| `feed_update_running_jobs` | Gauge | *(none)* | Number of currently running feed update jobs |
| `feed_update_pending_feeds` | Gauge | *(none)* | Number of feeds remaining to be updated |
| `feed_update_total_jobs` | Gauge | *(none)* | Total number of update jobs started since daemon startup |
| `feed_update_session_jobs` | Gauge | *(none)* | Number of update jobs started in the current session (resets after a batch) |

### Child Process Metrics (per feed)

| Metric Name | Type | Labels | Description |
|---|---|---|---|
| `feed_update_status` | Gauge | `feed_id` | Status of last feed update attempt (`1` = success, `0` = failure) |
| `feed_update_exit_code` | Gauge | `feed_id` | Exit status code of the last feed update attempt (`0` means success) |
| `feed_update_duration_seconds` | Histogram | `feed_id` | Duration of the last feed update in seconds |
| **Histogram Buckets** | | | `[1, 5, 15, 30, 60, 120, 300]` |

---

## 3. Feed Fetch & Article Processing Metrics (PushGateway)

**Source:** `classes/RSSUtils.php` — `update_rss_feed()` and `push_metrics()`

These metrics are pushed at the end of each individual feed update cycle. Each feed gets its own instance label (`feed-{feed_id}`).

### `feed_fetch_result` (Gauge)

| Property | Value |
|---|---|
| **Type** | Gauge |
| **Labels** | `feed_id`, `http_status` |
| **Description** | Result of the last feed fetch attempt (`1` = success, `0` = failure) |
| **http_status values** | `"200"`, `"304"`, `"429"`, `"4xx/5xx"`, `"cache"`, `"plugin"`, `"error"`, `"parse_error"` |

### `feed_articles_total` (Counter)

| Property | Value |
|---|---|
| **Type** | Counter |
| **Labels** | `feed_id`, `outcome` |
| **Description** | Article processing outcome |
| **outcome values** | `"new"`, `"update"`, `"skip"`, `"filtered"` |

### `article_filter_plugin_duration_seconds` (Histogram)

| Property | Value |
|---|---|
| **Type** | Histogram |
| **Labels** | `feed_id`, `plugin` |
| **Description** | Time spent by article filter plugins in seconds |
| **Buckets** | `[0.01, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0]` |

### `filter_actions_total` (Counter)

| Property | Value |
|---|---|
| **Type** | Counter |
| **Labels** | `feed_id`, `action` |
| **Description** | Article filter actions applied |
| **action values** | Any filter action type: `mark`, `read`, `catchup`, `tag`, `label`, `score`, `publish`, `filter`, `plugin`, `stop`, etc. |

---

## 4. Plugin Hook Metrics (PushGateway)

**Source:** `classes/PluginHost.php` — `invokeHookWithMetrics()`, `recordHookMetric()`, `pushMetrics()`

These metrics are recorded every time a plugin hook is invoked and pushed after hook execution completes. They provide visibility into plugin performance and reliability.

### `hooks_invoked_total` (Counter)

| Property | Value |
|---|---|
| **Type** | Counter |
| **Labels** | `hook`, `plugin`, `outcome`, `owner_uid` |
| **Description** | Plugin hook invocation count |
| **outcome values** | `"success"`, `"failure"`, `"exception"` |

- `hook` — the hook name (e.g. `hook_feed_parsed`, `hook_article_filter`)
- `plugin` — the plugin class name
- `owner_uid` — the user ID that owns the plugin (empty string for system plugins)

### `hook_duration_seconds` (Histogram)

| Property | Value |
|---|---|
| **Type** | Histogram |
| **Labels** | `hook`, `plugin`, `owner_uid` |
| **Description** | Plugin hook invocation duration in seconds |
| **Buckets** | `[0.001, 0.005, 0.01, 0.05, 0.1, 0.5, 1.0, 5.0]` |

---

## 5. Metrics Endpoint

**Source:** `classes/Handler_Metrics.php` — `metrics()`

The `/backend.php?op=metrics/*` route serves Prometheus-formatted metrics from APCu. This endpoint:

1. Requires APCu to be enabled
2. Requires `METRICS_ENABLED` to be `true`
3. Optionally requires the `token` query parameter to match `METRICS_SECRET_TOKEN`
4. Returns metrics in the standard Prometheus `text/plain` format via `RenderTextFormat`

---

## Summary Table

| Metric Name | Type | Storage | Labels | Source |
|---|---|---|---|---|
| `http_requests_total` | Counter | APCu | `method`, `router`, `route`, `status` | Router |
| `http_request_duration_seconds` | Histogram | APCu | `method`, `router`, `route`, `status` | Router |
| `feed_update_running_jobs` | Gauge | PushGateway | *(none)* | UpdateDaemon (master) |
| `feed_update_pending_feeds` | Gauge | PushGateway | *(none)* | UpdateDaemon (master) |
| `feed_update_total_jobs` | Gauge | PushGateway | *(none)* | UpdateDaemon (master) |
| `feed_update_session_jobs` | Gauge | PushGateway | *(none)* | UpdateDaemon (master) |
| `feed_update_status` | Gauge | PushGateway | `feed_id` | UpdateDaemon (child) |
| `feed_update_exit_code` | Gauge | PushGateway | `feed_id` | UpdateDaemon (child) |
| `feed_update_duration_seconds` | Histogram | PushGateway | `feed_id` | UpdateDaemon (child) |
| `feed_fetch_result` | Gauge | PushGateway | `feed_id`, `http_status` | RSSUtils |
| `feed_articles_total` | Counter | PushGateway | `feed_id`, `outcome` | RSSUtils |
| `article_filter_plugin_duration_seconds` | Histogram | PushGateway | `feed_id`, `plugin` | RSSUtils |
| `filter_actions_total` | Counter | PushGateway | `feed_id`, `action` | RSSUtils |
| `hooks_invoked_total` | Counter | PushGateway | `hook`, `plugin`, `outcome`, `owner_uid` | PluginHost |
| `hook_duration_seconds` | Histogram | PushGateway | `hook`, `plugin`, `owner_uid` | PluginHost |
| `auth_attempts_total` | Counter | APCu | `service` | UserHelper |
| `auth_successes_total` | Counter | APCu | `service` | UserHelper |
| `auth_failures_total` | Counter | APCu | `service` | UserHelper |

---

## 6. Authentication Metrics (APCu-backed)

**Source:** `classes/UserHelper.php` — `record_auth_metrics()`

These metrics are recorded on every authentication attempt (login form submission, auto-login, etc.) and stored in APCu. They are scraped by Prometheus via the `/backend.php?op=metrics/*` endpoint.

### `auth_attempts_total` (Counter)

| Property | Value |
|---|---|
| **Type** | Counter |
| **Labels** | `service` |
| **Description** | Total number of authentication attempts |
| **service values** | Auth module name (e.g. `auth_internal`, `auth_oidc`, `auth_remote`), `single_user` (SINGLE_USER_MODE), or `unknown` |

### `auth_successes_total` (Counter)

| Property | Value |
|---|---|
| **Type** | Counter |
| **Labels** | `service` |
| **Description** | Total number of successful authentications |
| **service values** | Same as `auth_attempts_total` |

### `auth_failures_total` (Counter)

| Property | Value |
|---|---|
| **Type** | Counter |
| **Labels** | `service` |
| **Description** | Total number of failed authentications |
| **service values** | Same as `auth_attempts_total` |

---

## OpenTelemetry Integration

An additional OpenTelemetry instrumentation layer exists in `classes/OtelInstrumentation.php`. This is **distinct from** the Prometheus metrics above and provides distributed tracing via OpenTelemetry spans. It instruments `Handler`, `Plugin`, `Router`, `Scheduler`, `RSSUtils`, `CLI`, `PluginHost`, `Feeds`, `Article`, `API`, and `RPC` classes.
