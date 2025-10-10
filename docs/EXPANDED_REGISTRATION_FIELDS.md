# Expanded Multi-Step Registration Fields

## Overview

The multi-step registration has been expanded from 4 steps to 6 steps, collecting comprehensive worker profile data during registration. All requested fields have been added.

## What Was Added

### New Fields in Registration

#### Step 1: Basic Information (Updated)
**Changed:**
- Split `name` into:
  - ✅ `first_name` - Worker's first name
  - ✅ `last_name` - Worker's last name

**Added:**
- ✅ `birth_date` - Date of birth (optional)
- ✅ `gender` - Gender (male/female/other) (optional)

**Existing:**
- Email
- Phone (country code + number)
- Password & confirmation
- Terms agreement

#### Step 2: Education (Unchanged)
- Highest Education Level
- Course/Program
- Specialization
- Institute Location

#### Step 3: Work Experience (NEW)
- ✅ `experience` - Years of professional experience (integer)
- ✅ `work_experience` - Array of work experiences with:
  - `company` - Company name
  - `position` - Job title/position
  - `location` - Work location
  - `start_date` - Start date
  - `end_date` - End date (optional if current)
  - `current` - Boolean indicating if currently working
  - `description` - Job description

#### Step 4: Personal Details (Updated)
**Existing:**
- Nationality
- Current Country
- Key Skills (array)

**Added:**
- ✅ `interests` - Array of personal/professional interests
- ✅ `bio` - Professional biography (max 500 characters)

#### Step 5: Job Preferences (NEW)
- ✅ `desired_job_titles` - Array of preferred job titles
- ✅ `desired_countries` - Array of preferred work countries

#### Step 6: Profile Photo (Unchanged)
- Profile photo upload (optional, to be implemented)

## Database Schema

All fields are saved to the `worker_profiles` table:

```sql
-- Personal Information
first_name VARCHAR(255)
last_name VARCHAR(255)
birth_date DATE
gender VARCHAR(50)
phone_number VARCHAR(20)
phone_country_code VARCHAR(5)
nationality VARCHAR(255)
current_country VARCHAR(255)
bio TEXT

-- Education
education VARCHAR(255)  -- existing
highest_education VARCHAR(255)
course VARCHAR(255)
specialization VARCHAR(255)
institute_location VARCHAR(255)
education_records JSON  -- array of detailed education history

-- Work Experience
experience INTEGER  -- years
work_experiences JSON  -- array of work history

-- Skills & Interests
skills JSON  -- existing
keyskills JSON
interests JSON

-- Job Preferences
desired_professional_level VARCHAR(255)
desired_job_titles JSON
desired_countries JSON

-- Files
cv_path VARCHAR(255)
profile_photo_path VARCHAR(255)
cover_photo_path VARCHAR(255)
```

## Frontend Changes

### File: `multi-step-register.component.ts`

1. **Updated Registration Data Interface**
```typescript
export interface RegistrationData {
  // Step 1: Basic Info
  first_name: string;
  last_name: string;
  email: string;
  phoneCountryCode: string;
  phoneNumber: string;
  password: string;
  password_confirmation: string;
  birth_date?: Date;
  gender?: string;
  agreeToTerms: boolean;
  
  // Step 2: Education
  highestEducation: string;
  course: string;
  specialization: string;
  instituteLocation: string;
  education_records?: EducationRecord[];
  
  // Step 3: Work Experience
  experience?: number;
  work_experience?: WorkExperience[];
  
  // Step 4: Personal Details
  nationality: string;
  currentCountry: string;
  keyskills: string[];
  interests?: string[];
  bio?: string;
  
  // Step 5: Job Preferences
  desired_job_titles?: string[];
  desired_countries?: string[];
  
  // Step 6: Profile Photo
  profilePhoto?: File;
}
```

2. **Updated Total Steps**
```typescript
totalSteps = 6;  // Changed from 4
```

3. **Added New Form Groups**
```typescript
step1Form!: FormGroup;  // Updated with new fields
step2Form!: FormGroup;  // Unchanged
step3Form!: FormGroup;  // NEW: Work Experience
step4Form!: FormGroup;  // Updated: Personal Details
step5Form!: FormGroup;  // NEW: Job Preferences
```

4. **New PrimeNG Imports**
```typescript
import { CalendarModule } from 'primeng/calendar';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { InputNumberModule } from 'primeng/inputnumber';
```

5. **Updated Registration Payload**
```typescript
const registrationPayload = {
  first_name: this.registrationData.first_name!,
  last_name: this.registrationData.last_name!,
  birth_date: birthDateFormatted,
  gender: this.registrationData.gender || null,
  education_records: this.registrationData.education_records || [],
  experience: this.registrationData.experience || 0,
  work_experience: this.registrationData.work_experience || [],
  interests: this.registrationData.interests || [],
  bio: this.registrationData.bio || null,
  desired_job_titles: this.registrationData.desired_job_titles || [],
  desired_countries: this.registrationData.desired_countries || [],
  // ... other fields
};
```

## Backend Changes

### File: `MultiStepRegisterRequest.php`

Added validation rules for all new fields:

```php
'first_name' => ['required', 'string', 'max:255', 'min:2'],
'last_name' => ['required', 'string', 'max:255', 'min:2'],
'birth_date' => ['nullable', 'date', 'before:today'],
'gender' => ['nullable', 'string', 'in:male,female,other'],

// Education records
'education_records' => ['nullable', 'array'],
'education_records.*.institution' => ['required', 'string', 'max:255'],
'education_records.*.degree' => ['required', 'string', 'max:255'],
// ...more education validation

// Work experience
'experience' => ['nullable', 'integer', 'min:0', 'max:50'],
'work_experience' => ['nullable', 'array'],
'work_experience.*.company' => ['required', 'string', 'max:255'],
'work_experience.*.position' => ['required', 'string', 'max:255'],
// ...more work experience validation

// Personal
'interests' => ['nullable', 'array'],
'interests.*' => ['string', 'max:100'],
'bio' => ['nullable', 'string', 'max:500'],

// Job Preferences
'desired_job_titles' => ['nullable', 'array'],
'desired_job_titles.*' => ['string', 'max:255'],
'desired_countries' => ['nullable', 'array'],
'desired_countries.*' => ['string', 'max:255'],
```

### File: `MultiStepRegisterUserDTO.php`

1. **Updated Constructor**
```php
public function __construct(
    public readonly string $first_name,
    public readonly string $last_name,
    public readonly ?string $birth_date = null,
    public readonly ?string $gender = null,
    public readonly ?array $education_records = null,
    public readonly ?int $experience = null,
    public readonly ?array $work_experience = null,
    public readonly ?array $interests = null,
    public readonly ?string $bio = null,
    public readonly ?array $desired_job_titles = null,
    public readonly ?array $desired_countries = null,
    // ... other fields
) {}
```

2. **Updated toWorkerProfileArray()**
```php
public function toWorkerProfileArray(): array
{
    return [
        'first_name' => $this->first_name,
        'last_name' => $this->last_name,
        'birth_date' => $this->birth_date,
        'gender' => $this->gender,
        'phone_number' => $this->phoneNumber,
        'phone_country_code' => $this->phoneCountryCode,
        'education_records' => $this->education_records,
        'experience' => $this->experience,
        'work_experiences' => $this->work_experience,
        'interests' => $this->interests,
        'bio' => $this->bio,
        'desired_job_titles' => $this->desired_job_titles,
        'desired_countries' => $this->desired_countries,
        // ... existing fields
    ];
}
```

## Registration Flow

```
Step 1: Basic Info
├─ First Name, Last Name
├─ Email, Phone
├─ Birth Date, Gender (optional)
└─ Password, Terms

Step 2: Education
├─ Highest Education Level
├─ Course/Program
├─ Specialization
├─ Institute Location
└─ (Optional: Add detailed education records)

Step 3: Work Experience (NEW)
├─ Years of Experience
└─ (Optional: Add work history)

Step 4: Personal Details
├─ Nationality
├─ Current Country
├─ Key Skills
├─ Interests (optional)
└─ Bio (optional)

Step 5: Job Preferences (NEW)
├─ Desired Job Titles (optional)
└─ Desired Countries (optional)

Step 6: Profile Photo
└─ Upload photo (optional)
```

## Data Sent to Backend

```json
{
  "first_name": "John",
  "last_name": "Doe",
  "email": "john@example.com",
  "phoneNumber": "+966123456789",
  "password": "Password123!",
  "password_confirmation": "Password123!",
  "birth_date": "1990-01-15",
  "gender": "male",
  "role": "worker",
  
  "highestEducation": "masters",
  "course": "Computer Science",
  "specialization": "Software Engineering",
  "instituteLocation": "USA",
  "education_records": [
    {
      "institution": "MIT",
      "degree": "Master of Science",
      "field_of_study": "Computer Science",
      "start_date": "2015-09-01",
      "end_date": "2017-06-01",
      "description": "Focus on AI and Machine Learning"
    }
  ],
  
  "experience": 5,
  "work_experience": [
    {
      "company": "Tech Corp",
      "position": "Senior Developer",
      "location": "San Francisco, CA",
      "start_date": "2018-01-01",
      "end_date": "2023-12-31",
      "current": false,
      "description": "Led development team..."
    }
  ],
  
  "nationality": "American",
  "currentCountry": "Saudi Arabia",
  "keyskills": ["PHP", "Laravel", "JavaScript", "React"],
  "interests": ["Machine Learning", "Cloud Computing"],
  "bio": "Experienced software engineer with passion for...",
  
  "desired_job_titles": ["Senior Developer", "Tech Lead"],
  "desired_countries": ["Saudi Arabia", "UAE", "Qatar"]
}
```

## API Response

```json
{
  "success": true,
  "message": "User registered successfully with complete profile",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "role": "worker"
    },
    "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "token_type": "Bearer",
    "expires_in": 3600
  }
}
```

## Benefits

### For Users:
✅ **Complete profile from start** - No need to fill details later
✅ **Better job matching** - More data = better recommendations
✅ **Professional presence** - Comprehensive profile looks more credible
✅ **Optional fields** - Can skip non-essential info

### For System:
✅ **Rich data** - Better for job matching algorithms
✅ **Higher completion rates** - Collected upfront
✅ **Better analytics** - More user insights
✅ **Competitive advantage** - More detailed than most platforms

## Required vs Optional Fields

### Required Fields:
- First Name ✅
- Last Name ✅
- Email ✅
- Phone Number ✅
- Password ✅
- Highest Education ✅
- Course ✅
- Specialization ✅
- Institute Location ✅
- Nationality ✅
- Current Country ✅
- At least one Key Skill ✅

### Optional Fields:
- Birth Date
- Gender
- Detailed Education Records
- Years of Experience
- Work History
- Interests
- Bio
- Desired Job Titles
- Desired Countries
- Profile Photo

## Testing

### Manual Testing:
1. Navigate to `/auth/register/step-by-step`
2. Fill Step 1 with first name, last name, birth date, gender
3. Fill Step 2 with education details
4. Add work experience in Step 3 (or skip)
5. Fill Step 4 with nationality, country, skills, interests, bio
6. Add job preferences in Step 5 (or skip)
7. Upload photo in Step 6 (or skip)
8. Submit and verify profile created

### API Testing:
```bash
curl -X POST http://localhost/api/v1/auth/register/multi-step \
  -H "Content-Type: application/json" \
  -d '{
    "first_name": "John",
    "last_name": "Doe",
    "email": "john@example.com",
    "phoneNumber": "+966123456789",
    "password": "Test123!",
    "password_confirmation": "Test123!",
    "birth_date": "1990-01-15",
    "gender": "male",
    "role": "worker",
    "highestEducation": "masters",
    "course": "Computer Science",
    "specialization": "Software Engineering",
    "instituteLocation": "USA",
    "experience": 5,
    "nationality": "American",
    "currentCountry": "Saudi Arabia",
    "keyskills": ["PHP", "Laravel"],
    "interests": ["AI", "Cloud"],
    "bio": "Experienced developer",
    "desired_job_titles": ["Developer", "Engineer"],
    "desired_countries": ["Saudi Arabia", "UAE"]
  }'
```

## Files Modified

### Frontend:
1. ✅ `frontend/src/app/features/auth/register/multi-step-register/multi-step-register.component.ts`
   - Updated interfaces
   - Added new form groups
   - Updated validation
   - Updated registration payload

### Backend:
2. ✅ `app/Http/Requests/Auth/MultiStepRegisterRequest.php`
   - Added validation for all new fields
   - Added nested validation for arrays

3. ✅ `app/Application/DTOs/MultiStepRegisterUserDTO.php`
   - Added new properties
   - Updated `fromArray()` method
   - Updated `toWorkerProfileArray()` method

### Database:
4. ✅ Migrations already exist with all required columns
   - `2025_10_04_173322_add_comprehensive_profile_fields_to_worker_profiles_table.php`
   - `2025_10_09_222513_add_registration_fields_to_worker_profiles_table.php`

## Next Steps

### To Complete the Implementation:

1. **Update HTML Template** (frontend/src/app/features/auth/register/multi-step-register/multi-step-register.component.html)
   - Add form fields for Step 1 (birth_date, gender)
   - Create Step 3 template (work experience)
   - Update Step 4 template (add interests, bio)
   - Create Step 5 template (job preferences)

2. **Add Dynamic Forms**
   - Add/remove education records
   - Add/remove work experiences
   - Better UX for array fields

3. **Profile Photo Upload**
   - Implement file upload in Step 6
   - Handle file storage on backend
   - Update profile with photo path

4. **Validation Messages**
   - Update error messages for new fields
   - Add helpful hints for complex fields

5. **Testing**
   - Test all field combinations
   - Test validation rules
   - Test with edge cases

## Summary

✅ All requested fields have been added to the registration:
- first_name, last_name
- birth_date, gender
- phone_number (already had via user table)
- education_records
- experience, work_experience
- interests, bio
- desired_job_titles, desired_countries
- profile_photo_path (structure ready, upload to be implemented)

The backend is fully ready to accept and store all these fields. The frontend TypeScript logic is complete. The HTML template needs to be updated with the actual form fields for users to fill in.

