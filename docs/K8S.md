# K8S for tt-rss

This describes how I run tt-rss on K8S "the right way" as a stateless micromonolith. While I'm not publishing my charts, outlining the
general approach might help others with similar requirements. And in all honesty, if you can't whip up a similar chart in an hour or so,
you have no business running anything on Kubernetes in the first place. Shoo.

BTW, if your idea of running things on K8S involves NFS shared volumes, imagine I'm shooing you even harder right now.

## Architecture

```
  Istio VirtualService
        │
        ▼
  Service (8080 nginx / 9253 fpm-exporter)
        │
        ▼
  Pod (2+ replicas, HPA)
    ├─ web-nginx      : static assets + reverse proxy → FPM
    ├─ app (FPM)      : PHP application process
    └─ fpm-exporter   : PHP-FPM metrics → Prometheus
```

All containers in the pod share a single `emptyDir` volume for the application codebase and any additional data. This is not as pure as I'd like it,
but the slightly better alternative (i.e. running nginx in a separate pod) had additional complications because it needs static assets.

It's very doable, just need to split assets between two images on build to really push this into separate frontend/backend kinda thing, but I've
settled on a simpler design. Maybe later.

## Key Design Decisions

### 1. Multi-container Pod (Sidecar Pattern)

The web server, PHP-FPM, and metrics exporter run as separate containers in a single pod, communicating via loopback. All containers have readiness
and liveness checks (nginx is falling through to backend healthcheck via public.php).

### 2. Persistent data provisioned by an init container

An init container fetches any additional required data and populates the shared `emptyDir`. This deals with custom plugins, themes, and anything
else not included in the stock image. I'm using rclone to sync from a bucket in minio but using git or whatever would work just as well.

Persistent data is ephemeral, both the POD and emptyDir may be discarded at any moment with no service disruption, I'm using an external Patroni cluster as the
database and all r/w data (feed cache, media, ...) is handled using `cache_s3` backed by a bucket in a minio cluster.

### 3. Updater as CronJob

A separate CronJob runs the feed updater on a schedule. It uses the same init container pattern (fetches code), the same image, and the same env vars — but runs once and exits. `concurrencyPolicy: Forbid` prevents overlapping runs. `backoffLimit: 0` treats any failure as terminal (no retries). Updater uses the same init
container + emptyDir pattern. When triggered, updater runs a worker pool of per-feed update jobs until there's nothing left to do, and terminates.

### 4. Security (securityContext)

- Non-root user (`runAsUser: 1000`)
- All capabilities dropped (`drop: ALL`)
- `fsGroup` set for volume ownership
- Another compromise here is not using readonly root, but I'd like to be able to use envsubst in nginx and customize FPM configuration at runtime without too many hoops.

### 5. Secrets in Vault

In my case, ArgoCD Vault plugin deals with this specifically and application lifecycle in general. Alternatives are too many to mention.

### 6. Ingress via Istio VirtualService

Routing is handled by an Istio VirtualService with a primary hostname and optional additional domains. The gateway is a shared Istio ingress gateway.

