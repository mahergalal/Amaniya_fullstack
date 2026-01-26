# 🚀 Deployment Guide - Amaniya Job Portal

Complete guide for deploying the Laravel backend and Angular frontend to a VPS with PostgreSQL.

---

## 📋 Pre-Deployment Checklist

### ✅ Backend (Laravel) Readiness

-   [ ] All migrations tested and working
-   [ ] Environment variables configured
-   [ ] Database seeders tested
-   [ ] API endpoints tested
-   [ ] CORS configured for production domain
-   [ ] Queue workers configured (if using queues)
-   [ ] File storage configured (local or S3)
-   [ ] Email configuration set up
-   [ ] SSL certificate ready (for HTTPS)

### ✅ Frontend (Angular) Readiness

-   [ ] Production build tested locally
-   [ ] Environment variables updated for production
-   [ ] API URL points to production backend
-   [ ] Google OAuth redirect URI updated
-   [ ] SSR build tested (if using SSR)
-   [ ] Assets optimized

### ✅ Infrastructure

-   [ ] VPS server provisioned
-   [ ] Domain name configured
-   [ ] DNS records set up
-   [ ] SSH access configured
-   [ ] Firewall rules configured

---

## 🖥️ VPS Server Requirements

### Minimum Specifications

-   **CPU**: 2 cores
-   **RAM**: 4GB (8GB recommended)
-   **Storage**: 20GB SSD
-   **OS**: Ubuntu 22.04 LTS or 24.04 LTS

### Required Software

-   PHP 8.2+ with extensions: `pgsql`, `pdo_pgsql`, `mbstring`, `xml`, `curl`, `zip`, `gd`
-   PostgreSQL 14+
-   Nginx
-   Node.js 18+ and npm
-   Composer
-   Git
-   SSL Certificate (Let's Encrypt)

---

## 📦 Step 1: Server Initial Setup

### 1.1 Update System

```bash
sudo apt update && sudo apt upgrade -y
```

### 1.2 Install Basic Tools

```bash
sudo apt install -y curl wget git unzip software-properties-common
```

### 1.3 Create Application User

```bash
sudo adduser --disabled-password --gecos "" amaniya
sudo usermod -aG sudo amaniya
```

---

## 🐘 Step 2: Install and Configure PostgreSQL

### 2.1 Install PostgreSQL

```bash
sudo apt install -y postgresql postgresql-contrib
```

### 2.2 Start PostgreSQL Service

```bash
sudo systemctl start postgresql
sudo systemctl enable postgresql
```

### 2.3 Create Database and User

```bash
sudo -u postgres psql
```

Inside PostgreSQL prompt:

```sql
-- Create database
CREATE DATABASE amaniya;

-- Create user
CREATE USER amaniya_user WITH PASSWORD 'your_secure_password_here';

-- Grant privileges
GRANT ALL PRIVILEGES ON DATABASE amaniya TO amaniya_user;

-- For PostgreSQL 15+, also grant schema privileges
\c amaniya
GRANT ALL ON SCHEMA public TO amaniya_user;
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO amaniya_user;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO amaniya_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON TABLES TO amaniya_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON SEQUENCES TO amaniya_user;

-- Exit
\q
```

### 2.4 Configure PostgreSQL for Remote Access (Optional)

Edit `/etc/postgresql/14/main/postgresql.conf`:

```bash
sudo nano /etc/postgresql/14/main/postgresql.conf
```

Find and uncomment:

```
listen_addresses = 'localhost'
```

Edit `/etc/postgresql/14/main/pg_hba.conf`:

```bash
sudo nano /etc/postgresql/14/main/pg_hba.conf
```

Add:

```
host    amaniya    amaniya_user    127.0.0.1/32    md5
```

Restart PostgreSQL:

```bash
sudo systemctl restart postgresql
```

---

## 🐘 Step 3: Install PHP and Required Extensions

### 3.1 Add PHP Repository

```bash
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
```

### 3.2 Install PHP 8.2 and Extensions

```bash
sudo apt install -y php8.2-fpm php8.2-cli php8.2-common \
    php8.2-pgsql php8.2-mbstring php8.2-xml php8.2-curl \
    php8.2-zip php8.2-gd php8.2-bcmath php8.2-intl
```

### 3.3 Configure PHP-FPM

Edit `/etc/php/8.2/fpm/php.ini`:

```bash
sudo nano /etc/php/8.2/fpm/php.ini
```

Update these values:

```ini
upload_max_filesize = 20M
post_max_size = 20M
memory_limit = 256M
max_execution_time = 300
```

Restart PHP-FPM:

```bash
sudo systemctl restart php8.2-fpm
```

---

## 📦 Step 4: Install Composer

```bash
cd ~
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
sudo chmod +x /usr/local/bin/composer
```

---

## 🌐 Step 5: Install Nginx

### 5.1 Install Nginx

```bash
sudo apt install -y nginx
```

### 5.2 Start and Enable Nginx

```bash
sudo systemctl start nginx
sudo systemctl enable nginx
```

---

## 📥 Step 6: Deploy Laravel Backend

### 6.1 Clone Repository

```bash
cd /var/www
sudo mkdir -p api
sudo git clone https://your-repo-url.git api/laravel
sudo chown -R amaniya:www-data api
cd /var/www/api/laravel
```

### 6.2 Install Dependencies

```bash
composer install --optimize-autoloader --no-dev
```

### 6.3 Configure Environment

```bash
cp .env.example .env
nano .env
```

Update `.env` with production values:

```env
APP_NAME=Amaniya
APP_ENV=production
APP_KEY=base64:YOUR_GENERATED_KEY_HERE
APP_DEBUG=false
# IMPORTANT: APP_URL must be the main domain (where frontend is served), not the API subdomain
# This is because storage files are served from the main domain via the symlink
APP_URL=https://yourdomain.com

APP_LOCALE=en
APP_FALLBACK_LOCALE=en

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=amaniya
DB_USERNAME=amaniya_user
DB_PASSWORD=your_secure_password_here

SESSION_DRIVER=database
SESSION_LIFETIME=120

CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-email@domain.com
MAIL_PASSWORD=your-email-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="${APP_NAME}"

# Required for links in notification/application emails
FRONTEND_URL=https://yourdomain.com

# Optional: real-time (Pusher). If unset, in-app notifications still work via API polling.
# BROADCAST_DRIVER=pusher
# PUSHER_APP_ID=
# PUSHER_APP_KEY=
# PUSHER_APP_SECRET=
# PUSHER_APP_CLUSTER=mt1

# Update CORS allowed origins
# (Will be configured in config/cors.php)
```

Generate application key:

```bash
php artisan key:generate
```

### 6.4 Run Migrations

```bash
php artisan migrate --force
php artisan db:seed --force
```

### 6.5 Optimize Laravel

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

### 6.6 Link storage (required for uploaded photos/files)

**English:** The API saves uploads to `storage/app/public/`. Browsers request them via `/storage/...`. Create the symlink so Nginx can serve files from the public directory.

**العربية:** الـ API يحفظ الملفات المرفوعة (صور، شعارات، ملفات PDF) في مجلد `storage/app/public/`. لكن المتصفح يطلبها من رابط مثل `/storage/logos/xyz.jpg`. يجب إنشاء رابط رمزي (symlink) بين `public/storage` و `storage/app/public` حتى يستطيع Nginx تقديم الملفات.

#### Step 1: Navigate to Laravel project directory / الخطوة 1: الانتقال لمجلد المشروع

```bash
cd /var/www/api/laravel
```

#### Step 2: Create the storage link / الخطوة 2: إنشاء رابط التخزين

```bash
php artisan storage:link
```

**Expected output / النتيجة المتوقعة:**

- ✅ **Success:** `The [public/storage] link has been connected to [storage/app/public].`  
  **نجح:** تم إنشاء الرابط بنجاح.

- ℹ️ **Already exists:** `The [public/storage] link already exists.`  
  **موجود مسبقاً:** الرابط موجود بالفعل (لا مشكلة).

#### What this does / ماذا يفعل هذا الأمر:

- Creates: `public/storage` → points to → `storage/app/public`  
  **ينشئ:** `public/storage` → يشير إلى → `storage/app/public`

- **Why needed / لماذا ضروري:**
  - Files are saved in: `storage/app/public/logos/xyz.jpg`  
    **الملفات تُحفظ في:** `storage/app/public/logos/xyz.jpg`
  - Browser requests: `https://yourdomain.com/storage/logos/xyz.jpg`  
    **المتصفح يطلب:** `https://yourdomain.com/storage/logos/xyz.jpg`
  - Nginx looks in: `public/storage/logos/xyz.jpg` (via symlink → `storage/app/public/logos/xyz.jpg`)  
    **Nginx يبحث في:** `public/storage/logos/xyz.jpg` (عبر الرابط الرمزي → `storage/app/public/logos/xyz.jpg`)

#### Verify the link / التحقق من الرابط

```bash
ls -la /var/www/api/laravel/public/storage
```

**Should show / يجب أن يظهر:**
```
storage -> ../storage/app/public
```

#### Troubleshooting / حل المشاكل

**If photos still don't display / إذا لم تظهر الصور:**

1. **Check permissions / تحقق من الصلاحيات:**
   ```bash
   sudo chown -R www-data:www-data /var/www/api/laravel/storage
   sudo chmod -R 775 /var/www/api/laravel/storage
   ```

2. **Verify APP_URL in .env / تحقق من APP_URL في .env:**
   ```env
   APP_URL=https://amaniyajobs.com
   ```
   Then run / ثم نفذ:
   ```bash
   php artisan config:cache
   ```

3. **Check Nginx root / تحقق من root في Nginx:**
   - Must be: `root /var/www/api/laravel/public;`  
     **يجب أن يكون:** `root /var/www/api/laravel/public;`

4. **Test a photo URL manually / اختبر رابط صورة يدوياً:**
   - After uploading, try opening: `https://yourdomain.com/storage/logos/xyz.jpg` in browser  
     **بعد الرفع، جرّب فتح:** `https://yourdomain.com/storage/logos/xyz.jpg` في المتصفح
   - If 404 → symlink missing or wrong path  
     **إذا 404 → الرابط الرمزي مفقود أو المسار خاطئ**
   - If image shows → problem is in frontend (cache or URL handling)  
     **إذا ظهرت الصورة → المشكلة في الواجهة (كاش أو معالجة الرابط)**

**Without this link / بدون هذا الرابط:**
- ✅ Files upload successfully  
  **الملفات تُرفع بنجاح**
- ❌ Photos don't display (404 error)  
  **الصور لا تظهر (خطأ 404)**
- ✅ CV downloads work (served via API endpoint, not direct file access)  
  **تحميل CV يعمل (يُقدم عبر API endpoint، وليس وصول مباشر للملف)**

### 6.7 Set Permissions

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

### 6.8 Configure Nginx for Laravel

Create `/etc/nginx/sites-available/amaniya-api`:

```bash
sudo nano /etc/nginx/sites-available/amaniya-api
```

Add configuration:

```nginx
server {
    listen 80;
    server_name api.yourdomain.com;
    root /var/www/api/laravel/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable site:

```bash
sudo ln -s /etc/nginx/sites-available/amaniya-api /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

---

## 🎨 Step 7: Deploy Angular Frontend

### 7.1 Install Node.js

```bash
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt install -y nodejs
```

### 7.2 Clone and Build Frontend

```bash
cd /var/www
sudo git clone https://your-repo-url.git amaniya-frontend
cd amaniya-frontend/frontend
sudo chown -R amaniya:www-data .
```

### 7.3 Update Production Environment

Edit `src/environments/environment.prod.ts`:

```typescript
export const environment = {
    production: true,
    apiUrl: "https://api.yourdomain.com/api/v1",
    appName: "Amaniya Job Portal",
    siteUrl: "https://yourdomain.com",
    googleClientId:
        "850571989401-k9n75dh3u562sfcfp4g2lh50aakp7gke.apps.googleusercontent.com",
    defaultLanguage: "en",
};
```

### 7.4 Install Dependencies and Build

```bash
npm install
npm run build
```

The build output will be in `dist/frontend/browser/`

### 7.5 Configure Nginx for Angular

Create `/etc/nginx/sites-available/amaniya-frontend`:

```bash
sudo nano /etc/nginx/sites-available/amaniya-frontend
```

Add configuration:

```nginx
server {
    listen 80;
    server_name yourdomain.com www.yourdomain.com;
    root /var/www/amaniya-frontend/frontend/dist/frontend/browser;
    index index.html;

    # Gzip compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_types text/plain text/css text/xml text/javascript application/x-javascript application/xml+rss application/json;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;

    location / {
        try_files $uri $uri/ /index.html;
    }

    # Cache static assets
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    # Deny access to hidden files
    location ~ /\. {
        deny all;
    }
}
```

Enable site:

```bash
sudo ln -s /etc/nginx/sites-available/amaniya-frontend /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

---

## 🔒 Step 8: Configure SSL with Let's Encrypt

### 8.1 Install Certbot

```bash
sudo apt install -y certbot python3-certbot-nginx
```

### 8.2 Obtain SSL Certificates

```bash
# For API
sudo certbot --nginx -d api.yourdomain.com

# For Frontend
sudo certbot --nginx -d yourdomain.com -d www.yourdomain.com
```

### 8.3 Auto-renewal

Certbot automatically sets up auto-renewal. Test it:

```bash
sudo certbot renew --dry-run
```

---

## 🔧 Step 9: Update CORS Configuration

Edit `config/cors.php`:

```php
'allowed_origins' => [
    'https://yourdomain.com',
    'https://www.yourdomain.com',
],
```

Clear config cache:

```bash
php artisan config:clear
php artisan config:cache
```

---

## 🔄 Step 10: Configure Queue Workers (required for emails & notifications)

**Emails and in-app notifications are queued.** If the worker is not running, they will not be sent. The worker must process both `default` and `notifications` queues.

> **See also:** [NOTIFICATIONS_EMAILS_DEPLOYMENT.md](NOTIFICATIONS_EMAILS_DEPLOYMENT.md) for full troubleshooting of notifications and emails.

### 10.1 Create Systemd Service

Create `/etc/systemd/system/amaniya-queue.service`:

```bash
sudo nano /etc/systemd/system/amaniya-queue.service
```

Add:

```ini
[Unit]
Description=Amaniya Queue Worker
After=network.target

[Service]
User=www-data
Group=www-data
Restart=always
ExecStart=/usr/bin/php /var/www/api/laravel/artisan queue:work database --queue=default,notifications --sleep=3 --tries=3 --max-time=3600

[Install]
WantedBy=multi-user.target
```

Enable and start:

```bash
sudo systemctl enable amaniya-queue
sudo systemctl start amaniya-queue
```

---

## 📧 Step 11: Configure Email

Update `.env` with your SMTP settings (see Step 6.3) or use a service like Mailgun, SendGrid, AWS SES, or Postmark. Set `FRONTEND_URL` so links in emails are correct.

**If emails or notifications do not work after deployment,** see [NOTIFICATIONS_EMAILS_DEPLOYMENT.md](NOTIFICATIONS_EMAILS_DEPLOYMENT.md).

---

## 🔍 Step 12: Final Checks

### 12.1 Test Backend API

```bash
curl https://api.yourdomain.com/api/v1/health
```

### 12.2 Test Frontend

Visit `https://yourdomain.com` in browser

### 12.3 Check Logs

```bash
# Laravel logs
tail -f /var/www/api/laravel/storage/logs/laravel.log

# Nginx error logs
sudo tail -f /var/log/nginx/error.log

# PHP-FPM logs
sudo tail -f /var/log/php8.2-fpm.log
```

---

## 🔐 Security Hardening

### Firewall Configuration

```bash
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
```

### PostgreSQL Security

-   Change default postgres user password
-   Use strong passwords for database users
-   Restrict network access if not needed

### Laravel Security

-   Set `APP_DEBUG=false` in production
-   Use strong `APP_KEY`
-   Regularly update dependencies
-   Enable rate limiting on API routes

---

## 🔄 Deployment Workflow (Updates)

### Backend Updates

```bash
cd /var/www/api/laravel
git pull origin main
composer install --optimize-autoloader --no-dev
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link   # ensures public/storage exists for photos/files
sudo systemctl restart php8.2-fpm
sudo systemctl restart amaniya-queue   # required: picks up code changes for jobs
```

### Frontend Updates

```bash
cd /var/www/amaniya-frontend/frontend
git pull origin main
npm install
npm run build
sudo systemctl reload nginx
```

---

## 📊 Monitoring Recommendations

1. **Set up log rotation** for Laravel logs
2. **Monitor disk space** regularly
3. **Set up backups** for database
4. **Monitor server resources** (CPU, RAM, disk)
5. **Set up uptime monitoring** (UptimeRobot, Pingdom)

---

## 🆘 Troubleshooting

### Database Connection Issues

-   Check PostgreSQL is running: `sudo systemctl status postgresql`
-   Verify credentials in `.env`
-   Check PostgreSQL logs: `sudo tail -f /var/log/postgresql/postgresql-14-main.log`

### Nginx 502 Bad Gateway

-   Check PHP-FPM is running: `sudo systemctl status php8.2-fpm`
-   Check PHP-FPM socket path matches Nginx config
-   Review PHP-FPM error logs

### Frontend Not Loading

-   Check Nginx error logs
-   Verify build output exists in correct directory
-   Check file permissions

### CORS Errors

-   Verify CORS config in `config/cors.php`
-   Clear config cache: `php artisan config:clear`
-   Check allowed origins match your domain

### Photos/Files upload but don’t display

**If photos work when accessed directly (e.g., `https://amaniyajobs.com/storage/logos/xyz.jpg`) but don't display in the website:**

This usually means `APP_URL` is correct, but the **config cache** still has old values, or the API response is cached.

1. **Verify `APP_URL` is correct:**
   ```bash
   cd /var/www/api/laravel
   grep APP_URL .env
   ```
   - **Must be:** `APP_URL=https://amaniyajobs.com` (main domain, where frontend is served)
   - **NOT:** `APP_URL=https://api.amaniyajobs.com` (API subdomain)

2. **Clear ALL caches and rebuild:**
   ```bash
   cd /var/www/api/laravel
   
   # Clear all caches
   php artisan config:clear
   php artisan cache:clear
   php artisan route:clear
   php artisan view:clear
   
   # Rebuild config cache (this reads fresh values from .env)
   php artisan config:cache
   ```

3. **Restart queue worker** (to pick up new config):
   ```bash
   sudo systemctl restart amaniya-queue
   ```

4. **Test what the API returns:**
   ```bash
   # Quick test - check what asset() generates
   php -r "require 'vendor/autoload.php'; \$app = require_once 'bootstrap/app.php'; \$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo asset('storage/logos/test.jpg') . PHP_EOL;"
   ```
   - Should output: `https://amaniyajobs.com/storage/logos/test.jpg`
   - If it shows a different domain, the cache wasn't cleared properly

5. **Check browser console:**
   - Open browser DevTools (F12) → Console tab
   - Look for 404 errors or CORS errors on image URLs
   - Check the Network tab to see what URL the browser is actually requesting
   - **Clear browser cache** (Ctrl+Shift+Delete) and reload

6. **Verify the symlink exists:**
   ```bash
   php artisan storage:link
   ls -la public/storage
   # Should show: storage -> ../storage/app/public
   ```

**Quick fix script:**
You can also use the provided `fix-image-urls.sh` script:
```bash
cd /var/www/api/laravel
chmod +x fix-image-urls.sh
./fix-image-urls.sh
```

**If photos don't work at all (404 when accessing directly):**
-   Run `php artisan storage:link` (creates `public/storage` → `storage/app/public`). Without it, `/storage/...` URLs return 404.

### Emails or Notifications Not Sending

-   **Queue worker:** Ensure `amaniya-queue` is running and uses `--queue=default,notifications`. Restart after deploy.
-   **Mail:** Check `MAIL_*` and `MAIL_FROM_*` in `.env`; run `php artisan config:cache` after changes.
-   **FRONTEND_URL:** Must be set for links in emails.
-   **In-app API:** Ensure frontend `environment.prod.ts` `apiUrl` points to the production API.

Full guide: [NOTIFICATIONS_EMAILS_DEPLOYMENT.md](NOTIFICATIONS_EMAILS_DEPLOYMENT.md).

---

## 📝 Notes

-   Replace `yourdomain.com` with your actual domain
-   Replace `your-repo-url` with your Git repository URL
-   Use strong, unique passwords for all services
-   Keep all software updated regularly
-   Test thoroughly in staging before production deployment

---

**Good luck with your deployment! 🚀**
