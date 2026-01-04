import { Injectable, inject } from '@angular/core';
import { CanActivate, Router, ActivatedRouteSnapshot, RouterStateSnapshot } from '@angular/router';
import { Observable, of } from 'rxjs';
import { map, catchError, switchMap } from 'rxjs/operators';
import { CompanySubscriptionService } from '../../core/services/company-subscription.service';
import { AuthService } from '../../core/services/auth.service';
import { CompanyService } from '../../core/services/company.service';
import { LanguageService } from '../../core/services/language.service';

@Injectable({
  providedIn: 'root'
})
export class CompanySubscriptionGuard implements CanActivate {
  private subscriptionService = inject(CompanySubscriptionService);
  private authService = inject(AuthService);
  private companyService = inject(CompanyService);
  private router = inject(Router);
  private languageService = inject(LanguageService);
  private cachedCompanyId: number | null = null;

  canActivate(
    route: ActivatedRouteSnapshot,
    state: RouterStateSnapshot
  ): Observable<boolean> {
    const user = this.authService.currentUser();
    
    // Allow access for super admins
    if (user?.role === 'super_admin') {
      return of(true);
    }

    // Get company ID - for company admins, fetch from API to get correct ID
    return this.getCompanyIdWithFallback().pipe(
      switchMap(companyId => {
        return this.checkSubscriptionAndProceed(companyId);
      })
    );
  }

  /**
   * Get company ID, making an API call if needed for company admins
   */
  private getCompanyIdWithFallback(): Observable<number | undefined> {
    const user = this.authService.currentUser();
    if (!user) {
      return of(undefined);
    }

    // If we have a cached company ID, use it
    if (this.cachedCompanyId) {
      return of(this.cachedCompanyId);
    }

    // If user is a company admin or HR, try to get company from API
    // This ensures we get the correct company ID even if user.company_id is wrong
    if (user.role === 'company_admin' || user.role === 'hr_company') {
      return this.companyService.getMyCompany().pipe(
        map(response => {
          if (response.success && response.data?.id) {
            this.cachedCompanyId = response.data.id;
            console.log('Guard: Fetched company ID from API:', this.cachedCompanyId, 'User had company_id:', user?.company_id);
            return this.cachedCompanyId;
          }
          // Fallback to user's company_id
          const fallbackId = user?.company?.id || user?.company_id;
          console.log('Guard: Using fallback company ID:', fallbackId);
          return fallbackId;
        }),
        catchError((error) => {
          console.error('Guard: Error fetching company from API, using user company_id:', error);
          // If API call fails, use the company_id from user object
          const fallbackId = user?.company?.id || user?.company_id;
          return of(fallbackId);
        })
      );
    }

    // For other users, return directly from user object
    const companyId = user?.company?.id || user?.company_id;
    return of(companyId);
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
        console.log('Guard: Permission check result:', { companyId, allowed, response: res });
        if (allowed) {
          return true;
        }
        console.warn('Access denied by plan limits: view_profile not allowed for company:', companyId);
        const route = this.languageService.getRouteWithLanguage('/company/products');
        this.router.navigateByUrl(route);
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
