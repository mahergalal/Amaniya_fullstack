import { HttpInterceptorFn, HttpErrorResponse } from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, throwError } from 'rxjs';
import { AuthService } from '../services/auth.service';
import { ConnectivityService } from '../services/connectivity.service';

export const errorInterceptor: HttpInterceptorFn = (req, next) => {
  const router = inject(Router);
  const authService = inject(AuthService);
  const connectivityService = inject(ConnectivityService);

  return next(req).pipe(
    catchError((error: HttpErrorResponse) => {
      let errorMessage = 'An unknown error occurred';

      if (error.error instanceof ErrorEvent) {
        // Client-side error
        errorMessage = `Error: ${error.error.message}`;
      } else {
        // Server-side error
        if (error.status === 0 || error.status === 500 || error.status === 502 || error.status === 503 || error.status === 504) {
          // Server is offline or unreachable
          console.warn('ErrorInterceptor: Server connectivity issue detected:', error.status);
          connectivityService.checkConnectivity().subscribe();
          errorMessage = 'Server is currently unavailable. Please try again later.';
        } else if (error.status === 401) {
          // Unauthorized - clear auth and redirect to login
          // Skip if this is already a logout request or auth-related request to avoid infinite loop
          if (!req.url.includes('/auth/logout') && !req.url.includes('/auth/login') && !req.url.includes('/auth/register')) {
            console.log('ErrorInterceptor: 401 Unauthorized - clearing auth and redirecting to login');
            authService.clearAuth();
            router.navigate(['/auth/login']);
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
          errorMessage = 'Resource not found.';
        } else if (error.status === 422) {
          // Validation error
          errorMessage = error.error?.message || 'Validation error occurred.';
        } else if (error.status === 500) {
          errorMessage = 'Internal server error. Please try again later.';
        } else {
          errorMessage = error.error?.message || `Error: ${error.statusText}`;
        }
      }

      console.error('HTTP Error:', errorMessage, error);
      return throwError(() => ({ message: errorMessage, error }));
    })
  );
};

