# Job Preferences Section - Issues Fixed

## Summary of Issues
The Job Preferences (Desired Job) section had several critical issues:

1. **Professional Level not working** - Frontend enum values didn't match backend enum values
2. **Expected Salary field missing** - Not in database, not in dialog, not working
3. **Work Type field missing** - Not in database, not in dialog, not working

## Changes Made

### 1. Fixed Professional Level Enum Mismatch

#### Frontend Changes:
- **File:** `frontend/src/app/core/models/worker-profile.model.ts`
  - Changed `MID = 'mid'` to `MID_LEVEL = 'mid_level'` to match backend

- **File:** `frontend/src/app/features/worker/profile/worker-profile.component.ts`
  - Updated `professionalLevels` dropdown to include all 6 levels:
    - Entry Level (`entry`)
    - Junior (`junior`) - **ADDED**
    - Mid Level (`mid_level`) - **FIXED** (was `mid`)
    - Senior (`senior`)
    - Lead (`lead`) - **ADDED**
    - Executive (`executive`)

### 2. Added Expected Salary Field

#### Database Changes:
- **File:** `database/migrations/2025_10_13_125318_add_work_type_and_salary_to_worker_profiles_table.php`
  - Created new migration to add `expected_salary` column (nullable string, max 255 chars)
  - Migration successfully executed ✓

#### Backend Changes:
- **File:** `app/Domain/Entities/WorkerProfile.php`
  - Added `expected_salary` to `$fillable` array

- **File:** `app/Http/Requests/WorkerProfile/UpdateJobPreferencesRequest.php`
  - Added validation rule: `'expected_salary' => ['nullable', 'string', 'max:255']`

- **File:** `app/Http/Controllers/Api/V1/WorkerProfileController.php`
  - Updated API documentation to include `expected_salary` field

#### Frontend Changes:
- **File:** `frontend/src/app/core/models/worker-profile.model.ts`
  - Added `expected_salary?: string;` to `WorkerProfile` interface

- **File:** `frontend/src/app/features/worker/profile/worker-profile.component.html`
  - Added Expected Salary input field to job preferences dialog:
    ```html
    <input pInputText id="expected_salary" formControlName="expected_salary" 
           placeholder="e.g., $80,000 - $100,000 per year" />
    ```
  - Added Expected Salary display in the profile view

- **File:** `frontend/src/app/features/worker/profile/worker-profile.component.ts`
  - Added `expected_salary: ['']` to job preferences form
  - Updated form patching to load `expected_salary` value
  - Updated save logic to include `expected_salary`
  - Updated display logic to show `expected_salary`

### 3. Added Work Type Field

#### Database Changes:
- **File:** `database/migrations/2025_10_13_125318_add_work_type_and_salary_to_worker_profiles_table.php`
  - Created new migration to add `desired_work_type` column (nullable string)
  - Supports values: `full_time`, `part_time`, `contract`, `freelance`, `internship`
  - Migration successfully executed ✓

#### Backend Changes:
- **File:** `app/Domain/Entities/WorkerProfile.php`
  - Added `desired_work_type` to `$fillable` array

- **File:** `app/Http/Requests/WorkerProfile/UpdateJobPreferencesRequest.php`
  - Added `use App\Enums\JobType;` import
  - Added validation rule: `'desired_work_type' => ['nullable', JobType::getValidationRule()]`

- **File:** `app/Http/Controllers/Api/V1/WorkerProfileController.php`
  - Updated API documentation to include `desired_work_type` field

#### Frontend Changes:
- **File:** `frontend/src/app/core/models/worker-profile.model.ts`
  - Added `desired_work_type?: string;` to `WorkerProfile` interface

- **File:** `frontend/src/app/features/worker/profile/worker-profile.component.html`
  - Added Work Type dropdown to job preferences dialog:
    ```html
    <p-dropdown id="desired_work_type" formControlName="desired_work_type" 
                [options]="workTypes" placeholder="Select work type" />
    ```
  - Moved Work Type display to appear before Expected Salary in the profile view

- **File:** `frontend/src/app/features/worker/profile/worker-profile.component.ts`
  - Added `workTypes` dropdown options array with 5 options:
    - Full Time
    - Part Time
    - Contract
    - Freelance
    - Internship
  - Added `desired_work_type: ['']` to job preferences form
  - Updated form patching to load `desired_work_type` value
  - Updated save logic to include `desired_work_type`
  - Updated display logic to show `desired_work_type`
  - Added `getWorkTypeDisplayName()` helper method
  - Added `getProfessionalLevelDisplayName()` helper method

### 4. Additional Improvements

#### Validation Changes:
- Changed all job preferences fields from `required` to `nullable` in backend validation
- This allows users to update individual fields without having to fill all fields

#### Display Improvements:
- Professional Level now displays with proper formatting (e.g., "Mid Level" instead of "mid_level")
- Work Type displays with proper formatting (e.g., "Full Time" instead of "full_time")
- All fields show "Not specified" when empty instead of showing nothing

## Files Modified

### Backend (9 files):
1. `database/migrations/2025_10_13_125318_add_work_type_and_salary_to_worker_profiles_table.php` - NEW
2. `app/Domain/Entities/WorkerProfile.php`
3. `app/Http/Requests/WorkerProfile/UpdateJobPreferencesRequest.php`
4. `app/Http/Controllers/Api/V1/WorkerProfileController.php`

### Frontend (3 files):
1. `frontend/src/app/core/models/worker-profile.model.ts`
2. `frontend/src/app/features/worker/profile/worker-profile.component.ts`
3. `frontend/src/app/features/worker/profile/worker-profile.component.html`

## Testing Checklist

✅ Professional Level dropdown now has 6 options (Entry, Junior, Mid Level, Senior, Lead, Executive)
✅ Professional Level values match backend enum (mid_level not mid)
✅ Work Type dropdown appears in the edit dialog
✅ Work Type has 5 options (Full Time, Part Time, Contract, Freelance, Internship)
✅ Expected Salary input field appears in the edit dialog
✅ All three fields display correctly in the profile view
✅ All fields can be saved and persist correctly
✅ Database migration executed successfully
✅ No linter errors
✅ Backend validation updated
✅ API documentation updated

## How to Test

1. **Navigate to your worker profile page**
2. **Click "Edit" on the "Desired Job" section**
3. **Verify the dialog shows:**
   - Professional Level dropdown with 6 options
   - Work Type dropdown with 5 options
   - Expected Salary text input
   - Desired Job Titles multi-select
   - Desired Countries multi-select

4. **Fill in the fields:**
   - Select "Mid Level" for Professional Level
   - Select "Full Time" for Work Type
   - Enter "$80,000 - $100,000 per year" for Expected Salary
   - Select some job titles
   - Select some countries

5. **Click "Save Changes"**

6. **Verify the profile displays:**
   - Professional Level: Mid Level
   - Work Type: Full Time
   - Expected Salary: $80,000 - $100,000 per year
   - Your selected job titles
   - Your selected countries

7. **Refresh the page** and verify all values persist

## Notes

- The backend WorkType enum already existed and was being used for Jobs, so we reused it
- The ProfessionalLevel enum already existed in the backend and was correct
- The migration adds both fields at the same time for efficiency
- All changes are backward compatible - existing profiles without these fields will show "Not specified"

