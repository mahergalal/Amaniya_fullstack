import {
  Component,
  inject,
  computed,
  HostListener,
  OnInit,
  OnDestroy,
  effect,
  EffectRef,
  signal,
  ViewChild,
  Injector,
  ChangeDetectorRef,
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
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { LanguageService } from '../../../core/services/language.service';
import { TranslationService } from '../../../core/services/translation.service';
import { toSignal } from '@angular/core/rxjs-interop';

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
    TranslateModule,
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
  languageService = inject(LanguageService);
  translationService = inject(TranslationService);
  private injector = inject(Injector);
  private cdr = inject(ChangeDetectorRef);

  // Convert translation currentLang to signal for reactivity
  translationLangSignal = toSignal(this.translationService.currentLang, { 
    initialValue: 'en' 
  });
  
  // Public method for translating text
  translate(key: string, params?: any): string {
    return this.translationService.translate(key, params);
  }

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

    // Watch for language changes and trigger menu rebuild
    effect(() => {
      const currentLang = this.languageService.currentLanguage();
      const translationLang = this.translationLangSignal();
      // Force change detection when language or translations change
      // This ensures menu items are rebuilt with new translations
      this.cdr.markForCheck();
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
    // Force recompute when language changes by accessing currentLanguage
    const currentLang = this.languageService.currentLanguage();
    // Also depend on translation language to rebuild when translations load
    const translationLang = this.translationLangSignal();
    
    // Get routes with language prefix
    const homeRoute = this.languageService.getRouteWithLanguage(this.homeRoute());
    const jobsRoute = this.languageService.getRouteWithLanguage('/jobs');
    
    // Use translation service to get translated labels
    const baseItems: MenuItem[] = [
      {
        label: this.translate('common.home'),
        icon: 'pi pi-home',
        routerLink: homeRoute,
      },
      {
        label: this.translate('common.jobs'),
        icon: 'pi pi-briefcase',
        routerLink: jobsRoute,
      },
    ];

    // Add "About" only for guest users (not authenticated)
    if (!this.isAuthenticated()) {
      const aboutRoute = this.languageService.getRouteWithLanguage('/about');
      baseItems.splice(1, 0, {
        label: this.translate('common.about'),
        icon: 'pi pi-info-circle',
        routerLink: aboutRoute,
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
            label: this.translate('header.tawteen'),
            icon: 'pi pi-users',
            routerLink: this.languageService.getRouteWithLanguage('/company/tawteen'),
          },
          {
            label: this.translate('header.all_cvs'),
            icon: 'pi pi-user',
            routerLink: this.languageService.getRouteWithLanguage('/company/allcvs'),
          },
          {
            label: this.translate('header.freelancer'),
            icon: 'pi pi-users',
            routerLink: this.languageService.getRouteWithLanguage('/company/freelancers'),
          },
          {
            label: this.translate('header.professional'),
            icon: 'pi pi-users',
            routerLink: this.languageService.getRouteWithLanguage('/company/professionals'),
          },
          {
            label: this.translate('header.workers'),
            icon: 'pi pi-users',
            routerLink: this.languageService.getRouteWithLanguage('/company/workers'),
          }
        );
      }
    }

    // Show Employer dropdown only for guest users (not logged in)
    if (!this.isAuthenticated()) {
      const employerHomeRoute = this.languageService.getRouteWithLanguage('/employer-home');
      const companyLoginRoute = this.languageService.getRouteWithLanguage('/company/auth/login');
      const companyRegisterRoute = this.languageService.getRouteWithLanguage('/company/auth/register');
      const contactRoute = this.languageService.getRouteWithLanguage('/contact');
      
      const employerItems: MenuItem[] = [
        { label: this.translate('common.home'), icon: 'pi pi-home', routerLink: employerHomeRoute },
        { label: this.translate('common.login'), icon: 'pi pi-sign-in', routerLink: companyLoginRoute },
        { label: this.translate('common.register'), icon: 'pi pi-user-plus', routerLink: companyRegisterRoute },
        { label: this.translate('header.contact_us'), icon: 'pi pi-envelope', routerLink: contactRoute },
      ];

      baseItems.push({
        label: this.translate('header.employer'),
        icon: 'pi pi-briefcase',
        items: employerItems,
      });
    }

    if (this.isAuthenticated()) {
      const user = this.user();
      if (user) {
        // Add role-specific items
        if (user.role === 'worker') {
          const companiesRoute = this.languageService.getRouteWithLanguage('/companies');
          const workerApplicationsRoute = this.languageService.getRouteWithLanguage('/worker/applications');
          baseItems.push({
            label: this.translate('header.companies'),
            icon: 'pi pi-building',
            routerLink: companiesRoute,
          });
          baseItems.push({
            label: this.translate('header.my_applications'),
            icon: 'pi pi-file',
            routerLink: workerApplicationsRoute,
          });
        } else if (user.role === 'company_admin' || user.role === 'hr_company') {
          const companyJobsRoute = this.languageService.getRouteWithLanguage('/company/jobs');
          const companyApplicationsRoute = this.languageService.getRouteWithLanguage('/company/applications');
          baseItems.push({
            label: this.translate('header.posted_jobs'),
            icon: 'pi pi-plus-circle',
            routerLink: companyJobsRoute,
          });
          baseItems.push({
            label: this.translate('header.applications'),
            icon: 'pi pi-inbox',
            routerLink: companyApplicationsRoute,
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
    const translationLang = this.translationLangSignal(); // Depend on translations
    if (!user) return [];
    
    // Force recompute when language changes
    this.languageService.currentLanguage();

    const items: MenuItem[] = [
      {
        label: this.translate('common.dashboard'),
        icon: 'pi pi-th-large',
        command: () => this.navigateToDashboard(),
      },
      {
        label: this.translate('common.profile'),
        icon: 'pi pi-user',
        command: () => this.navigateToProfile(),
      },
      {
        label: this.translate('common.settings'),
        icon: 'pi pi-cog',
        command: () => this.navigateToSettings(),
      },
      {
        separator: true,
      },
      {
        label: this.translate('common.logout'),
        icon: 'pi pi-sign-out',
        command: () => this.logout(),
      },
    ];

    return items;
  });

  // Tablet menu items for company admin/HR users - includes all menu items
  tabletMenuItems = computed<MenuItem[]>(() => {
    const user = this.user();
    const translationLang = this.translationLangSignal(); // Depend on translations
    if (!this.isAuthenticated() || !user) return [];

    if (user.role === 'company_admin' || user.role === 'hr_company') {
      // Force recompute when language changes
      this.languageService.currentLanguage();
      
      return [
        {
          label: this.translate('common.home'),
          icon: 'pi pi-home',
          routerLink: this.languageService.getRouteWithLanguage(this.homeRoute()),
        },
        {
          label: this.translate('common.jobs'),
          icon: 'pi pi-briefcase',
          routerLink: this.languageService.getRouteWithLanguage('/jobs'),
        },
        {
          label: this.translate('header.tawteen'),
          icon: 'pi pi-users',
          routerLink: this.languageService.getRouteWithLanguage('/company/tawteen'),
        },
        {
          label: this.translate('header.all_cvs'),
          icon: 'pi pi-user',
          routerLink: this.languageService.getRouteWithLanguage('/company/allcvs'),
        },
        {
          label: this.translate('header.freelancer'),
          icon: 'pi pi-users',
          routerLink: this.languageService.getRouteWithLanguage('/company/freelancers'),
        },
        {
          label: this.translate('header.professional'),
          icon: 'pi pi-users',
          routerLink: this.languageService.getRouteWithLanguage('/company/professionals'),
        },
        {
          label: this.translate('header.workers'),
          icon: 'pi pi-users',
          routerLink: this.languageService.getRouteWithLanguage('/company/workers'),
        },
        {
          label: this.translate('header.posted_jobs'),
          icon: 'pi pi-plus-circle',
          routerLink: this.languageService.getRouteWithLanguage('/company/jobs'),
        },
        {
          label: this.translate('header.applications'),
          icon: 'pi pi-inbox',
          routerLink: this.languageService.getRouteWithLanguage('/company/applications'),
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

    const currentLang = this.languageService.currentLanguage();
    switch (user.role) {
      case 'super_admin':
        this.router.navigate([`/${currentLang}/superadmin/dashboard`]);
        break;
      case 'company_admin':
      case 'hr_company':
        this.router.navigate([`/${currentLang}/company/dashboard`]);
        break;
      case 'worker':
        this.router.navigate([`/${currentLang}/worker/dashboard`]);
        break;
    }
  }

  navigateToProfile(): void {
    const user = this.user();
    console.log('HeaderComponent: navigateToProfile called, user:', user);
    if (!user) return;

    const currentLang = this.languageService.currentLanguage();
    switch (user.role) {
      case 'worker':
        console.log('HeaderComponent: Navigating to worker profile');
        this.router.navigate([`/${currentLang}/worker/profile`]);
        break;
      case 'company_admin':
      case 'hr_company':
        console.log('HeaderComponent: Navigating to company profile');
        this.router.navigate([`/${currentLang}/company/profile`]);
        break;
      default:
        console.log('HeaderComponent: Navigating to default profile');
        this.router.navigate([`/${currentLang}/profile`]);
    }
  }

  navigateToSettings(): void {
    const currentLang = this.languageService.currentLanguage();
    this.router.navigate([`/${currentLang}/settings`]);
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
          summary: this.translate('auth.logged_out'),
          detail: this.translate('auth.logged_out_success'),
          life: 3000,
        });
        // Navigate to home page with language prefix
        const currentLang = this.languageService.currentLanguage();
        this.router.navigate([`/${currentLang}`]);
      },
      error: (error) => {
        console.error('Header: Logout error (still clearing local session):', error);
        // Even if API fails, user is logged out on frontend
        // Session and localStorage are already cleared in finalize()
        this.messageService.add({
          severity: 'info',
          summary: this.translate('auth.logged_out'),
          detail: this.translate('auth.logged_out_local'),
          life: 3000,
        });
        // Navigate to home page with language prefix
        const currentLang = this.languageService.currentLanguage();
        this.router.navigate([`/${currentLang}`]);
      },
    });
  }

  ngOnInit(): void {
    // Listen for real-time notification events
    window.addEventListener('notification-received', this.onNotificationReceived.bind(this));

    // Subscribe to translation changes
    this.translationService.currentLang.subscribe((lang) => {
      // Force change detection when translations change
      this.cdr.detectChanges();
    });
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
    const currentLang = this.languageService.currentLanguage();
    this.router.navigate([`/${currentLang}/notifications`]);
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

      const currentLang = this.languageService.currentLanguage();
      
      // Check if it's a company job view URL (e.g., "company/jobs/view/71")
      if (actionUrl.startsWith('company/jobs/view/')) {
        // Extract job ID from "company/jobs/view/71"
        const parts = actionUrl.split('/');
        if (parts.length >= 4) {
          const jobId = parts[3];
          // Navigate to company job view page with language prefix
          this.router.navigate([`/${currentLang}/company/jobs/view`, jobId]).then(() => {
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
          // Navigate to job details page with language prefix
          this.router.navigate([`/${currentLang}/jobs`, jobId]).then(() => {
            console.log('Navigated to job:', jobId);
          });
        }
      } else {
        // Navigate to other URLs with language prefix
        const routeWithLang = this.languageService.getRouteWithLanguage('/' + actionUrl);
        this.router.navigateByUrl(routeWithLang);
      }
    }
  }

  formatNotificationTime(dateString: string): string {
    const date = new Date(dateString);
    const now = new Date();
    const diffInSeconds = Math.floor((now.getTime() - date.getTime()) / 1000);
    const diffInDays = Math.floor(diffInSeconds / 86400);

    if (diffInSeconds < 60) {
      return this.translate('header.just_now');
    } else if (diffInSeconds < 3600) {
      const minutes = Math.floor(diffInSeconds / 60);
      return this.translate('header.minutes_ago', { minutes });
    } else if (diffInSeconds < 86400) {
      const hours = Math.floor(diffInSeconds / 3600);
      return this.translate('header.hours_ago', { hours });
    } else if (diffInDays === 1) {
      return this.translate('header.yesterday');
    } else if (diffInDays < 7) {
      return this.translate('header.days_ago', { days: diffInDays });
    } else {
      // For older dates, use localized date format
      const currentLang = this.languageService.currentLanguage();
      return date.toLocaleDateString(currentLang === 'ar' ? 'ar-SA' : 'en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
      });
    }
  }
  
  // Get current language label for display
  getLanguageLabel(): string {
    return this.languageService.getLanguageLabel();
  }
  
  // Toggle language
  toggleLanguage(): void {
    const newLang = this.languageService.currentLanguage() === 'en' ? 'ar' : 'en';
    console.log('[HeaderComponent] Toggling language to:', newLang);
    
    // Update translation service first
    this.translationService.setLanguage(newLang);
    
    // Then update language service and route
    this.languageService.toggleLanguage();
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
