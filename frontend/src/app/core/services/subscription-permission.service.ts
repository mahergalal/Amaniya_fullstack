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

  /**
   * Check if company can post jobs
   */
  canPostJob(): Observable<boolean> {
    const user = this.authService.currentUser();
    
    if (!user?.company?.id) {
      return of(false);
    }

    return this.subscriptionService.canCompanyPostJob(user.company.id).pipe(
      catchError(() => of(false))
    );
  }

  /**
   * Check if company can view worker profiles
   */
  canViewProfiles(): Observable<boolean> {
    const user = this.authService.currentUser();
    
    if (!user?.company?.id) {
      return of(false);
    }

    return this.subscriptionService.canCompanyViewProfile(user.company.id).pipe(
      catchError(() => of(false))
    );
  }

  /**
   * Check if company can download CVs
   */
  canDownloadCV(workerId: number): Observable<boolean> {
    const user = this.authService.currentUser();
    
    if (!user?.company?.id) {
      return of(false);
    }

    return this.subscriptionService.canCompanyDownloadCV(user.company.id, workerId).pipe(
      catchError(() => of(false))
    );
  }

  /**
   * Get company usage statistics
   */
  getUsageStats(): Observable<any> {
    const user = this.authService.currentUser();
    
    if (!user?.company?.id) {
      return of(null);
    }

    return this.subscriptionService.getCompanyUsageStats(user.company.id).pipe(
      map(response => response.data),
      catchError(() => of(null))
    );
  }

  /**
   * Record job post usage
   */
  recordJobPost(): Observable<boolean> {
    const user = this.authService.currentUser();
    
    if (!user?.company?.id) {
      return of(false);
    }

    return this.subscriptionService.recordJobPost(user.company.id).pipe(
      catchError(() => of(false))
    );
  }

  /**
   * Record profile view usage
   */
  recordProfileView(): Observable<boolean> {
    const user = this.authService.currentUser();
    
    if (!user?.company?.id) {
      return of(false);
    }

    return this.subscriptionService.recordProfileView(user.company.id).pipe(
      catchError(() => of(false))
    );
  }

  /**
   * Record CV download usage
   */
  recordCvDownload(workerId: number): Observable<boolean> {
    const user = this.authService.currentUser();
    
    if (!user?.company?.id) {
      return of(false);
    }

    return this.subscriptionService.recordCvDownload(user.company.id, workerId).pipe(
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
    const user = this.authService.currentUser();
    return !!user?.company?.id;
  }
}
