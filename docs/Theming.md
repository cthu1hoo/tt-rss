# Theming

TT-RSS theming is two layers compiled into a single runtime stylesheet,
`themes/unified.css`. Day/night switching is pure CSS via
`prefers-color-scheme` — no JS toggle, no theme class swapping.

## Runtime

PHP pages (`classes/Router_Index.php`, `LoginForm.php`, `Handler_Public.php`,
`Feeds.php`, `Router_Prefs.php`) load `themes/unified.css` via
`stylesheet_tag(get_theme_path("unified.css"))` and render the body with the
`flat` class (`flat ttrss_main`, `flat ttrss_prefs`, `flat ttrss_utility`).
That class scopes the dijit widget theme.

`themes/unified.css` is generated — never edit it. It is in the service worker
precache manifest (`worker.js`), so after a theme change run a full
`make assets` (it regenerates the timestamped cache name) and hard-refresh.

## Layer 1 — Stylus: dijit widget theme (`lib/flat-ttrss/src/`)

| File | Role |
|---|---|
| `variables.styl` | Design tokens; `$theme-name = flat` (the scope class) |
| `variables_material_colors.styl` | Material palette literals |
| `mixins.styl` | Reusable state mixins (`_button-hover`, `create-alternative-buttons`, …) |
| `dijit/` | Per-widget styles (`Button.styl`, `Select.styl`, `Calendar.styl`, …) plus `dijit_form_variables.styl` (form tokens) |
| `dijit/*_rtl.styl` | RTL layout overrides, imported by the RTL entry |
| `flat.styl` / `flat_rtl.styl` | Build entry points (LTR / RTL) |
| `flat_dijit.css`, `flat_dijit_rtl.css` | Plain-css dijit base reset, prepended by the build (stylus can't parse the legacy IE hacks in it) |
| `variants/` | Alternate palettes (`dark.styl`, `dark_blue.styl`) for copying the theme |
| `icons/` | Icon font (`flat-icons.styl`, icomoon-generated) |

### Color tokens

Every scheme-switchable color is a triplet:

```styl
$info-lit = #379dd3;      // light literal — what stylus color math consumes
$info-dark = #d39949;     // dark literal
$info = var(--u-info);    // css custom property passthrough — what rules use
```

`flat.styl` (and `flat_rtl.styl`) emit the light values in `:root` and the
dark values in a `@media (prefers-color-scheme: dark)` block (~300 `--u-*`
declarations each — both entry files carry the full list).

Rules of thumb when adding or fixing colors:

- Rules should reference the bare token (`$info` → `var(--u-info)`), never a
  scheme literal.
- Derived shades (hover, border, active, disabled) should be
  `color-mix(in srgb, var(--u-x), black|white N%)`, with the literal-derived
  value as the first declaration as a fallback:

  ```styl
  border-color: darken($info-lit, 18.5%);                      // fallback
  border-color: 'color-mix(in srgb, %s, black 25%)' % $info;   // scheme-aware
  ```

  Baking `darken()`/`lighten()` of a `-lit` literal into a rule applies it in
  both schemes — that is how the night-mode alternative buttons ended up with
  light-theme blue borders and hovers (fixed in MR !432).
- To add a token: define the triplet in `variables.styl` (or
  `dijit/dijit_form_variables.styl` for form widgets), then add the `--u-x`
  line to both the `:root` and the dark block of both `flat.styl` and
  `flat_rtl.styl`.
- RTL entries are layout-only (border radii, paddings, border sides); colors
  are direction-agnostic and come from the shared mixins.

## Layer 2 — Less: app chrome (`themes/`)

| File | Role |
|---|---|
| `unified.less` | Build entry: imports `light/light_base.less` for light, then `@import (multiple)` inside `@media (prefers-color-scheme: dark)` with dark variable overrides — the app tree compiles twice |
| `light/light_base.less` | Aggregator: `defines.less` + `dijit_light.less` + `zoom.less` + `@import (inline)` of the compiled `lib/flat-ttrss/build/flat.css` (the dijit theme rides along inside unified.css) |
| `light/defines.less` | Less variables (`@color-accent`, `@default-bg`, …) + imports `tt-rss.less` (app chrome), `cdm.less`, `prefs.less`, `utility.less`, `dijit_basic.less` |
| `light/dijit_light.less` | Small `.flat`-scoped overrides (dialog pane, tabs, checkbox background) |
| `night_base.less` | Legacy dark palette reference; not imported by the current build — the dark overrides live inline in `unified.less` |

The dark overrides in `unified.less` re-declare the Less variables
(`@color-accent: #b87d2c`, `@color-panel-bg: #222`, …) inside the media scope,
so every rule referencing them compiles a second time, dark.

## Build

`make assets` (→ `node build.js`; `make watch` for incremental rebuilds):

- Less: `themes/unified.less` → `themes/unified.css`
- Stylus: `flat.styl`, `flat_rtl.styl` → `lib/flat-ttrss/build/flat.css` and
  `flat_rtl.css` (base dijit css prepended, `url(images|fonts|vendor/…)`
  rewritten to runtime paths, esbuild-minified)

`lib/flat-ttrss/build/` is generated and untracked. Note the
`build/variants_dark*/` directories are stale artifacts from an earlier
theming phase — the current `build.js` only compiles the two entry files.

## Diagnosing theme bugs

1. **Which layer?** A dijit widget (button, dialog, select, calendar, …) →
   Stylus, `lib/flat-ttrss/src/`. App chrome (feed list, layout, prefs pages)
   → Less, `themes/`.
2. **Token or baked?** If a rule computes colors with `darken()`/`lighten()`
   from a `-lit` literal (or a Less variable) and the rule applies in both
   schemes, that is the leak. Move to a `var(--u-…)` token plus `color-mix()`.
3. **Check both schemes.** Verify computed `background-color`/`border-color`
   under `prefers-color-scheme: dark` and `light` (headless Chromium or the
   DevTools rendering panel), not just by eye in one mode.
4. **Stale cache?** `themes/unified.css` is service-worker precached; run a
   full `make assets` (fresh timestamped cache name) and hard-refresh before
   blaming the CSS.
5. **RTL?** Color rules are shared with LTR; only layout lives in the
   `*_rtl.styl` files.