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
- Variant overrides must be appended at the *end* of each variables file and
  repeated at every level that re-assigns (`variables`, `dijit_variables`,
  `dijit/form/dijit_form_variables`); an append after the import block loses
  to the file's own later assignments, and one level only loses to the next
  level's re-assignment (`$button-alternative-text-color`).
- The old blobs' widget import order is not the `flat.styl` order: Toolbar
  comes after the form widgets there. Same-specificity ties across widget
  files (toolbar transparent buttons vs alt-* fills) resolve by source order,
  so order changes are visible even when the rule diff (order-insensitive)
  is clean.
- Pixel-parity harness: `scripts/flat-theme-harness.html` +
  `scripts/flat-theme-pixdiff.mjs`. Two harness traps: `.dijitProgressBarTile`
  is `position:absolute` (floats to the viewport top unless the progress bar
  is `position:relative`), and the stripes animation phase differs between
  screenshots unless animations are disabled.

## Build

- `dev` is a protected branch on gitlab.fakecake.org/tt-rss/tt-rss: use topic
  branches + MRs into dev.
## Dark theme: explicit choice vs OS scheme (phase 1 follow-up, MR !409)

- The night-mode mechanism injects default light/dark css as a trailing <style>
  and only follows prefers-color-scheme. USER_CSS_THEME renders as a <link>
  earlier in head, so an explicit dark theme on an OS-light browser got light
  content (injection wins ties) over dark chrome (night_base app selectors are
  stronger). Explicit theme now skips the injection entirely.
- LESS rewrites url() in inlined imports relative to the importing file:
  build css urls written for app-root serving (lib/...) resolved to
  themes/lib/... once inlined into themes/*.css. Asset urls in theme css must
  be themes/-relative (../lib/..., ../vendor/...).
- Rootless podman: nginx container resolver 127.0.0.11 does not exist; set
  RESOLVER to the pasta gateway (10.89.2.1 here). Dev override must mount only
  runtime-changed dirs: a whole-tree mount leaves cache/ and feed-icons owned
  by the sandbox uid, which the container app user (1000) cannot chmod, and
  startup.sh dies.
- The #overlay loading splash hides via setLoadingProgress(>=90), which only
  the feeds init path drives; on prefs it stays until progress moves. In a
  sandbox with stalled backend RPCs it covers the whole page - hide it in
  probes before judging theme renders.

## tt-rss dev stack: prefs live in ttrss_user_prefs2

The app reads user prefs from `ttrss_user_prefs2`, not the legacy
`ttrss_user_prefs` table (see classes/Prefs.php queries). Direct DB surgery
on the old table silently does nothing: the page keeps rendering the old
values and the prefs select shows defaults. Check `ttrss_user_prefs2` when
seeding prefs by hand. Also: dijit select widgets in prefs get generated ids
(`fox_form_Select_N`), not the `CB_<PREF>` id the label's `for` points at.

## dev stack: nginx redirects carry the internal port (2026-12-18)

The baked web-nginx config emitted absolute redirects with the container-internal
listen port (8080), so the post-login trailing-slash redirect (`/tt-rss` ->
`/tt-rss/`) sent the browser to an unpublished port: ERR_CONNECTION_REFUSED on
every login. `absolute_redirect off` in the inline server makes Location
relative and the browser keeps the published port. The file is envsubst-ed by
the entrypoint from /etc/nginx/templates/nginx.conf.template, so mount the
patched copy as the template (read-only), not over nginx.conf itself.
Also: the prefs page is prefs.php, not pref.php; and when splicing css rule
bodies by index, the rule's own closing brace is at r.end - 1 - lastIndexOf
from r.end finds the enclosing @media's brace for the last inner rule and
swallows the rule's.

## stylus custom-property theming (phase B)

- `darken(var(--x), 5%)` throws in stylus ("expected rgba or hsla, but got
  call:var(...)"). Any variable stylus does color math on needs a literal
  `-lit` sibling; pass-through sites use the `var()`. Derived variables chain,
  so the -lit/-dark mirror has to cover the whole derivation closure (144
  names, not the 15 direct overrides).
- Definition regexes in the flat tree must tolerate trailing `//` comments
  with no space (`$x = $y;// cmt`); the first pass silently skipped those and
  left bare `var()` vars feeding `darken()`.
- Stylus indented syntax: the body of `:root` inside `@media` needs deeper
  indent than the `:root` line itself, or the parser dies at the first
  declaration.
- `lib/flat-ttrss/build/` artifacts are checked in; rebuild them in the same
  commit as the source change.

## less: compiling day and night from one entry (phase C)

- `@import` of the same file twice in one stylesheet is deduped; the second
  import is silently skipped. Re-emitting the app tree inside the media scope
  needs `@import (multiple)`.
- less variables are late-bound per scope, so redefining `@color-accent` etc.
  inside the `@media` block and re-importing the tree there compiles every
  rule dark; the light copy above keeps the light values.
- unified.css is now ~2x light.css by construction (every rule emitted twice).
  That is the price of one file with no JS theme machinery; the diff-derived
  converter that used to produce it is gone.

## theming phase D/E (deletion sweep)

- The dev compose only mounts `themes/`, `lib/flat-ttrss/`, `js/` into the app
  container; PHP changes need an image rebuild:
  `podman-compose build --build-arg ALPINE_MIRROR=nexus.fakecake.org/repository app`,
  then `podman rm -f tt-rss_updater_1 tt-rss_app_1 && podman-compose up -d app updater`
  (podman-compose won't pass `--replace`, and the updater holds a name dep).
- `ALPINE_MIRROR` is substituted by sed into `/etc/apk/repositories`, whose
  lines already carry `https://` and a `/alpine/` path: pass the bare host+prefix
  (`nexus.fakecake.org/repository`), not a full URL and not the proxy path
  (`.../repository/alpine` doubles the segment).
- Theme css files under `themes/*.css` and `lib/flat-ttrss/build/*.css` are
  gitignored build artifacts (the build dir feeds the less `@import (inline)`);
  for
  pixel parity references use `git archive HEAD themes lib/flat-ttrss/build`
  and recompile the old less entries there.
- Less variable scope inside `@media` follows plain source order: a re-import
  of `defines.less` after your night overrides redefines them back to light.
  Import first, override after (the order night_base.less always had).
- Service worker install is all-or-nothing on manifest fetches: one 404 means
  no active worker, `navigator.serviceWorker.ready` never resolves, and
  App.init hangs on its first await - page sits at "Loading 0%" with no
  console error. Keep install tolerant of missing optional assets.
- The dev nginx container bakes most of the repo into its image and mounts
  only nginx.conf, themes/, js/, lib/flat-ttrss (now worker.js too). After a
  build, anything outside those mounts needs an image rebuild to be served.
- The nginx template lives in the image (.docker/web-nginx/nginx.conf,
  envsubst'd at start); docker/nginx.conf was a hardcoded dev-only duplicate.
  Keep one template; per-host values (RESOLVER) go in .env, not compose env
  overrides, or they leak into every docker-based deployment.
- Stylus `darken($theme-base-color-lit, 5%)` bakes the light literal into the
  compiled css for every scheme - that is how the dark theme grew bright-gray
  (#f2f2f2) hover states on buttons, tree rows, accordion titles, tabs and
  calendar cells. Any color derived by stylus math from a `-lit` variable needs
  a matching `-dark` computation and a `var()` passthrough registered in the
  `:root` and dark media blocks of flat.styl/flat_rtl.styl, not a bare literal.
- Deleting a loader means chasing its callbacks: phase D+E removed
  src/utility.js, whose only remaining job was calling UtilityApp.init() on
  the utility pages. Login, auth_internal OTP and the DB updater kept
  defining init() and silently stopped instantiating their dijit widgets.
  When removing a script, grep for every entry point it invoked.
