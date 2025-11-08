import { Injectable, inject } from '@angular/core';
import { Observable, of } from 'rxjs';
import { map, catchError } from 'rxjs/operators';
import { CompanySubscriptionService } from './company-subscription.service';
import { AuthService } from './auth.service';

@Injectable({
  providedIn: 'root'
})
export class SubscriptionPermissionService {
  private subscriptionService = inject(CompanySubscriptionService);
  private authService = inject(AuthService);

  private getCompanyId(): number | undefined {
    const user = this.authService.currentUser();
    return user?.company?.id || user?.company_id;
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
