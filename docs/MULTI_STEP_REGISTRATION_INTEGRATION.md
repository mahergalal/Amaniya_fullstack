# Multi-Step Registration Integration with Worker Profiles

## Overview

The multi-step registration flow has been successfully integrated with the Worker Profile endpoints. This allows new workers to create a complete profile during the registration process, which includes education, personal information, and skills.

## Flow Diagram

```
User Registration → Create User Account → Create Worker Profile → Redirect to Dashboard
```

## Frontend Implementation

### Registration Component
- **Location**: `frontend/src/app/features/auth/register/multi-step-register/multi-step-register.component.ts`
- **Route**: `/auth/register/step-by-step`

### Registration Steps

#### Step 1: Basic Information
- Full Name
- Email Address
- Phone Number (Country Code + Number)
- Password (with validation)
- Terms & Conditions Agreement

#### Step 2: Education Information
- Highest Education Level (Basic/Masters/Doctorate)
- Course/Program
- Specialization
- Institute Location

#### Step 3: Personal Details
- Nationality
- Current Country
- Key Skills (array of skills)

#### Step 4: Profile Photo (Optional - Future Enhancement)
- Upload profile photo

### Data Submission

The frontend sends the registration data as a JSON payload to `/api/v1/auth/register/multi-step`:

```typescript
{
  name: string;
  email: string;
  phoneNumber: string; // Full phone number with country code
  password: string;
  password_confirmation: string;
  role: 'worker';
  
  // Education
  highestEducation: 'basic' | 'masters' | 'doctorate';
  course: string;
  specialization: string;
  instituteLocation: string;
  
  // Personal
  nationality: string;
  currentCountry: string;
  keyskills: string[];
}
```

## Backend Implementation

### API Endpoint
- **Route**: `POST /api/v1/auth/register/multi-step`
- **Controller**: `AuthController@multiStepRegister`
- **Request Validation**: `MultiStepRegisterRequest`

### Process Flow

1. **Validation** (`MultiStepRegisterRequest`)
   - Validates all required fields
   - Checks email uniqueness
   - Validates password strength
   - Validates phone number format

2. **User Creation** (`AuthService@multiStepRegister`)
   - Creates user account with basic info
   - Assigns 'worker' role
   - Hashes password

3. **Worker Profile Creation**
   - Automatically creates worker profile
   - Populates profile with:
     - Nationality
     - Current country
     - Education information (highest_education, course, specialization, institute_location)
     - Key skills

4. **Token Generation**
   - Generates JWT token
   - Returns user data and token

### Database Schema

#### Users Table
- `id`
- `name`
- `email`
- `password`
- `role`
- `phone_number`
- `phone_country_code`

#### Worker Profiles Table
- `id`
- `user_id` (foreign key)
- `nationality`
- `current_country`
- `education`
- `highest_education`
- `course`
- `specialization`
- `institute_location`
- `keyskills` (JSON array)
- `skills` (JSON array)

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
      "role": "worker",
      "phone_number": "1234567890",
      "phone_country_code": "+966"
    },
    "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "token_type": "Bearer",
    "expires_in": 3600
  }
}
```

## Worker Profile Endpoints

After registration, the worker can manage their profile using these endpoints:

### Get My Profile
```
GET /api/v1/worker/me
Authorization: Bearer {token}
```

### Update My Profile
```
PUT /api/v1/worker/me
Authorization: Bearer {token}
Content-Type: application/json

{
  "nationality": "American",
  "education": "Master's Degree",
  "experience": 5,
  "skills": ["PHP", "Laravel", "JavaScript"],
  "interests": ["Web Development", "Cloud Computing"]
}
```

### Update Profile Sections

#### Personal Information
```
PUT /api/v1/worker/me/personal-information
```

#### Education
```
PUT /api/v1/worker/me/education
```

#### Work Experience
```
PUT /api/v1/worker/me/work-experience
```

#### Job Preferences
```
PUT /api/v1/worker/me/job-preferences
```

### Upload Files

#### CV Upload
```
POST /api/v1/worker/me/upload-cv
Content-Type: multipart/form-data

cv: file
```

#### Profile Photo
```
POST /api/v1/worker/me/upload-profile-photo
Content-Type: multipart/form-data

profile_photo: file
```

#### Cover Photo
```
POST /api/v1/worker/me/upload-cover-photo
Content-Type: multipart/form-data

cover_photo: file
```

### Skills Management

#### Add Skill
```
POST /api/v1/worker/me/skills
Content-Type: application/json

{
  "skill": "React"
}
```

#### Remove Skill
```
DELETE /api/v1/worker/me/skills
Content-Type: application/json

{
  "skill": "React"
}
```

## Navigation

Users can access the multi-step registration from:

1. **Direct URL**: `/auth/register/step-by-step`
2. **From Simple Registration Page**: Link at the bottom - "Use our step-by-step registration"

## Authentication Flow

1. User completes multi-step registration
2. Backend creates user account + worker profile
3. Backend returns JWT token
4. Frontend stores token in localStorage
5. Frontend sets current user in AuthService
6. Frontend redirects to `/worker/dashboard`

## Future Enhancements

### Profile Photo Upload
Currently commented out in the code. To implement:

1. Update `MultiStepRegisterRequest` to accept file uploads
2. Handle file upload in `AuthService@multiStepRegister`
3. Store file in storage and update profile_photo_path

### Profile Completion for Simple Registration
For users who registered with the simple form, add a "Complete Profile" flow that:

1. Detects incomplete worker profiles
2. Shows a profile completion wizard
3. Uses the same Worker Profile endpoints to update profile sections

### Email Verification
Add email verification step before allowing profile completion.

## Testing

### Manual Testing Steps

1. Navigate to `/auth/register/step-by-step`
2. Fill in Step 1 (Basic Info) and click "Next"
3. Fill in Step 2 (Education) and click "Next"
4. Fill in Step 3 (Personal Details) and click "Complete Registration"
5. Verify redirect to `/worker/dashboard`
6. Check that user is logged in
7. Navigate to `/worker/profile` to view complete profile

### API Testing

```bash
# Multi-step registration
curl -X POST http://localhost/api/v1/auth/register/multi-step \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "phoneNumber": "+9661234567890",
    "password": "Password123!",
    "password_confirmation": "Password123!",
    "role": "worker",
    "highestEducation": "masters",
    "course": "Bachelor of Computer Science",
    "specialization": "Software Engineering",
    "instituteLocation": "United States",
    "nationality": "American",
    "currentCountry": "United States",
    "keyskills": ["PHP", "Laravel", "JavaScript"]
  }'

# Get profile (using token from registration)
curl -X GET http://localhost/api/v1/worker/me \
  -H "Authorization: Bearer {token}"
```

## Error Handling

### Validation Errors
- Returns 422 status code
- Includes field-specific error messages

### Example Error Response
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": ["The email has already been taken."],
    "password": ["Password must contain uppercase, lowercase, number, and special character"],
    "keyskills": ["At least one key skill is required"]
  }
}
```

## Security Considerations

1. **Password Security**: Passwords are hashed using bcrypt
2. **JWT Tokens**: Tokens expire after configured TTL
3. **Email Uniqueness**: Email addresses must be unique
4. **Input Validation**: All inputs are validated on both frontend and backend
5. **Role Assignment**: Role is fixed to 'worker' during registration
6. **Authorization**: Profile endpoints require valid JWT token

## Maintenance

### Adding New Profile Fields

1. Add field to `MultiStepRegisterRequest` validation rules
2. Add field to `MultiStepRegisterUserDTO`
3. Update `MultiStepRegisterUserDTO@toWorkerProfileArray()`
4. Add field to frontend registration form
5. Update migration and database schema

### Updating Validation Rules

Update validation in:
- `app/Http/Requests/Auth/MultiStepRegisterRequest.php`
- Frontend form validators in `multi-step-register.component.ts`

## Support

For issues or questions:
- Check API documentation at `/api/documentation`
- Review error logs in `storage/logs/laravel.log`
- Check browser console for frontend errors

