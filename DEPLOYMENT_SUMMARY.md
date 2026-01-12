# 🚀 Deployment Summary - Quick Reference

## 📊 Current Status

### ✅ What's Ready

-   ✅ Laravel backend configured for PostgreSQL
-   ✅ Angular frontend with SSR support
-   ✅ Database migrations and seeders
-   ✅ Authentication system (JWT)
-   ✅ API endpoints structured
-   ✅ Environment configuration files exist

### ⚠️ What Needs Attention Before Deployment

1. **CORS Configuration** - Currently only allows localhost

    - File: `config/cors.php`
    - Action: Add production domain to `allowed_origins`

2. **Frontend Production Environment** - Has placeholder domain

    - File: `frontend/src/environments/environment.prod.ts`
    - Action: Update with actual production URLs

3. **Google OAuth Redirect URI** - Needs update in Google Console
    - Current: Points to localhost
    - Action: Add production domain to Google OAuth settings

---

## 🎯 Quick Start Deployment

### Choose Your Deployment Approach

**📋 First, decide:** Do you want the API on a separate subdomain or hidden on the same domain?

-   **Option 1: Separate Subdomains** → `DEPLOYMENT_GUIDE.md`
    -   Frontend: `yourdomain.com`
    -   API: `api.yourdomain.com`
-   **Option 2: Same Domain (API Hidden)** → `DEPLOYMENT_SAME_DOMAIN.md` ⭐ **Recommended**
    -   Frontend: `yourdomain.com`
    -   API: `yourdomain.com/api` (hidden)

**📖 See `DEPLOYMENT_OPTIONS.md` for detailed comparison**

### Manual Deployment (Recommended for first time)

Follow the detailed guide based on your chosen approach:

-   **Separate Subdomains**: `DEPLOYMENT_GUIDE.md`
-   **Same Domain**: `DEPLOYMENT_SAME_DOMAIN.md`

### Quick Commands Reference

#### On VPS Server:

**1. Install PostgreSQL**

```bash
sudo apt install -y postgresql postgresql-contrib
sudo -u postgres psql -c "CREATE DATABASE amaniya;"
sudo -u postgres psql -c "CREATE USER amaniya_user WITH PASSWORD 'secure_password';"
sudo -u postgres psql -c "GRANT ALL PRIVILEGES ON DATABASE amaniya TO amaniya_user;"
```

**2. Install PHP 8.2**

```bash
sudo add-apt-repository ppa:ondrej/php -y
sudo apt install -y php8.2-fpm php8.2-pgsql php8.2-mbstring php8.2-xml php8.2-curl php8.2-zip php8.2-gd
```

**3. Deploy Backend**

```bash
cd /var/www
git clone <your-repo> amaniya-backend
cd amaniya-backend
composer install --optimize-autoloader --no-dev
cp .env.example .env
# Edit .env with production values
php artisan key:generate
php artisan migrate --force
php artisan config:cache
php artisan route:cache
```

**4. Deploy Frontend**

```bash
cd /var/www
git clone <your-repo> amaniya-frontend
cd amaniya-frontend/frontend
# Update environment.prod.ts with production URLs
npm install
npm run build
```

**5. Configure Nginx**

-   Backend: `/etc/nginx/sites-available/amaniya-api`
-   Frontend: `/etc/nginx/sites-available/amaniya-frontend`
-   See `DEPLOYMENT_GUIDE.md` for full configs

**6. SSL Certificate**

```bash
sudo certbot --nginx -d yourdomain.com -d api.yourdomain.com
```

---

## 🔧 Required Configuration Updates

### Before First Deployment:

1. **Update CORS** (`config/cors.php`):

```php
'allowed_origins' => [
    'https://yourdomain.com',
    'https://www.yourdomain.com',
],
```

2. **Update Frontend Environment** (`frontend/src/environments/environment.prod.ts`):

```typescript
apiUrl: 'https://api.yourdomain.com/api/v1',
siteUrl: 'https://yourdomain.com',
```

3. **Update Google OAuth**:
    - Go to Google Cloud Console
    - Add production redirect URI: `https://yourdomain.com/auth/google/callback`

---

## 📁 Project Structure on VPS

```
/var/www/
├── amaniya-backend/          # Laravel API
│   ├── .env                  # Production environment
│   ├── storage/              # File uploads
│   └── public/              # Nginx root
│
└── amaniya-frontend/
    └── frontend/
        └── dist/
            └── frontend/
                └── browser/  # Nginx root for frontend
```

---

## 🔄 Update Workflow

### Backend Updates:

```bash
cd /var/www/amaniya-backend
git pull
composer install --optimize-autoloader --no-dev
php artisan migrate --force
php artisan config:cache
php artisan route:cache
sudo systemctl restart php8.2-fpm
```

### Frontend Updates:

```bash
cd /var/www/amaniya-frontend/frontend
git pull
npm install
npm run build
sudo systemctl reload nginx
```

---

## 🆘 Common Issues

| Issue                      | Solution                                          |
| -------------------------- | ------------------------------------------------- |
| 502 Bad Gateway            | Check PHP-FPM: `sudo systemctl status php8.2-fpm` |
| CORS errors                | Update `config/cors.php` and clear cache          |
| Database connection failed | Verify PostgreSQL is running and credentials      |
| Frontend shows blank page  | Check browser console, verify build output exists |
| SSL certificate issues     | Run `sudo certbot renew --dry-run`                |

---

## 📞 Support Resources

-   **Detailed Guide**: `DEPLOYMENT_GUIDE.md`
-   **Pre-Deployment Checklist**: `PRE_DEPLOYMENT_CHECKLIST.md`
-   **Laravel Docs**: https://laravel.com/docs
-   **Angular Docs**: https://angular.io/docs
-   **Nginx Docs**: https://nginx.org/en/docs/

---

## ✅ Post-Deployment Verification

After deployment, verify:

-   [ ] Backend API responds: `curl https://api.yourdomain.com/api/v1/health`
-   [ ] Frontend loads: Visit `https://yourdomain.com`
-   [ ] Authentication works: Try login
-   [ ] Database connection: Check Laravel logs
-   [ ] File uploads work: Test file upload feature
-   [ ] Email sending: Test email functionality
-   [ ] SSL certificate: Check browser shows secure connection

---

**Ready to deploy?** Start with `PRE_DEPLOYMENT_CHECKLIST.md` then follow `DEPLOYMENT_GUIDE.md`!
