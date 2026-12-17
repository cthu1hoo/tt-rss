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
  `flat.css` import order, rtl inlined at the end as the old blob had it) →
  `lib/flat-ttrss/build/flat.css`, plus `flat_rtl.css`. The plain-css dijit
  base resets (`flat_dijit.css`, `flat_dijit_rtl.css`) are prepended by
  build.js — stylus can't parse their IE hacks. url() base paths are rewritten
  in build.js (stylus `resolve url` turned out to be a no-op here), retiring
  the e465f394a surgery.
- Verify: `npm run build` green; compile light variant and produce a
  beautified rule-level diff vs the old `flat_combined.css` — every old
  selector must be present, intentionally removed (with reason), or explained
  by a source difference. No byte-level diffing; minification guarantees churn.

**Status: done.** `scripts/css-rule-diff.js` does the accounting (normalises
minifier noise: shorthand expansion, hex/zero forms, `-ms-filter`, float
rounding). Result vs the old light blob: 0 added selectors, 4 removed — the
three `.dgrid-*` skin rules and the `.flat{import:'../../dgrid/css/skins/skin'}`
leaked stylus literal; tt-rss has no dgrid, intentional removal. 2 changed
selectors (`.dojoDndItemAfter`, `.dj_gecko .dijitRuleContainerV`) are upstream
drift: the old compiled css had been hand-edited past the .styl source; values
equivalent or an extra gecko rule in the fresh compile. One real recovery: the
shipped blob's accent ramp is a darkened #257aa7 family (#216e96 primary,
#379dd3 info), not the material blue-600/light-blue-500 in `variables.styl` —
the Dec 2018 "update (and minify)" commit re-palettised the compiled blob by
hand. `variables.styl` now carries the recovered values with a comment.

## Phase 1 — regenerate all three variants

- Done: dark/dark_blue reconstructed as variable override files
  (`src/variants/dark.styl`, `src/variants/dark_blue.styl`) with four levels
  (`variables`, `dijit_variables`, `dijit_form_variables`) plus a base-reset
  accent swap for dark. `build.js` copies the source tree per variant, appends
  the overrides at the *end* of each variables file (same-file assignments
  above would win otherwise; later files derive from these values), compiles,
  minifies with esbuild and prepends the base reset.
- `themes/*.less` now import the compiled outputs
  (`lib/flat-ttrss/build/flat{,_dark,_dark_blue}.css`); the old blobs stay in
  the tree as the parity reference.
- Verification: `scripts/flat-theme-harness.html` renders representative
  dijit widget markup against old vs new blob; `scripts/flat-theme-pixdiff.mjs`
  (playwright + pngjs, installed ad hoc in a scratch dir) pixel-diffs the two
  screenshots. Result: light, dark, dark_blue all 0 differing pixels.
  Rule-level diff (`scripts/css-rule-diff.js`) dark: 23 changed selectors vs
  the old blob, all minifier-merge artifacts or base-reset residue; the
  pixel-identical harness result supersedes it. Two order recoveries mattered:
  the old blob imported Toolbar *after* the form widgets (the toolbar's
  transparent-button rule must win the specificity tie against alt-* rules),
  and the dark variants keep the light progress-bar track (#e0e0e0).
- Remaining: full-app screenshot pass across all six themes once a dev
  instance is handy (harness covers widget css; app-side less is untouched).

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