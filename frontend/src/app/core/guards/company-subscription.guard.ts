import { Injectable, inject } from '@angular/core';
import { CanActivate, Router, ActivatedRouteSnapshot, RouterStateSnapshot } from '@angular/router';
import { Observable, of } from 'rxjs';
import { map, catchError } from 'rxjs/operators';
import { CompanySubscriptionService } from '../../core/services/company-subscription.service';
import { AuthService } from '../../core/services/auth.service';
import { MessageService } from 'primeng/api';

@Injectable({
  providedIn: 'root'
})
export class CompanySubscriptionGuard implements CanActivate {
  private subscriptionService = inject(CompanySubscriptionService);
  private authService = inject(AuthService);
  private router = inject(Router);
  private messageService = inject(MessageService);

  canActivate(
    route: ActivatedRouteSnapshot,
    state: RouterStateSnapshot
  ): Observable<boolean> {
    const user = this.authService.currentUser();
    
    // Allow access for super admins
    if (user?.role === 'super_admin') {
      return of(true);
    }

    // Check if user has a company
    if (!user?.company?.id) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Access Denied',
        detail: 'You need to be associated with a company to access this feature.'
      });
      this.router.navigate(['/company/dashboard']);
      return of(false);
    }

    // Check company subscription
    return this.subscriptionService.getCompanyActiveSubscription(user.company.id).pipe(
      map(response => {
        if (response.success && response.data) {
          return true;
        } else {
          this.messageService.add({
            severity: 'warn',
            summary: 'Subscription Required',
            detail: 'You need an active subscription to access this feature. Please upgrade your plan.'
          });
          this.router.navigate(['/company/subscription']);
          return false;
        }
      }),
      catchError(error => {
        console.error('Subscription check failed:', error);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Unable to verify subscription status. Please try again.'
        });
        this.router.navigate(['/company/dashboard']);
        return of(false);
      })
    );
  }
}
