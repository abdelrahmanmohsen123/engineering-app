# BuildFlow ERP — VPS Deployment Guide (Ubuntu + Nginx + PHP 8.2 + MySQL 8 + Redis)

## 1. Backend (Laravel 12)
```bash
cd /var/www/buildflow-erp/backend
cp .env.example .env
# Set APP_ENV=production, APP_DEBUG=false, DB_*, REDIS_*, AI_PROVIDER
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## 2. Admin Dashboard (Vue 3 + TypeScript)
```bash
cd /var/www/buildflow-erp/dashboard
cp .env.example .env
# Set VITE_API_BASE_URL=https://api.yourdomain.com/api/v1
npm ci && npm run build
# Serve dashboard/dist via Nginx
```

## 3. Public Website & Customer Portal (Nuxt 3)
```bash
cd /var/www/buildflow-erp/website
cp .env.example .env
npm ci && npm run build
# Run .output/server/index.mjs under PM2 or systemd behind Nginx
```

## 4. Security Checklist
- Never run `DemoDataSeeder` in production (`APP_ENV=production`).
- Enforce HTTPS via Certbot / Let's Encrypt.
- Store private uploads outside `public/` and serve via authenticated signed URLs.
- Configure automated daily MySQL backups.
