# Fix Google OAuth Redirect URI Mismatch Error

## Error Message
```
Error 400: redirect_uri_mismatch
redirect_uri=http://localhost:8000/api/v1/auth/google/callback
```

## Solution: Add Redirect URI to Google Cloud Console

### Step 1: Open Google Cloud Console
1. Go to https://console.cloud.google.com/
2. Select your project (the one with Client ID: `850571989401-k9n75dh3u562sfcfp4g2lh50aakp7gke.apps.googleusercontent.com`)

### Step 2: Navigate to OAuth Credentials
1. Click on **"APIs & Services"** in the left sidebar
2. Click on **"Credentials"** in the left sidebar
3. Find your OAuth 2.0 Client ID in the list (it should show your Client ID ending in `...gke.apps.googleusercontent.com`)
4. Click on the **pencil/edit icon** or click directly on the Client ID name

### Step 3: Add Authorized Redirect URI
1. Scroll down to the **"Authorized redirect URIs"** section
2. Click **"+ ADD URI"** button
3. Enter EXACTLY this URI (copy and paste to avoid typos):
   ```
   http://localhost:8000/api/v1/auth/google/callback
   ```
4. Click **"ADD"**
5. Scroll to the bottom and click **"SAVE"**

### Step 4: Wait for Changes to Propagate
- Google changes can take 1-2 minutes to propagate
- Wait a minute after saving before testing

### Step 5: Clear Laravel Config Cache
Run this command in your terminal:
```bash
php artisan config:clear
```

### Step 6: Test Again
Try Google Sign-In again. The error should be resolved.

## Important Notes

⚠️ **The URI must match EXACTLY:**
- ✅ Use `http://` (not `https://` for localhost)
- ✅ Use `localhost` (not `127.0.0.1`)
- ✅ Include port `:8000`
- ✅ Include full path `/api/v1/auth/google/callback`
- ✅ No trailing slash at the end

## Common Mistakes
❌ `https://localhost:8000/api/v1/auth/google/callback` (wrong protocol)
❌ `http://127.0.0.1:8000/api/v1/auth/google/callback` (wrong hostname)
❌ `http://localhost/api/v1/auth/google/callback` (missing port)
❌ `http://localhost:8000/api/v1/auth/google/callback/` (trailing slash)
❌ `http://localhost:8000/api/v1/auth/google/callBack` (wrong case)

## Current Configuration
- **Client ID**: `850571989401-k9n75dh3u562sfcfp4g2lh50aakp7gke.apps.googleusercontent.com`
- **Redirect URI**: `http://localhost:8000/api/v1/auth/google/callback`

## If You Still Get Errors
1. Double-check the URI in Google Cloud Console matches exactly
2. Make sure you saved the changes
3. Wait 2-3 minutes for Google's servers to update
4. Clear browser cache and cookies
5. Try in an incognito/private window











