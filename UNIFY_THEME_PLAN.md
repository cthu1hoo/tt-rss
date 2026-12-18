# Unified theme plan: one stylesheet, OS-driven day/night

Goal: reduce theme switching to a single stylesheet that follows
`prefers-color-scheme` natively, with zero theme-related JS in the app.
Supersedes the variant machinery described in THEMING_PLAN.md (that plan's
phases 0-1 stay as history; phase 2's classification rule still applies).

## Current state

- **Variants**: six compiled entries in `build.js` LESS list — `light`,
  `night`, `night_blue`, `compact`, `compact_night`, `light-high-contrast` —
  plus three stylus compiles of the same source with variable overrides
  (`FLAT_VARIANTS`: base, `_dark`, `_dark_blue` from
  `lib/flat-ttrss/src/variants/*.styl`, split by the dijit marker).
- **Composition**: each theme LESS base `@import (inline)`s a compiled flat
  blob (`lib/flat-ttrss/build/flat.css` / `flat_dark.css` / …) and adds
  app-side overrides; `night_base.less` re-imports `light/defines.less` etc.
- **JS**: two copies of night-mode logic. `src/App.js` `nightModeChanged`
  (~l.526-580): matchMedia listener, fetches *both* flat css texts as init
  params at boot, picks one, injects it as a `<style>`, rebases urls with
  `rebaseThemeCssUrls` (`src/common.js`). `src/utility.js` (64 lines) is the
  login-page copy of the same thing.
- **PHP**: `Router_Index.php` head emits `<link id=theme_css>` only for an
  explicit `USER_CSS_THEME` choice; default light rides on the JS injection
  plus a noscript link. `Prefs::USER_CSS_THEME` + prefs select + Customize
  dialog (`Pref_Prefs.php` ~l.614-635, custom css lands in a `user_css_style`
  element via `Pref_Prefs::customizeCSS`). `RPC.php` l.321 triggers a reload
  on theme change.
- **Build**: `build.js` compiles the six LESS entries and three stylus
  variants, prepends `flat_dijit*.css` base resets, and rewrites asset urls
  for the inlined-`<style>` case (the rebase helper exists *only* because of
  injection; a linked stylesheet resolves `url()` against the css file).

## Target state

- One stylesheet (name TBD, e.g. `themes/unified.css`): light values as
  `:root` custom properties, dark overrides in a single
  `@media (prefers-color-scheme: dark)` block, plus `color-scheme: light dark`
  so form controls, scrollbars and canvas follow natively.
- Head: one unconditional static `<link rel=stylesheet>`. No `theme_css` id,
  no noscript twin, no init params, no boot fetch.
- Theme JS: zero. Per-user custom css (`USER_STYLESHEET` pref, Customize
  dialog, `user_css_style` element) stays — it is user content, orthogonal to
  day/night. RTL variant stays.
- `themes.local/` goes away entirely: the override dir, the `theme_exists`
  fallback in `include/functions.php`, the themes.local glob in the prefs
  select, and the always-linked stylesheet/js from `classes/Config.php`.
  Instance-level css overrides die with the variant machinery; per-user
  Customize survives.

## Phases

### A. dijit spike (riskiest, do first)

Convert the dijit-touching overrides (`themes/light/dijit_basic.less`,
`dijit_light.less`, `night_base.less` dijit rules — 22-36 rules each) from
per-variant compiled output to custom-property overrides inside the media
block. Vendored dijit css is compiled per variant today; verify the media
block's selectors actually beat the vendored base (specificity check on
`.dijit*` selectors) on the dijit-heavy screens: prefs page, feed tree,
filter dialog.

### B. flat.styl variables to custom properties

Convert the ~39 `@` variables in `lib/flat-ttrss/src/flat.styl` (and
`dijit_variables.styl` where they leak to css) to `:root` custom properties;
move the dark values from `variants/dark.styl` into the media block.
Single stylus compile; drop `FLAT_VARIANTS`.

Status: done. In practice the switchable set is not ~39 names but 144: every
variable derived from a switchable one (and those derive from each other) has
to carry a custom property too, or its dark value stays pinned to light.
Each gets a `-lit` literal for stylus color math (stylus throws on `darken(var(...))`)
and a compile-time `-dark` mirror; `:root` and the media block are emitted at
the end of `flat.styl`/`flat_rtl.styl`.

### C. app-side LESS consolidation

Merge the `light/` tree and `night_base.less` overrides into one file with
media-scoped sections; delete the variant LESS entries and bases.

Status: done. `themes/unified.less` is the primary compile: light tree once,
then the whole tree re-emitted inside the media scope with the night variable
values plus the night_base rules. `unified.css` is a direct less compile; the
light/night diff derivation is deleted. The variant LESS entries go in D.

### D. deletion sweep

- `src/App.js` night-mode block + boot fetch + init params;
- `src/utility.js` copy entirely (check what else lives there first);
- `src/common.js` `rebaseThemeCssUrls`;
- `Prefs::USER_CSS_THEME`, prefs select entry, `RPC.php` reload trigger,
  `Router_Index` theme block → one static link;
- variant files: `night*`, `compact*`, `light-high-contrast`,
  `night_blue`; update `tests_integration/PrefPrefsTest.php` expectations;
- `themes.local` mechanism: `theme_exists` fallback, prefs select glob,
  `Config.php` per-page stylesheet/js links.

### E. build cleanup + verification

Status: done. `LESS_FILES` is `themes/unified.less` only; `light.less` and
the variant entries are gone. The flat.css url() surgery stays: it is still
needed while flat.css is inlined into the compiled theme css.

### D status

Done. Theme JS gone (`utility.js`, App.js night block, `rebaseThemeCssUrls`);
`USER_CSS_THEME` pref and the prefs select replaced by a Customize button on
`USER_STYLESHEET`; every page links `themes/unified.css` statically;
`themes.local` override links, `theme_exists`, `getOverrideLinks` and the
`css_loading` hide/unhide dance removed; `night*`, `compact*`,
`light-high-contrast`, `night_blue` LESS entries and `light.less` deleted.
Pixel-identical (0 diff px) against freshly compiled pre-change references in
both schemes.

## Verification per phase

- Pixel harness (`/var/lib/pi/pixdiff`): login, prefs, feed tree at OS light
  and OS dark; light-mode output diffed against pre-change reference.
- No 404s on font/vendor urls in both modes.
- `npm run phpstan`, `npm run phpunit`, `npm run phpunit:integration`,
  `npm run eslint`, `npx tsc` per AGENTS.md after each code change.

## Risks / open questions

- Custom properties carry values, not structure: check nothing switches
  *selectors* or assets per theme beyond value differences (icon fonts are
  shared today, so likely fine).
- Specificity: media-block overrides must win over vendored dijit base
  rules; if not, the media block needs matching-or-higher selectors, not
  just `:root`.
- Losing variants is permanent: compact, high-contrast, dark_blue and manual
  choice all go. Accepted by design.
- The Customize dialog and `user_css_style` injection must keep working
  against the new single file (they append after it, so ordering matters).
- Dropping `themes.local` removes the only instance-level escape hatch; sites
  that customized via it lose their overrides with no migration path. Accepted
  by design.