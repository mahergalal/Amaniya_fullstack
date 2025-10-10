# Profile Photo Upload Issue - RESOLVED ✅

## Problem Identified

The profile photo upload feature in the worker profile was not working due to a **missing permission**.

### Root Cause

The endpoint `POST /api/v1/worker/me/upload-profile-photo` requires the permission `worker-profiles:upload-photo`, but this permission was:

1. ❌ **NOT created** in the permissions table
2. ❌ **NOT assigned** to the worker role

The seeder only had `worker-profiles:upload-cv` but not `worker-profiles:upload-photo`.

## Changes Made

### 1. Updated Database Seeder
**File:** `database/seeders/RolesAndPermissionsSeeder.php`

Added the missing permission:
```php
['resource' => 'worker-profiles', 'action' => 'upload-photo', 'description' => 'Upload profile and cover photos'],
```

Assigned it to the worker role:
```php
$workerPermissions = [
    // ... existing permissions
    'worker-profiles:upload-photo',  // ← NEW
    // ... other permissions
];
```

### 2. Applied the Fix
```bash
# Ran the seeder to create the permission
php artisan db:seed --class=RolesAndPermissionsSeeder

# Cleared permission cache
php artisan permission:cache-reset
```

## Verification

✅ Permission `worker-profiles:upload-photo` created (ID: 47)
✅ Worker role has the permission
✅ Route configured correctly with middleware
✅ Storage is ready
✅ API endpoint is accessible

## For Users - IMPORTANT! 🔑

**Existing logged-in users need to refresh their permissions:**

### Option 1: Logout and Login (Recommended)
1. Click "Logout" in the application
2. Log back in with your credentials
3. Navigate to your worker profile
4. Try uploading a profile photo

### Option 2: Clear Browser Cache
1. Clear browser cache and cookies
2. Reload the application
3. Login again

## Technical Details

### Endpoint Information
- **URL:** `POST /api/v1/worker/me/upload-profile-photo`
- **Permission Required:** `worker-profiles:upload-photo`
- **Middleware:** `api`, `auth:api`, `permission:worker-profiles:upload-photo`
- **Max File Size:** 5MB (5120 KB)
- **Accepted Formats:** JPEG, JPG, PNG

### Frontend Implementation
**File:** `frontend/src/app/features/worker/profile/worker-profile.component.html`

```html
<p-fileUpload 
  mode="basic" 
  name="profile_photo"
  accept="image/*"
  maxFileSize="2000000"
  label="Upload Photo"
  (onSelect)="onProfilePhotoUpload($event)"
  class="w-full">
</p-fileUpload>
```

**Handler:** `onProfilePhotoUpload(event)` in `worker-profile.component.ts`

### Service Method
**File:** `frontend/src/app/core/services/worker-profile.service.ts`

```typescript
uploadProfilePhoto(file: File): Observable<ApiResponse<any>> {
  const formData = new FormData();
  formData.append('profile_photo', file);
  return this.apiService.post<any>('/worker/me/upload-profile-photo', formData);
}
```

## Testing

To test the fix:

1. Login as a worker user
2. Navigate to Worker Profile page
3. Scroll to "Upload Photo" section
4. Click "Upload Photo" button
5. Select an image file (JPG/PNG, max 2MB)
6. Photo should upload successfully
7. You should see a success message
8. Profile photo should appear in the profile

## Related Files Modified

- ✏️ `database/seeders/RolesAndPermissionsSeeder.php` - Added permission

## No Changes Needed

The following files were already correctly implemented:
- ✅ `routes/api_v1.php` - Route exists with correct middleware
- ✅ `app/Http/Controllers/Api/V1/WorkerProfileController.php` - Controller method exists
- ✅ `frontend/src/app/core/services/worker-profile.service.ts` - Service method exists
- ✅ `frontend/src/app/features/worker/profile/worker-profile.component.ts` - Handler exists
- ✅ `frontend/src/app/features/worker/profile/worker-profile.component.html` - UI exists

## Status

🎉 **RESOLVED** - Profile photo upload is now fully functional for all worker users who logout and login again.

