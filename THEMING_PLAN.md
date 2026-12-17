# Theming normalization plan

Goal: make the flat theme a real, buildable source tree again, so that
`lib/flat-ttrss/flat_combined*.css` stop being sacred minified blobs and the
app-side LESS files stop carrying theme workarounds. A visual facelift is a
separate, later step (phase 4) and is deliberately not mixed with this.

## Current state

- Three minified compiled blobs in `lib/flat-ttrss/`: `flat_combined.css`
  (light), `flat_combined_dark.css`, `flat_combined_dark_blue.css` (~130KB
  each, one line, 517 unique `.dijit*` selectors). Inlined into themes via
  `@import (inline)` from `themes/light/light_base.less`, `themes/night_base.less`,
  `themes/night_blue.less`, `themes/light-high-contrast.less`.
- The theme source is Esri's "flatdojo" (Yiwei Ma), Stylus-based, upstream dead
  since 2016. Our fork is *newer* than the archived upstream
  (gitlab `git/tt-rss/dojo-theme-flat`, Dec 2018 vs Nov 2016) and diverged:
  own `variables.styl` (Material palette), `dijit_variables.styl` (361 lines),
  `variables_material_colors.styl`, IcoMoon icon font with `selection.json`.
- The fork's full source is still in this repo's git history:
  `git archive fa639df58^ lib/flat-ttrss` — 45 `.styl` files, variables, mixins,
  icons, RTL variants, plus the pre-combination `flat.css` entry that defines
  compile order (dijit base → per-widget → icons → RTL).
- `flat_combined.css` was hand-surgeried (commit e465f394a: url() base paths
  patched inside the minified blob).
- Dark/dark_blue variable overrides were never committed; they exist only as
  compiled output (commit b78671356 "rebuild flat theme with dark base color").
- App-side LESS carries theme workarounds. Dijsit-touching rule counts:
  `themes/light/tt-rss.less` (39), `themes/light/dijit_basic.less` (36),
  `themes/night_base.less` (22), `themes/light/prefs.less` (13),
  `themes/light/dijit_light.less` (3).
- Toolchain: `build.js` compiles LESS via `less`. Stylus + nib install fine
  from Nexus and compile the restored source cleanly (verified).

Classification rule for phase 2: a rule that works around something missing or
broken in the flat theme itself moves into the theme source; a rule that is
tt-rss-specific (feed tree layout, filter dialog colors, icon nudges,
ContentPane typography) stays in the app LESS.

## Phase 0 — restore source, wire build

- Extract Stylus source from history into `lib/flat-ttrss/src/` (styl files,
  variables, mixins, icons incl. fonts and `selection.json`). Keep the existing
  `flat_combined*.css` blobs in place until phase 1 verifies.
- Add `stylus` and `nib` to devDependencies.
- `build.js`: new step compiling `src/flat.styl` (entry mirroring the old
  `flat.css` import order) → `lib/flat-ttrss/build/flat.css`; also
  `flat_dark.css`, `flat_dark_blue.css` once phase 1 variables exist. Fix url()
  base paths at compile time via stylus `resolve url` option, retiring the
  e465f394a surgery.
- Verify: `npm run build` green; compile light variant and produce a
  beautified rule-level diff vs the old `flat_combined.css` — every old
  selector must be present, intentionally removed (with reason), or explained
  by a source difference. No byte-level diffing; minification guarantees churn.

## Phase 1 — regenerate all three variants

- Reconstruct dark/dark_blue as variable override files
  (`variables_dark.styl`, `variables_dark_blue.styl`) by diffing beautified
  compiled-dark vs compiled-light to recover the color deltas; `variables.styl`
  was designed for exactly this ("copy flat theme, adjust variables and
  compile new theme").
- Compile all three variants; rule-level diff each against its old blob.
- Switch `themes/*.less` from `@import (inline)` blobs to the compiled outputs.
- Verify: Playwright screenshots (browser-testing skill) of headlines, feed
  tree, prefs, dialogs, menus across light / night / night_blue / compact /
  compact_night / light-high-contrast, before vs after, diffed. Target:
  pixel-identical or every delta explained.

## Phase 2 — migrate app-side workarounds into the theme

- Go file by file (`dijit_basic.less`, `dijit_light.less`, `tt-rss.less`,
  `night_base.less`, `prefs.less`): classify each dijit-touching rule per the
  classification rule above; move theme workarounds into the Stylus source as
  proper widget rules (fixing the theme where it is implemented badly, per the
  fork README's own TODO list), keep tt-rss-specific rules in app LESS.
- Rebuild + visual diff after each file.
- Verify: theme source fully accounts for the old blob's rules; app LESS
  contains no `.dijit*` workaround rules that the theme could own; no visual
  regressions.

## Phase 3 — cleanup

- Delete the old minified blobs and the surgery remnants; update
  `build.js` service-worker manifest globs if asset paths move (fonts glob
  currently `lib/flat-ttrss/fonts/*`).
- Diff against upstream `git/tt-rss/dojo-theme-flat` and cherry-pick any
  relevant post-fork upstream fixes (Common.css, RadioButton).
- Document the theme architecture (source layout, compile order, variant
  variables, where app vs theme rules belong) in docs; note lessons in
  LESSONS_LEARNED.md.

## Phase 4 — facelift (separate step, later)

- Design tokens as CSS custom properties generated from the theme variables,
  enabling runtime theme switching and `prefers-color-scheme` without
  recompile-per-variant.
- Optionally begin replacing the small dijit widget set (Dialog, Tree, Menu,
  Select, DropDownButton, ComboButton, MultiSelect, Toolbar, ProgressBar,
  form controls) with plain markup/CSS; not a prerequisite for anything above.

## Acceptance for the whole normalization

1. `npm run build` produces all six theme CSS files from source; no committed
   minified theme blobs remain.
2. Rule-level accounting of the old blobs: every selector present or explicitly
   removed with a recorded reason.
3. Visual diff across all six themes: identical or explained deltas.
4. App LESS contains only tt-rss-specific rules; theme workarounds live in the
   theme source.
5. `npm run phpstan`, `npm run phpunit`, `npm run eslint`, `npx tsc` green
   (CSS-only changes expected, run per AGENTS.md anyway).