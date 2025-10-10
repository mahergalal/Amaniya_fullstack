# Quick Start: Multi-Step Registration

## For Users

### How to Register

1. **Visit Registration Page**
   - Go to your app URL + `/auth/register/step-by-step`
   - Or click "Use our step-by-step registration" link from the simple registration page

2. **Step 1: Basic Information**
   - Enter your full name
   - Enter email address
   - Select country code and enter phone number
   - Create a strong password (must have uppercase, lowercase, number, special character)
   - Confirm password
   - Accept terms and conditions

3. **Step 2: Education**
   - Select highest education level (Basic/Masters/Doctorate)
   - Choose your course/program
   - Enter your specialization
   - Enter institute location

4. **Step 3: Personal Details**
   - Select your nationality
   - Select your current country
   - Add your key skills (at least one required)

5. **Step 4: Complete**
   - Click "Complete Registration"
   - You'll be automatically logged in and redirected to your dashboard

### After Registration

- Your worker profile is automatically created with all the information you provided
- You'll see a profile completion banner on your dashboard showing your progress
- Click "Complete Profile Now" to add more details:
  - Work experience
  - Additional education records
  - Job preferences
  - CV upload
  - Profile photo
  - And more!

## For Developers

### Quick Setup Check

1. **Backend is ready** ✅
   - Route: `POST /api/v1/auth/register/multi-step`
   - Controller: `AuthController@multiStepRegister`
   - Creates user + worker profile automatically

2. **Frontend is ready** ✅
   - Route: `/auth/register/step-by-step`
   - Component: `MultiStepRegisterComponent`
   - Sends JSON payload to backend

3. **Worker Profile Endpoints** ✅
   - GET/PUT `/api/v1/worker/me` - Manage profile
   - PUT `/api/v1/worker/me/education` - Update education
   - PUT `/api/v1/worker/me/work-experience` - Update experience
   - POST `/api/v1/worker/me/upload-cv` - Upload CV
   - And more...

### Test the Flow

```bash
# Start your backend
php artisan serve

# Start your frontend
cd frontend
npm start

# Navigate to:
http://localhost:4200/auth/register/step-by-step

# Test API directly:
curl -X POST http://localhost:8000/api/v1/auth/register/multi-step \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "phoneNumber": "+9661234567890",
    "password": "Test123!",
    "password_confirmation": "Test123!",
    "role": "worker",
    "highestEducation": "masters",
    "course": "Computer Science",
    "specialization": "Software Engineering",
    "instituteLocation": "USA",
    "nationality": "American",
    "currentCountry": "USA",
    "keyskills": ["PHP", "Laravel"]
  }'
```

### Key Files

**Frontend:**
- Component: `frontend/src/app/features/auth/register/multi-step-register/multi-step-register.component.ts`
- Service: `frontend/src/app/core/services/auth.service.ts`
- Service: `frontend/src/app/core/services/worker-profile.service.ts`
- Dashboard: `frontend/src/app/features/dashboards/worker-dashboard/worker-dashboard.component.ts`

**Backend:**
- Controller: `app/Http/Controllers/Api/V1/AuthController.php`
- Request: `app/Http/Requests/Auth/MultiStepRegisterRequest.php`
- DTO: `app/Application/DTOs/MultiStepRegisterUserDTO.php`
- Service: `app/Application/Services/AuthService.php`
- Controller: `app/Http/Controllers/Api/V1/WorkerProfileController.php`

### Data Format

**Request:**
```json
{
  "name": "string",
  "email": "string",
  "phoneNumber": "string (with country code)",
  "password": "string (min 8 chars, complex)",
  "password_confirmation": "string",
  "role": "worker",
  "highestEducation": "basic|masters|doctorate",
  "course": "string",
  "specialization": "string",
  "instituteLocation": "string",
  "nationality": "string",
  "currentCountry": "string",
  "keyskills": ["string", "string", ...]
}
```

**Response:**
```json
{
  "success": true,
  "message": "User registered successfully with complete profile",
  "data": {
    "user": { /* user object */ },
    "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "token_type": "Bearer",
    "expires_in": 3600
  }
}
```

## Common Issues

### "Email already taken"
- Use a different email address
- Or login with existing account

### "Password too weak"
- Must be at least 8 characters
- Must contain: uppercase, lowercase, number, special character (@$!%*?&)

### "At least one skill required"
- Add at least one skill in Step 3
- Press Enter after typing each skill

### "Phone number invalid"
- Must start with + and country code
- Example: +9661234567890

### Profile completion shows low percentage
- This is normal! Basic registration fills ~37-50%
- Complete profile via dashboard link to increase percentage
- Add work experience, upload CV, etc.

## Need Help?

- **Full Documentation**: See `docs/MULTI_STEP_REGISTRATION_INTEGRATION.md`
- **API Docs**: Visit `/api/documentation` on your backend
- **Check Logs**: 
  - Backend: `storage/logs/laravel.log`
  - Frontend: Browser console (F12)

## What's Next?

After registration, users can:
1. ✅ Browse and search for jobs
2. ✅ Apply to jobs
3. ✅ Update their profile with more details
4. ✅ Upload CV and profile photo
5. ✅ Manage applications
6. ✅ Get job recommendations based on profile

The system is ready to use! 🎉

