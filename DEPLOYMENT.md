# Shikshara — Production Deployment & Ops Runbook

Everything required to take Shikshara from "works on my machine" to a school can
safely pay you money on it. Work top to bottom. Items marked **[BLOCKER]** must
be done before the first real school touches the system.

---

## 0. Pre-flight: what this app assumes

- **PHP 8.3+**, **MySQL 8.0+** (NOT MariaDB on the server — see CLAUDE.md §3).
- Multi-tenant by subdomain: `school.yoursaas.com`. You need a **wildcard DNS
  record** (`*.yoursaas.com`) and a **wildcard TLS certificate**.
- Sessions are shared across subdomains (`SESSION_DOMAIN=.yoursaas.com`).

---

## 1. Server provisioning

```bash
# Ubuntu 24.04 LTS droplet (DigitalOcean 4GB to start)
sudo apt update && sudo apt upgrade -y
sudo apt install -y php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml \
  php8.3-curl php8.3-zip php8.3-gd php8.3-bcmath php8.3-redis \
  mysql-server-8.0 redis-server nginx supervisor unzip git

# NEVER `apt install mariadb-server` — production is MySQL 8.0 (CLAUDE.md §3).
sudo mysql_secure_installation
```

Create the database and a least-privilege app user (not root):

```sql
CREATE DATABASE shikshara CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'shikshara'@'localhost' IDENTIFIED BY 'STRONG_PASSWORD_HERE';
GRANT ALL PRIVILEGES ON shikshara.* TO 'shikshara'@'localhost';
FLUSH PRIVILEGES;
```

---

## 2. App deploy

```bash
cd /var/www
git clone <your-repo> shikshara && cd shikshara
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
# ... fill in .env (see §3) ...
php artisan migrate --force          # 238 migrations; verified clean from zero
php artisan config:cache route:cache view:cache
php artisan storage:link
sudo chown -R www-data:www-data storage bootstrap/cache
```

---

## 3. `.env` production checklist  **[BLOCKER]**

```dotenv
APP_ENV=production
APP_DEBUG=false                 # [BLOCKER] never true in prod — leaks .env + traces
APP_URL=https://yoursaas.com

# Tenancy — must list every central (non-tenant) host
# (config/tenancy.php central_domains reads these conventions)
SESSION_DOMAIN=.yoursaas.com    # leading dot = shared across *.yoursaas.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=shikshara
DB_USERNAME=shikshara
DB_PASSWORD=...

CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis           # database driver is fine to start; Redis at scale
REDIS_HOST=127.0.0.1

# Payments — if unset, billing degrades gracefully (services no longer 500),
# but you cannot take payment until these are real.
STRIPE_SECRET=sk_live_...
STRIPE_WEBHOOK_SECRET=whsec_...  # from Stripe Dashboard → Webhooks signing secret
KHALTI_SECRET_KEY=...

MAIL_MAILER=resend               # or smtp
RESEND_KEY=...
```

After editing `.env`: `php artisan config:cache`.

---

## 4. Queue workers (Supervisor)  **[BLOCKER]**

Notifications, webhooks, and AI briefings run on the queue. Without a worker,
emails and lifecycle notifications silently never send.

`/etc/supervisor/conf.d/shikshara-worker.conf`:

```ini
[program:shikshara-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/shikshara/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/shikshara/storage/logs/worker.log
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl start shikshara-worker:*
```

**Scheduler** (cron) — drives billing, invoices, overdue fees, reminders, AI
briefings (see `routes/console.php`). Add to `www-data`'s crontab:

```cron
* * * * * cd /var/www/shikshara && php artisan schedule:run >> /dev/null 2>&1
```

---

## 5. Backups  **[BLOCKER]**

No backup = one bad query from losing every school's data.

**Already done in the repo:** `spatie/laravel-backup` is installed, configured
(`config/backup.php`), scheduled in `routes/console.php` (nightly DB dump,
weekly full, daily clean + monitor), and verified with a live run.

**Deploy day:** set in `.env` —

```dotenv
BACKUP_DISK=s3                   # off-server: DigitalOcean Spaces / S3
AWS_ACCESS_KEY_ID=...            # Spaces credentials
AWS_SECRET_ACCESS_KEY=...
AWS_BUCKET=shikshara-backups
AWS_ENDPOINT=https://sgp1.digitaloceanspaces.com
BACKUP_ARCHIVE_PASSWORD=...      # encrypts the zip (optional, recommended)
```

**[BLOCKER] Do one restore drill before launch.** A backup you have never
restored is a hope, not a backup:

```bash
# On a scratch DB, confirm the dump actually restores and the app boots against it.
mysql -u root scratch_db < <downloaded-dump>.sql
```

> Note: this repo currently has no point-in-time recovery (binary logging was
> off in dev). Enable MySQL binlog in production for PITR.

---

## 6. Error monitoring & uptime

**Already done in the repo:** `sentry/sentry-laravel` is installed and hooked
into the exception handler (`bootstrap/app.php`). It is inert until a DSN is set.

**Deploy day:** create a free Sentry project, then set in `.env`:
`SENTRY_LARAVEL_DSN=...` and `SENTRY_TRACES_SAMPLE_RATE=0.2`.
Add an uptime ping (UptimeRobot, free) against `https://yoursaas.com/up`
(the health endpoint is already wired in `bootstrap/app.php`).

At scale, add **Laravel Horizon** (`composer require laravel/horizon`) for queue
visibility once you move fully to Redis.

---

## 7. TLS / Nginx (wildcard subdomains)  **[BLOCKER]**

```bash
# Cloudflare origin cert or certbot with DNS-01 for the wildcard.
sudo certbot certonly --dns-cloudflare \
  -d yoursaas.com -d '*.yoursaas.com'
```

Nginx `server_name yoursaas.com *.yoursaas.com;` → `root .../public;` with the
standard Laravel `try_files` block and `fastcgi_pass` to php8.3-fpm.

### 7b. Speed (do these — biggest reload-time wins)

```bash
# One-time on the server, and after EVERY deploy:
php artisan optimize        # caches config + routes + events + views in one shot
composer install --no-dev --optimize-autoloader
```

**OPcache** (`/etc/php/8.3/fpm/conf.d/10-opcache.ini`) — PHP is recompiled on
every request without it; this alone is a 3–5× server-side speedup:

```ini
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0   ; prod only — reset via `sudo systemctl reload php8.3-fpm` on deploy
```

**Nginx gzip + static asset caching** — the biggest *perceived* reload win:
repeat visits skip re-downloading CSS/JS/images entirely, and HTML shrinks ~80%.
Inside the `server` block:

```nginx
gzip on;
gzip_types text/css application/javascript application/json image/svg+xml;
gzip_min_length 1024;

location ~* \.(css|js|png|jpg|jpeg|gif|svg|woff2?)$ {
    expires 30d;
    add_header Cache-Control "public, immutable";
    try_files $uri =404;
}
```

The landing home page also caches its own DB queries for 120s
(`LandingController::INDEX_CACHE_KEY`, auto-busted when CMS content, popups or
platform settings change) — so anonymous traffic spikes barely touch MySQL.

---

## 8. Payment webhooks  **[BLOCKER if taking payment]**

- **Stripe:** Dashboard → Developers → Webhooks → endpoint
  `https://yoursaas.com/webhooks/stripe`. Events: `checkout.session.completed`,
  `customer.subscription.deleted`, `customer.subscription.updated`. Copy the
  signing secret into `STRIPE_WEBHOOK_SECRET`.
- **Khalti:** Merchant dashboard webhook URL is per-school on the tenant
  subdomain: `https://<school>.yoursaas.com/fee/gateway/khalti/webhook`
  (this route is public + CSRF-exempt by design — see `routes/tenant.php`).
  Secret header must equal `KHALTI_SECRET_KEY`.

Both webhook paths are covered by tests in `tests/Feature/Billing/`.

---

## 9. Security checklist  **[BLOCKER]**

- [ ] `APP_DEBUG=false`, `APP_ENV=production`.
- [ ] DB user is least-privilege (not root).
- [ ] `composer audit` clean (`composer audit`).
- [ ] Auth + API + form routes are rate-limited (already configured in
      `AppServiceProvider`: `login`, `api-login`, `contact-form`,
      `admission-form`; AI copilot throttled). Verify they survived deploy.
- [ ] Tenant isolation suite green (`php artisan test tests/Feature/TenantIsolation`).
- [ ] Consider 2FA for super-admin accounts — they hold the keys to every school.
- [ ] Privacy policy + ToS + data-deletion flow (you store children's data).

---

## 10. Pre-launch verification

Run the full suite against a production-like MySQL 8 DB:

```bash
php artisan test
```

Then smoke-test by hand:

1. Register a school → approve it in the super-admin panel → it provisions.
2. Log into the new school subdomain as its admin.
3. Confirm a second school's admin **cannot** see the first school's data.
4. Take a test payment (Stripe test mode) → confirm the webhook activates the
   subscription and records exactly one transaction.
5. Trigger a queued email (e.g. suspend/activate a school) → confirm it sends.
6. `sudo supervisorctl status` → workers running. Scheduler cron present.
7. Force an error → confirm Sentry receives it and the user sees a generic 500
   (no stack trace).

---

## 11. Known multi-tenant deploy notes (learned the hard way)

- A fresh `php artisan migrate` builds all 238 migrations cleanly from zero
  (this was verified — several migrations were repaired to make it so).
- Unknown / unprovisioned subdomains return a clean 404 ("School not found"),
  not a 500 (`bootstrap/app.php` exception render hook).
- Sanctum API tokens are tenant-checked: a token minted for school A is rejected
  (401) on school B (`api_tenant` middleware). Do not remove it.
