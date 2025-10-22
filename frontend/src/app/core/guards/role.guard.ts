import { inject } from '@angular/core';
import { Router, CanActivateFn } from '@angular/router';
import { AuthService } from '../services/auth.service';
import { UserRole } from '../models';

export const roleGuard = (allowedRoles: string[]): CanActivateFn => {
  return (route, state) => {
    const authService = inject(AuthService);
    const router = inject(Router);

    const user = authService.currentUser();
    
    console.log('RoleGuard: Checking access for route:', state.url);
    console.log('RoleGuard: Allowed roles:', allowedRoles);
    console.log('RoleGuard: Current user:', user);
    console.log('RoleGuard: User role:', user?.role);
    
    if (!user) {
      console.log('RoleGuard: No user found, redirecting to login');
      router.navigate(['/auth/login']);
      return false;
    }

    if (allowedRoles.includes(user.role)) {
      console.log('RoleGuard: Access granted for role:', user.role);
      return true;
    }

    // User doesn't have required role
    console.log('RoleGuard: Access denied. User role:', user.role, 'Required roles:', allowedRoles);
    router.navigate(['/unauthorized']);
    return false;
  };
};

// Specific role guards for convenience
export const workerGuard: CanActivateFn = roleGuard([UserRole.WORKER]);
export const companyGuard: CanActivateFn = roleGuard([UserRole.COMPANY_ADMIN, UserRole.HR_COMPANY]);
export const companyAdminGuard: CanActivateFn = roleGuard([UserRole.COMPANY_ADMIN]);
export const adminGuard: CanActivateFn = roleGuard([UserRole.SUPER_ADMIN]);

