# VPS Deployment Guide — Bangladesh News Media (bangladeshnewsmedia.net)

## 1. Recommended Server Stack (Ubuntu 24.04 LTS)
- **Nginx** + **PHP 8.3-FPM** (`bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `pdo_mysql`, `redis`, `xml`, `zip`)
- **MySQL 8** (or PostgreSQL 16)
- **Redis** (cache, sessions, queues, view counters)
- **Meilisearch** (fast Bangla + English search via Laravel Scout)
- **Supervisor** (queue workers) + **Cloudflare** (CDN + SSL + DDoS protection)

## 2. Initial Server Setup
```bash
git clone <your-repo-url> /var/www/bnm
cd /var/www/bnm
cp .env.vps.example .env
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan key:generate
php artisan migrate --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## 3. Nginx Server Block
Point document root to `/var/www/bnm/public`:
```nginx
server {
    listen 80;
    server_name bangladeshnewsmedia.net www.bangladeshnewsmedia.net;
    root /var/www/bnm/public;
    index index.php;

    client_max_body_size 32M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

## 4. Supervisor Queue Worker & Scheduler
Run `php artisan schedule:run` every minute via cron:
```cron
* * * * * cd /var/www/bnm && php artisan schedule:run >> /dev/null 2>&1
```
Run `php artisan queue:work redis --sleep=3 --tries=3` under Supervisor so media/notification jobs never block web requests.
