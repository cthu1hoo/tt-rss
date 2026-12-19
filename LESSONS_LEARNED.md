# Lessons learned

## §1 busybox ash has no /dev/tcp (2026-12-18)

The app container healthcheck used `sh -c ':> /dev/tcp/127.0.0.1/9000'` —
that pseudo-device is a bash/ksh feature. Alpine's `/bin/sh` is busybox ash,
so the check failed with "nonexistent directory" on every run and the app
container sat `unhealthy` from birth. Use `nc -z 127.0.0.1 9000` (busybox
nc is in the image). Same trap applies to any alpine-based healthcheck.

## §2 Resolver drift: k8s .env vs compose DNS (2026-12-18, revised)

`.env` carries `RESOLVER=10.89.0.1` (k8s cluster DNS) because the same
nginx image/config runs on k8s in prod, where `fastcgi_pass $backend` needs
a resolver for the variable upstream. Under compose that value is wrong or
host-specific: docker's embedded DNS is always `127.0.0.11`, rootless podman
uses the network gateway running aardvark (varies per host).

First attempt listed both (`RESOLVER=127.0.0.11 ${RESOLVER}`) and let nginx
try addresses in order — works, but every lookup pays the timeout of the
first unreachable address when the first one is wrong. Revised approach:
RESOLVER is now optional. Blank → `/docker-entrypoint.d/25-optional-resolver.sh`
strips the `resolver` line from the envsubst-generated `/etc/nginx/nginx.conf`
before nginx parses it (an empty `resolver valid=5s;` is a fatal config
error, so the line can't just be left blank). nginx then falls back to
`/etc/resolv.conf`, which is the runtime's own DNS under both docker and
podman. compose.dev.yaml sets `RESOLVER=` (environment beats env_file);
k8s prod keeps setting the cluster DNS address explicitly.

## §3 update.php trusts the version row (2026-12-18)

A migration killed mid-run (SIGKILL) left `ttrss_version` at "latest" with
zero tables present; subsequent boots reported "Database schema is already
at latest version" and served a sanity-failed page. Dev fix:
`podman-compose -f compose.dev.yaml down -v && up -d`. Note podman-compose
normalizes the project name, so it adopted the old project's `tt-rss_db`
volume — `down -v` is what actually cleared it.

## §4 docker CLI here is a podman shim with a dead buildkit socket

`docker compose up --build` dies at "booting buildkit: connection refused".
Use `podman-compose` directly, or `DOCKER_BUILDKIT=0 docker build` for a
plain build. Healthchecks do fire under podman on this host (contrary to the
gallery-family quirk), so the db ordering via `service_healthy` works.

## §5 nginx-unprivileged builds as uid 101 (2026-12-19)

`nginxinc/nginx-unprivileged` defaults to `USER nginx` (101), and COPY'd
files are root-owned, so a `RUN chmod +x` right after a COPY fails with
"Operation not permitted". Do the chmod inside the existing `USER 0` block.
Upside: `/etc/nginx` there is nginx-group-writable, so `sed -i` in a
docker-entrypoint.d hook needs no root.