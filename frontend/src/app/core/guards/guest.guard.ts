import { inject } from '@angular/core';
import { Router, CanActivateFn } from '@angular/router';
import { AuthService } from '../services/auth.service';

export const guestGuard: CanActivateFn = (route, state) => {
  const authService = inject(AuthService);
  const router = inject(Router);

  if (!authService.isAuthenticated()) {
    return true;
  }

  // User is already authenticated, redirect to dashboard
  const user = authService.currentUser();
  if (user) {
    switch (user.role) {
      case 'super_admin':
        router.navigate(['/admin/dashboard']);
        break;
      case 'company_admin':
      case 'hr_company':
        router.navigate(['/company/dashboard']);
        break;
      case 'worker':
        router.navigate(['/worker/dashboard']);
        break;
      default:
        router.navigate(['/']);
    }
  } else {
    router.navigate(['/']);
  }
  
  return false;
};

