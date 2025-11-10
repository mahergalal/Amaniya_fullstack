# Session and Cookie Security Analysis

## Executive Summary

Your system uses a **hybrid authentication approach** combining JWT tokens with Laravel sessions. While some security measures are in place, there are **several critical security issues** that need to be addressed, particularly regarding token storage and session configuration.

---

## Current Implementation

### Backend (Laravel)

#### ✅ **Good Practices:**

1. **HttpOnly Cookies**: Enabled (`SESSION_HTTP_ONLY = true`)

    - Prevents JavaScript access to session cookies
    - Protects against XSS attacks

2. **SameSite Attribute**: Set to `'lax'`

    - Provides CSRF protection for most cases
    - Allows cookies on top-level navigations

3. **Session Driver**: Database

    - Better than file-based sessions for scalability
    - Allows session management across multiple servers

4. **JWT Blacklist**: Enabled

    - Allows token invalidation on logout
    - Prevents token reuse after logout

5. **Security Headers**: Comprehensive middleware
    - X-Content-Type-Options, X-Frame-Options, etc.
    - Good defense-in-depth approach

#### ❌ **Critical Security Issues:**

1. **JWT Tokens Stored in localStorage (Frontend)**

    - **Risk**: Vulnerable to XSS attacks
    - **Impact**: HIGH - If an attacker injects malicious JavaScript, they can steal tokens
    - **Current**: `localStorage.setItem('auth_token', token)`
    - **Recommendation**: Use httpOnly cookies for token storage

2. **Session Encryption Disabled**

    - **Risk**: Session data stored in plaintext in database
    - **Impact**: MEDIUM - If database is compromised, session data is readable
    - **Current**: `'encrypt' => env('SESSION_ENCRYPT', false)`
    - **Recommendation**: Enable session encryption: `SESSION_ENCRYPT=true`

3. **Secure Cookie Flag Not Explicitly Set**

    - **Risk**: Cookies may be sent over HTTP in production
    - **Impact**: HIGH - Tokens/sessions can be intercepted via man-in-the-middle
    - **Current**: `'secure' => env('SESSION_SECURE_COOKIE')` (NULL/defaults to auto-detect)
    - **Recommendation**: Explicitly set `SESSION_SECURE_COOKIE=true` in production

4. **No Token Refresh Mechanism**

    - **Risk**: Users must re-login when token expires
    - **Impact**: MEDIUM - Poor user experience, but refresh token endpoint exists in code
    - **Current**: Frontend doesn't implement token refresh
    - **Recommendation**: Implement automatic token refresh before expiration

5. **Mixed Authentication Strategy**

    - **Risk**: Confusion between session-based and token-based auth
    - **Impact**: LOW - Works but creates complexity
    - **Current**: Using JWT tokens but also maintaining Laravel sessions
    - **Recommendation**: Choose one approach (prefer JWT for API, sessions for web)

6. **CORS Credentials Not Configured**
    - **Risk**: Cannot use httpOnly cookies with current CORS setup
    - **Impact**: MEDIUM - Prevents using secure cookie storage
    - **Current**: `'supports_credentials' => false`
    - **Recommendation**: Set to `true` if using cookies for authentication

---

## Frontend (Angular)

#### ✅ **Good Practices:**

1. **Token Expiration Validation**: Client-side check before API calls
2. **Automatic Logout**: Clears auth on token expiration
3. **Bearer Token in Header**: Proper Authorization header usage
4. **Inactivity Timeout**: 10-minute inactivity monitoring

#### ❌ **Critical Security Issues:**

1. **localStorage for Sensitive Data**

    - **Risk**: XSS attacks can access localStorage
    - **Impact**: HIGH - Complete account compromise
    - **Current**: `localStorage.setItem('auth_token', token)`
    - **Recommendation**: Use httpOnly cookies (requires backend changes)

2. **User Data in localStorage**

    - **Risk**: Sensitive user data accessible via XSS
    - **Impact**: MEDIUM - Privacy concern
    - **Current**: `localStorage.setItem('current_user', JSON.stringify(user))`
    - **Recommendation**: Minimize stored data, use sessionStorage for non-sensitive data

3. **No Token Refresh Implementation**
    - **Risk**: Poor user experience, forced re-login
    - **Impact**: LOW - Security not directly affected
    - **Current**: Refresh endpoint exists but not used
    - **Recommendation**: Implement automatic token refresh

---

## Security Best Practices Comparison

### Current vs. Recommended

| Aspect             | Current         | Recommended             | Priority    |
| ------------------ | --------------- | ----------------------- | ----------- |
| Token Storage      | localStorage    | httpOnly Cookies        | 🔴 CRITICAL |
| Session Encryption | Disabled        | Enabled                 | 🟠 HIGH     |
| Secure Cookie Flag | Auto-detect     | Explicitly true (prod)  | 🟠 HIGH     |
| Token Refresh      | Not implemented | Automatic refresh       | 🟡 MEDIUM   |
| CORS Credentials   | false           | true (if using cookies) | 🟡 MEDIUM   |
| SameSite           | 'lax'           | 'lax' or 'strict'       | ✅ GOOD     |
| HttpOnly           | true            | true                    | ✅ GOOD     |

---

## Recommendations

### 🔴 **Critical (Implement Immediately)**

#### 1. Move JWT Tokens to httpOnly Cookies

**Backend Changes:**

```php
// In AuthController::login()
public function login(LoginRequest $request): JsonResponse
{
    // ... existing code ...

    // Set token in httpOnly cookie instead of returning in response
    $cookie = cookie(
        'auth_token',
        $result['token'],
        config('jwt.ttl'), // minutes
        '/',
        null,
        true, // secure - HTTPS only
        true, // httpOnly - no JavaScript access
        false, // raw
        'lax' // sameSite
    );

    return $this->success($data, 'Login successful')
        ->cookie($cookie);
}
```

**Frontend Changes:**

```typescript
// Remove localStorage token storage
// Tokens will be automatically sent with requests via cookies
// Update auth interceptor to not manually set Authorization header
// (Cookies are sent automatically by browser)
```

#### 2. Enable Session Encryption

**Environment File (.env):**

```env
SESSION_ENCRYPT=true
```

#### 3. Set Secure Cookie Flag for Production

**Environment File (.env):**

```env
SESSION_SECURE_COOKIE=true
```

**Or in config/session.php:**

```php
'secure' => env('SESSION_SECURE_COOKIE', app()->environment('production')),
```

### 🟠 **High Priority (Implement Soon)**

#### 4. Implement Token Refresh

**Backend:** Already has refresh endpoint, ensure it works correctly.

**Frontend:** Implement automatic refresh:

```typescript
// In auth.service.ts
refreshToken(): Observable<string> {
  return this.apiService.post<{token: string}>('/auth/refresh', {}).pipe(
    tap(response => {
      // Token will be updated in httpOnly cookie by backend
      // No need to manually store
    })
  );
}

// Check token expiration and refresh before it expires
private checkAndRefreshToken(): void {
  const token = this.getToken(); // Read from cookie (if accessible) or make API call
  if (token) {
    const payload = JSON.parse(atob(token.split('.')[1]));
    const expirationTime = payload.exp * 1000;
    const now = Date.now();
    const timeUntilExpiry = expirationTime - now;

    // Refresh if token expires in less than 5 minutes
    if (timeUntilExpiry < 5 * 60 * 1000) {
      this.refreshToken().subscribe();
    }
  }
}
```

#### 5. Update CORS Configuration

**config/cors.php:**

```php
'supports_credentials' => true, // Required for httpOnly cookies
```

**Frontend HttpClient:**

```typescript
// In api.service.ts or app.config.ts
{
    withCredentials: true;
}
```

### 🟡 **Medium Priority (Consider Implementing)**

#### 6. Implement CSRF Protection for State-Changing Operations

Since you're using JWT, CSRF is less critical, but still recommended for state-changing operations if using cookies.

#### 7. Add Token Rotation

Implement token rotation on refresh to prevent token reuse attacks.

#### 8. Session Regeneration

Regenerate session ID on login to prevent session fixation attacks.

---

## Architecture Recommendations

### Option 1: Pure JWT with httpOnly Cookies (Recommended)

**Pros:**

-   Stateless authentication
-   Scalable across servers
-   Secure token storage
-   No session storage needed

**Implementation:**

-   Store JWT in httpOnly cookie
-   Remove Laravel session usage for API
-   Use JWT for all authentication

### Option 2: Session-Based Authentication

**Pros:**

-   Built-in CSRF protection
-   Server-side session control
-   Easier token revocation

**Implementation:**

-   Use Laravel sessions
-   Remove JWT tokens
-   Use session cookies for authentication

### Option 3: Hybrid (Current, but Improved)

**Pros:**

-   Flexibility
-   Can use sessions for web, JWT for API

**Implementation:**

-   Keep current approach but fix security issues
-   Use httpOnly cookies for tokens
-   Enable session encryption
-   Set secure flags properly

---

## Testing Checklist

After implementing changes, test:

-   [ ] Tokens are stored in httpOnly cookies (not accessible via JavaScript)
-   [ ] Tokens are sent automatically with requests
-   [ ] Secure flag works in production (HTTPS only)
-   [ ] Session encryption is enabled
-   [ ] Token refresh works automatically
-   [ ] Logout properly clears cookies
-   [ ] CORS works with credentials
-   [ ] XSS attacks cannot steal tokens (test with script injection)
-   [ ] Cookies are not accessible via `document.cookie`

---

## Additional Security Considerations

1. **Content Security Policy (CSP)**

    - Your CSP allows `'unsafe-inline'` and `'unsafe-eval'`
    - Consider tightening for production
    - Use nonces or hashes instead

2. **Rate Limiting**

    - ✅ Already implemented on auth endpoints
    - Good practice, keep it

3. **Password Security**

    - Ensure passwords are hashed (Laravel does this by default)
    - Consider implementing password strength requirements

4. **HTTPS in Production**

    - Essential for secure cookies
    - Ensure all traffic is encrypted

5. **Session Timeout**
    - Current: 120 minutes
    - Consider reducing for sensitive applications
    - Implement sliding expiration

---

## Conclusion

Your current implementation has a **solid foundation** with good security headers and rate limiting. However, the **critical issue** is storing JWT tokens in localStorage, which makes them vulnerable to XSS attacks.

**Priority Actions:**

1. ✅ Move tokens to httpOnly cookies
2. ✅ Enable session encryption
3. ✅ Set secure cookie flags for production
4. ✅ Implement token refresh
5. ✅ Update CORS configuration

**Estimated Effort:** 4-8 hours for a developer familiar with the codebase.

**Security Impact:** Moving from localStorage to httpOnly cookies will significantly improve your security posture and protect against XSS attacks.
