# tt-rss API v2 — RESTful API Reference

> Machine-readable spec: [`openapi.yaml`](../openapi.yaml) at the repository root.
> GitLab renders it as an interactive Swagger UI page (repository sidebar →
> **View API documentation**, or directly at `/-/openapi`).

## Overview

APIv2 is a RESTful wrapper over tt-rss's existing backend logic. It routes through
the `RouterRegistry_Backend` wildcard `api_v2/*` → `APIv2::dispatch()` with no
changes to `backend.php`.

**Response format:** `{"success": true/false, "data": ..., "error": {...}}`

- **Success:** `{"success": true, "data": <payload>, "error": null}`
- **Error:**   `{"success": false, "data": null, "error": {"code": "...", "message": "..."}}`

## Routing

| Method | Path | Handler | Description |
|---|---|---|---|
| `POST` | `/api/v2/auth/login` | `authLogin()` | Authenticate |
| `GET`  | `/api/v2/auth/session` | `authSession()` | Check session validity |
| `POST` | `/api/v2/auth/logout` | `authLogout()` | End session |
| `GET`  | `/api/v2/version` | `handleVersion()` | Get API version |
| `GET`  | `/api/v2/config` | `handleConfig()` | Get system config |
| `GET`  | `/api/v2/feeds` | `feedsList()` | List feeds |
| `POST` | `/api/v2/feeds` | `feedsCreate()` | Subscribe to feed |
| `GET`  | `/api/v2/feeds/{id}` | `feedGet()` | Get feed details |
| `PATCH`| `/api/v2/feeds/{id}` | `feedUpdateProperties()` | Update feed |
| `DELETE`| `/api/v2/feeds/{id}` | `feedDelete()` | Delete feed |
| `POST` | `/api/v2/feeds/{id}/update` | `feedRefresh()` | Refresh feed |
| `PATCH`| `/api/v2/feeds/{id}/catchup` | `feedCatchup()` | Catchup articles |
| `GET`  | `/api/v2/categories` | `categoriesList()` | List categories |
| `POST` | `/api/v2/categories` | `categoryCreate()` | Create category |
| `GET`  | `/api/v2/categories/{id}` | `categoryGet()` | Get category |
| `PATCH`| `/api/v2/categories/{id}` | `categoryUpdate()` | Update category |
| `DELETE`| `/api/v2/categories/{id}` | `categoryDelete()` | Delete category |
| `GET`  | `/api/v2/articles` | `articlesList()` | List articles |
| `GET`  | `/api/v2/articles/{id}` | `articleGet()` | Get article(s) |
| `PATCH`| `/api/v2/articles` | `articlesUpdate()` | Batch update flags |
| `PATCH`| `/api/v2/articles/{id}/unread` | `articleFlag()` | Toggle unread |
| `PATCH`| `/api/v2/articles/{id}/marked` | `articleFlag()` | Toggle marked |
| `PATCH`| `/api/v2/articles/{id}/published` | `articleFlag()` | Toggle published |
| `PATCH`| `/api/v2/articles/{id}/note` | `articleNote()` | Set note |
| `PATCH`| `/api/v2/articles/{id}/score` | `articleScore()` | Set score |
| `GET`  | `/api/v2/labels` | `labelsList()` | List labels |
| `POST` | `/api/v2/labels/{id}/articles` | `labelAssign()` | Assign label |
| `DELETE`| `/api/v2/labels/{id}/articles` | `labelDelete()` | Remove label |
| `GET`  | `/api/v2/unread` | `handleUnread()` | Get unread count |
| `GET`  | `/api/v2/counters` | `handleCounters()` | Get all counters |
| `GET`  | `/api/v2/feed-tree` | `handleFeedTree()` | Get feed tree |
| `GET`  | `/api/v2/preferences/{name}` | `handlePreferences()` | Get preference |

## Authentication

Auth is session-based. The `X-Session-ID` header carries the session token for
all non-public endpoints.

### Login — `POST /api/v2/auth/login`

Authenticates and starts a session. No auth required.

**Body** (JSON or form-encoded POST, fallback: JSON → urlencoded):

| Field    | Type   | Required | Description |
|---|---|---|---|
| `user`     | string | yes | Username |
| `password` | string | yes | Password |

**Success Response** (200):

```json
{
  "success": true,
  "data": {
    "session_id": "abc123",
    "config": {
      "custom_sort_types": {},
      "icons_url": "https://example.com/tt-rss/public.php",
      "num_feeds": 42
    },
    "api_level": 23
  },
  "error": null
}
```

**Error Response** (401):

```json
{
  "success": false,
  "data": null,
  "error": {
    "code": "LOGIN_ERROR"
  }
}
```

### Session check — `GET /api/v2/auth/session`

Checks if the current session is valid. No auth required.

**Success Response** (200):

```json
{
  "success": true,
  "data": {
    "status": true    // true if logged in, false otherwise
  },
  "error": null
}
```

### Logout — `POST /api/v2/auth/logout`

Ends the current session. Requires auth.

**Success Response** (200): `{"success": true, "data": [], "error": null}`

### Authenticated requests

All non-public endpoints require the `X-Session-ID` header:

```
X-Session-ID: abc123
```

Unauthenticated requests to protected endpoints return:

```json
{
  "success": false,
  "data": null,
  "error": {
    "code": "NOT_LOGGED_IN"
  }
}
```

HTTP 401.

### Public endpoints

Only `auth/login` and `auth/session` are public. All other endpoints require
a valid `X-Session-ID` header.

## Parameter resolution

### General rules

- **GET requests:** parameters come from the query string.
- **POST/PATCH/DELETE requests that use `fromBody()`:** body readers accept JSON
  or form-encoded body, falling back: JSON → urlencoded.
- **POST/PATCH/DELETE requests without `fromBody()`:** parameters come from
  the unified request object (query string + body).

### Array parameters with form-encoded POST

When sending array parameters (e.g. `ids`, `article_ids`) via form-encoded POST
bodies, use PHP-compatible array syntax:

```
ids[]=1&ids[]=2&ids[]=3
```

or

```
ids[0]=1&ids[1]=2&ids[2]=3
```

Both forms are parsed into `["1", "2", "3"]` by PHP's `parse_str()`.

When using JSON bodies, pass a standard JSON array:

```json
{"ids": [1, 2, 3]}
```

## Resources

### Feeds

#### `GET /api/v2/feeds`

List feeds. Returns a flat list of all feeds except virtual feeds
(`Feeds::CATEGORY_ALL_EXCEPT_VIRTUAL`) unless `cat_id` is specified.

**Query parameters:**

| Param | Type | Default | Description |
|---|---|---|---|
| `cat_id` | int | — | Filter by category ID (omit for all feeds) |
| `unread_only` | bool | false | Only feeds with unread articles |
| `limit` | int | 0 | Max feeds (0 = no limit) |
| `offset` | int | 0 | Pagination offset |
| `include_nested` | bool | false | Include nested subcategories |

**Response:** Array of feed objects.

#### `POST /api/v2/feeds`

Subscribe to a feed.

**Body** (form-encoded POST):

| Param | Type | Required | Description |
|---|---|---|---|
| `feed_url` | string | yes | Feed URL |
| `category_id` | int | no | Target category ID |
| `login` | string | no | Feed username (if auth required) |
| `password` | string | no | Feed password (if auth required) |

**Success Response** (200):

```json
{
  "success": true,
  "data": {
    "feed_id": 42
  },
  "error": null
}
```

**Error Response** (400): `{"success": false, "error": {"code": "INCORRECT_USAGE"}}`

#### `GET /api/v2/feeds/{id}`

Get feed details.

**Path parameter:** `id` — Feed ID (required).

**Success Response** (200):

```json
{
  "success": true,
  "data": {
    "id": 1,
    "feed_url": "https://example.com/feed",
    "title": "Example",
    "unread": 5,
    "has_icon": true,
    "cat_id": 10,
    "last_updated": "2026-06-01 12:00:00",
    "order_id": 0,
    "last_error": "",
    "update_interval": 30
  },
  "error": null
}
```

**Error Response** (404): `{"success": false, "error": {"code": "NOT_FOUND"}}`

#### `PATCH /api/v2/feeds/{id}`

Update feed properties. Only fields present in the request are updated.

**Path parameter:** `id` — Feed ID (required).

**Body** (JSON or form-encoded POST, fallback: JSON → urlencoded):

| Param | Type | Description |
|---|---|---|
| `category_id` | int | New category ID (use `0` for Uncategorized) |
| `update_interval` | int | New update interval in seconds |
| `title` | string | New feed title |
| `feed_url` | string | New feed URL (validated, see below) |
| `login` | string | New username |
| `password` | string | New password |

`feed_url` goes through the same validation as the UI (`UrlHelper::validate()`): it has to be an
`http`/`https` URL with a host. An empty or rejected URL fails the whole request with 400 and
nothing is written.

**Success Response** (200): `{"success": true, "data": {"updated": true/false}, "error": null}`

**Error Response** (400): `{"success": false, "error": {"code": "INCORRECT_USAGE"}}`

**Error Response** (404): `{"success": false, "error": {"code": "NOT_FOUND"}}`

#### `DELETE /api/v2/feeds/{id}`

Delete a feed.

**Path parameter:** `id` — Feed ID (required).

**Success Response** (200): `{"success": true, "data": [], "error": null}`

**Error Response** (400): `{"success": false, "error": {"code": "OPERATION_FAILED"}}`

#### `POST /api/v2/feeds/{id}/update`

Force-refresh a feed (trigger content fetch).

**Path parameter:** `id` — Feed ID (required).

**Success Response** (200): `{"success": true, "data": [], "error": null}`

**Error Response** (400): `{"success": false, "error": {"code": "OPERATION_FAILED"}}`

#### `PATCH /api/v2/feeds/{id}/catchup`

Mark articles as read for a feed.

**Path parameter:** `id` — Feed ID (required).

**Body** (JSON or form-encoded POST, fallback: JSON → urlencoded):

| Param | Type | Default | Description |
|---|---|---|---|
| `mode` | string | `all` | `all`, `1day`, `1week`, `2week` |
| `is_cat` | bool | false | If `id` refers to a category |
| `search_query` | string | — | Filter articles before catching up |
| `search_lang` | string | — | Language for search query (required if `search_query` is set) |

**Success Response** (200): `{"success": true, "data": {"updated": <count>}, "error": null}`

---

### Categories

#### `GET /api/v2/categories`

List categories. Includes both user-created categories and virtual categories
(labels, special, uncategorized).

**Query parameters:**

| Param | Type | Default | Description |
|---|---|---|---|
| `unread_only` | bool | false | Only categories with unread articles |
| `include_empty` | bool | true | Include empty categories |

**Response:** Array of `{id, title, unread, order_id}`.

#### `POST /api/v2/categories`

Create a category.

**Body** (form-encoded POST):

| Param | Type | Required | Description |
|---|---|---|---|
| `title` | string | yes | Category title |

**Success Response** (200): `{"success": true, "data": {"id": 42}, "error": null}`

**Error Response** (400): `{"success": false, "error": {"code": "INCORRECT_USAGE"}}`

#### `GET /api/v2/categories/{id}`

Get category details. `id` of `0` returns the Uncategorized category.

**Path parameter:** `id` — Category ID (required).

**Success Response** (200):

```json
{
  "success": true,
  "data": {
    "id": 1,
    "title": "Technology",
    "unread": 10,
    "order_id": 0
  },
  "error": null
}
```

**Error Response** (404): `{"success": false, "error": {"code": "NOT_FOUND"}}`

#### `PATCH /api/v2/categories/{id}`

Update a category.

**Path parameter:** `id` — Category ID (required).

**Body** (JSON or form-encoded POST, fallback: JSON → urlencoded):

| Param | Type | Description |
|---|---|---|
| `title` | string | New category title |

**Success Response** (200): `{"success": true, "data": [], "error": null}`

**Error Response** (404): `{"success": false, "error": {"code": "NOT_FOUND"}}`

#### `DELETE /api/v2/categories/{id}`

Delete a category (feeds move to uncategorized).

**Path parameter:** `id` — Category ID (required).

**Success Response** (200): `{"success": true, "data": [], "error": null}`

**Error Response** (404): `{"success": false, "error": {"code": "NOT_FOUND"}}`

---

### Articles

Articles are listed via `GET /api/v2/articles`. There is no
`/feeds/{id}/articles` or `/categories/{id}/articles` sub-path.
Filtering by feed is done via the `feed_id` query parameter.

#### `GET /api/v2/articles`

List articles.

**Query parameters:**

| Param | Type | Default | Description |
|---|---|---|---|
| `feed_id` | string | — | Feed/category/tag ID; empty = all articles |
| `is_cat` | bool | false | If `feed_id` refers to a category |
| `limit` | int | 200 | Max articles (capped at 200) |
| `offset` | int | 0 | Skip N articles |
| `view_mode` | string | — | `all_articles`, `unread`, `adaptive`, `marked`, `updated` |
| `since_id` | int | 0 | Articles newer than ID |
| `search` | string | — | Full-text search |
| `include_attachments` | bool | false | Include attachments |
| `include_nested` | bool | false | Include nested feed data |
| `sanitize` | bool | true | Sanitize content |
| `show_excerpt` | bool | false | Show article excerpt |
| `show_content` | bool | false | Show full article content |
| `order_by` | string | — | Sort order |
| `has_sandbox` | bool | false | Has sandbox |
| `excerpt_length` | int | 0 | Excerpt length |
| `include_header` | bool | false | Include header in response |

**Response:** Array of article objects. If `include_header=true`, response is
`[header, articles]`.

Each article object contains:

| Field | Type | Description |
|---|---|---|
| `id` | int | Article ID |
| `guid` | string | Global unique identifier |
| `title` | string | Article title |
| `link` | string | URL to full article |
| `feed_id` | int | Source feed ID |
| `unread` | bool | Unread flag |
| `marked` | bool | Marked (starred) flag |
| `published` | bool | Published (shared) flag |
| `tags` | string | Comma-separated tags |
| `labels` | array | Array of label objects |
| `comments_count` | int | Comment count |
| `comments_link` | string | Comments URL |
| `author` | string | Article author |
| `score` | int | Article score |
| `lang` | string | Language code |
| `site_url` | string | Feed site URL |
| `feed_title` | string | Feed title |
| `content` | string | Article content (only if `show_content=true`) |
| `excerpt` | string | Article excerpt (only if `show_excerpt=true`) |

#### `GET /api/v2/articles/{id}`

Get one or more articles by ID. Comma-separated IDs supported.

**Path parameter:** `id` — Article ID(s), comma-separated (required).

**Query parameters:**

| Param | Type | Default | Description |
|---|---|---|---|
| `sanitize` | bool | true | Sanitize content |

**Success Response** (200): Array of article objects.

Each article object contains:

| Field | Type | Description |
|---|---|---|
| `id` | int | Article ID |
| `guid` | string | Global unique identifier |
| `title` | string | Article title |
| `link` | string | URL to full article |
| `labels` | array | Array of label objects |
| `unread` | bool | Unread flag |
| `marked` | bool | Marked (starred) flag |
| `published` | bool | Published (shared) flag |
| `comments` | string | Comments URL |
| `author` | string | Article author |
| `updated` | int | Unix timestamp of update time |
| `feed_id` | int | Source feed ID |
| `attachments` | array | Enclosure/attachment list |
| `score` | int | Article score |
| `feed_title` | string | Feed title |
| `note` | string | User note |
| `lang` | string | Language code |
| `flavor_image` | string | Flavor image URL |
| `flavor_stream` | string | Flavor stream type |
| `enclosures` | array | Enclosure list |
| `content` | string | Article content (sanitized by default) |

**Error Response** (400): `{"success": false, "error": {"code": "INCORRECT_USAGE"}}`

#### `PATCH /api/v2/articles`

Batch update article flags. Only present keys are applied.

**Body** (JSON or form-encoded POST, fallback: JSON → urlencoded):

| Param | Type | Required | Description |
|---|---|---|---|
| `ids` | int[] | yes | Article IDs to update |
| `marked` | bool | no | Set marked flag |
| `unread` | bool | no | Set unread flag |
| `published` | bool | no | Set published flag |
| `note` | string | no | Set article note |
| `score` | int | no | Set article score |

**Success Response** (200): `{"success": true, "data": {"updated": <count>}, "error": null}`

**Error Response** (400): `{"success": false, "error": {"code": "INCORRECT_USAGE"}}`

#### `PATCH /api/v2/articles/{id}/unread`
#### `PATCH /api/v2/articles/{id}/marked`
#### `PATCH /api/v2/articles/{id}/published`

Toggle a single article flag.

**Path parameters:**

| Param | Description |
|---|---|
| `id` | Article ID (required) |
| `{flag}` | One of: `unread`, `marked`, `published` |

**Body** (JSON or form-encoded POST, fallback: JSON → urlencoded):

| Param | Type | Description |
|---|---|---|
| `value` | bool | Flag value (true/false) |

**Success Response** (200): `{"success": true, "data": {"updated": <count>}, "error": null}`

#### `PATCH /api/v2/articles/{id}/note`

Set article note.

**Path parameter:** `id` — Article ID (required).

**Body** (JSON or form-encoded POST, fallback: JSON → urlencoded):

| Param | Type | Description |
|---|---|---|
| `value` | string | Note text |

**Success Response** (200): `{"success": true, "data": {"updated": <count>}, "error": null}`

#### `PATCH /api/v2/articles/{id}/score`

Set article score.

**Path parameter:** `id` — Article ID (required).

**Body** (JSON or form-encoded POST, fallback: JSON → urlencoded):

| Param | Type | Description |
|---|---|---|
| `value` | int | Score value |

**Success Response** (200): `{"success": true, "data": {"updated": <count>}, "error": null}`

---

### Labels

Label IDs use feed format (negative integers). Positive IDs are internal
database indexing.

**Conversion:** `Labels::label_to_feed_id()` / `Labels::feed_to_label_id()`.

#### `GET /api/v2/labels`

List labels.

**Query parameters:**

| Param | Type | Default | Description |
|---|---|---|---|
| `article_id` | int | -1 | If set, include `checked` flag for labels on this article |

**Response:** Array of `{id, caption, fg_color, bg_color, checked}`.

Label IDs in the response are in feed format (negative integers).

#### `POST /api/v2/labels/{id}/articles`

Assign a label to articles.

**Path parameter:** `id` — Label ID in feed format (negative int, required).

**Parameters** (query string + body):

| Param | Type | Description |
|---|---|---|
| `article_ids` | int[] | Article IDs to label |

**Success Response** (200): `{"success": true, "data": {"updated": <count>}, "error": null}`

#### `DELETE /api/v2/labels/{id}/articles`

Remove a label from articles.

**Path parameter:** `id` — Label ID in feed format (negative int, required).

**Body** (JSON or form-encoded POST, fallback: JSON → urlencoded):

| Param | Type | Description |
|---|---|---|
| `article_ids` | int[] | Article IDs to unlabel |

**Success Response** (200): `{"success": true, "data": {"updated": <count>}, "error": null}`

---

### Unread / Counters / Feed Tree

#### `GET /api/v2/unread`

Get unread article count.

**Query parameters:**

| Param | Type | Description |
|---|---|---|
| `feed_id` | string | Feed ID (omit for global count) |
| `is_cat` | bool | Whether `feed_id` refers to a category |

**Success Response** (200): `{"success": true, "data": {"unread": <int>}, "error": null}`

#### `GET /api/v2/counters`

Get all unread/published counters. Same as v1 `getCounters`.

**Success Response** (200): Array of `{id, counter}` objects. Includes a `global-unread` entry.

#### `GET /api/v2/feed-tree`

Get the full feed category tree.

**Query parameters:**

| Param | Type | Description |
|---|---|---|
| `include_empty` | bool | Include empty categories |

**Success Response** (200): `{"success": true, "data": {"categories": {...}}, "error": null}`

---

### Version / Config / Preferences

#### `GET /api/v2/version`

Get API version.

**Success Response** (200): `{"success": true, "data": {"version": "<string>"}, "error": null}`

#### `GET /api/v2/config`

Get system configuration.

**Success Response** (200):

```json
{
  "success": true,
  "data": {
    "custom_sort_types": {},
    "icons_url": "https://example.com/tt-rss/public.php",
    "num_feeds": 42
  },
  "error": null
}
```

#### `GET /api/v2/preferences/{name}`

Get a single user preference. The preference name is case-insensitive
(converted to uppercase internally).

**Path parameter:** `name` — Preference name (required).

**Success Response** (200):

```json
{
  "success": true,
  "data": {
    "id": "FRESH_ARTICLE_MAX_AGE",
    "value": 999999
  },
  "error": null
}
```

---

## Error responses

Errors use the wrapper with `success: false`:

```json
{
  "success": false,
  "data": null,
  "error": {
    "code": "NOT_LOGGED_IN"
  }
}
```

HTTP status codes:

| HTTP Status | Error Code | Meaning |
|---|---|---|
| 401 | `NOT_LOGGED_IN` | No valid session |
| 401 | `LOGIN_ERROR` | Bad credentials |
| 400 | `INCORRECT_USAGE` | Bad parameters |
| 404 | `NOT_FOUND` | Resource not found |
| 400 | `OPERATION_FAILED` | Backend failure |
| 405 | `METHOD_NOT_ALLOWED` | Wrong HTTP method |

## Implementation notes

- **Routing:** The `RouterRegistry_Backend` wildcard `api_v2/*` dispatches to
  `APIv2::dispatch()`. No `backend.php` changes needed.
- **Browser blocking:** Requests with `Sec-Fetch-Mode` header are rejected
  with 401 `E_ACCESS_DENIED`.
- **No method override:** the HTTP method comes from `REQUEST_METHOD` only. The old
  `_method` query parameter fallback was removed; a wrong method gives 405
  `METHOD_NOT_ALLOWED`.
- **Backend reuse:** All handlers delegate to existing `API/Feeds/Article`
  helpers (`_api_get_headlines`, `_subscribe`, `_catchup`, etc.).
- **Plugin hooks:** `HOOK_QUERY_HEADLINES`, `HOOK_RENDER_ARTICLE_API`,
  `HOOK_HEADLINES_CUSTOM_SORT_MAP` continue to work.
- **Method not allowed:** When a path exists but the HTTP method is wrong,
  the API returns 405 `METHOD_NOT_ALLOWED` instead of 404.
- **Routing:** Path parameters use `*` (glob) in the route table; `{}` in the
  source code maps to `*` at runtime.
