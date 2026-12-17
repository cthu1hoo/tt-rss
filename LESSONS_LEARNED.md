# Lessons learned

## Theming (flat theme normalization)

- The shipped `flat_combined*.css` blobs are not pure compilations of the
  Stylus source: the Dec 2018 "update (and minify)" commit (40204618b)
  hand-repalettised the light blob to a darkened #257aa7 ramp (#216e96
  primary, #379dd3 info) and the dark blob carries its own #b87d2c accent.
  Rule-level diffs against source must account for that, see THEMING_PLAN.md.
- `flat_dijit.css` / `flat_dijit_rtl.css` are plain css with IE hacks
  (`#display:inline`) that stylus can't parse; build.js prepends them raw
  instead of importing through stylus.
- stylus `resolve url` is a no-op for this tree; url() base mapping to
  `lib/flat-ttrss/...` is done by string rewrite in build.js.
- The old combined blob inlined rtl (old `flat.css` imported `flat_rtl.css`);
  `src/flat.styl` therefore imports the rtl widget files at the end. The
  standalone `flat_rtl.css` output exists for parity but nothing consumes it.
- dgrid skin rules in the old blob (`.dgrid-*`, plus a leaked
  `.flat{import:'../../dgrid/css/skins/skin'}` stylus literal) are dead:
  tt-rss has no dgrid. Removed intentionally.
- `scripts/css-rule-diff.js` normalises minifier noise (shorthand expansion,
  `0`/`none`, hex forms, `-ms-filter`, float rounding, glued hex+width like
  `#0001px`) — use it for variant parity checks instead of eyeballing.
- Stylus per-widget `.styl` sources had drifted from the old compiled `.css`
  (hand edits): `.dojoDndItemAfter`, `.dj_gecko .dijitRuleContainerV`. The
  fresh compile is canonical; deltas recorded in THEMING_PLAN.md phase 0.

## Build

- `dev` is a protected branch on gitlab.fakecake.org/tt-rss/tt-rss: use topic
  branches + MRs into dev.