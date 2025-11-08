import { Injectable, inject } from '@angular/core';
import { CanActivate, Router, ActivatedRouteSnapshot, RouterStateSnapshot } from '@angular/router';
import { Observable, of } from 'rxjs';
import { map, catchError, switchMap } from 'rxjs/operators';
import { CompanySubscriptionService } from '../../core/services/company-subscription.service';
import { AuthService } from '../../core/services/auth.service';

@Injectable({
  providedIn: 'root'
})
export class CompanySubscriptionGuard implements CanActivate {
  private subscriptionService = inject(CompanySubscriptionService);
  private authService = inject(AuthService);
  private router = inject(Router);

  canActivate(
    route: ActivatedRouteSnapshot,
    state: RouterStateSnapshot
  ): Observable<boolean> {
    const user = this.authService.currentUser();
    
    // Allow access for super admins
    if (user?.role === 'super_admin') {
      return of(true);
    }

    // Get company ID from user (check both company_id field and company object)
    let companyId = user?.company?.id || user?.company_id;
    
    // If company_id is missing, try to fetch fresh user data from API
    if (!companyId && user) {
      return this.authService.getCurrentUser().pipe(
        switchMap((response: any) => {
          const freshUser = response?.data?.user || response?.user;
          if (freshUser) {
            // Update the current user with fresh data
            this.authService.currentUser.set(freshUser);
            companyId = freshUser.company?.id || freshUser.company_id;
          }
          
          return this.checkSubscriptionAndProceed(companyId);
        }),
        catchError(error => {
          console.error('Failed to fetch user data:', error);
          this.router.navigate(['/company/dashboard']);
          return of(false);
        })
      );
    }
    
    return this.checkSubscriptionAndProceed(companyId);
  }

  private checkSubscriptionAndProceed(companyId: number | undefined): Observable<boolean> {
    // Check if user has a company
    if (!companyId) {
      console.warn('Access Denied: User must be associated with a company');
      this.router.navigate(['/company/dashboard']);
      return of(false);
    }

    // Check permission to view profiles (reflects actual limits for Demo/other plans)
    return this.subscriptionService.checkCompanyPermission(companyId, { action: 'view_profile' }).pipe(
      map((res: any) => {
        const allowed = !!res?.data?.can_perform;
        if (allowed) {
          return true;
        }
        console.warn('Access denied by plan limits: view_profile not allowed');
        this.router.navigate(['/company/subscription']);
        return false;
      }),
      catchError(error => {
        console.error('Permission check failed, allowing access and deferring to backend:', error);
        // Fail-open: allow navigation; backend endpoints still enforce limits
        return of(true);
      })
    );
  }
}
