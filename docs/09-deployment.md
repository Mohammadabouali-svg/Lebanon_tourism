# 09. Deployment

`compose.prod.yaml` is a working example of a production setup on a single
server. Real deployments vary (Kubernetes, a PaaS, managed databases), but the
principles below apply everywhere.

## What is different from development

| | Development | Production |
|---|---|---|
| Code | bind-mounted from your disk | baked into the image at build time |
| PHP dependencies | including dev tools (PHPUnit, Pint) | `composer install --no-dev`, optimised autoloader |
| Frontend | Vite dev server, hot reload | `npm run build` → static files served by nginx |
| Errors | shown (`APP_DEBUG=true`) | logged to stderr, generic message to visitors |
| Config | read from `.env` on every request | cached at container start (`config:cache`) |
| opcache | re-checks files on every request | never re-checks (the code cannot change) |
| E-mail | Mailpit | a real SMTP provider |
| Cookies | HTTP | `Secure` (HTTPS only), encrypted session payload |

## The images

- [`docker/php/Dockerfile`](../docker/php/Dockerfile), target `prod`: PHP-FPM
  with the application and its production dependencies. The same image runs
  three containers: `php` (web requests), `queue` (e-mails) and `scheduler`
  (housekeeping from `routes/console.php`).
- [`docker/nginx/Dockerfile`](../docker/nginx/Dockerfile): a multi-stage
  build. Stage 1 uses Node to build the React app. Stage 2 copies only the
  resulting `dist/` folder into nginx. Node never reaches production.
- [`.dockerignore`](../.dockerignore) keeps `.env` files, `vendor/`,
  `node_modules/` and logs out of the images. Without it, your local secrets
  would be baked into an image anyone with registry access can pull.

### Building on an Apple Silicon Mac

Docker builds images for the machine it runs on. On an M-series Mac that is
`linux/arm64`, while most servers are `linux/amd64` (Intel/AMD). An arm64
image started on an amd64 server fails with `exec format error`.

Options, best first:

1. **Build in CI** (GitHub Actions, GitLab CI, ...) on an amd64 runner, then
   push the images to a registry. Production images should come from CI
   anyway, not from a developer's laptop.
2. **Build for the server's platform explicitly** (slower, because the Mac
   emulates amd64 while building):

   ```bash
   DOCKER_DEFAULT_PLATFORM=linux/amd64 docker compose -f compose.prod.yaml build
   ```

3. **Deploy to arm64 servers** (AWS Graviton, Hetzner Ampere, ...), where
   the Mac's images run natively.

On a typical Windows PC (Intel/AMD) the default platform is already
`linux/amd64`.

## Running it

```bash
cp .env.production.example .env.production   # then edit EVERY value
docker compose -f compose.prod.yaml build
docker compose -f compose.prod.yaml run --rm --no-deps php php artisan key:generate --show
# paste the key into APP_KEY in .env.production
docker compose -f compose.prod.yaml up -d
docker compose -f compose.prod.yaml exec php php artisan db:seed --class=CatalogSeeder --force
docker compose -f compose.prod.yaml exec php php artisan app:create-admin
```

`up` first starts the one-off `migrate` container, which runs
`migrate --force` and exits. Only when it succeeded do the `php` replicas,
`queue` and `scheduler` start (each caches configuration and routes on
start). A failed migration therefore stops the deploy before new code runs
against an old schema, and migrations never run twice at the same time.

## Scaling (D31)

The web tier is stateless, so it scales by running more `php` containers:

```bash
PHP_REPLICAS=4 docker compose -f compose.prod.yaml up -d   # or set it in .env.production
```

| State | Where it lives | Shared by every replica? |
|---|---|---|
| Sessions (`SESSION_DRIVER=database`) | Postgres | yes |
| Cache and rate limits (`CACHE_STORE=database`) | Postgres | yes |
| Queued jobs (`QUEUE_CONNECTION=database`) | Postgres | yes |
| Uploads | the `uploads` volume | yes, on **one** server |
| Compiled config, routes, opcache | inside each container | rebuilt identically from the image |

nginx asks Docker's DNS for `php` at request time (`resolver` in
`docker/nginx/prod.conf`) and spreads requests round-robin over every
replica, including ones started after nginx. A login handled by one replica
and the next request handled by another work the same, because the session
is in the database. `make loadtest` proves this on the dev stack with 3
replicas (docs/08 "Load testing").

Limits of this setup:

- **One server.** The replicas share the `uploads` volume, which only
  exists on one machine. For several servers, switch the `public` disk to
  an S3-compatible bucket (a `config/filesystems.php` change) and run the
  containers on an orchestrator (Swarm, Kubernetes, ECS).
- **Database connections.** Every FPM worker holds a Postgres connection.
  Keep `PHP_REPLICAS` × FPM workers (`pm.max_children`, the image's
  default of 5) plus the
  `queue` and `scheduler` connections under Postgres' `max_connections`
  (100 by default), or put PgBouncer in front.
- **Postgres itself** becomes the limit once the web tier scales: sessions,
  cache and queue all use it. Moving those to Redis is the next step if it
  does. Measure first (D28).
- Keep **one** `queue` worker per job type unless jobs are safe to run in
  parallel (they are today), and exactly **one** `scheduler`, or every
  scheduled task runs once per copy.

## HTTPS

The nginx container listens on plain HTTP port 80. Put a TLS-terminating
proxy in front: a cloud load balancer, Caddy or Traefik (automatic Let's
Encrypt certificates), or nginx with certbot. Then:

- `APP_URL` and `FRONTEND_URL` start with `https://`;
- `SESSION_SECURE_COOKIE=true` (cookies are never sent over plain HTTP);
- `SANCTUM_STATEFUL_DOMAINS` contains your real domain;
- the proxy's address is trusted: `bootstrap/app.php` trusts private network
  ranges. If your proxy has a public IP, list it there instead. Trusting
  every address (`*`) would let any client fake its IP with an
  `X-Forwarded-For` header and slip past rate limits.

## Deploying a new version

1. Build and push new images (ideally in CI, after the tests pass).
2. Pull and `up -d` again. The `migrate` container runs the new
   migrations first; the replicas are replaced after it succeeded.
3. `php artisan queue:restart` so workers load the new code after their
   current job. (Restarting the `queue` container does the same.)

Write migrations that work with both the old and the new code during the
switch: add a nullable column first, start using it in a later release,
remove old columns last.

## Data you must back up

- **The database.** For example a nightly
  `pg_dump -Fc lebanon_tourism > backup.dump`, copied off the server, plus a
  restore test every now and then. A backup you have never restored is a hope,
  not a backup. Managed Postgres services do this for you.
- **The `uploads` volume** (tour images, review photos). In larger setups use
  an object store (S3-compatible) instead: Laravel's `Storage` facade makes it
  a configuration change.
- **`APP_KEY`.** Losing it logs everyone out and breaks every signed link.
  Changing it on purpose (if it leaked) has the same effect, which is fine.

## Backups

The `backup` service of `compose.prod.yaml` does the first two (D29). It runs
`docker/backup/backup.sh` in an image built on `postgres:18`, the same major
version as the database, so `pg_dump` and `pg_restore` always understand it.

| Setting (`.env.production`) | Default | Meaning |
|---|---|---|
| `BACKUP_TIME` | `02:30` | Daily start time, UTC |
| `BACKUP_KEEP_DAYS` | `14` | Older backups are deleted, but only after a new one succeeded |

Every night it writes, into the `backups` volume:

- `db-<UTC time>.dump`: `pg_dump -Fc` (compressed; `pg_restore` can restore
  one table from it);
- `uploads-<UTC time>.tar.gz`: the whole `uploads` volume (mounted read-only);
- `LAST_SUCCESS`: the time of the last backup where **both** files completed.

Files are written under a `.partial` name and renamed when complete, so a
crash never leaves a half file that looks like a backup. A failed night is
logged (`docker compose -f compose.prod.yaml logs backup`) and retried the
next night; `LAST_SUCCESS` then grows old, which monitoring reports.

```bash
make backup-now       # back up immediately (before a risky deploy, for example)
make restore-check    # prove the newest backup restores
```

`restore-check` restores the newest dump into a scratch database,
`restore_check` (never the live one), stopping at the first error. It then
checks the restored data against the app's own rules (every wallet equals
its ledger, every departure's counter equals its held and confirmed spots,
none over capacity), lists the uploads archive completely, prints row counts
to compare with the live database, and drops the scratch database. Run it
after the first deploy and then monthly.

**Copy the backups off the server.** A backup on the same disk dies with the
disk. Sync the `backups` volume to another machine or an object store, for
example with `rclone sync` from the host on a cron job. That part depends on
where you host, so it is not in the compose file.

**Restoring for real** (after data loss), with the app stopped so nothing
writes during the restore. These steps have not been rehearsed on a
production stack yet; rehearse them once on a copy before you need them:

```bash
docker compose -f compose.prod.yaml stop php queue scheduler nginx
docker compose -f compose.prod.yaml exec backup sh -c \
  'pg_restore --clean --if-exists --no-owner -d "$POSTGRES_DB" /backups/db-<time>.dump'
docker compose -f compose.prod.yaml run --rm --no-deps --entrypoint sh \
  -v lebanon-tourism-prod_uploads:/restore backup -c \
  'tar -xzf /backups/uploads-<time>.tar.gz -C /restore'
docker compose -f compose.prod.yaml start php queue scheduler nginx
```

Verified on the development database on 2026-12-03: a backup and its restore
check passed with the same row counts as the live database. The check failed
as it should on a wallet changed by hand, on a truncated dump, and the
backup failed (old `LAST_SUCCESS` kept, no half file left) on a wrong
password.

## Monitoring

Two halves that cover each other's blind spot (D30):

| | Runs in | Catches | Tells |
|---|---|---|---|
| `monitor:check` | `scheduler`, every 5 minutes | a stuck queue (jobs waiting over 10 minutes), failed jobs in the last 24 h, unexpected server errors since the last check, no backup for over 26 h | e-mail to `MONITOR_ALERT_EMAIL` |
| `GET /up` | `php` (the web container) | the database is down, or `monitor:check` has not run for 15 minutes (the scheduler died) | your uptime monitor |

Point an outside uptime monitor (UptimeRobot, Better Stack, a cron job on
another machine, ...) at `https://<domain>/up`. It answers `200`, or `500`
with `{"status": "down"}` for JSON clients; the reason goes to the log, not
to the visitor. Only an outside monitor can notice the whole server being
down, which is why this part is not in the compose file.

`monitor:check` alerts when the **kind** of problems changes, sends a
reminder every `MONITOR_REMIND_AFTER_HOURS` (6) while they last, and one
"all clear" when they are gone, so a 500 every few seconds is one e-mail,
not hundreds. Alerts are sent directly, never through the queue: the queue
may be the thing that is broken. Validation errors, 401, 403 and 404 are
client mistakes and are not counted as server errors. Run it by hand with
`php artisan monitor:check`; it exits 1 while there are problems.

| Setting | Default | Meaning |
|---|---|---|
| `MONITOR_ALERT_EMAIL` | empty | Where alerts go; empty means the log only |
| `MONITOR_REQUIRE_HEARTBEAT` | `false` | `true` in production: `/up` fails when the scheduler stops |
| `MONITOR_BACKUP_STATUS_FILE` | empty | Set by `compose.prod.yaml` on the scheduler: `/backups/LAST_SUCCESS` |
| `MONITOR_QUEUE_STUCK_MINUTES`, `MONITOR_BACKUP_MAX_AGE_HOURS`, `MONITOR_HEARTBEAT_MAX_AGE_MINUTES`, `MONITOR_REMIND_AFTER_HOURS` | 10, 26, 15, 6 | Thresholds |

Right after the first deploy, `/up` answers 500 until `monitor:check` has run
once (up to 5 minutes): there is no heartbeat yet.

Not covered yet: response times and resource use (CPU, memory, disk). A
metrics stack (Prometheus and Grafana, or a hosted service) is the next
step when real traffic arrives.

## Go-live checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] Unique `APP_KEY`, kept in a secret store
- [ ] Strong, unique database password; the database is not reachable from the internet
- [ ] HTTPS everywhere, `SESSION_SECURE_COOKIE=true`
- [ ] `SANCTUM_STATEFUL_DOMAINS` and `FRONTEND_URL` set to the real domain
- [ ] Real SMTP provider configured, with SPF/DKIM on the sending domain
- [ ] Queue worker and scheduler running
- [ ] Card payments: the fake gateway declines everything in production. With
  Stripe (Exercise 9, D26): `PAYMENT_GATEWAY=stripe`, the **live** secret key
  in a secret store, a webhook endpoint `https://<domain>/api/webhooks/stripe`
  registered in the Stripe dashboard for `checkout.session.completed`,
  `checkout.session.expired`, `checkout.session.async_payment_succeeded` and
  `checkout.session.async_payment_failed`, and its signing secret in `STRIPE_WEBHOOK_SECRET`
  (the Stripe CLI is for development only). The Checkout page is a
  navigation, so the CSP needs no change.
- [ ] Backups: the `backup` service is running, `make restore-check` passed,
  and the `backups` volume is copied off the server
- [ ] First admin created with `php artisan app:create-admin`; no demo accounts
- [ ] Monitoring: `MONITOR_ALERT_EMAIL` set and a test alert received, an
  outside uptime monitor on `https://<domain>/up`
- [ ] `composer audit` and `npm audit` clean, and a plan to update dependencies regularly
- [x] A `Content-Security-Policy` header: built into the nginx image
  (`docker/nginx/security-headers.conf`, D22). If you add a third-party
  service (payments, analytics, a CDN, web fonts), extend the policy first
  and check the browser console, or the browser will block it
