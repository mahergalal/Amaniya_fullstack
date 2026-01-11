import { Routes } from '@angular/router';
import { authGuard } from './core/guards/auth.guard';
import { guestGuard } from './core/guards/guest.guard';
import { workerGuard, companyGuard, companyAdminGuard, adminGuard } from './core/guards/role.guard';
import { CompanySubscriptionGuard } from './core/guards/company-subscription.guard';
import { languageGuard } from './core/guards/language.guard';

export const routes: Routes = [
  // Redirect root to default language
  {
    path: '',
    redirectTo: 'en',
    pathMatch: 'full',
  },
  // Catch-all redirect for routes without language prefix
  // This ensures /worker/dashboard redirects to /en/worker/dashboard
  {
    path: 'worker',
    redirectTo: 'en/worker',
    pathMatch: 'prefix',
  },
  {
    path: 'company',
    redirectTo: 'en/company',
    pathMatch: 'prefix',
  },
  {
    path: 'jobs',
    redirectTo: 'en/jobs',
    pathMatch: 'prefix',
  },
  {
    path: 'companies',
    redirectTo: 'en/companies',
    pathMatch: 'prefix',
  },
  {
    path: 'auth',
    redirectTo: 'en/auth',
    pathMatch: 'prefix',
  },
  {
    path: 'admin',
    redirectTo: 'en/admin',
    pathMatch: 'prefix',
  },
  {
    path: 'superadmin',
    redirectTo: 'en/superadmin',
    pathMatch: 'prefix',
  },
  {
    path: 'about',
    redirectTo: 'en/about',
    pathMatch: 'prefix',
  },
  {
    path: 'contact',
    redirectTo: 'en/contact',
    pathMatch: 'prefix',
  },
  {
    path: 'notifications',
    redirectTo: 'en/notifications',
    pathMatch: 'prefix',
  },
  {
    path: 'settings',
    redirectTo: 'en/settings',
    pathMatch: 'prefix',
  },
  // Language-prefixed routes
  {
    path: ':lang',
    canActivate: [languageGuard],
    children: [
      // Public Routes
      {
        path: '',
        loadComponent: () => import('./features/home/home.component').then((m) => m.HomeComponent),
      },
      // Public Employer Landing
      {
        path: 'employer-home',
        loadComponent: () =>
          import('./features/employer/home/employer-home.component').then(
            (m) => m.EmployerHomeComponent
          ),
      },
      // Public About Page
      {
        path: 'about',
        loadComponent: () => import('./features/about/about.component').then((m) => m.AboutComponent),
      },
      // Public Career Articles
      {
        path: 'career-articles/resume-guide',
        loadComponent: () => import('./features/career-articles/resume-guide/resume-guide.component').then((m) => m.ResumeGuideComponent),
      },
      {
        path: 'career-articles/interview-guide',
        loadComponent: () => import('./features/career-articles/interview-guide/interview-guide.component').then((m) => m.InterviewGuideComponent),
      },
      {
        path: 'career-articles/career-growth-guide',
        loadComponent: () => import('./features/career-articles/career-growth-guide/career-growth-guide.component').then((m) => m.CareerGrowthGuideComponent),
      },
      // Public Company Products Page
      {
        path: 'company/products',
        loadComponent: () =>
          import('./features/company/products/products.component').then(
            (m) => m.CompanyProductsComponent
          ),
      },
      // Public Employers Speak Page
      {
        path: 'company/employers-speak',
        loadComponent: () =>
          import('./features/company/employers-speak/employers-speak.component').then(
            (m) => m.EmployersSpeakComponent
          ),
      },

      // OAuth Callback (no guard - allows authentication)
      {
        path: 'auth/oauth/callback',
        loadComponent: () =>
          import('./features/auth/oauth-callback/oauth-callback.component').then(
            (m) => m.OAuthCallbackComponent
          ),
      },

      // Worker Authentication Routes (Guest only)
      {
        path: 'auth',
        canActivate: [guestGuard],
    children: [
      {
        path: 'login',
        loadComponent: () =>
          import('./features/auth/login/login.component').then((m) => m.LoginComponent),
      },
      {
        path: 'register',
        loadComponent: () =>
          import('./features/auth/register/register.component').then((m) => m.RegisterComponent),
      },
      {
        path: 'register/step-by-step',
        loadComponent: () =>
          import('./features/auth/register/multi-step-register/multi-step-register.component').then(
            (m) => m.MultiStepRegisterComponent
          ),
      },
      {
        path: 'forgot-password',
        loadComponent: () =>
          import('./features/auth/forgot-password/forgot-password.component').then(
            (m) => m.ForgotPasswordComponent
          ),
      },
    ],
  },

      // Company Authentication Routes (Guest only)
      {
        path: 'company/auth',
        canActivate: [guestGuard],
    children: [
      {
        path: 'login',
        loadComponent: () =>
          import('./features/company-auth/login/company-login.component').then(
            (m) => m.CompanyLoginComponent
          ),
      },
      {
        path: 'register',
        loadComponent: () =>
          import('./features/company-auth/register/company-register.component').then(
            (m) => m.CompanyRegisterComponent
          ),
      },
      {
        path: 'forgot-password',
        loadComponent: () =>
          import('./features/company-auth/forgot-password/forgot-password.component').then(
            (m) => m.CompanyForgotPasswordComponent
          ),
      },
    ],
  },

      // Hidden Admin Authentication Route
      {
        path: 'system/admin/login',
        canActivate: [guestGuard],
        loadComponent: () =>
          import('./features/admin-auth/login/admin-login.component').then(
            (m) => m.AdminLoginComponent
          ),
      },

      // Notifications Route (Authenticated users only)
      {
        path: 'notifications',
        canActivate: [authGuard],
        loadComponent: () =>
          import('./features/notifications/list/list.component').then(
            (m) => m.NotificationsListComponent
          ),
      },

      // Account Settings (Authenticated users only)
      {
        path: 'settings',
        canActivate: [authGuard],
        loadComponent: () =>
          import('./features/settings/settings.component').then((m) => m.SettingsComponent),
      },

      // Jobs Routes (Public)
      {
        path: 'jobs',
    children: [
      {
        path: '',
        loadComponent: () =>
          import('./features/jobs/job-list/job-list.component').then((m) => m.JobListComponent),
      },
      {
        path: ':id',
        loadComponent: () =>
          import('./features/jobs/job-detail/job-detail.component').then(
            (m) => m.JobDetailComponent
          ),
      },
    ],
  },

      // Companies Routes (Public)
      {
        path: 'companies',
    children: [
      {
        path: '',
        loadComponent: () =>
          import('./features/companies/company-list/company-list.component').then(
            (m) => m.CompanyListComponent
          ),
      },
      {
        path: ':id',
        loadComponent: () =>
          import('./features/companies/company-detail/company-detail.component').then(
            (m) => m.CompanyDetailComponent
          ),
      },
    ],
  },

      // Worker Routes
      {
        path: 'worker',
        canActivate: [authGuard, workerGuard],
    children: [
      {
        path: 'dashboard',
        loadComponent: () =>
          import('./features/dashboards/worker-dashboard/worker-dashboard.component').then(
            (m) => m.WorkerDashboardComponent
          ),
      },
      {
        path: 'profile',
        loadComponent: () =>
          import('./features/worker/profile/worker-profile.component').then(
            (m) => m.WorkerProfileComponent
          ),
      },
      {
        path: 'applications',
        loadComponent: () =>
          import('./features/worker/applications/worker-applications.component').then(
            (m) => m.WorkerApplicationsComponent
          ),
      },
      {
        path: 'subscriptions',
        loadComponent: () =>
          import('./features/worker/subscription-plans/subscription-plans.component').then(
            (m) => m.SubscriptionPlansComponent
          ),
      },
      {
        path: '',
        redirectTo: 'dashboard',
        pathMatch: 'full',
      },
    ],
  },

      // Company Routes
      {
        path: 'company',
        canActivate: [authGuard, companyGuard],
    children: [
      {
        path: 'dashboard',
        loadComponent: () =>
          import('./features/dashboards/company-dashboard/company-dashboard.component').then(
            (m) => m.CompanyDashboardComponent
          ),
      },
      {
        path: 'profile',
        loadComponent: () =>
          import('./features/company/profile/company-profile.component').then(
            (m) => m.CompanyProfileComponent
          ),
      },
      {
        path: 'subscription',
        redirectTo: 'company/products',
        pathMatch: 'full',
      },
      {
        path: 'applications',
        loadComponent: () =>
          import('./features/company/applications/company-applications.component').then(
            (m) => m.CompanyApplicationsComponent
          ),
      },
      {
        path: 'allcvs',
        loadComponent: () =>
          import('./features/company/workers/company-workers.component').then(
            (m) => m.CompanyWorkersComponent
          ),
      },
      {
        path: 'allcvs/view/:id',
        loadComponent: () =>
          import(
            './features/company/workers/view-worker-profile/view-worker-profile.component'
          ).then((m) => m.ViewWorkerProfileComponent),
        canActivate: [CompanySubscriptionGuard],
      },
      {
        path: 'tawteen',
        loadComponent: () =>
          import('./features/tawteen/tawteen.component').then((m) => m.TawteenComponent),
      },
      {
        path: 'freelancers',
        loadComponent: () =>
          import('./features/company/workers/freelancer-workers/freelancer-workers.component').then(
            (m) => m.FreelancerWorkersComponent
          ),
      },
      {
        path: 'professionals',
        loadComponent: () =>
          import(
            './features/company/workers/professional-workers/professional-workers.component'
          ).then((m) => m.ProfessionalWorkersComponent),
      },
      {
        path: 'workers',
        loadComponent: () =>
          import(
            './features/company/workers/unskilled-workers/unskilled-workers.component'
          ).then((m) => m.UnskilledWorkersComponent),
      },
      {
        path: 'jobs',
        children: [
          {
            path: '',
            loadComponent: () =>
              import('./features/company/jobs/company-jobs.component').then(
                (m) => m.CompanyJobsComponent
              ),
          },
          {
            path: 'view/:id',
            loadComponent: () =>
              import('./features/company/jobs/view-job/view-job.component').then(
                (m) => m.ViewJobComponent
              ),
          },
          {
            path: 'create',
            loadComponent: () =>
              import('./features/company/jobs/create-job/create-job.component').then(
                (m) => m.CreateJobComponent
              ),
            canActivate: [CompanySubscriptionGuard],
          },
          {
            path: 'edit/:id',
            loadComponent: () =>
              import('./features/company/jobs/edit-job/edit-job.component').then(
                (m) => m.EditJobComponent
              ),
          },
        ],
      },
      {
        path: '',
        redirectTo: 'dashboard',
        pathMatch: 'full',
      },
    ],
  },

      // Admin Routes
      {
        path: 'admin',
        canActivate: [authGuard, adminGuard],
    children: [
      {
        path: 'dashboard',
        loadComponent: () =>
          import('./features/dashboards/admin-dashboard/admin-dashboard.component').then(
            (m) => m.AdminDashboardComponent
          ),
      },
      {
        path: 'users',
        loadComponent: () =>
          import('./features/admin/users/users.component').then((m) => m.UsersComponent),
      },
      {
        path: '',
        redirectTo: 'dashboard',
        pathMatch: 'full',
      },
    ],
  },

      // Super Admin Routes
      {
        path: 'superadmin',
        canActivate: [authGuard, adminGuard],
    children: [
      {
        path: 'dashboard',
        loadComponent: () =>
          import('./features/dashboards/superadmin-dashboard/superadmin-dashboard.component').then(
            (m) => m.SuperadminDashboardComponent
          ),
      },
      {
        path: 'users',
        loadComponent: () =>
          import('./features/admin/user-management/user-management.component').then(
            (m) => m.UserManagementComponent
          ),
      },
      {
        path: 'subscriptions',
        loadComponent: () =>
          import('./features/admin/subscription-management/subscription-management.component').then(
            (m) => m.SubscriptionManagementComponent
          ),
      },
      {
        path: 'company-subscriptions',
        loadComponent: () =>
          import(
            './features/admin/company-subscription-management/company-subscription-management.component'
          ).then((m) => m.CompanySubscriptionManagementComponent),
      },
      {
        path: 'contact-messages',
        loadComponent: () =>
          import('./features/admin/contact-messages/contact-messages.component').then(
            (m) => m.ContactMessagesComponent
          ),
      },
      {
        path: '',
        redirectTo: 'dashboard',
        pathMatch: 'full',
      },
    ],
  },

      // Public Legal Pages
      {
        path: 'terms',
        loadComponent: () => import('./features/terms/terms.component').then((m) => m.TermsComponent),
      },
      {
        path: 'privacy',
        loadComponent: () =>
          import('./features/privacy/privacy.component').then((m) => m.PrivacyComponent),
      },
      {
        path: 'cookies',
        loadComponent: () =>
          import('./features/cookies/cookies.component').then((m) => m.CookiesComponent),
      },
      {
        path: 'subscription-policy',
        loadComponent: () =>
          import('./features/subscription-policy/subscription-policy.component').then((m) => m.SubscriptionPolicyComponent),
      },
      // Public Contact Page
      {
        path: 'contact',
        loadComponent: () =>
          import('./features/contact/contact.component').then((m) => m.ContactComponent),
      },

      // Error Routes
      {
        path: 'unauthorized',
        loadComponent: () =>
          import('./features/error/unauthorized/unauthorized.component').then(
            (m) => m.UnauthorizedComponent
          ),
      },
    ],
  },
  // Catch-all for routes without language prefix (redirect to default language)
  {
    path: '**',
    loadComponent: () =>
      import('./features/error/not-found/not-found.component').then((m) => m.NotFoundComponent),
  },
];
