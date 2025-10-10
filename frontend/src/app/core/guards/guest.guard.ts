import { inject } from '@angular/core';
import { Router, CanActivateFn } from '@angular/router';
import { AuthService } from '../services/auth.service';
import { UserRole } from '../models';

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
      case UserRole.SUPER_ADMIN:
        router.navigate(['/admin/dashboard']);
        break;
      case UserRole.COMPANY_ADMIN:
      case UserRole.HR_COMPANY:
        router.navigate(['/company/dashboard']);
        break;
      case UserRole.WORKER:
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

