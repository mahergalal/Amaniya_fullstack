# ✅ Pre-Deployment Checklist

Use this checklist to ensure everything is ready before deploying to production.

## 🔍 Configuration Review

### Backend (Laravel) Configuration

-   [ ] **Environment File (.env)**

    -   [ ] `APP_ENV=production`
    -   [ ] `APP_DEBUG=false`
    -   [ ] `APP_URL` set to production domain (https://api.yourdomain.com)
    -   [ ] `APP_KEY` generated and secure
    -   [ ] Database credentials updated for production PostgreSQL
    -   [ ] Mail configuration set up (SMTP or service)
    -   [ ] Queue connection configured (if using queues)

-   [ ] **CORS Configuration** (`config/cors.php`)

    -   [ ] Production domain added to `allowed_origins`
    -   [ ] Remove localhost origins or keep only for development
    -   Current: Only has `localhost:4200` - **NEEDS UPDATE**

-   [ ] **Database**

    -   [ ] All migrations tested
    -   [ ] Seeders tested
    -   [ ] Database backup strategy in place

-   [ ] **File Storage**

    -   [ ] Storage disk configured (local or S3)
    -   [ ] Storage permissions set correctly
    -   [ ] File upload limits configured

-   [ ] **Security**
    -   [ ] Strong passwords for all services
    -   [ ] Rate limiting configured
    -   [ ] Security headers middleware active
    -   [ ] JWT secret keys secure

### Frontend (Angular) Configuration

-   [ ] **Environment Files**

    -   [ ] `environment.prod.ts` updated with:
        -   [ ] Production API URL (https://api.yourdomain.com/api/v1)
        -   [ ] Production site URL (https://yourdomain.com)
        -   [ ] Google OAuth redirect URI updated in Google Console
    -   Current: Has placeholder `yourdomin.com` - **NEEDS UPDATE**

-   [ ] **Build Configuration**

    -   [ ] Production build tested locally
    -   [ ] Build output verified
    -   [ ] SSR build tested (if using SSR)

-   [ ] **Third-Party Services**
    -   [ ] Google OAuth redirect URI updated
    -   [ ] Any other API keys updated for production

## 🧪 Testing Checklist

-   [ ] **Backend API**

    -   [ ] All API endpoints tested
    -   [ ] Authentication flow tested
    -   [ ] File uploads tested
    -   [ ] Email sending tested
    -   [ ] Queue jobs tested (if applicable)

-   [ ] **Frontend**

    -   [ ] All pages load correctly
    -   [ ] Authentication works
    -   [ ] Forms submit correctly
    -   [ ] File uploads work
    -   [ ] Responsive design tested
    -   [ ] Browser compatibility tested

-   [ ] **Integration**
    -   [ ] Frontend can connect to backend API
    -   [ ] CORS working correctly
    -   [ ] JWT tokens working
    -   [ ] Real-time features working (if applicable)

## 📦 Dependencies

-   [ ] **Backend**

    -   [ ] `composer.json` dependencies reviewed
    -   [ ] No dev dependencies in production
    -   [ ] All packages up to date (security)

-   [ ] **Frontend**
    -   [ ] `package.json` dependencies reviewed
    -   [ ] No security vulnerabilities
    -   [ ] Build size acceptable

## 🖥️ Server Requirements

-   [ ] VPS provisioned with adequate resources
-   [ ] Domain name configured
-   [ ] DNS records set up (A records for domain and api subdomain)
-   [ ] SSH access configured
-   [ ] Firewall rules configured

## 📋 Files That Need Updates Before Deployment

### 1. `config/cors.php`

**Current Issue**: Only allows localhost origins
**Action Required**: Add production domain to `allowed_origins`

```php
'allowed_origins' => [
    'https://yourdomain.com',
    'https://www.yourdomain.com',
    // Keep localhost only if you need local development
],
```

### 2. `frontend/src/environments/environment.prod.ts`

**Current Issue**: Has placeholder domain `yourdomin.com`
**Action Required**: Update with actual production URLs

```typescript
export const environment = {
    production: true,
    apiUrl: "https://api.yourdomain.com/api/v1", // Update this
    appName: "Amaniya Job Portal",
    siteUrl: "https://yourdomain.com", // Update this
    googleClientId:
        "850571989401-k9n75dh3u562sfcfp4g2lh50aakp7gke.apps.googleusercontent.com",
    defaultLanguage: "en",
};
```

### 3. `.env` (on server)

**Action Required**: Create production `.env` with:

-   Production database credentials
-   Production mail settings
-   Production APP_URL
-   APP_DEBUG=false
-   APP_ENV=production

## 🚨 Critical Security Items

-   [ ] **Never commit `.env` file** to Git
-   [ ] **Use strong passwords** for database and services
-   [ ] **Enable HTTPS** with SSL certificates
-   [ ] **Set APP_DEBUG=false** in production
-   [ ] **Review file permissions** (storage, cache directories)
-   [ ] **Configure firewall** (UFW or similar)
-   [ ] **Set up regular backups** for database
-   [ ] **Update Google OAuth** redirect URIs in Google Console

## 📝 Documentation

-   [ ] Deployment steps documented
-   [ ] Server access credentials secured
-   [ ] Database backup/restore procedures documented
-   [ ] Rollback procedure documented

## ✅ Ready to Deploy?

Once all items above are checked, you're ready to follow the `DEPLOYMENT_GUIDE.md` for step-by-step deployment instructions.

---

**Last Updated**: Before each deployment, review and update this checklist.
