import { HttpInterceptorFn } from '@angular/common/http';
import { timeout, catchError } from 'rxjs/operators';
import { throwError, TimeoutError } from 'rxjs';

// Default timeout: 30 seconds (30000ms)
const DEFAULT_TIMEOUT = 30000;

export const timeoutInterceptor: HttpInterceptorFn = (req, next) => {
  // Skip timeout for health checks (they have their own timeout)
  if (req.url.includes('/health')) {
    return next(req);
  }
  
  return next(req).pipe(
    timeout(DEFAULT_TIMEOUT),
    catchError((error) => {
      if (error instanceof TimeoutError) {
        // Convert timeout error to HttpErrorResponse-like object
        return throwError(() => ({
          message: 'Request timeout. The server took too long to respond.',
          error: {
            status: 0,
            statusText: 'Request timeout',
            message: 'Request timeout. Please try again.'
          }
        }));
      }
      return throwError(() => error);
    })
  );
};

