# Profile Photo Upload & Display Fix

## Issue
Profile photos were not displaying correctly after upload. The database stored the path as `profile-photos/TZmySEy7SY5jBiK89yB9ZiWvXWM3sV31e3myRKkA.jpg`, but the frontend was having issues displaying the image.

## Root Causes
1. **Conditional URL Return**: The `WorkerProfileResource` was using `$this->when()` to conditionally return the `profile_photo_url`, which could result in the URL not being returned if the storage check failed.
2. **Browser Caching**: After uploading a new photo, browsers might cache the old image, preventing the new one from displaying immediately.
3. **Missing CSS**: The profile photo styling needed proper `object-fit` and sizing rules to ensure consistent display.

## Fixes Applied

### 1. Backend - WorkerProfileResource.php
**Location**: `app/Http/Resources/WorkerProfileResource.php`

**Change**: Modified the profile photo URL logic to always return the URL if the path exists, instead of conditionally checking if the file exists in storage.

```php
// BEFORE:
'profile_photo_url' => $this->when(
    $this->profile_photo_path && \Storage::disk('public')->exists($this->profile_photo_path),
    asset('storage/' . $this->profile_photo_path)
),

// AFTER:
'profile_photo_url' => $this->profile_photo_path ? asset('storage/' . $this->profile_photo_path) : null,
```

**Reason**: The conditional storage check could fail due to timing issues or permissions, preventing the URL from being returned. Laravel's `asset()` helper will correctly generate the URL, and the browser will handle 404s if the file doesn't exist.

### 2. Frontend - Cache Busting
**Location**: `frontend/src/app/features/worker/profile/worker-profile.component.ts`

**Changes**: 
- Added cache-busting parameter to the photo URL after upload
- Updated both `onProfilePhotoUpload()` and `onPhotoFileSelected()` methods

```typescript
// Add timestamp to force browser reload
const photoUrl = response.data.profile_photo_url;
const cacheBustedUrl = photoUrl ? `${photoUrl}?t=${Date.now()}` : null;

const updatedProfile = {
  ...currentProfile,
  profile_photo_path: response.data.profile_photo_path,
  profile_photo_url: cacheBustedUrl || response.data.profile_photo_url
};
```

**Reason**: Browsers aggressively cache images. Adding a unique timestamp parameter forces the browser to treat it as a new URL and fetch the updated image.

### 3. Frontend - CSS Improvements
**Location**: `frontend/src/app/features/worker/profile/worker-profile.component.scss`

**Added**: Dedicated CSS rules for profile photo display

```scss
:host ::ng-deep {
  .profile-photo-container {
    position: relative;
    display: inline-block;
    
    img {
      width: 96px;
      height: 96px;
      object-fit: cover;
      object-position: center;
      border-radius: 50%;
      border: 4px solid white;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
      background-color: #f3f4f6;
      display: block;
    }
  }
}
```

**Reason**: 
- `object-fit: cover` ensures the image fills the container without distortion
- `object-position: center` centers the image within the circular frame
- Fixed dimensions ensure consistent sizing
- Background color provides a fallback while the image loads

## How Photo Upload Works

### Upload Flow
1. User selects an image via the file input
2. Frontend validates file size (<2MB) and type (images only)
3. File is sent to backend endpoint: `POST /api/v1/worker/me/upload-profile-photo`
4. Backend saves the file to `storage/app/public/profile-photos/`
5. Backend updates the `profile_photo_path` in the database
6. Backend returns both `profile_photo_path` and `profile_photo_url`
7. Frontend updates the profile signal with cache-busted URL
8. Image displays immediately without page refresh

### Storage Setup
The Laravel storage must be properly configured:

```bash
# Create the symbolic link (if not exists)
php artisan storage:link
```

This creates a symlink from `public/storage` → `storage/app/public`, allowing web access to uploaded files.

### URL Structure
- **Database Path**: `profile-photos/TZmySEy7SY5jBiK89yB9ZiWvXWM3sV31e3myRKkA.jpg`
- **Generated URL**: `http://localhost:8000/storage/profile-photos/TZmySEy7SY5jBiK89yB9ZiWvXWM3sV31e3myRKkA.jpg`
- **Cache-Busted**: `http://localhost:8000/storage/profile-photos/TZmySEy7SY5jBiK89yB9ZiWvXWM3sV31e3myRKkA.jpg?t=1728764521234`

## Testing

### 1. Verify Storage Link Exists
```powershell
Test-Path "public/storage"
# Should return: True
```

If False, create the link:
```bash
php artisan storage:link
```

### 2. Check Uploaded Photo
```bash
# List uploaded photos
ls storage/app/public/profile-photos/

# Check if file exists for a specific path
Test-Path "storage/app/public/profile-photos/TZmySEy7SY5jBiK89yB9ZiWvXWM3sV31e3myRKkA.jpg"
```

### 3. Test Upload Flow
1. Navigate to worker profile page
2. Click on the profile photo area
3. Select an image file (<2MB)
4. Verify:
   - Success toast message appears
   - Profile photo updates immediately
   - Browser Network tab shows the new image request
   - Image URL includes `?t=` timestamp parameter

### 4. Test Database
```sql
-- Check profile photo path in database
SELECT id, user_id, profile_photo_path 
FROM worker_profiles 
WHERE profile_photo_path IS NOT NULL;
```

### 5. Test API Response
```bash
# Get worker profile
curl -X GET http://localhost:8000/api/v1/worker/me \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json"
```

Response should include:
```json
{
  "data": {
    "profile_photo_path": "profile-photos/xxx.jpg",
    "profile_photo_url": "http://localhost:8000/storage/profile-photos/xxx.jpg"
  }
}
```

## Troubleshooting

### Issue: Photo not displaying after upload
**Solutions**:
1. Check if storage link exists: `php artisan storage:link`
2. Verify file was uploaded: check `storage/app/public/profile-photos/`
3. Check file permissions (Linux/Mac): `chmod -R 755 storage/`
4. Clear browser cache: Ctrl+Shift+R (hard refresh)
5. Check console for errors: Open browser DevTools → Console

### Issue: 404 on photo URL
**Solutions**:
1. Verify storage link: `Test-Path "public/storage"`
2. Check if file exists at the path
3. Verify `.env` has correct `APP_URL`
4. Check web server can access `public/storage` directory

### Issue: Permission denied
**Solutions** (Linux/Mac):
```bash
# Fix storage permissions
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

**Solutions** (Windows):
- Ensure your web server user has read/write access to the `storage` directory
- Try running your IDE/terminal as Administrator

### Issue: Photo displays old image after upload
**Cause**: Browser caching
**Solution**: The cache-busting parameter (`?t=timestamp`) should prevent this. If it still happens:
1. Hard refresh the page (Ctrl+Shift+R)
2. Clear browser cache completely
3. Check if the timestamp parameter is being added to the URL

## Files Modified
1. `app/Http/Resources/WorkerProfileResource.php` - Fixed conditional URL return
2. `frontend/src/app/features/worker/profile/worker-profile.component.ts` - Added cache busting
3. `frontend/src/app/features/worker/profile/worker-profile.component.scss` - Added profile photo CSS

## Related Files (No Changes Needed)
- `app/Application/Services/WorkerProfileService.php` - Handles file upload
- `app/Http/Controllers/Api/V1/WorkerProfileController.php` - Returns upload response
- `frontend/src/app/core/services/worker-profile.service.ts` - API service
- `frontend/src/app/features/worker/profile/worker-profile.component.html` - Template

## Additional Notes

### Image Requirements
- **Formats**: JPG, JPEG, PNG
- **Max Size**: 2 MB
- **Recommended**: Square images (1:1 aspect ratio) work best for circular display
- **Min Resolution**: 200x200px recommended for quality

### Browser Compatibility
The solution works across all modern browsers:
- Chrome/Edge (Chromium)
- Firefox
- Safari
- Opera

### Performance
- Images are served directly from the web server (no PHP processing)
- Browser caching is maintained between uploads
- Cache-busting only applied immediately after upload
- Optimized CSS ensures smooth rendering

## Future Enhancements

Consider implementing:
1. **Image Optimization**: Resize/compress images on upload using Intervention Image
2. **CDN Integration**: Store photos on S3/CloudFlare for better performance
3. **Image Cropping**: Allow users to crop/adjust their photo before upload
4. **Multiple Sizes**: Generate thumbnail versions for different contexts
5. **Progress Indicator**: Show upload progress for larger files

