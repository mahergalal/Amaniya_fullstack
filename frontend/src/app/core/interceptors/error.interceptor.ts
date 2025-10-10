import { HttpInterceptorFn, HttpErrorResponse } from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, throwError } from 'rxjs';
import { AuthService } from '../services/auth.service';

export const errorInterceptor: HttpInterceptorFn = (req, next) => {
  const router = inject(Router);
  const authService = inject(AuthService);

  return next(req).pipe(
    catchError((error: HttpErrorResponse) => {
      let errorMessage = 'An unknown error occurred';

      if (error.error instanceof ErrorEvent) {
        // Client-side error
        errorMessage = `Error: ${error.error.message}`;
      } else {
        // Server-side error
        if (error.status === 401) {
          // Unauthorized - clear auth and redirect to login
          // Skip if this is already a logout request to avoid infinite loop
          if (!req.url.includes('/auth/logout')) {
            authService.logout().subscribe();
            router.navigate(['/auth/login']);
            errorMessage = 'Session expired. Please login again.';
          }
        } else if (error.status === 403) {
          // Forbidden
          errorMessage = 'You do not have permission to access this resource.';
          router.navigate(['/unauthorized']);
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

