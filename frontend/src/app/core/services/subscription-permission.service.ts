import { Injectable, inject } from '@angular/core';
import { Observable, of } from 'rxjs';
import { map, catchError, switchMap } from 'rxjs/operators';
import { CompanySubscriptionService } from './company-subscription.service';
import { AuthService } from './auth.service';
import { CompanyService } from './company.service';
import { ApiService } from './api.service';

@Injectable({
  providedIn: 'root'
})
export class SubscriptionPermissionService {
  private subscriptionService = inject(CompanySubscriptionService);
  private authService = inject(AuthService);
  private companyService = inject(CompanyService);
  private apiService = inject(ApiService);
  private cachedCompanyId: number | null = null;

  private getCompanyId(): number | undefined {
    const user = this.authService.currentUser();
    if (!user) {
      return undefined;
    }

    // For company admins, the company_id on the user might be wrong
    // Try to get it from the company relationship or make an API call
    let companyId = user?.company?.id || user?.company_id;
    
    console.log('SubscriptionPermissionService.getCompanyId:', { 
      userId: user?.id, 
      companyId, 
      userCompany: user?.company,
      userCompanyId: user?.company_id,
      role: user?.role
    });

    // If we have a cached company ID, use it
    if (this.cachedCompanyId) {
      return this.cachedCompanyId;
    }

    return companyId;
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
            console.log('Fetched company ID from API:', this.cachedCompanyId, 'User had company_id:', user?.company_id);
            return this.cachedCompanyId;
          }
          // Fallback to user's company_id
          const fallbackId = user?.company?.id || user?.company_id;
          console.log('Using fallback company ID:', fallbackId);
          return fallbackId;
        }),
        catchError((error) => {
          console.error('Error fetching company from API, using user company_id:', error);
          // If API call fails, use the company_id from user object
          const fallbackId = user?.company?.id || user?.company_id;
          return of(fallbackId);
        })
      );
    }

    // For other users, return directly from user object
    const companyId = this.getCompanyId();
    return of(companyId);
  }

  /**
   * Check if company can post jobs
   */
  canPostJob(): Observable<boolean> {
    const companyId = this.getCompanyId();
    if (!companyId) {
      return of(false);
    }

    return this.subscriptionService.canCompanyPostJob(companyId).pipe(
      catchError(() => of(false))
    );
  }

  /**
   * Check if company can view worker profiles
   */
  canViewProfiles(): Observable<boolean> {
    const companyId = this.getCompanyId();
    if (!companyId) {
      return of(false);
    }

    return this.subscriptionService.canCompanyViewProfile(companyId).pipe(
      catchError(() => of(false))
    );
  }

  /**
   * Check if company can download CVs
   */
  canDownloadCV(workerId: number): Observable<boolean> {
    const companyId = this.getCompanyId();
    if (!companyId) {
      return of(false);
    }

    return this.subscriptionService.canCompanyDownloadCV(companyId, workerId).pipe(
      catchError(() => of(false))
    );
  }

  /**
   * Check if company can view a specific worker profile
   */
  canViewWorkerProfile(workerId: number): Observable<boolean> {
    console.log('canViewWorkerProfile called with workerId:', workerId);
    
    return this.getCompanyIdWithFallback().pipe(
      switchMap(companyId => {
        console.log('canViewWorkerProfile - companyId:', companyId);
        if (!companyId) {
          console.warn('No company ID found, returning false');
          return of(false);
        }

        return this.subscriptionService.canCompanyViewWorkerProfile(companyId, workerId).pipe(
          catchError((error) => {
            console.error('canViewWorkerProfile error:', error);
            return of(false);
          })
        );
      })
    );
  }

  /**
   * Check if company can contact a worker via WhatsApp
   */
  canContactWorker(workerId: number): Observable<boolean> {
    const companyId = this.getCompanyId();
    if (!companyId) {
      return of(false);
    }

    return this.subscriptionService.canCompanyContactWorker(companyId, workerId).pipe(
      catchError(() => of(false))
    );
  }

  /**
   * Check if company can view job applications
   */
  canViewApplications(): Observable<boolean> {
    const companyId = this.getCompanyId();
    if (!companyId) {
      return of(false);
    }

    return this.subscriptionService.canCompanyViewApplications(companyId).pipe(
      catchError(() => of(false))
    );
  }

  /**
   * Get company usage statistics
   */
  getUsageStats(): Observable<any> {
    const companyId = this.getCompanyId();
    if (!companyId) {
      return of(null);
    }

    return this.subscriptionService.getCompanyUsageStats(companyId).pipe(
      map(response => response.data),
      catchError(() => of(null))
    );
  }

  /**
   * Record job post usage
   */
  recordJobPost(): Observable<boolean> {
    const companyId = this.getCompanyId();
    if (!companyId) {
      return of(false);
    }

    return this.subscriptionService.recordJobPost(companyId).pipe(
      catchError(() => of(false))
    );
  }

  /**
   * Record profile view usage
   */
  recordProfileView(): Observable<boolean> {
    const companyId = this.getCompanyId();
    if (!companyId) {
      return of(false);
    }

    return this.subscriptionService.recordProfileView(companyId).pipe(
      catchError(() => of(false))
    );
  }

  /**
   * Record CV download usage
   */
  recordCvDownload(workerId: number): Observable<boolean> {
    const companyId = this.getCompanyId();
    if (!companyId) {
      return of(false);
    }

    return this.subscriptionService.recordCvDownload(companyId, workerId).pipe(
      catchError(() => of(false))
    );
  }

  /**
   * Check if user is super admin
   */
  isSuperAdmin(): boolean {
    const user = this.authService.currentUser();
    return user?.role === 'super_admin';
  }

  /**
   * Check if user has company
   */
  hasCompany(): boolean {
    return !!this.getCompanyId();
  }
}
