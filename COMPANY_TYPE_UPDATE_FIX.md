# Company Type Update Fix

## Problem
When updating the company type in the company profile page, the changes weren't being saved. After updating to "Corporate", the API would return "Educational Institution" instead, and after page refresh it would show "Not Mentioned".

## Root Cause
The issue had two main causes:

1. **Backend DTO Missing Fields**: The `UpdateCompanyDTO` was missing all the new fields that were added to the companies table (like `company_type`, `city`, `country`, `contact_email`, etc.). This meant when the frontend sent `company_type: 'corporate'`, the backend was ignoring it completely.

2. **API Response Format Inconsistency**: The `CompanyResource` was returning only human-readable labels (like "Corporate", "Educational Institution") instead of the enum values (like "corporate", "educational"). This caused confusion in the frontend about when to convert between labels and values.

## Solution

### Backend Changes

1. **Updated `app/Application/DTOs/UpdateCompanyDTO.php`**
   - Added all missing fields: `companyType`, `city`, `country`, `address`, `postalCode`, `contactPersonName`, `contactPersonDesignation`, `contactPhone`, `contactEmail`, `websiteUrl`
   - Now the DTO properly handles all company update fields

2. **Updated `app/Http/Resources/CompanyResource.php`**
   - Changed to return enum values directly:
     - `company_type` → returns the enum value (e.g., "corporate")
     - `company_type_label` → returns the human-readable label (e.g., "Corporate")
     - `country` → returns the enum value (e.g., "uae")
     - `country_label` → returns the human-readable label (e.g., "United Arab Emirates")
   - This provides both formats for frontend flexibility

### Frontend Changes

1. **Updated `frontend/src/app/features/company/profile/company-profile.component.ts`**
   - Removed complex label-to-value conversion logic
   - Now uses `company_type` value directly from API response
   - Simplified the `saveProfile()` method to just rename `type` → `company_type` for API
   - Simplified `updateFormWithResponseData()` to work with enum values directly

2. **Updated `frontend/src/app/features/company/profile/dialogs/edit-identity-dialog.component.ts`**
   - Removed complex conversion logic that tried to detect labels vs values
   - Simplified to just rename `type` → `company_type` before sending to API
   - Form now consistently works with enum values

3. **Updated `frontend/src/app/features/company/profile/dialogs/edit-location-dialog.component.ts`**
   - Removed unnecessary country label-to-value conversion
   - Form already stores enum values from dropdown selections

## How It Works Now

### Data Flow
1. **Initial Load**: API returns `{ company_type: "corporate", company_type_label: "Corporate" }`
2. **Form Display**: Form stores and displays using enum value `"corporate"`
3. **User Edit**: Dropdown uses enum values `{ value: 'corporate', label: 'Corporate' }`
4. **Save**: Frontend sends `{ company_type: "corporate" }` to API
5. **Update**: Backend properly receives and saves the enum value
6. **Response**: API returns updated data with `{ company_type: "corporate", company_type_label: "Corporate" }`
7. **Form Update**: Form updates directly with the enum value

### Benefits
- ✅ No more complex conversion logic
- ✅ Consistent use of enum values throughout the form
- ✅ Updates are properly saved to database
- ✅ Both enum values and labels available in API responses
- ✅ Type-safe and predictable data flow

## Testing
After these changes:
1. Update company type to "Corporate" → should save successfully
2. Refresh page → should show "Corporate" 
3. Update to any other type → should save and display correctly
4. All edit dialogs → should work with proper enum values

## Files Changed
- `app/Application/DTOs/UpdateCompanyDTO.php`
- `app/Http/Resources/CompanyResource.php`
- `frontend/src/app/features/company/profile/company-profile.component.ts`
- `frontend/src/app/features/company/profile/dialogs/edit-identity-dialog.component.ts`
- `frontend/src/app/features/company/profile/dialogs/edit-location-dialog.component.ts`

