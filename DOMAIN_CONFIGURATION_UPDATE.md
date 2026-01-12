# Domain Configuration Update

## Summary

The domain has been updated to **amaniyajobs.com** across the application configuration files.

## Changes Made

### 1. Frontend Production Environment (`frontend/src/environments/environment.prod.ts`)

**Updated:**
```typescript
export const environment = {
  production: true,
  apiUrl: 'https://api.amaniyajobs.com/api/v1',  // ✅ Updated
  appName: 'Amaniya Job Portal',
  siteUrl: 'https://amaniyajobs.com',  // ✅ Updated
  googleClientId: '850571989401-k9n75dh3u562sfcfp4g2lh50aakp7gke.apps.googleusercontent.com',
  defaultLanguage: 'en'
};
```

### 2. Backend CORS Configuration (`config/cors.php`)

**Added production domains:**
```php
'allowed_origins' => [
    'http://localhost:4200',
    'http://127.0.0.1:4200',
    'https://amaniyajobs.com',           // ✅ Added
    'https://www.amaniyajobs.com',       // ✅ Added
    'https://api.amaniyajobs.com',       // ✅ Added
],
```

### 3. Robots.txt (`public/robots.txt`)

**Updated sitemap URL:**
```
Sitemap: https://amaniyajobs.com/sitemap.xml  // ✅ Updated
```

## Domain Structure

The application uses the following domain structure:

- **Frontend**: `https://amaniyajobs.com`
- **API**: `https://api.amaniyajobs.com`
- **WWW Variant**: `https://www.amaniyajobs.com` (also allowed in CORS)

## Additional Configuration Needed

### Backend Environment Variables (`.env`)

When deploying to production, ensure the following are set:

```env
APP_URL=https://api.amaniyajobs.com
APP_ENV=production
APP_DEBUG=false

# CORS will be handled by config/cors.php (already updated)
```

### Google OAuth Configuration

Update Google OAuth redirect URIs in Google Cloud Console:

1. **Authorized JavaScript origins:**
   - `https://amaniyajobs.com`
   - `https://www.amaniyajobs.com`

2. **Authorized redirect URIs:**
   - `https://amaniyajobs.com/auth/google/callback`
   - `https://api.amaniyajobs.com/api/v1/auth/google/callback`

### SSL Certificates

Ensure SSL certificates are configured for:
- `amaniyajobs.com`
- `www.amaniyajobs.com`
- `api.amaniyajobs.com`

### Nginx Configuration

If using Nginx, ensure server blocks are configured for:

```nginx
# Frontend
server_name amaniyajobs.com www.amaniyajobs.com;

# API
server_name api.amaniyajobs.com;
```

## Testing

### Verify Frontend Configuration

1. Build production frontend:
   ```bash
   cd frontend
   npm run build
   ```

2. Check `dist/` folder for correct API URL in built files

### Verify CORS Configuration

Test CORS from browser console:
```javascript
fetch('https://api.amaniyajobs.com/api/v1/health', {
  method: 'GET',
  headers: {
    'Origin': 'https://amaniyajobs.com'
  }
})
.then(r => r.json())
.then(console.log)
.catch(console.error);
```

### Verify Domain Access

1. **Frontend**: Visit `https://amaniyajobs.com`
2. **API Health Check**: `curl https://api.amaniyajobs.com/api/v1/health`
3. **API with CORS**: Test from `https://amaniyajobs.com` origin

## Token Refresh Compatibility

The token refresh implementation is fully compatible with the new domain:

- ✅ Refresh endpoint: `https://api.amaniyajobs.com/api/v1/auth/refresh`
- ✅ CORS allows requests from `https://amaniyajobs.com`
- ✅ All API calls use the configured `apiUrl`

## Files Updated

1. ✅ `frontend/src/environments/environment.prod.ts`
2. ✅ `config/cors.php`
3. ✅ `public/robots.txt`

## Next Steps

1. **Update DNS Records**: Ensure DNS is configured for:
   - `amaniyajobs.com` → Frontend server IP
   - `api.amaniyajobs.com` → API server IP
   - `www.amaniyajobs.com` → Frontend server IP (or redirect to main domain)

2. **Update Google OAuth**: Configure redirect URIs in Google Cloud Console

3. **Update Backend .env**: Set `APP_URL=https://api.amaniyajobs.com` in production

4. **SSL Certificates**: Obtain and configure SSL certificates for all domains

5. **Test Deployment**: Verify all endpoints work correctly with new domain

## Notes

- Development environment (`environment.ts`) remains unchanged (uses `localhost`)
- CORS configuration supports both development and production domains
- All API calls automatically use the correct domain based on environment
