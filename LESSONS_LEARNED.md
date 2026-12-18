# Lessons learned

## §1 busybox ash has no /dev/tcp (2026-12-18)

The app container healthcheck used `sh -c ':> /dev/tcp/127.0.0.1/9000'` —
that pseudo-device is a bash/ksh feature. Alpine's `/bin/sh` is busybox ash,
so the check failed with "nonexistent directory" on every run and the app
container sat `unhealthy` from birth. Use `nc -z 127.0.0.1 9000` (busybox
nc is in the image). Same trap applies to any alpine-based healthcheck.

## §2 Resolver drift: k8s .env vs compose DNS (2026-12-18)

`.env` carries `RESOLVER=10.89.0.1` (k8s cluster DNS) because the same
nginx image/config runs on k8s in prod, where `fastcgi_pass $backend` needs
a resolver for the variable upstream. Under compose that value is wrong or
host-specific: docker's embedded DNS is always `127.0.0.11`, rootless podman
uses the network gateway running aardvark (varies per host). compose.dev.yaml
now overrides with `RESOLVER=127.0.0.11 ${RESOLVER}` — nginx tries resolver
addresses in order, so docker answers from 127.0.0.11 and podman falls
through to the gateway. k8s prod is untouched.

## §3 update.php trusts the version row (2026-12-18)

A migration killed mid-run (SIGKILL) left `ttrss_version` at "latest" with
zero tables present; subsequent boots reported "Database schema is already
at latest version" and served a sanity-failed page. Dev fix:
`podman-compose -f compose.dev.yaml down -v && up -d`. Note podman-compose
normalizes the project name, so it adopted the old project's `tt-rss_db`
volume — `down -v` is what actually cleared it.

## §4 docker CLI here is a podman shim with a dead buildkit socket

`docker compose up --build` dies at "booting buildkit: connection refused".
Use `podman-compose` directly. Healthchecks do fire under podman on this
host (contrary to the gallery-family quirk), so the db ordering via
`service_healthy` works.