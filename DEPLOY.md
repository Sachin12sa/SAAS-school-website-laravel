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

DB_PASSWORD=<strong-password>

CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=<redis-password>

MAIL_MAILER=smtp
MAIL_HOST=smtp.mailgun.org
MAIL_PORT=587
MAIL_USERNAME=<key>
MAIL_PASSWORD=<secret>

STRIPE_KEY=pk_live_xxxxx
STRIPE_SECRET=sk_live_xxxxx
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