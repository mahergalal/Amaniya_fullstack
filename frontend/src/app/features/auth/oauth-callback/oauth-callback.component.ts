import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { Router, ActivatedRoute } from '@angular/router';
import { AuthService } from '../../../core/services/auth.service';
import { ApiService } from '../../../core/services/api.service';
import { UserRole } from '../../../core/models';

@Component({
  selector: 'app-oauth-callback',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-50 to-indigo-100">
      <div class="text-center">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary-600 mx-auto mb-4"></div>
        <p class="text-gray-600">Completing authentication...</p>
      </div>
    </div>
  `,
  styles: [`
    .animate-spin {
      animation: spin 1s linear infinite;
    }
    @keyframes spin {
      from { transform: rotate(0deg); }
      to { transform: rotate(360deg); }
    }
  `]
})
export class OAuthCallbackComponent implements OnInit {
  private router = inject(Router);
  private route = inject(ActivatedRoute);
  private authService = inject(AuthService);
  private apiService = inject(ApiService);

  ngOnInit(): void {
    this.route.queryParams.subscribe(params => {
      const token = params['token'];
      const success = params['success'];

      if (success === 'true' && token) {
        // Token received from backend redirect
        this.handleOAuthSuccess(token);
      } else {
        // No token - try to fetch user data using token from URL
        // Or redirect to login if failed
        this.router.navigate(['/auth/login'], { 
          queryParams: { error: 'oauth_failed' } 
        });
      }
    });
  }

  private handleOAuthSuccess(token: string): void {
    // Store token first
    localStorage.setItem('auth_token', token);
    
    // Fetch current user data using the token
    this.authService.getCurrentUser().subscribe({
      next: (response: any) => {
        if (response.success && response.data) {
          // The /auth/me endpoint returns { user: {...}, profile_type: 'worker', ... }
          // Extract the user object from the response
          const user = response.data.user || response.data;
          
          // User data is already set by getCurrentUser, but we need the user object for navigation
          // Navigate to dashboard based on user role
          this.navigateToDashboard(user);
        } else {
          this.handleError();
        }
      },
      error: (error) => {
        console.error('OAuth callback error:', error);
        this.handleError();
      }
    });
  }

  private navigateToDashboard(user: any): void {
    // Ensure we have a valid user object with a role
    if (!user || !user.role) {
      console.error('OAuth callback: Invalid user object:', user);
      this.handleError();
      return;
    }

    const role = user.role;
    console.log('OAuth callback: Navigating to dashboard for role:', role);
    
    // Check if user needs to complete profile
    // For workers: check if they have a worker profile
    // For companies: check if they have a company profile
    if (role === 'worker' || role === UserRole.WORKER) {
      // Check if worker profile exists and is complete
      this.checkWorkerProfileCompletion(user);
    } else if (role === 'company_admin' || role === 'hr_company' || 
               role === UserRole.COMPANY_ADMIN || role === UserRole.HR_COMPANY) {
      // Check if company profile exists and is complete
      this.checkCompanyProfileCompletion(user);
    } else if (role === 'super_admin' || role === UserRole.SUPER_ADMIN) {
      // For super_admin, go directly to dashboard
      this.router.navigate(['/superadmin/dashboard']);
    } else {
      // Unknown role - redirect to home or login
      console.warn('OAuth callback: Unknown user role:', role);
      this.router.navigate(['/']);
    }
  }

  private checkWorkerProfileCompletion(user: any): void {
    // Check if user has worker profile using the correct endpoint
    this.apiService.get('/worker/me').subscribe({
      next: (response: any) => {
        if (response.success && response.data) {
          const profile = response.data;
          // Check if profile is complete (has essential fields)
          const hasEssentialFields = profile.first_name && 
                                     profile.last_name && 
                                     profile.phone_number &&
                                     profile.nationality &&
                                     (profile.education_records && profile.education_records.length > 0);
          
          if (!hasEssentialFields) {
            // Profile incomplete, redirect to profile completion
            this.router.navigate(['/worker/profile'], { 
              queryParams: { complete: 'true' } 
            });
          } else {
            // Profile complete, go to dashboard
            this.router.navigate(['/worker/dashboard']);
          }
        } else {
          // No profile exists, redirect to profile completion
          this.router.navigate(['/worker/profile'], { 
            queryParams: { complete: 'true' } 
          });
        }
      },
      error: (error) => {
        // Profile doesn't exist (404) or other error, redirect to profile completion
        console.log('OAuth callback: Worker profile check failed, redirecting to profile completion:', error);
        this.router.navigate(['/worker/profile'], { 
          queryParams: { complete: 'true' } 
        });
      }
    });
  }

  private checkCompanyProfileCompletion(user: any): void {
    // Check if user has company profile
    this.apiService.get('/companies/me').subscribe({
      next: (response: any) => {
        if (response.success && response.data) {
          const company = response.data;
          // Check if company profile is complete (has essential fields)
          const hasEssentialFields = company.name && 
                                     company.industry &&
                                     company.size &&
                                     company.description;
          
          if (!hasEssentialFields) {
            // Profile incomplete, redirect to profile completion
            this.router.navigate(['/company/profile'], { 
              queryParams: { complete: 'true' } 
            });
          } else {
            // Profile complete, go to dashboard
            this.router.navigate(['/company/dashboard']);
          }
        } else {
          // No company profile exists, redirect to profile completion
          this.router.navigate(['/company/profile'], { 
            queryParams: { complete: 'true' } 
          });
        }
      },
      error: (error) => {
        // Company profile doesn't exist or error, redirect to profile completion
        this.router.navigate(['/company/profile'], { 
          queryParams: { complete: 'true' } 
        });
      }
    });
  }

  private handleError(): void {
    localStorage.removeItem('auth_token');
    this.router.navigate(['/auth/login'], { 
      queryParams: { error: 'oauth_failed' } 
    });
  }
}

