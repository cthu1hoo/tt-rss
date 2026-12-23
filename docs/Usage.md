# Usage

## Architecture

Sample deployment runs as a four-container Docker Compose stack:

| Service | Role |
|---------|------|
| `db` | PostgreSQL 15 (Alpine) — stores feeds, articles, user data |
| `app` | PHP-FPM (8.4) — serves the web UI and API via nginx |
| `web-nginx` | Nginx — reverse proxy, static file serving, FPM passthrough |
| `updater` | PHP CLI — background feed update daemon (per-feed worker pool with PG advisory locking) |

Containers run as non-root (UID 1000), with `no-new-privileges` and `cap_drop: ALL` for security. Application code is baked into the FPM/updater images at build time and is read-only at runtime.

This is a minimal single-node setup. In production, I suggest switching `db` container to a highly-available Patroni cluster, and using S3 instead of local file-based cache. This way you could run two
replicas of this docker setup in parallel - with a load balancer in front, this would give you basic HA and better scalability even without a proper container orchestrator like K8S.

## Quick Start

```bash
# 1. Copy the environment template
cp .env-dist .env

# 2. Edit to your liking (see Configuration below)
vi .env

# 3. Pull the pre-built images and launch
docker compose -f compose.prod.yaml up -d
```

On first startup, the schema is migrated automatically and an admin user is created. If `ADMIN_USER_PASS` is not set in `.env`, a random 16-character password is generated and printed to the `app` container logs:

The prod stack pulls pre-built images from GHCR (built from `master` by the GitHub Actions workflow in `.github/workflows/docker.yml`); pull again (`docker compose pull && docker compose up -d`) to pick up new releases, or pin a tag via `APP_IMAGE`/`WEB_IMAGE` in `.env`. The dev stack (`compose.dev.yaml`) builds locally and bind-mounts the working tree, so code edits are live without a rebuild — handy while iterating (run `npm ci && make assets` once first, since built frontend files are gitignored), but use the prod file for anything long-running. The commands in this document work with either file — swap `-f compose.prod.yaml` for `-f compose.dev.yaml` where noted for dev-only tweaks such as the exposed database port (`127.0.0.1:16432`).

```
*****************************************************************************
* Setting initial built-in admin user password to '....................'    *
* If you want to set it manually, use ADMIN_USER_PASS environment variable. *
*****************************************************************************
```

## Building Without Internet Access

The prod stack pulls pre-built images, so isolated environments only need registry access — point `APP_IMAGE`/`WEB_IMAGE` at a mirror if ghcr.io is blocked. The dev stack builds locally: use proxy servers (i.e. Harbor / Nexus) where direct internet access is blocked. Set both in `.env` (the compose build args interpolate from it):

```
PROXY_REGISTRY=harbor.example.com/docker.io/   # prefix for FROM lines and the db image
ALPINE_MIRROR=nexus.example.com/repository/alpine  # apk repository mirror
```

Or pass them as build args directly:

```bash
docker compose -f compose.prod.yaml build \
  --build-arg PROXY_REGISTRY=harbor.example.com/docker.io/ \
  --build-arg ALPINE_MIRROR=nexus.example.com/repository/alpine
```

Leaving both unset builds against Docker Hub and alpinelinux.org directly.

## Configuration

All tt-rss configuration is driven by environment variables prefixed with `TTRSS_`. These are set in `.env` (or any env file referenced by `docker compose`). Each variable overrides the compiled-in default in `Config::_DEFAULTS[]`.

### Minimal .env

At minimum, you need the database image and credentials:

```env
DB_IMAGE=postgres:15-alpine

TTRSS_DB_USER=postgres
TTRSS_DB_NAME=postgres
TTRSS_DB_PASS=password
```

Everything else has sensible defaults.

### Database

| Variable | Default | Description |
|----------|---------|-------------|
| `TTRSS_DB_HOST` | `db` | PostgreSQL hostname (matches the Compose service name) |
| `TTRSS_DB_USER` | `postgres` | Database user |
| `TTRSS_DB_NAME` | `postgres` | Database name |
| `TTRSS_DB_PASS` | `password` | Database password |
| `TTRSS_DB_PORT` | `5432` | Database port |
| `TTRSS_DB_SSLMODE` | `prefer` | PostgreSQL SSL mode |

### Application

| Variable | Default | Description |
|----------|---------|-------------|
| `TTRSS_SELF_URL_PATH` | `https://example.com/tt-rss` | Fully-qualified tt-rss URL (fallback for CLI) |
| `TTRSS_SINGLE_USER_MODE` | (empty) | Disable multi-user; assume external auth |
| `TTRSS_PLUGINS` | `auth_internal,note,nginx_xaccel` | Comma-separated system plugins |
| `TTRSS_CACHE_DIR` | `cache` | Local cache directory |
| `TTRSS_SESSION_COOKIE_LIFETIME` | `86400` | Session cookie lifetime in seconds |
| `TTRSS_FORCE_ARTICLE_PURGE` | `0` | Purge articles older than N days (overrides user settings) |
| `TTRSS_LOG_DESTINATION` | `sql` | Log destination: `sql`, `syslog`, `stdout` |
| `TTRSS_DISABLE_LOGIN_FORM` | (empty) | Hide login form (SSO-only mode) |
| `TTRSS_ENCRYPTION_KEY` | (empty) | 32-byte hex key for encrypting sessions/feed passwords; generate with `update.php --gen-encryption-key` |
| `TTRSS_DEFAULT_LIGHT_THEME` | `light.css` | Default light theme |
| `TTRSS_DEFAULT_DARK_THEME` | `night.css` | Default dark theme |

### Admin User Management

These variables are applied on **every** container startup:

| Variable | Default | Description |
|----------|---------|-------------|
| `ADMIN_USER_PASS` | (random) | Set admin password explicitly; otherwise a random one is generated on first boot |
| `ADMIN_USER_ACCESS_LEVEL` | (empty) | Admin access level: `-2` forbidden, `-1` readonly, `0` default user, `10` admin |

### Auto-create Additional User

| Variable | Default | Description |
|----------|---------|-------------|
| `AUTO_CREATE_USER` | (empty) | Username to create (unless it already exists) |
| `AUTO_CREATE_USER_PASS` | (empty) | Password for the auto-created user |
| `AUTO_CREATE_USER_ACCESS_LEVEL` | `0` | Access level for the auto-created user |

### Network / Port

| Variable | Default | Description |
|----------|---------|-------------|
| `HTTP_PORT` | `127.0.0.1:8280` | Exposed port binding. Use `8280` to bind all interfaces, or `127.0.0.1:8280` to run behind a local reverse proxy |

### PHP-FPM Workers

| Variable | Default | Description |
|----------|---------|-------------|
| `PHP_WORKER_MAX_CHILDREN` | `5` | Max FPM child processes |
| `PHP_WORKER_MEMORY_LIMIT` | `256M` | Memory limit per FPM child |

### Feed Update Daemon

| Variable | Default | Description |
|----------|---------|-------------|
| `TTRSS_DAEMON_MAX_JOBS` | `5` | Max concurrent update jobs |
| `TTRSS_DAEMON_MAX_CHILD_RUNTIME` | `300` | Max seconds per child task |
| `TTRSS_DAEMON_FEED_LIMIT` | `50` | Feeds updated per batch |
| `TTRSS_DAEMON_SLEEP_INTERVAL` | `5` | Sleep seconds between batches |
| `TTRSS_DAEMON_UPDATE_LOGIN_LIMIT` | `30` | Skip users inactive for N days |
| `TTRSS_DAEMON_UNSUCCESSFUL_DAYS_LIMIT` | `30` | Auto-disable feeds failing for N days |

### Timeouts

| Variable | Default | Description |
|----------|---------|-------------|
| `TTRSS_FEED_FETCH_TIMEOUT` | `45` | Feed fetch timeout (seconds) |
| `TTRSS_FEED_FETCH_NO_CACHE_TIMEOUT` | `15` | Uncached feed fetch timeout |
| `TTRSS_FILE_FETCH_TIMEOUT` | `45` | File fetch timeout |
| `TTRSS_FILE_FETCH_CONNECT_TIMEOUT` | `15` | File fetch connect timeout |

### Prometheus Metrics

| Variable | Default | Description |
|----------|---------|-------------|
| `TTRSS_METRICS_ENABLED` | `true` | Enable metrics endpoint |
| `TTRSS_METRICS_SECRET_TOKEN` | (empty) | Secret token for the `/metrics` endpoint (`?token=...`) |
| `TTRSS_METRICS_PUSHGATEWAY_HOST` | (empty) | Pushgateway host (used by updater) |

### Scheduled Tasks (cron expressions)

| Variable | Default | Description |
|----------|---------|-------------|
| `TTRSS_SCHEDULE_PURGE_ORPHANS` | `@daily` | Purge orphaned articles |
| `TTRSS_SCHEDULE_DISK_CACHE_EXPIRE_ALL` | `@daily` | Expire disk cache |
| `TTRSS_SCHEDULE_DISABLE_FAILED_FEEDS` | `@daily` | Disable failed feeds |
| `TTRSS_SCHEDULE_CLEANUP_FEED_ICONS` | `@daily` | Clean up feed icons |
| `TTRSS_SCHEDULE_LOG_DAEMON_UPDATE_LOGIN_LIMIT_USERS` | `@daily` | Log inactive users |
| `TTRSS_SCHEDULE_EXPIRE_ERROR_LOG` | `@hourly` | Expire error log entries |
| `TTRSS_SCHEDULE_CLEANUP_MATERIAL_VIEWS` | `@hourly` | Clean up material views |

### Xdebug (Development)

| Variable | Default | Description |
|----------|---------|-------------|
| `TTRSS_XDEBUG_ENABLED` | (empty) | Enable Xdebug |
| `TTRSS_XDEBUG_HOST` | (auto) | Xdebug client host |
| `TTRSS_XDEBUG_PORT` | `9000` | Xdebug client port |

### HTTP/Proxy

| Variable | Default | Description |
|----------|---------|-------------|
| `TTRSS_HTTP_PROXY` | (empty) | HTTP proxy URL |
| `TTRSS_HTTP_429_THROTTLE_INTERVAL` | `3600` | Base delay on HTTP 429 (seconds) |
| `TTRSS_AUTH_MIN_INTERVAL` | `5` | Min seconds between auth attempts |

### SMTP

| Variable | Default | Description |
|----------|---------|-------------|
| `TTRSS_SMTP_FROM_NAME` | `Tiny Tiny RSS` | Outgoing email sender name |
| `TTRSS_SMTP_FROM_ADDRESS` | `noreply@localhost` | Outgoing email sender address |

> **Note:** Full configuration reference is in [Config.md](Config.md).

## Persistent Volumes

| Volume | Mount Point | Purpose |
|--------|-------------|---------|
| `db` | `/var/lib/postgresql` | PostgreSQL data directory |
| `cache` | `/var/www/html/tt-rss/cache` | Image cache, uploads, exports |
| `plugins_local` | `/var/www/html/tt-rss/plugins.local` | Local plugin directory |

These volumes survive container recreation. Back them up regularly.

## Docker Compose Services

### `db`

PostgreSQL 15 with `pg_trgm` extension created on startup. Health-checked via `pg_isready`.

### `app`

PHP-FPM serving the web UI and API. Health-checked via TCP port 9000. Depends on `db` being healthy and `fix-volume-permissions` having completed.

### `updater`

Runs `update_daemon.php` as a background process. Forks worker processes (up to `DAEMON_MAX_JOBS`) to update feeds in parallel, using PostgreSQL advisory locks for coordination. Depends on `app` (ensures the shared volume is initialised).

### `web-nginx`

Nginx reverse proxy that serves static files directly and passes PHP requests to the FPM backend on port 9000. Exposes port 8080 inside the container, mapped via `HTTP_PORT` in `.env`.

### `fix-volume-permissions`

One-shot initialisation container that sets ownership of persistent volumes to UID 1000 (the `app` user). Completes before `app` starts.

## Common Operations

### View logs

```bash
# All services
docker compose -f compose.prod.yaml logs -f

# Specific service
docker compose -f compose.prod.yaml logs -f app
docker compose -f compose.prod.yaml logs -f updater
docker compose -f compose.prod.yaml logs -f web-nginx
```

### Access the application shell

```bash
docker compose -f compose.prod.yaml exec app sh
docker compose -f compose.prod.yaml exec app php -v
docker compose -f compose.prod.yaml exec app php update.php --help
```

### Run update.php commands

```bash
# Update database schema
docker compose -f compose.prod.yaml exec app php update.php --update-schema

# Set admin password
docker compose -f compose.prod.yaml exec app php update.php --user-set-password "admin:newpassword"

# Generate encryption key
docker compose -f compose.prod.yaml exec app php update.php --gen-encryption-key

# Force feed update (all feeds)
docker compose -f compose.prod.yaml exec app php update_daemon.php --force-update

# Single feed update (replace FEED_ID)
docker compose -f compose.prod.yaml exec app php update_daemon.php --feed-update FEED_ID
```

### Update and restart

```bash
# Pull new images and restart (prod uses pre-built GHCR images)
docker compose -f compose.prod.yaml pull
docker compose -f compose.prod.yaml up -d

# Update a specific service
docker compose -f compose.prod.yaml pull app
docker compose -f compose.prod.yaml up -d app

# Pin to a specific release/sha tag first (see .env-dist), then:
docker compose -f compose.prod.yaml up -d
```

### Stop and tear down

```bash
# Stop all containers (volumes preserved)
docker compose -f compose.prod.yaml down

# Stop and remove volumes (data loss)
docker compose -f compose.prod.yaml down -v
```

### Restart updater only

```bash
docker compose -f compose.prod.yaml restart updater
```

## Development Mode

For local development, mount the source tree directly instead of baking it into images. Create `docker-compose.override.yml`:

```yaml
services:
  db:
    ports:
      - 127.0.0.1:16432:5432/tcp

  app:
    volumes: !override
      - .:/var/www/html/tt-rss

  web-nginx:
    volumes: !override
      - .:/var/www/html/tt-rss:ro

  updater:
    volumes: !override
      - .:/var/www/html/tt-rss
    command: /bin/sleep infinity   # disable updater if not needed
```

Then build and start as normal. The source tree is mounted into the containers, so changes take effect immediately (for PHP) or require a rebuild (for TypeScript/frontend assets).

### Building frontend assets

```bash
make assets      # Build TypeScript/JS assets (esbuild pipeline)
make lint        # Lint JS/TS
make phpstan     # Static analysis for PHP
make test        # Unit tests
make test-integration  # Integration tests
```

Integration tests start a throwaway PostgreSQL cluster on port 55432 and a PHP development
server, so they need PostgreSQL server binaries (`initdb`, `pg_ctl`) available locally. PostgreSQL
refuses to run as root, so when the runner is invoked as root it drops the server process to an
unprivileged system user (`postgres` by default, override with `__TTRSS_PG_OS_USER`). This is what
makes `make test-integration` work inside a devcontainer; CI reaches the same result by
switching to an unprivileged user before calling the runner.

## Health Checks

All services define health checks:

| Service | Check | Interval |
|---------|-------|----------|
| `db` | `pg_isready -U dev_user -d dev_db` | 5s / 5 retries |
| `app` | TCP connect to `127.0.0.1:9000` | 5s / 3 retries |
| `web-nginx` | None (relies on `app` health) | — |

Check health status:

```bash
docker compose -f compose.prod.yaml ps
```

## Security Notes

- All containers run as non-root (UID 1000, group `app`).
- `no-new-privileges=true` and `cap_drop: ALL` are set on all FPM/web containers.
- Bind `HTTP_PORT` to `127.0.0.1` when running behind a reverse proxy on the same host.
- Set `ADMIN_USER_PASS` in production to avoid random passwords in logs.
- Generate and set `TTRSS_ENCRYPTION_KEY` for encrypting sensitive stored data (sessions, feed passwords).
- The `disable_login_form` mode is suitable for SSO setups — it hides the login form entirely.

## Troubleshooting

### Can't access the application

1. Check container status: `docker compose ps`
2. Check app logs: `docker compose logs app`
3. Verify `HTTP_PORT` binding in `.env`
4. Ensure the database is healthy: `docker compose ps db`

### Database connection failures

1. Confirm `TTRSS_DB_HOST`, `TTRSS_DB_USER`, `TTRSS_DB_NAME`, `TTRSS_DB_PASS` are correct in `.env`
2. Check that the `db` container is running and healthy
3. Verify the schema was migrated: `docker compose exec app php update.php --check-schema`

### Updater not fetching feeds

1. Check updater logs: `docker compose logs updater`
2. Verify the updater is running: `docker compose ps updater`
3. Check feed update settings in the web UI (user preferences)
4. Force a feed update: `docker compose exec app php update_daemon.php --feed-update FEED_ID`

### Schema migration errors

Run manually:

```bash
docker compose -f compose.prod.yaml exec app php update.php --update-schema=force-yes
```

### Reset everything (will destroy all data)

```bash
docker compose -f compose.prod.yaml down -v
docker compose -f compose.prod.yaml up -d --build
```
