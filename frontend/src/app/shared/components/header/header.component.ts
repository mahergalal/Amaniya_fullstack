import {
  Component,
  inject,
  computed,
  HostListener,
  OnInit,
  OnDestroy,
  effect,
  signal,
  ViewChild,
} from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import { ButtonModule } from 'primeng/button';
import { MenubarModule } from 'primeng/menubar';
import { BadgeModule } from 'primeng/badge';
import { AvatarModule } from 'primeng/avatar';
import { MenuModule } from 'primeng/menu';
import { OverlayPanelModule, OverlayPanel } from 'primeng/overlaypanel';
import { MessageService } from 'primeng/api';
import { MenuItem } from 'primeng/api';
import { AuthService } from '../../../core/services/auth.service';
import { NotificationService, Notification } from '../../../core/services/notification.service';
import { ThemeToggleComponent } from '../theme-toggle/theme-toggle.component';
import { ConnectivityStatusComponent } from '../connectivity-status/connectivity-status.component';
import { ConnectivityTestComponent } from '../connectivity-test/connectivity-test.component';
import { ToastModule } from 'primeng/toast';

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
    OverlayPanelModule,
    ToastModule,
    ThemeToggleComponent,
    ConnectivityStatusComponent,
    ConnectivityTestComponent,
  ],
  providers: [MessageService],
  templateUrl: './header.component.html',
  styleUrl: './header.component.scss',
})
export class HeaderComponent implements OnInit, OnDestroy {
  authService = inject(AuthService);
  notificationService = inject(NotificationService);
  router = inject(Router);
  messageService = inject(MessageService);

  @ViewChild('notificationPanel') notificationPanel!: OverlayPanel;
  @ViewChild('tabletMenu') tabletMenu: any;

  user = this.authService.currentUser;
  isAuthenticated = this.authService.isAuthenticated;
  unreadNotifications = this.notificationService.unreadCount;

  // Notification dropdown state
  recentNotifications = signal<Notification[]>([]);
  isNotificationPanelOpen = signal<boolean>(false);

  constructor() {
    // Watch for authentication changes
    effect(() => {
      const authenticated = this.isAuthenticated();
      if (authenticated) {
        // User just logged in - load notifications
        this.loadNotifications();
        this.initializeRealTimeNotifications();
      } else {
        // User just logged out - clean up
        this.notificationService.disconnect();
        this.notificationService.unreadCount.set(0);
      }
    });
  }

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
        routerLink: this.homeRoute(),
      },
      {
        label: 'Jobs',
        icon: 'pi pi-briefcase',
        routerLink: '/jobs',
      },
    ];

    // Add "About" only for guest users (not authenticated)
    if (!this.isAuthenticated()) {
      baseItems.splice(1, 0, {
        label: 'About',
        icon: 'pi pi-info-circle',
        routerLink: '/about',
      });
    }

    // Add Tawteen and Workers menu items only for company admin users
    if (this.isAuthenticated()) {
      const user = this.user();
      if (user && (user.role === 'company_admin' || user.role === 'hr_company')) {
        baseItems.splice(
          2,
          0,
          {
            label: 'Tawteen',
            icon: 'pi pi-users',
            routerLink: '/company/tawteen',
          },
          {
            label: 'All CVs',
            icon: 'pi pi-user',
            routerLink: '/company/allcvs',
          },
          {
            label: 'Freelancer',
            icon: 'pi pi-users',
            routerLink: '/company/freelancers',
          },
          {
            label: 'Professional',
            icon: 'pi pi-users',
            routerLink: '/company/professionals',
          },
          {
            label: 'Workers',
            icon: 'pi pi-users',
            routerLink: '/company/workers',
          }
        );
      }
    }

    // Show Employer dropdown only for guest users (not logged in)
    if (!this.isAuthenticated()) {
      const employerItems: MenuItem[] = [
        { label: 'Home', icon: 'pi pi-home', routerLink: '/employer-home' },
        { label: 'Login', icon: 'pi pi-sign-in', routerLink: '/company/auth/login' },
        { label: 'Register', icon: 'pi pi-user-plus', routerLink: '/company/auth/register' },
        { label: 'Contact Us', icon: 'pi pi-envelope', routerLink: '/contact' },
      ];

      baseItems.push({
        label: 'Employer',
        icon: 'pi pi-briefcase',
        items: employerItems,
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
            routerLink: '/companies',
          });
          baseItems.push({
            label: 'My Applications',
            icon: 'pi pi-file',
            routerLink: '/worker/applications',
          });
        } else if (user.role === 'company_admin' || user.role === 'hr_company') {
          baseItems.push({
            label: 'Posted Jobs',
            icon: 'pi pi-plus-circle',
            routerLink: '/company/jobs',
          });
          baseItems.push({
            label: 'Applications',
            icon: 'pi pi-inbox',
            routerLink: '/company/applications',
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
        command: () => this.navigateToDashboard(),
      },
      {
        label: 'Profile',
        icon: 'pi pi-user',
        command: () => this.navigateToProfile(),
      },
      {
        label: 'Settings',
        icon: 'pi pi-cog',
        routerLink: '/settings',
      },
      {
        separator: true,
      },
      {
        label: 'Logout',
        icon: 'pi pi-sign-out',
        command: () => this.logout(),
      },
    ];

    return items;
  });

  // Tablet menu items for company admin/HR users - includes all menu items
  tabletMenuItems = computed<MenuItem[]>(() => {
    const user = this.user();
    if (!this.isAuthenticated() || !user) return [];

    if (user.role === 'company_admin' || user.role === 'hr_company') {
      return [
        {
          label: 'Home',
          icon: 'pi pi-home',
          routerLink: this.homeRoute(),
        },
        {
          label: 'Jobs',
          icon: 'pi pi-briefcase',
          routerLink: '/jobs',
        },
        {
          label: 'Tawteen',
          icon: 'pi pi-users',
          routerLink: '/company/tawteen',
        },
        {
          label: 'All CVs',
          icon: 'pi pi-user',
          routerLink: '/company/allcvs',
        },
        {
          label: 'Freelancer',
          icon: 'pi pi-users',
          routerLink: '/company/freelancers',
        },
        {
          label: 'Professional',
          icon: 'pi pi-users',
          routerLink: '/company/professionals',
        },
        {
          label: 'Workers',
          icon: 'pi pi-users',
          routerLink: '/company/workers',
        },
        {
          label: 'Posted Jobs',
          icon: 'pi pi-plus-circle',
          routerLink: '/company/jobs',
        },
        {
          label: 'Applications',
          icon: 'pi pi-inbox',
          routerLink: '/company/applications',
        },
      ];
    }

    return [];
  });

  toggleTabletMenu(event: Event): void {
    if (this.tabletMenu) {
      this.tabletMenu.toggle(event);
    }
  }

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
    console.log('Header: Starting logout process');

    // Disconnect real-time notifications immediately
    this.notificationService.disconnect();

    // Clear notification data
    this.notificationService.unreadCount.set(0);
    this.recentNotifications.set([]);

    // Call auth service to logout and clear session
    this.authService.logout().subscribe({
      next: () => {
        console.log('Header: Logout successful');
        // Show success message
        this.messageService.add({
          severity: 'success',
          summary: 'Logged Out',
          detail: 'You have been successfully logged out',
          life: 3000,
        });
        // Navigate to home page
        this.router.navigate(['/']);
      },
      error: (error) => {
        console.error('Header: Logout error (still clearing local session):', error);
        // Even if API fails, user is logged out on frontend
        // Session and localStorage are already cleared in finalize()
        this.messageService.add({
          severity: 'info',
          summary: 'Logged Out',
          detail: 'You have been logged out locally',
          life: 3000,
        });
        // Navigate to home page
        this.router.navigate(['/']);
      },
    });
  }

  ngOnInit(): void {
    // Listen for real-time notification events
    window.addEventListener('notification-received', this.onNotificationReceived.bind(this));
  }

  ngOnDestroy(): void {
    // Clean up Echo connection
    this.notificationService.disconnect();

    // Remove event listener
    window.removeEventListener('notification-received', this.onNotificationReceived.bind(this));
  }

  onNotificationReceived(event: Event): void {
    const customEvent = event as CustomEvent;
    const notification = customEvent.detail;

    // Show toast notification using PrimeNG MessageService
    this.messageService.add({
      severity: notification.type === 'job_match' ? 'info' : 'success',
      summary: notification.title,
      detail: notification.message,
      life: 5000,
      icon: notification.type === 'job_match' ? 'pi pi-bell' : 'pi pi-check-circle',
    });

    // Update unread count
    this.notificationService.unreadCount.update((count) => count + 1);

    // Reload notifications to get fresh data
    this.loadNotifications();
  }

  loadNotifications(): void {
    // Only load if authenticated
    if (!this.isAuthenticated()) {
      return;
    }

    this.notificationService.getNotifications({ per_page: 10 }).subscribe({
      next: (response) => {
        if (response.data) {
          // Store recent notifications
          this.recentNotifications.set(response.data);

          // Update unread count based on fetched notifications
          const unreadCount = response.data.filter((n) => !n.is_read).length;
          this.notificationService.unreadCount.set(unreadCount);
        }
      },
      error: (error) => {
        // Only log error if it's not a 401 (session expired)
        if (error.status !== 401) {
          console.error('Failed to load notifications:', error);
        }
      },
    });
  }

  toggleNotificationPanel(event: Event): void {
    // The overlay panel itself is toggled by the button click.
    // We intentionally avoid calling loadNotifications() here to prevent
    // a race condition with onNotificationPanelShow(), which performs
    // an optimistic "mark all as read" update and then refreshes data.
  }

  /**
   * Called when notification panel is shown.
   * Automatically marks all notifications as read to improve UX.
   */
  onNotificationPanelShow(): void {
    const currentUnread = this.unreadNotifications();
    if (currentUnread === 0) {
      return;
    }

    // Optimistically update local state for instant UX
    this.recentNotifications.update((notifications: Notification[]) =>
      notifications.map((n: Notification) => ({ ...n, is_read: true }))
    );
    this.notificationService.unreadCount.set(0);

    // Persist change on backend (fire-and-forget)
    this.notificationService.markAllAsRead().subscribe({
      next: () => {
        // Optionally refresh notifications list to stay in sync
        this.loadNotifications();
      },
      error: (error) => {
        console.error('Failed to mark all notifications as read:', error);
      },
    });
  }

  viewAllNotifications(): void {
    this.router.navigate(['/notifications']);
  }

  markAsRead(notification: Notification, event: Event): void {
    event.stopPropagation(); // Prevent panel from closing

    // Mark as read if not already read (async, don't wait)
    if (!notification.is_read) {
      this.notificationService.markAsRead(notification.id).subscribe({
        next: () => {
          // Update local state
          this.recentNotifications.update((notifications: Notification[]) =>
            notifications.map((n: Notification) =>
              n.id === notification.id ? { ...n, is_read: true } : n
            )
          );

          // Update unread count
          const unread = this.recentNotifications().filter((n: Notification) => !n.is_read).length;
          this.notificationService.unreadCount.set(unread);
        },
        error: (error) => {
          console.error('Failed to mark as read:', error);
        },
      });
    }

    // Determine navigation URL based on notification type and data
    let navigationUrl: string | null = null;

    // For job_application notifications (company admin), always navigate to company job view
    if (notification.type === 'job_application' && notification.data?.job_id) {
      navigationUrl = `/company/jobs/view/${notification.data.job_id}`;
    }
    // For other notifications, use action_url if it exists
    else if (notification.action_url) {
      navigationUrl = notification.action_url;
    }

    // Navigate if we have a URL
    if (navigationUrl) {
      // Close notification panel
      if (this.notificationPanel) {
        this.notificationPanel.hide();
      }

      // Parse the action URL and navigate
      let actionUrl = navigationUrl.trim();

      // Remove leading slash if present for parsing
      if (actionUrl.startsWith('/')) {
        actionUrl = actionUrl.slice(1);
      }

      // Check if it's a company job view URL (e.g., "company/jobs/view/71")
      if (actionUrl.startsWith('company/jobs/view/')) {
        // Extract job ID from "company/jobs/view/71"
        const parts = actionUrl.split('/');
        if (parts.length >= 4) {
          const jobId = parts[3];
          // Navigate to company job view page
          this.router.navigate(['/company/jobs/view', jobId]).then(() => {
            console.log('Navigated to company job view:', jobId);
          });
        }
      }
      // Check if it's a worker job URL (e.g., "jobs/73" or "/jobs/73")
      else if (actionUrl.startsWith('jobs/')) {
        // Extract job ID from "jobs/73"
        const parts = actionUrl.split('/');
        if (parts.length >= 2) {
          const jobId = parts[1];
          // Navigate to job details page
          this.router.navigate(['/jobs', jobId]).then(() => {
            console.log('Navigated to job:', jobId);
          });
        }
      } else {
        // Navigate to other URLs
        this.router.navigateByUrl('/' + actionUrl);
      }
    }
  }

  formatNotificationTime(dateString: string): string {
    const date = new Date(dateString);
    const now = new Date();
    const diffInSeconds = Math.floor((now.getTime() - date.getTime()) / 1000);

    if (diffInSeconds < 60) {
      return 'Just now';
    } else if (diffInSeconds < 3600) {
      const minutes = Math.floor(diffInSeconds / 60);
      return `${minutes}m ago`;
    } else if (diffInSeconds < 86400) {
      const hours = Math.floor(diffInSeconds / 3600);
      return `${hours}h ago`;
    } else {
      return date.toLocaleDateString();
    }
  }

  getNotificationIcon(type: string): string {
    switch (type) {
      case 'job_match':
      case 'new_job_posting':
        return 'pi pi-briefcase';
      case 'job_application':
        return 'pi pi-user-plus';
      case 'application_status_update':
        return 'pi pi-check-circle';
      default:
        return 'pi pi-bell';
    }
  }

  initializeRealTimeNotifications(): void {
    // Only initialize if authenticated
    if (!this.isAuthenticated()) {
      return;
    }

    const user = this.user();
    const token = localStorage.getItem('token');

    if (user && token) {
      this.notificationService
        .initializeEcho(token, user.id)
        .then(() => {
          console.log('Real-time notifications initialized');
        })
        .catch((error) => {
          console.error('Failed to initialize real-time notifications:', error);
        });
    }
  }
}
