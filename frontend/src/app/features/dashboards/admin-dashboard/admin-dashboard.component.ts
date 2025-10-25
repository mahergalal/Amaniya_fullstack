import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { AuthService } from '../../../core/services/auth.service';

@Component({
  selector: 'app-admin-dashboard',
  standalone: true,
  imports: [CommonModule, RouterModule, HeaderComponent, FooterComponent],
  template: `
    <app-header></app-header>
    <main class="min-h-screen bg-aman-bg dark:bg-aman-bg-dark text-aman-text-primary dark:text-aman-text-primary-dark">
      <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto text-center">
          <h1 class="text-4xl font-bold mb-4 text-aman-text-primary dark:text-aman-text-primary-dark">
            Admin Dashboard
          </h1>
          <p class="text-xl text-aman-text-secondary dark:text-aman-text-secondary-dark mb-8">
            Welcome to the admin panel. Choose your management interface below.
          </p>
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-2xl mx-auto">
            <!-- Super Admin Dashboard -->
            <div class="bg-aman-surface dark:bg-aman-surface-dark rounded-xl p-6 border border-aman-border dark:border-aman-border-dark hover:shadow-lg transition-shadow">
              <div class="text-center">
                <div class="w-16 h-16 bg-red-100 dark:bg-red-900/20 rounded-full flex items-center justify-center mx-auto mb-4">
                  <i class="pi pi-shield text-red-600 dark:text-red-400 text-2xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-aman-text-primary dark:text-aman-text-primary-dark mb-2">
                  Super Admin Panel
                </h3>
                <p class="text-aman-text-secondary dark:text-aman-text-secondary-dark mb-4">
                  Full system management, user administration, and RBAC control
                </p>
                <button 
                  class="w-full bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition-colors"
                  (click)="navigateToSuperAdmin()">
                  Access Super Admin
                </button>
              </div>
            </div>

            <!-- System Admin Dashboard -->
            <div class="bg-aman-surface dark:bg-aman-surface-dark rounded-xl p-6 border border-aman-border dark:border-aman-border-dark hover:shadow-lg transition-shadow">
              <div class="text-center">
                <div class="w-16 h-16 bg-blue-100 dark:bg-blue-900/20 rounded-full flex items-center justify-center mx-auto mb-4">
                  <i class="pi pi-cog text-blue-600 dark:text-blue-400 text-2xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-aman-text-primary dark:text-aman-text-primary-dark mb-2">
                  System Admin
                </h3>
                <p class="text-aman-text-secondary dark:text-aman-text-secondary-dark mb-4">
                  Basic system administration and monitoring tools
                </p>
                <button 
                  class="w-full bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors"
                  (click)="navigateToSystemAdmin()">
                  Access System Admin
                </button>
              </div>
            </div>
          </div>

          <!-- Current User Info -->
          <div class="mt-12 bg-aman-surface dark:bg-aman-surface-dark rounded-xl p-6 border border-aman-border dark:border-aman-border-dark max-w-md mx-auto">
            <h4 class="text-lg font-semibold text-aman-text-primary dark:text-aman-text-primary-dark mb-2">
              Current User
            </h4>
            <div class="text-aman-text-secondary dark:text-aman-text-secondary-dark">
              <p><strong>Name:</strong> {{ getCurrentUserName() }}</p>
              <p><strong>Email:</strong> {{ getCurrentUserEmail() }}</p>
              <p><strong>Role:</strong> {{ getCurrentUserRole() }}</p>
            </div>
          </div>
        </div>
      </div>
    </main>
    <app-footer></app-footer>
  `
})
export class AdminDashboardComponent implements OnInit {
  private authService = inject(AuthService);
  private router = inject(Router);

  ngOnInit(): void {
    // Auto-redirect super_admin users to superadmin dashboard
    const user = this.authService.currentUser();
    if (user?.role === 'super_admin') {
      this.router.navigate(['/superadmin/dashboard']);
    }
  }

  navigateToSuperAdmin(): void {
    this.router.navigate(['/superadmin/dashboard']);
  }

  navigateToSystemAdmin(): void {
    // For now, redirect to superadmin dashboard
    // You can create a separate system admin dashboard later
    this.router.navigate(['/superadmin/dashboard']);
  }

  getCurrentUserName(): string {
    const user = this.authService.currentUser();
    return user?.name || 'Unknown';
  }

  getCurrentUserEmail(): string {
    const user = this.authService.currentUser();
    return user?.email || 'Unknown';
  }

  getCurrentUserRole(): string {
    const user = this.authService.currentUser();
    if (!user?.role) return 'Unknown';
    
    switch (user.role) {
      case 'super_admin': return 'Super Admin';
      case 'company_admin': return 'Company Admin';
      case 'hr_company': return 'HR Company';
      case 'worker': return 'Worker';
      default: return user.role;
    }
  }
}

