import { HttpInterceptorFn, HttpErrorResponse, HttpRequest, HttpEvent } from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, throwError, timer, mergeMap, Observable, switchMap, of } from 'rxjs';
import { AuthService } from '../services/auth.service';
import { ConnectivityService } from '../services/connectivity.service';

// Track 401 errors to detect persistent session issues
let consecutive401Count = 0;
let last401Time = 0;
let isProcessing401 = false;
const DEBOUNCE_DELAY = 500; // 500ms debounce to batch multiple 401s
const MAX_CONSECUTIVE_401 = 3; // After 3 consecutive 401s, clear auth immediately (increased to allow more grace)
const LOGIN_GRACE_PERIOD = 10000; // 10 seconds grace period after login to allow cookie propagation
const RAPID_401_WINDOW = 2000; // If multiple 401s happen within 2 seconds, treat as post-login cookie propagation
const INITIAL_RETRY_DELAY = 500; // Initial delay before retrying (500ms)
const MAX_RETRY_ATTEMPTS = 10; // Maximum number of retries for grace period 401s (increased to allow more attempts)
const MAX_RETRY_DELAY = 2000; // Maximum delay between retries (2 seconds)

// Track connectivity check state to prevent infinite loops
let isCheckingConnectivity = false;
let lastConnectivityCheckTime = 0;
const CONNECTIVITY_CHECK_COOLDOWN = 5000; // 5 seconds cooldown between connectivity checks

// Helper function to get last login time
function getLastLoginTime(): number {
  try {
    const stored = localStorage.getItem('last_login_time');
    return stored ? parseInt(stored, 10) : 0;
  } catch {
    return 0;
  }
}

export const errorInterceptor: HttpInterceptorFn = (req, next) => {
  const router = inject(Router);
  const authService = inject(AuthService);
  const connectivityService = inject(ConnectivityService);
  
  const makeRequest = (request: HttpRequest<any>, attempt: number = 0): Observable<HttpEvent<any>> => {
    return next(request).pipe(
      catchError((error: HttpErrorResponse): Observable<HttpEvent<any>> => {
        let errorMessage = 'An unknown error occurred';
        
        // Check if this is a health check request - we'll suppress logging for these
        const isHealthCheckRequest = request.url.includes('/health');
        
        // Check if this is an expected 404 (active subscription endpoint when no subscription exists)
        const isExpected404 = request.url.includes('/active-subscription') && error.status === 404;

        if (error.error instanceof ErrorEvent) {
          // Client-side error
          errorMessage = `Error: ${error.error.message}`;
        } else {
          // Server-side error
          if (error.status === 0 || error.status === 500 || error.status === 502 || error.status === 503 || error.status === 504) {
            // Server is offline or unreachable
            // Check if this is already a connectivity check request to prevent infinite loops
            const now = Date.now();
            const timeSinceLastCheck = now - lastConnectivityCheckTime;
            
            // Only trigger connectivity check if:
            // 1. This is NOT a health check request itself (prevents infinite loop)
            // 2. We're not already checking connectivity
            // 3. Enough time has passed since last check (cooldown period)
            if (!isHealthCheckRequest && !isCheckingConnectivity && timeSinceLastCheck >= CONNECTIVITY_CHECK_COOLDOWN) {
              isCheckingConnectivity = true;
              lastConnectivityCheckTime = now;
              
              // Use a timeout to reset the flag even if the observable doesn't complete
              setTimeout(() => {
                isCheckingConnectivity = false;
              }, CONNECTIVITY_CHECK_COOLDOWN);
              
              connectivityService.checkConnectivity().subscribe({
                next: () => {
                  isCheckingConnectivity = false;
                },
                error: () => {
                  isCheckingConnectivity = false;
                }
              });
            } else if (isHealthCheckRequest) {
              // Health check request failed - this is expected when server is down
              // Don't log or trigger additional checks
            }
            
            errorMessage = 'Server is currently unavailable. Please try again later.';
          } else if (error.status === 401) {
            // Unauthorized - attempt token refresh before logging out
            // Skip if this is already a logout request, auth-related request, or refresh endpoint
            const isAuthEndpoint = request.url.includes('/auth/logout') || 
                                   request.url.includes('/auth/login') || 
                                   request.url.includes('/auth/register') ||
                                   request.url.includes('/auth/refresh');
            
            if (!isAuthEndpoint) {
              const now = Date.now();
              const timeSinceLast401 = now - last401Time;
              const lastLoginTime = getLastLoginTime();
              const timeSinceLogin = lastLoginTime > 0 ? now - lastLoginTime : Infinity;
              const isAuthenticated = authService.isAuthenticated();
              
              // Only retry if:
              // 1. We're within 5 seconds of login (reduced from 10 seconds)
              // 2. This is the first or second attempt
              // 3. User appears authenticated in frontend
              // This is more conservative to avoid unnecessary retries
              const SHORT_GRACE_PERIOD = 5000; // 5 seconds instead of 10
              const shouldRetry = timeSinceLogin < SHORT_GRACE_PERIOD && 
                                 isAuthenticated && 
                                 attempt < 2; // Only retry once, not 10 times
              
              if (shouldRetry) {
                const retryDelay = 1000; // 1 second delay
                
                // Retry the request once
                return timer(retryDelay).pipe(
                  mergeMap(() => {
                    return makeRequest(request, attempt + 1);
                  })
                );
              }
            
              // Reset counter if too much time has passed (new session issue)
              if (timeSinceLast401 > 5000) {
                consecutive401Count = 0;
              }
              
              consecutive401Count++;
              last401Time = now;
              
              // If we have multiple consecutive 401s, clear auth immediately without validation
              // This handles persistent session expiry issues
              if (consecutive401Count >= MAX_CONSECUTIVE_401) {
                // console.warn(`ErrorInterceptor: ${consecutive401Count} consecutive 401s detected - clearing auth immediately`);
                const isAuthenticated = authService.isAuthenticated();
                
                if (isAuthenticated) {
                  // Clear auth immediately and aggressively clean up
                  authService.clearAuth();
                  
                  // Clear all auth-related localStorage items
                  const authKeys = ['current_user', 'auth_token', 'last_login_time'];
                  authKeys.forEach(key => localStorage.removeItem(key));
                  
                  // Clear session storage
                  sessionStorage.clear();
                  
                  // Reset counter
                  consecutive401Count = 0;
                  
                  // Only redirect if we're not already on a login/register page
                  const currentUrl = router.url;
                  if (!currentUrl.includes('/auth/login') && !currentUrl.includes('/auth/register')) {
                    router.navigate(['/auth/login'], { 
                      queryParams: { 
                        reason: 'session_expired',
                        returnUrl: currentUrl 
                      } 
                    });
                  }
                }
                
                errorMessage = 'Session expired. Please login again.';
              } else if (!isProcessing401 && timeSinceLast401 > DEBOUNCE_DELAY) {
                // First 401 or enough time has passed - attempt token refresh
                isProcessing401 = true;
                
                // Only attempt refresh if user appears to be authenticated in frontend
                const isAuthenticated = authService.isAuthenticated();
                
                if (isAuthenticated) {
                  // Attempt to refresh token (will reuse existing refresh if in progress)
                  return authService.refreshToken().pipe(
                    switchMap((newToken) => {
                      // Token refreshed successfully - retry the original request
                      isProcessing401 = false;
                      consecutive401Count = 0;
                      
                      // Clone the original request with new token
                      const clonedRequest = request.clone({
                        headers: request.headers.set('Authorization', `Bearer ${newToken}`)
                      });
                      
                      // Retry the request with the new token
                      return makeRequest(clonedRequest, 0);
                    }),
                    catchError((refreshError) => {
                      // Token refresh failed - clear auth and redirect to login
                      isProcessing401 = false;
                      
                      authService.clearAuth();
                      
                      // Clear all auth-related localStorage items
                      const authKeys = ['current_user', 'auth_token', 'last_login_time'];
                      authKeys.forEach(key => localStorage.removeItem(key));
                      
                      // Clear session storage
                      sessionStorage.clear();
                      
                      // Reset counter
                      consecutive401Count = 0;
                      
                      // Only redirect if we're not already on a login/register page
                      const currentUrl = router.url;
                      if (!currentUrl.includes('/auth/login') && !currentUrl.includes('/auth/register')) {
                        router.navigate(['/auth/login'], { 
                          queryParams: { 
                            reason: 'session_expired',
                            returnUrl: currentUrl 
                          } 
                        });
                      }
                      
                      errorMessage = 'Session expired. Please login again.';
                      return throwError(() => ({ message: errorMessage, error: refreshError }));
                    })
                  );
                } else {
                  // User is not authenticated in frontend - 401 is expected
                  // console.warn('ErrorInterceptor: 401 received but user is not authenticated in frontend - skipping');
                  consecutive401Count = 0;
                  isProcessing401 = false;
                }
              } else {
                // Already processing or too soon after last 401
                // But if we're accumulating 401s, we'll clear on next one
              }
              
              errorMessage = 'Session expired. Please login again.';
            }
          } else if (error.status === 403) {
            // Forbidden
            const errorCode = (error.error as any)?.error_code;
            errorMessage = (error.error as any)?.message || 'You do not have permission to access this resource.';
            // For subscription-related limits, let calling components handle UX (disable buttons, show toasts)
            if (errorCode !== 'SUBSCRIPTION_REQUIRED' && errorCode !== 'FEATURE_LIMIT_REACHED') {
              router.navigate(['/unauthorized']);
            }
          } else if (error.status === 404) {
            // For expected 404s (like active-subscription when no subscription exists),
            // use a friendly message but still let the service handle it
            if (isExpected404) {
              errorMessage = 'No active subscription found'; // Expected case
            } else {
              errorMessage = 'Resource not found.';
            }
          } else if (error.status === 422) {
            // Validation error
            errorMessage = error.error?.message || 'Validation error occurred.';
          } else if (error.status === 500) {
            errorMessage = 'Internal server error. Please try again later.';
          } else {
            errorMessage = error.error?.message || `Error: ${error.statusText}`;
          }
        }

        // Don't log health check failures or expected 404s - they're expected
        if (!isHealthCheckRequest && !isExpected404) {
          // console.error('HTTP Error:', errorMessage, error);
        }
        return throwError(() => ({ message: errorMessage, error }));
      })
    );
  };
  
  return makeRequest(req, 0);
};

