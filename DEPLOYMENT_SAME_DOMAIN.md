# 🚀 Deployment Guide - Same Domain (API Hidden)

This guide shows how to deploy your application with the API and frontend on the same domain, hiding the API endpoint from public view.

**Structure:**
- Frontend: `https://yourdomain.com`
- API: `https://yourdomain.com/api` (hidden, same domain)

---

## 📋 Overview

Instead of using separate subdomains (`api.yourdomain.com`), we'll serve everything from one domain:
- **Frontend**: `https://yourdomain.com/*`
- **API**: `https://yourdomain.com/api/*`

This approach:
- ✅ Hides API endpoint structure
- ✅ Simpler CORS configuration
- ✅ Single SSL certificate
- ✅ Easier to manage

---

## 🔧 Configuration Changes

### 1. Update Frontend Environment

Edit `frontend/src/environments/environment.prod.ts`:

```typescript
export const environment = {
  production: true,
  apiUrl: 'https://yourdomain.com/api/v1',  // Same domain, no subdomain
  appName: 'Amaniya Job Portal',
  siteUrl: 'https://yourdomain.com',
  googleClientId: '850571989401-k9n75dh3u562sfcfp4g2lh50aakp7gke.apps.googleusercontent.com',
  defaultLanguage: 'en'
};
```

### 2. Update Laravel .env

Edit `.env` on your server:

```env
APP_URL=https://yourdomain.com  # Same domain for both
```

### 3. Update CORS Configuration

Edit `config/cors.php`:

```php
<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'https://yourdomain.com',
        'https://www.yourdomain.com',
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];
```

After updating, clear cache:
```bash
php artisan config:clear
php artisan config:cache
```

---

## 🌐 Nginx Configuration (Single Domain)

Instead of two separate Nginx configs, use **one unified configuration**:

Create `/etc/nginx/sites-available/amaniya`:

```bash
sudo nano /etc/nginx/sites-available/amaniya
```

Add this configuration:

```nginx
server {
    listen 80;
    server_name yourdomain.com www.yourdomain.com;
    
    # Redirect HTTP to HTTPS (after SSL setup)
    # return 301 https://$server_name$request_uri;
    
    # For initial setup, comment the redirect above
    # After SSL is configured, uncomment it

    # Frontend root
    root /var/www/amaniya-frontend/frontend/dist/frontend/browser;
    index index.html;

    # Gzip compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_types text/plain text/css text/xml text/javascript 
               application/x-javascript application/xml+rss application/json;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;

    # API routes - proxy to Laravel backend
    location /api {
        try_files $uri $uri/ /index.php?$query_string;
        
        # Laravel backend root
        root /var/www/amaniya-backend/public;
        
        # FastCGI configuration for PHP
        location ~ \.php$ {
            fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
            fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
            fastcgi_param PATH_INFO $fastcgi_path_info;
            include fastcgi_params;
            fastcgi_hide_header X-Powered-By;
        }
    }

    # Laravel storage files (if needed)
    location /storage {
        alias /var/www/amaniya-backend/storage/app/public;
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    # Frontend routes - Angular SPA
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

    # Laravel specific - deny access to sensitive files
    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

**Alternative: Better API Proxy Configuration**

For better separation, use this improved version:

```nginx
server {
    listen 80;
    server_name yourdomain.com www.yourdomain.com;

    # Frontend root
    root /var/www/amaniya-frontend/frontend/dist/frontend/browser;
    index index.html;

    # Gzip compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_types text/plain text/css text/xml text/javascript 
               application/x-javascript application/xml+rss application/json;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;

    # API routes - proxy to Laravel
    location /api {
        alias /var/www/amaniya-backend/public;
        try_files $uri $uri/ @laravel;

        location ~ \.php$ {
            fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
            fastcgi_param SCRIPT_FILENAME $request_filename;
            fastcgi_param PATH_INFO $fastcgi_path_info;
            include fastcgi_params;
            fastcgi_hide_header X-Powered-By;
        }
    }

    # Laravel fallback
    location @laravel {
        rewrite /api/(.*)$ /api/index.php?$query_string last;
    }

    # Storage files
    location /storage {
        alias /var/www/amaniya-backend/storage/app/public;
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    # Frontend - Angular SPA
    location / {
        try_files $uri $uri/ /index.html;
    }

    # Cache static assets
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    # Deny hidden files
    location ~ /\. {
        deny all;
    }
}
```

**Recommended: Cleanest Approach**

This is the cleanest configuration that properly handles both:

```nginx
server {
    listen 80;
    server_name yourdomain.com www.yourdomain.com;
    
    client_max_body_size 20M;

    # Gzip compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_types text/plain text/css text/xml text/javascript 
               application/x-javascript application/xml+rss application/json;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;

    # API routes - Laravel backend
    location /api {
        root /var/www/amaniya-backend/public;
        try_files $uri $uri/ /index.php?$query_string;
        
        location ~ \.php$ {
            fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
            fastcgi_index index.php;
            fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
            include fastcgi_params;
            fastcgi_hide_header X-Powered-By;
        }
    }

    # Laravel storage
    location /storage {
        alias /var/www/amaniya-backend/storage/app/public;
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    # Frontend - Angular SPA
    location / {
        root /var/www/amaniya-frontend/frontend/dist/frontend/browser;
        index index.html;
        try_files $uri $uri/ /index.html;
    }

    # Cache static assets
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    # Deny hidden files
    location ~ /\. {
        deny all;
    }
}
```

Enable the site:

```bash
sudo ln -s /etc/nginx/sites-available/amaniya /etc/nginx/sites-enabled/
sudo rm /etc/nginx/sites-enabled/default  # Remove default site if exists
sudo nginx -t
sudo systemctl reload nginx
```

---

## 🔒 SSL Configuration (Single Domain)

Since everything is on one domain, you only need one SSL certificate:

```bash
sudo certbot --nginx -d yourdomain.com -d www.yourdomain.com
```

After SSL is configured, Certbot will automatically update your Nginx config to use HTTPS.

---

## 📝 Deployment Steps Summary

### 1. Deploy Backend
```bash
cd /var/www
sudo git clone https://your-repo-url.git amaniya-backend
cd amaniya-backend
composer install --optimize-autoloader --no-dev
cp .env.example .env
# Edit .env: APP_URL=https://yourdomain.com
php artisan key:generate
php artisan migrate --force
php artisan config:cache
php artisan route:cache
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

### 2. Deploy Frontend
```bash
cd /var/www
sudo git clone https://your-repo-url.git amaniya-frontend
cd amaniya-frontend/frontend
# Update environment.prod.ts: apiUrl: 'https://yourdomain.com/api/v1'
npm install
npm run build
```

### 3. Configure Nginx
- Use the unified configuration above
- Test: `sudo nginx -t`
- Reload: `sudo systemctl reload nginx`

### 4. Update CORS
```bash
cd /var/www/amaniya-backend
# Edit config/cors.php with same domain
php artisan config:clear
php artisan config:cache
```

### 5. Setup SSL
```bash
sudo certbot --nginx -d yourdomain.com -d www.yourdomain.com
```

---

## 🔐 Additional Security (Optional)

### Hide API Documentation

If you want to completely hide API docs from public access:

**Option 1: IP Whitelist**
```nginx
location /api/v1/docs {
    allow 127.0.0.1;  # Your IP
    deny all;
    
    root /var/www/amaniya-backend/public;
    try_files $uri $uri/ /index.php?$query_string;
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

**Option 2: Basic Auth**
```bash
sudo apt install apache2-utils
sudo htpasswd -c /etc/nginx/.htpasswd admin
```

Then in Nginx:
```nginx
location /api/v1/docs {
    auth_basic "Restricted Access";
    auth_basic_user_file /etc/nginx/.htpasswd;
    
    root /var/www/amaniya-backend/public;
    try_files $uri $uri/ /index.php?$query_string;
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### Rate Limiting

Add rate limiting to API routes:

```nginx
http {
    limit_req_zone $binary_remote_addr zone=api_limit:10m rate=10r/s;
    
    server {
        location /api {
            limit_req zone=api_limit burst=20 nodelay;
            # ... rest of config
        }
    }
}
```

---

## ✅ Verification

### Test API
```bash
curl https://yourdomain.com/api/v1/health
```

### Test Frontend
Visit `https://yourdomain.com` in browser

### Test CORS
Open browser console on your site and run:
```javascript
fetch('https://yourdomain.com/api/v1/health')
  .then(r => r.json())
  .then(console.log)
```

---

## 🔄 Update Workflow

### Backend Updates
```bash
cd /var/www/amaniya-backend
git pull
composer install --optimize-autoloader --no-dev
php artisan migrate --force
php artisan config:cache
php artisan route:cache
sudo systemctl restart php8.2-fpm
```

### Frontend Updates
```bash
cd /var/www/amaniya-frontend/frontend
git pull
npm install
npm run build
sudo systemctl reload nginx
```

---

## 🆘 Troubleshooting

### API Returns 404
- Check Nginx error logs: `sudo tail -f /var/log/nginx/error.log`
- Verify Laravel routes: `php artisan route:list | grep api`
- Check file permissions on Laravel public directory

### CORS Errors
- Verify CORS config: `php artisan config:show cors`
- Clear cache: `php artisan config:clear`
- Check browser console for specific CORS error

### Frontend Can't Reach API
- Verify `environment.prod.ts` has correct `apiUrl`
- Check browser Network tab for actual request URL
- Verify Nginx is routing `/api` correctly

---

## 📊 Comparison: Subdomain vs Same Domain

| Aspect | Subdomain (`api.domain.com`) | Same Domain (`domain.com/api`) |
|--------|------------------------------|--------------------------------|
| CORS | More complex | Simpler |
| SSL | Two certificates | One certificate |
| DNS | Two A records | One A record |
| API Visibility | Visible | Hidden |
| Configuration | Two Nginx configs | One Nginx config |
| Maintenance | More complex | Simpler |

---

**This approach hides your API structure while keeping everything on one domain! 🚀**
