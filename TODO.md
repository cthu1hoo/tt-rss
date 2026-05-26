# TODOs

Auto-generated inventory of all TODO/FIXME/HACK/XXX markers in the codebase.

> **Priority**: 🔴 High | 🟡 Medium | 🟢 Low  
> **Difficulty**: 💀 Hard | 😐 Medium | 💡 Easy

---

## 1. Backend / Core Classes

### classes/Cache_Local.php
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 1 | 17 | Add a special method to `Config()` for this? | 🟡 | 💡 |

```php
// TODO: maybe add a special method to Config() for this?
```

---

### classes/FeedItem_Atom.php
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 2 | 128 | Duplicate code should be merged with `get_content()` | 🟡 | 😐 |

```php
// TODO: duplicate code should be merged with get_content()
```

---

### classes/API.php
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 3 | 137 | Do not return empty categories; return "Uncategorized" and standard virtual cats | 🟢 | 💡 |

```php
// TODO do not return empty categories, return Uncategorized and standard virtual cats
```

---

### classes/OPML.php
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 4 | 341 | Support passing in `$profile` so `update.php --opml-import` can import prefs to a user profile | 🟡 | 😐 |

```php
 * @todo support passing in $profile so 'update.php --opml-import' can import prefs to a user profile
```

| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 5 | 636 | Use a better separator (e.g. CSS-defined span of certain width) | 🟢 | 💡 |

```php
// TODO: use better separator i.e. CSS-defined span of certain width or something
```

---

### classes/Plugin.php
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 6 | 79 | Strictly template-related hack | 🟢 | 💡 |
| 7 | 90 | Strictly template-related hack | 🟢 | 💡 |

```php
// this is a strictly template-related hack
```

---

### classes/PluginHost.php
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 8 | 469 | WIP hack | 🟡 | 😐 |
| 9 | 916 | Use `get_plugin_dir()` | 🟢 | 💡 |

```php
// TODO: use get_plugin_dir()
```

---

### classes/RSSUtils.php
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 10 | 421 | Fetches stuff separately — optimize | 🟡 | 😐 |
| 11 | 648 | Question whether this is still necessary; remove if not | 🟢 | 💡 |
| 12 | 684 | **HACK**: Crash guard for floicon — terrible hack | 🟡 | 😐 |
| 13 | 854 | **HACK**: Force catchup flag is ugly hack for the time being | 🟢 | 💡 |
| 14 | 1364 | Move to `DiskCache`? | 🟡 | 😐 |
| 15 | 1399 | Move to `DiskCache`? | 🟡 | 😐 |
| 16 | 1421 | Move to `DiskCache`? | 🟡 | 😐 |

```php
// this is not optimal currently as it fetches stuff separately TODO: optimize
// TODO: is this necessary? remove unless it is.
/* terrible hack: if we crash on floicon shit here, we won't check ...
"force_catchup" => false, // ugly hack for the time being
 * TODO: move to DiskCache?
```

---

### classes/Config.php
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 17 | 523 | ORM initialization is a bit of a hack; maybe initialize somewhere else (functions.php?) | 🟡 | 😐 |

```php
// it is a bit of a hack, maybe ORM should be initialized somewhere else (functions.php?)
```

---

### classes/Sessions.php
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 18 | 5 | Make this behave closer to what `SessionHandlerInterface` intends | 🟡 | 😐 |

```php
 * @todo look into making this behave closer to what SessionHandlerInterface intends
```

---

### classes/UrlHelper.php
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 19 | 79 | Many places assume a string return value — should be updated or return type changed | 🟡 | 😐 |
| 20 | 230 | `max_size` currently only works for CURL transfers | 🟢 | 💡 |
| 21 | 231 | Multiple-argument way is deprecated; first parameter is a hash now | 🟢 | 💡 |

```php
 * TODO: There are many places where a string return value is assumed. We should either update those ...
// TODO: max_size currently only works for CURL transfers
// TODO: multiple-argument way is deprecated, first parameter is a hash now
```

---

### classes/UserHelper.php
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 22 | 245 | Should invoke `UserHelper::user_modify()` | 🟡 | 😐 |
| 23 | 460 | Question whether splitting those queries is still necessary | 🟢 | 💡 |

```php
/** TODO: this should invoke UserHelper::user_modify() */
// TODO: is it still necessary to split those queries?
```

---

### classes/Handler_Public.php
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 24 | 49 | `_ENABLED_PLUGINS` is profile-specific; current use of default profile's plugins here should be revisited | 🟡 | 😐 |

```php
// TODO: _ENABLED_PLUGINS is profile-specific, so use of the default profile's plugins here should ...
```

---

### classes/Router_Public.php
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 25 | 18 | Better implementation that won't modify `$_REQUEST` | 🟡 | 😐 |

```php
// TODO: better implementation that won't modify $_REQUEST
```

---

### classes/Feeds.php
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 26 | 86 | **FIXME**: Might break tag display? | 🟡 | 😐 |
| 27 | 2302 | **HACK**: A hacky way for phrases (e.g. "hello world") to get through PDO quoting | 🟢 | 💡 |

```php
// FIXME: might break tag display?
// A hacky way for phrases (e.g. "hello world") to get through PDO quoting.
```

---

### classes/Pref_Feeds.php
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 28 | 1230 | Should return some kind of error code to frontend | 🟡 | 💡 |

```php
// TODO: we should return some kind of error code to frontend here
```

---

### classes/Pref_Prefs.php
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 29 | 337 | Return JSON from the backend call (instead of HTML?) | 🟡 | 😐 |
| 30 | 429 | Return JSON from the backend call | 🟡 | 😐 |
| 31 | 481 | Return JSON from the backend call | 🟡 | 😐 |
| 32 | 617 | Other possible `<textarea>` prefs need to be handled (blacklisted tags) | 🟢 | 💡 |
| 33 | 1439 | Needs to be unified with `Public::getProfiles()` | 🟡 | 😐 |

```php
<!-- TODO: return JSON the backend call -->
<!-- TODO: return JSON from the backend call -->
} else if ($pref_name == Prefs::BLACKLISTED_TAGS) { # TODO: other possible <textarea> prefs go here
// TODO: this maybe needs to be unified with Public::getProfiles()
```

---

## 2. Frontend / JavaScript

### src/Feeds.js
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 34 | 30 | Figure out the UI for `_filter_query` | 🟡 | 😐 |
| 35 | 153 | Question whether this is still needed | 🟢 | 💡 |
| 36 | 371 | These two should be removed (replaced with `data-` attributes below) — deprecated | 🟡 | 💡 |

```javascript
static _filter_query = ""; // TODO: figure out the UI for this
// TODO: is this still needed?
// TODO @deprecated: these two should be removed (replaced with data- attributes below)
```

---

### src/App.js
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 37 | 1007 | `setStyle` stuff should probably be handled by CSS | 🟢 | 💡 |

```javascript
// TODO: setStyle stuff should probably be handled by CSS
```

---

### src/utility.js
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 38 | 5 | Should be something like `night_mode.js` since it does nothing specific to utility scripts | 🟢 | 💡 |

```javascript
/* TODO: this should probably be something like night_mode.js since it does nothing specific to utility scripts */
```

---

### src/CommonDialogs.js
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 39 | 429 | Make a notice box within panel content | 🟢 | 💡 |

```javascript
// TODO: make a notice box within panel content
```

---

### src/Headlines.js
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 40 | 632 | Question whether this is needed; `destroyDescendants()` below might take care of it | 🟢 | 💡 |
| 41 | 768 | Remove `@deprecated` | 🟢 | 💡 |
| 42 | 1405 | Maybe this should cause article to be rendered again (although it might cause flicker etc.) | 🟡 | 😐 |

```javascript
// TODO: is this needed? destroyDescendants() below might take care of it (?)
/** TODO: remove @deprecated */
// TODO: maybe this should cause article to be rendered again, although it might cause flicker etc.
```

---

### src/form/ValidationMultiSelect.js
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 43 | 4 | Maybe show Dojo native error message? (author unsure) | 🟢 | 💡 |

```javascript
// TODO: maybe show dojo native error message? i dunno
```

---

### src/form/Select.js
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 44 | 3 | **FIXME**: There is probably a better, more Dojo-like notation for custom data- properties | 🟢 | 💡 |

```javascript
// FIXME: there probably is a better, dojo-like notation for custom data- properties
```

---

### src/common.js
| # | Line | Description | Priority | Difficulty |
|---|------|-------------|----------|------------|
| 45 | 24 | **FIXME**: Please use `App.byId()` or `document.getElementById()` instead of `$()` | 🟡 | 💡 |
| 46 | 30 | **FIXME**: Please use `App.findAll()` or `document.querySelectorAll()` instead of `$$()` | 🟡 | 💡 |

```javascript
console.warn("FIXME: please use App.byId() or document.getElementById() instead of $():", id);
console.warn("FIXME: please use App.findAll() or document.querySelectorAll() instead of $$():", query);
```

---

## 3. Summary

| Metric | Count |
|--------|-------|
| **Total TODO markers** | 46 |
| 🔴 High priority | 0 |
| 🟡 Medium priority | 20 |
| 🟢 Low priority | 26 |
| 💀 Hard difficulty | 0 |
| 😐 Medium difficulty | 16 |
| 💡 Easy difficulty | 30 |

### Breakdown by Type
| Marker | Count |
|--------|-------|
| `TODO` | 35 |
| `FIXME` | 4 |
| `HACK` | 4 |
| `@todo` (PHPDoc) | 2 |

### Breakdown by Area
| Area | Count |
|------|-------|
| Backend / Core (`classes/`) | 33 |
| Frontend JS (`src/`) | 13 |

---

## 4. Suggested Quick Wins (Low Effort, Good Impact)

1. **Remove dead/deprecated code** — `Feeds.js:371`, `Headlines.js:768`, `Headlines.js:632`
2. **Move logic to `DiskCache`** — `RSSUtils.php:1364,1399,1421`
3. **Replace `$()` / `$$()` with native alternatives** — `common.js:24,30`
4. **Unify `Pref_Prefs.php` JSON backend calls** — `337,429,481`
5. **Handle textarea prefs consistently** — `Pref_Prefs.php:617`

---

*Generated on 2026-05-26*
