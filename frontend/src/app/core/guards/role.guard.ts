import { inject } from '@angular/core';
import { Router, CanActivateFn } from '@angular/router';
import { AuthService } from '../services/auth.service';
import { UserRole } from '../models';

export const roleGuard = (allowedRoles: string[]): CanActivateFn => {
  return (route, state) => {
    const authService = inject(AuthService);
    const router = inject(Router);

    const user = authService.currentUser();
    
    if (!user) {
      router.navigate(['/auth/login']);
      return false;
    }

    if (allowedRoles.includes(user.role)) {
      return true;
    }

    // User doesn't have required role
    router.navigate(['/unauthorized']);
    return false;
  };
};

// Specific role guards for convenience
export const workerGuard: CanActivateFn = roleGuard([UserRole.WORKER]);
export const companyGuard: CanActivateFn = roleGuard([UserRole.COMPANY_ADMIN, UserRole.HR_COMPANY]);
export const companyAdminGuard: CanActivateFn = roleGuard([UserRole.COMPANY_ADMIN]);
export const adminGuard: CanActivateFn = roleGuard([UserRole.SUPER_ADMIN]);

