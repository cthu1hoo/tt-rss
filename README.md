# Tiny Tiny RSS

Web-based news feed aggregator, designed to allow you to read news from any location, while feeling as close to a
real desktop application as possible.

This is my personal tree, not to be confused with the (as of 2026 and beyond) [official tt-rss project](https://github.com/tt-rss/tt-rss).

It comes with multiple improvements and several important caveats.
## Improvements
### Backend

  - [RESTful API v2](docs/APIv2.md) - now with proper REST endpoints and better response payload structure;
  - New feed updater maintaining per-feed worker pool with PG-based advisory locking, replacing ye olde sequential updater with its
    timestamp-based hacks and lockfiles; workers shut down cleanly on interrupt and the daemon survives unparsable pending feed ids;
  - Materialized views for headlines for pagination consistency during lazy-load instead of fragile limit/offset over live data -
    this has been nagging me ever since it was suggested on the old forums;
  - Distributed tracing for PDO, Guzzle, hooks, and handlers; this time done properly through OpenTelemetry auto instrumentation;
  - Many under-the-hood architectural improvements like replacing print() and direct access to superglobals with Request/Response class
    wrappers, mapping exceptions to fitting HTTP status codes, static Router/Registry pattern instead of previous unobservable dynamic
    system relying entirely on reflection, etc.;
  - Improved backend responsiveness, especially if using `cache_s3`; counter aggregation consolidated into single conditional
    queries (recursive CTEs for the category tree) and session writes reduced to a single upsert;
  - Plugin hooks can tell newly imported articles from updates, so heavy per-article processing can be restricted to new imports;
  - [Prometheus metrics](docs/Metrics.md) for requests (using APCu) and background processes (requires PushGateway);
  - 1500+ functional and integration tests (~30% code coverage), new platform for integration tests using synthetic seed data;

### Frontend

  - Major frontend entities (App, Article, etc.) refactored into static ES6 singleton classes;
  - Added tsc build pipeline, type definitions for Dojo 1.x, bespoke tt-rss models, etc; enabled TS checks for source files;
  - Improved auto dark/light mode with zero page reloads; theming rebuilt around a single unified stylesheet (Stylus for dijit
    widgets, Less for app chrome) with pure-CSS `prefers-color-scheme` switching — no theme JS, no class swapping, scheme-aware
    design tokens with `color-mix()`-derived shades; see [Theming.md](docs/Theming.md);
  - Replaced ancient gulp with much more flexible/modern esbuild-based pipeline with some pseudo-bundling and minification;

### Security

  - Session management via `X-Session-ID` header in RESTful API v2;
  - Handler access control using method/class annotations instead of relying on binary before() checks;
  - Plugins: similar switch to method annotations for exposing methods;
  - Rootless containers (app, updater, nginx), application code baked into the image, and read-only at runtime;
  - Password hashing upgraded to modern PHP practices i.e. password_hash()/password_verify();
  - SSRF protection for all outgoing network requests — hosts resolving to private/reserved addresses are blocked by
    default, with a configurable CIDR whitelist (`TTRSS_SSRF_ALLOWED_CIDRS`);
  - Session cookies with `HttpOnly` and `SameSite` attributes;
  - Login attempts throttled (including for OTP-enabled users) to mitigate brute-forcing;
  - DOM-based html sanitizer replacing fragile regex/`strip_tags()` constructs, various XSS fixes around double-escaped
    inline handlers/markup;
  - Fail-closed CSRF validation with constant-time token comparison, per-account throttling of password reset mails, and
    class-inflation-free deserialization;

## Caveats

  - There are no guarantees of stability nor any kind of support, except for the fact that I'm dogfooding this tree
    so I need it in a functional state;
  - Any major refactoring effort implies potential for new issues/security issues/who knows what else;
  - A bunch of legacy features, features relying on no longer extant infrastructure (like plugin installer) or
    things of questionable utility (like email digest or share-to-published) got removed;

## See also

  - [CONTRIBUTING.md](CONTRIBUTING.md)
  - [K8S.md](docs/K8S.md)
  - [Config.md](docs/Config.md)
  - [Theming.md](docs/Theming.md)
  - [Android client](https://codeberg.org/cthulhoo/tt-rss-android)

## Installation / usage

  - [Usage.md](docs/Usage.md)

## Development

`compose.dev.yaml` is the dev stack: the working tree is bind-mounted (read-only) into the
app containers, so code edits are live without an image rebuild; writable state (cache, feed icons)
lives in named volumes. `make help` lists all targets (up, down, logs, shell, build, assets,
watch, lint, tsc, phpstan, test, test-integration, autoload, prod-to-dev, clean).

```bash
cp .env-dist .env   # then adjust DB creds etc. (see Usage.md)
docker compose -f compose.dev.yaml up -d --build
# or, via the Makefile (auto-detects docker/podman):
make up
```

## License

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program.  If not, see <http://www.gnu.org/licenses/>.

Copyright (c) 2005 Andrew Dolgov (unless explicitly stated otherwise).
