# Google OAuth Setup Guide

This guide explains how to set up Google OAuth authentication for the Amaniya Job Platform API.

## Overview

The application now supports Google OAuth authentication in addition to traditional email/password authentication. Users can:

- Register using their Google account
- Login using their Google account
- Link their Google account to an existing account
- Unlink their Google account from their profile

## Environment Configuration

Add the following variables to your `.env` file:

```env
# Google OAuth Configuration
GOOGLE_CLIENT_ID=your_google_client_id_here
GOOGLE_CLIENT_SECRET=your_google_client_secret_here
GOOGLE_REDIRECT_URI=http://localhost:8000/api/v1/auth/google/callback
```

## Google Cloud Console Setup

1. Go to the [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select an existing one
3. Enable the Google+ API
4. Go to "Credentials" in the left sidebar
5. Click "Create Credentials" → "OAuth client ID"
6. Choose "Web application"
7. Add authorized redirect URIs:
   - For development: `http://localhost:8000/api/v1/auth/google/callback`
   - For production: `https://yourdomain.com/api/v1/auth/google/callback`
8. Copy the Client ID and Client Secret to your `.env` file

## API Endpoints

### Google OAuth Flow

#### 1. Initiate Google OAuth
```
GET /api/v1/auth/google?role=worker
GET /api/v1/auth/google?role=company_admin
```

**Parameters:**
- `role` (optional): User role for registration. Defaults to "worker". Options: "worker", "company_admin"

**Response:** Redirects to Google OAuth consent screen

#### 2. OAuth Callback
```
GET /api/v1/auth/google/callback
```

**Response:**
```json
{
  "message": "Registration successful", // or "Login successful"
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "google_id": "123456789",
    "avatar": "https://lh3.googleusercontent.com/...",
    "role": "worker",
    "created_at": "2025-01-05T22:39:27.000000Z",
    "updated_at": "2025-01-05T22:39:27.000000Z"
  },
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "token_type": "Bearer",
  "expires_in": 86400,
  "is_new_user": true
}
```

### Account Management

#### Link Google Account (Authenticated)
```
POST /api/v1/auth/google/link
Authorization: Bearer {token}
```

**Response:**
```json
{
  "message": "Google account linked successfully",
  "user": {
    // User object with updated google_id
  }
}
```

#### Unlink Google Account (Authenticated)
```
DELETE /api/v1/auth/google/unlink
Authorization: Bearer {token}
```

**Response:**
```json
{
  "message": "Google account unlinked successfully",
  "user": {
    // User object with google_id set to null
  }
}
```

## Database Changes

The following fields have been added to the `users` table:

- `google_id` (string, nullable, unique): Google user ID
- `avatar` (string, nullable): User's avatar URL from Google

## Security Features

1. **Email Verification**: Users authenticated via Google are automatically marked as email verified
2. **Account Linking Protection**: 
   - Cannot link a Google account that's already linked to another user
   - Cannot unlink Google account if user has no password set
3. **Random Password Generation**: OAuth-only users get a random password for security
4. **Role Assignment**: Users can specify their role during OAuth registration

## Usage Examples

### Frontend Integration

#### React/JavaScript Example
```javascript
// Redirect to Google OAuth
const handleGoogleAuth = (role = 'worker') => {
  window.location.href = `/api/v1/auth/google?role=${role}`;
};

// Handle OAuth callback (this happens automatically)
// The callback will redirect back to your frontend with the token
```

#### Vue.js Example
```javascript
// In your component
methods: {
  loginWithGoogle() {
    window.location.href = '/api/v1/auth/google?role=worker';
  },
  
  registerAsCompany() {
    window.location.href = '/api/v1/auth/google?role=company_admin';
  }
}
```

### Linking Existing Account
```javascript
// After user is authenticated via traditional login
const linkGoogleAccount = async () => {
  try {
    // This will redirect to Google OAuth
    window.location.href = '/api/v1/auth/google/link';
  } catch (error) {
    console.error('Failed to link Google account:', error);
  }
};
```

## Testing

1. Set up your Google OAuth credentials in `.env`
2. Run the migration: `php artisan migrate`
3. Test the OAuth flow:
   - Visit `/api/v1/auth/google?role=worker`
   - Complete Google OAuth
   - Verify user creation/login
4. Test account linking/unlinking with authenticated users

## Troubleshooting

### Common Issues

1. **"Invalid OAuth response"**: Check your Google Client ID and Secret
2. **"Redirect URI mismatch"**: Ensure the redirect URI in Google Console matches your `.env` setting
3. **"Account already linked"**: User is trying to link a Google account already linked to another user

### Debug Mode

Enable debug mode in your `.env` to see detailed error messages:
```env
APP_DEBUG=true
LOG_LEVEL=debug
```

## Production Considerations

1. Update `GOOGLE_REDIRECT_URI` to your production domain
2. Ensure HTTPS is enabled for OAuth security
3. Review Google OAuth quotas and limits
4. Consider implementing rate limiting for OAuth endpoints
5. Set up proper error handling and logging for OAuth failures
