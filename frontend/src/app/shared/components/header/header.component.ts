import { Component, inject, computed } from '@angular/core';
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
    ThemeToggleComponent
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
    if (user && user.role === 'worker') {
      return '/worker/dashboard';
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
      {
        label: 'Companies',
        icon: 'pi pi-building',
        routerLink: '/companies'
      }
    ];

    if (this.isAuthenticated()) {
      const user = this.user();
      if (user) {
        // Add role-specific items
        if (user.role === 'worker') {
          baseItems.push({
            label: 'My Applications',
            icon: 'pi pi-file',
            routerLink: '/worker/applications'
          });
        } else if (user.role === 'company_admin' || user.role === 'hr_company') {
          baseItems.push({
            label: 'Post Job',
            icon: 'pi pi-plus-circle',
            routerLink: '/company/jobs/create'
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
        this.router.navigate(['/admin/dashboard']);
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
    if (!user) return;

    switch (user.role) {
      case 'worker':
        this.router.navigate(['/worker/profile']);
        break;
      case 'company_admin':
      case 'hr_company':
        this.router.navigate(['/company/profile']);
        break;
      default:
        this.router.navigate(['/profile']);
    }
  }

  logout(): void {
    this.authService.logout().subscribe({
      next: () => {
        // User is logged out, navigate to login page
        this.router.navigate(['/auth/login']);
      },
      error: () => {
        // Even if API fails, user is already logged out on frontend
        // So we still navigate to login page
        this.router.navigate(['/auth/login']);
      }
    });
  }
}

