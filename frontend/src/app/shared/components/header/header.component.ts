import { Component, inject, computed, HostListener } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import { ButtonModule } from 'primeng/button';
import { MenubarModule } from 'primeng/menubar';
import { BadgeModule } from 'primeng/badge';
import { AvatarModule } from 'primeng/avatar';
import { MenuModule } from 'primeng/menu';
import { MenuItem } from 'primeng/api';
import { AuthService } from '../../../core/services/auth.service';
import { NotificationService } from '../../../core/services/notification.service';
import { ThemeToggleComponent } from '../theme-toggle/theme-toggle.component';
import { ConnectivityStatusComponent } from '../connectivity-status/connectivity-status.component';
import { ConnectivityTestComponent } from '../connectivity-test/connectivity-test.component';

@Component({
  selector: 'app-header',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    ButtonModule,
    MenubarModule,
    BadgeModule,
    AvatarModule,
    MenuModule,
    ThemeToggleComponent,
    ConnectivityStatusComponent,
    ConnectivityTestComponent
  ],
  templateUrl: './header.component.html',
  styleUrl: './header.component.scss'
})
export class HeaderComponent {
  authService = inject(AuthService);
  notificationService = inject(NotificationService);
  router = inject(Router);

  user = this.authService.currentUser;
  isAuthenticated = this.authService.isAuthenticated;
  unreadNotifications = this.notificationService.unreadCount;

  // Dynamic home route based on user role
  homeRoute = computed<string>(() => {
    const user = this.user();
    if (user) {
      switch (user.role) {
        case 'worker':
          return '/worker/dashboard';
        case 'company_admin':
        case 'hr_company':
          return '/company/dashboard';
        default:
          return '/';
      }
    }
    return '/';
  });

  menuItems = computed<MenuItem[]>(() => {
    const baseItems: MenuItem[] = [
      {
        label: 'Home',
        icon: 'pi pi-home',
        routerLink: this.homeRoute()
      },
      {
        label: 'Jobs',
        icon: 'pi pi-briefcase',
        routerLink: '/jobs'
      },
     
    ];

    // Add Tawteen and Workers menu items only for company admin users
    if (this.isAuthenticated()) {
      const user = this.user();
      if (user && (user.role === 'company_admin' || user.role === 'hr_company')) {
        baseItems.splice(2, 0, 
          {
            label: 'Tawteen',
            icon: 'pi pi-users',
            routerLink: '/company/tawteen'
          },
          {
            label: 'Workers',
            icon: 'pi pi-user',
            routerLink: '/company/workers'
          },
          {
            label: 'Freelancer',
            icon: 'pi pi-users',
            routerLink: '/company/freelancers'
          },
          {
            label: 'Professional',
            icon: 'pi pi-users',
            routerLink: '/company/professionals'
          },
        );
      }
    }

    // Show Employer dropdown only for guest users (not logged in)
    if (!this.isAuthenticated()) {
      const employerItems: MenuItem[] = [
        { label: 'Home', icon: 'pi pi-home', routerLink: '/employer-home' },
        { label: 'Login', icon: 'pi pi-sign-in', routerLink: '/company/auth/login' },
        { label: 'Register', icon: 'pi pi-user-plus', routerLink: '/company/auth/register' },
        { label: 'Contact Us', icon: 'pi pi-envelope', routerLink: '/contact' }
      ];

      baseItems.push({
        label: 'Employer',
        icon: 'pi pi-briefcase',
        items: employerItems
      });
    }

    if (this.isAuthenticated()) {
      const user = this.user();
      if (user) {
        // Add role-specific items
        if (user.role === 'worker') {
          baseItems.push({
            label: 'Companies',
            icon: 'pi pi-building',
            routerLink: '/companies'
          });
          baseItems.push({
            label: 'My Applications',
            icon: 'pi pi-file',
            routerLink: '/worker/applications'
          });
        }
         else if (user.role === 'company_admin' || user.role === 'hr_company') {
          baseItems.push({
            label: 'Posted Jobs',
            icon: 'pi pi-plus-circle',
            routerLink: '/company/jobs'
          });
          baseItems.push({
            label: 'Applications',
            icon: 'pi pi-inbox',
            routerLink: '/company/applications'
          });
         
        }
      }
    }

    return baseItems;
  });

  // Inline dropdown state for Employer (guest users)
  isEmployerOpen = false;

  toggleEmployer(): void {
    this.isEmployerOpen = !this.isEmployerOpen;
  }

  closeEmployer(): void {
    if (this.isEmployerOpen) {
      this.isEmployerOpen = false;
    }
  }

  @HostListener('document:click', ['$event'])
  onDocumentClick(event: Event): void {
    // Close when clicking outside any dropdown trigger or menu
    const target = event.target as HTMLElement;
    if (!target.closest('.nav-dropdown-wrapper')) {
      this.closeEmployer();
    }
  }

  userMenuItems = computed<MenuItem[]>(() => {
    const user = this.user();
    if (!user) return [];

    const items: MenuItem[] = [
      {
        label: 'Dashboard',
        icon: 'pi pi-th-large',
        command: () => this.navigateToDashboard()
      },
      {
        label: 'Profile',
        icon: 'pi pi-user',
        command: () => this.navigateToProfile()
      },
      {
        label: 'Settings',
        icon: 'pi pi-cog',
        routerLink: '/settings'
      },
      {
        separator: true
      },
      {
        label: 'Logout',
        icon: 'pi pi-sign-out',
        command: () => this.logout()
      }
    ];

    return items;
  });

  navigateToDashboard(): void {
    const user = this.user();
    if (!user) return;

    switch (user.role) {
      case 'super_admin':
        this.router.navigate(['/superadmin/dashboard']);
        break;
      case 'company_admin':
      case 'hr_company':
        this.router.navigate(['/company/dashboard']);
        break;
      case 'worker':
        this.router.navigate(['/worker/dashboard']);
        break;
    }
  }

  navigateToProfile(): void {
    const user = this.user();
    console.log('HeaderComponent: navigateToProfile called, user:', user);
    if (!user) return;

    switch (user.role) {
      case 'worker':
        console.log('HeaderComponent: Navigating to worker profile');
        this.router.navigate(['/worker/profile']);
        break;
      case 'company_admin':
      case 'hr_company':
        console.log('HeaderComponent: Navigating to company profile');
        this.router.navigate(['/company/profile']);
        break;
      default:
        console.log('HeaderComponent: Navigating to default profile');
        this.router.navigate(['/profile']);
    }
  }

  logout(): void {
    this.authService.logout().subscribe({
      next: () => {
        // User is logged out, navigate to home page
        this.router.navigate(['/']);
      },
      error: () => {
        // Even if API fails, user is already logged out on frontend
        // So we still navigate to home page
        this.router.navigate(['/']);
      }
    });
  }
}

