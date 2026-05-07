# Deployment checklist

## Server requirements
- PHP 8.2+ with extensions: BCMath, Ctype, cURL, DOM, Fileinfo, JSON, Mbstring, OpenSSL, PCRE, PDO, Tokenizer, XML
- MySQL 8.0+
- Redis 6+ (for caching and queues)
- Composer 2+
- Node.js 18+ (for Vite/assets)

## First deploy
```bash
git clone <repo> /var/www/school-saas
cd /var/www/school-saas

composer install --optimize-autoloader --no-dev
cp .env.example .env
php artisan key:generate

# Edit .env with production values

php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Production `.env` checklist
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yoursaas.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=vidyasetu
DB_USERNAME=vidyasetu_user
DB_PASSWORD=<strong-password>

# Session — dot prefix required so cookie works across all subdomains
SESSION_DRIVER=redis
SESSION_LIFETIME=120
SESSION_DOMAIN=.yoursaas.com

CACHE_STORE=redis
QUEUE_CONNECTION=redis

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=<redis-password>

# Sanctum — required for mobile API + tenant subdomain web sessions
SANCTUM_STATEFUL_DOMAINS=yoursaas.com,*.yoursaas.com

MAIL_MAILER=resend
RESEND_API_KEY=re_xxxxx
MAIL_FROM_ADDRESS=noreply@yoursaas.com
MAIL_FROM_NAME=VidyaSetu

# Stripe (international)
STRIPE_KEY=pk_live_xxxxx
STRIPE_SECRET=sk_live_xxxxx

# Khalti (Nepal)
KHALTI_PUBLIC_KEY=live_public_xxxxx
KHALTI_SECRET_KEY=live_secret_xxxxx

# File storage — DigitalOcean Spaces
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=<do-spaces-key>
AWS_SECRET_ACCESS_KEY=<do-spaces-secret>
AWS_DEFAULT_REGION=blr1
AWS_BUCKET=vidyasetu-files
AWS_ENDPOINT=https://blr1.digitaloceanspaces.com
AWS_USE_PATH_STYLE_ENDPOINT=false
```

## Queue worker (Supervisor config)
```ini
# /etc/supervisor/conf.d/school-saas-worker.conf
[program:school-saas-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/school-saas/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/school-saas/storage/logs/worker.log
```
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start school-saas-worker:*
```

## Cron (single entry for Laravel scheduler)
```cron
* * * * * cd /var/www/school-saas && php artisan schedule:run >> /dev/null 2>&1
```

## Wildcard DNS

Point `*.yoursaas.com` → your server IP via an A record.

## SSL (Let's Encrypt wildcard)
```bash
certbot certonly --dns-cloudflare -d yoursaas.com -d *.yoursaas.com
```

## Zero-downtime deploy script
```bash
#!/bin/bash
cd /var/www/school-saas
git pull origin main
composer install --optimize-autoloader --no-dev
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
echo "Deploy complete."
```