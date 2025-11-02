# 🏗️ Backend & Frontend Architecture Documentation

## 📋 Table of Contents
1. [Backend Architecture (Laravel)](#backend-architecture-laravel)
2. [Frontend Architecture (Angular)](#frontend-architecture-angular)
3. [Technology Stack](#technology-stack)
4. [Key Patterns & Principles](#key-patterns--principles)

---

## 🚀 Backend Architecture (Laravel)

### **Technology Stack**
- **Framework**: Laravel 12
- **PHP Version**: PHP 8.2+
- **Database**: PostgreSQL (configured)
- **Authentication**: JWT (tymon/jwt-auth)
- **API Documentation**: Swagger/OpenAPI (darkaonline/l5-swagger)
- **Permissions**: Spatie Laravel Permission
- **OAuth**: Laravel Socialite (Google)
- **Queue**: Redis (Predis)
- **Payments**: Stripe & PayPal SDK

### **Architecture Pattern: Layered Architecture with DDD Principles**

The backend follows a **Layered Architecture** with **Domain-Driven Design (DDD)** principles:

```
┌─────────────────────────────────────────────────────────────┐
│                    Presentation Layer                        │
│  (HTTP Controllers, Middleware, Requests, Resources)        │
└─────────────────────────────────────────────────────────────┘
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                   Application Layer                          │
│  (Services, DTOs, Interfaces)                                │
└─────────────────────────────────────────────────────────────┘
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                      Domain Layer                            │
│  (Entities, Repository Interfaces)                           │
└─────────────────────────────────────────────────────────────┘
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                 Infrastructure Layer                         │
│  (Repository Implementations, Persistence)                   │
└─────────────────────────────────────────────────────────────┘
```

---

### **📁 Directory Structure**

```
app/
├── Application/                    # Application Layer (Business Logic)
│   ├── DTOs/                      # Data Transfer Objects
│   │   ├── CreateApplicationDTO.php
│   │   ├── CreateCompanyDTO.php
│   │   ├── CreateJobDTO.php
│   │   ├── CreateWorkerProfileDTO.php
│   │   ├── JobSearchDTO.php
│   │   ├── LoginUserDTO.php
│   │   ├── RegisterUserDTO.php
│   │   └── Update*.php            # Update DTOs
│   │
│   ├── Interfaces/                # Service Interfaces (Contracts)
│   │   ├── ApplicationServiceInterface.php
│   │   ├── AuthServiceInterface.php
│   │   ├── CompanyServiceInterface.php
│   │   ├── JobServiceInterface.php
│   │   ├── WorkerProfileServiceInterface.php
│   │   └── UserServiceInterface.php
│   │
│   └── Services/                  # Service Implementations
│       ├── ApplicationService.php
│       ├── AuthService.php
│       ├── CompanyService.php
│       ├── JobService.php
│       ├── JobMatchingService.php
│       ├── NotificationService.php
│       ├── WorkerProfileService.php
│       └── UserService.php
│
├── Console/                       # Artisan Commands
│   └── Commands/
│       ├── AssignSuperAdminRole.php
│       ├── FixUserRoles.php
│       └── GenerateTestToken.php
│
├── Domain/                        # Domain Layer (Core Business Entities)
│   ├── Entities/                 # Domain Entities (Eloquent Models)
│   │   ├── Application.php
│   │   ├── Company.php
│   │   ├── Job.php
│   │   ├── Notification.php
│   │   └── WorkerProfile.php
│   │
│   └── Repositories/             # Repository Interfaces (Domain Contracts)
│       ├── ApplicationRepositoryInterface.php
│       ├── CompanyRepositoryInterface.php
│       ├── JobRepositoryInterface.php
│       ├── NotificationRepositoryInterface.php
│       ├── UserRepositoryInterface.php
│       └── WorkerProfileRepositoryInterface.php
│
├── Enums/                         # Enumeration Classes
│   ├── ApplicationStatus.php
│   ├── CompanySize.php
│   ├── CompanyType.php
│   ├── Country.php
│   ├── EducationLevel.php
│   ├── Gender.php
│   ├── JobCategory.php
│   ├── JobStatus.php
│   ├── JobType.php
│   ├── NotificationType.php
│   ├── Profession.php
│   ├── ProfessionalLevel.php
│   ├── UserRole.php
│   ├── UserStatus.php
│   ├── WorkerType.php
│   └── ... (Skills, Languages, etc.)
│
├── Events/                        # Event Classes
│   ├── ApplicationStatusUpdated.php
│   ├── JobApplicationSubmitted.php
│   ├── NewJobApplication.php
│   ├── NewJobPosted.php
│   └── UserRegistered.php
│
├── Http/                          # HTTP Layer (Presentation)
│   ├── Controllers/
│   │   ├── Api/
│   │   │   └── V1/               # Version 1 API Controllers
│   │   │       ├── ApplicationController.php
│   │   │       ├── AuthController.php
│   │   │       ├── CompanyController.php
│   │   │       ├── JobController.php
│   │   │       ├── NotificationController.php
│   │   │       ├── WorkerProfileController.php
│   │   │       ├── GoogleAuthController.php
│   │   │       ├── PaymentController.php
│   │   │       └── ...
│   │   │
│   │   ├── Controller.php       # Base Controller
│   │   └── SwaggerController.php
│   │
│   ├── Middleware/               # Custom Middleware
│   │   ├── Authenticate.php
│   │   ├── CheckCompanySubscription.php
│   │   └── PermissionMiddleware.php
│   │
│   ├── Requests/                 # Form Request Validation
│   │   ├── CreateJobRequest.php
│   │   ├── UpdateJobRequest.php
│   │   ├── RegisterUserRequest.php
│   │   └── ...
│   │
│   ├── Resources/                # API Resources (Response Transformation)
│   │   ├── ApplicationResource.php
│   │   ├── CompanyResource.php
│   │   ├── JobResource.php
│   │   ├── UserResource.php
│   │   └── WorkerProfileResource.php
│   │
│   ├── Responses/                # Response Helpers
│   │   └── ApiResponse.php      # Standardized API Response
│   │
│   └── Traits/                   # Reusable Traits
│       ├── ApiResponseTrait.php
│       └── ...
│
├── Infrastructure/               # Infrastructure Layer
│   └── Repositories/            # Repository Implementations
│       ├── ApplicationRepository.php
│       ├── CompanyRepository.php
│       ├── JobRepository.php
│       ├── NotificationRepository.php
│       ├── UserRepository.php
│       └── WorkerProfileRepository.php
│
├── Jobs/                         # Queue Jobs
│   ├── ProcessApplicationStatusUpdateNotificationJob.php
│   ├── ProcessJobApplicationNotificationJob.php
│   └── SendNotificationJob.php
│
├── Listeners/                    # Event Listeners
│   ├── NotifyCompanyOfApplication.php
│   ├── SendApplicationStatusUpdateNotification.php
│   ├── SendJobApplicationNotification.php
│   ├── SendJobMatchNotification.php
│   └── SendWelcomeNotification.php
│
├── Models/                       # Eloquent Models (Shared/Base Models)
│   ├── User.php
│   ├── Permission.php
│   ├── SubscriptionPlan.php
│   ├── UserSubscription.php
│   ├── CompanySubscription.php
│   └── CompanySubscriptionPlan.php
│
├── Notifications/               # Notification Classes
│   ├── JobApplicationNotification.php
│   └── JobMatchNotification.php
│
├── Providers/                   # Service Providers
│   ├── ApplicationServiceProvider.php  # Binds Service Interfaces
│   ├── AppServiceProvider.php
│   ├── EventServiceProvider.php        # Event-Listener Mappings
│   └── RepositoryServiceProvider.php    # Binds Repository Interfaces
│
└── Services/                    # Additional Services
    └── PaymentService.php       # Payment Gateway Integration
```

---

### **🔄 Request Flow**

1. **HTTP Request** → Route (`routes/api_v1.php`)
2. **Route** → **Controller** (`app/Http/Controllers/Api/V1/`)
3. **Controller** → **Middleware** (Auth, Permission, Subscription checks)
4. **Controller** → **Form Request** (`app/Http/Requests/`) - Validation
5. **Controller** → **Service** (`app/Application/Services/`) - Business Logic
6. **Service** → **Repository Interface** (`app/Domain/Repositories/`)
7. **Repository Interface** → **Repository Implementation** (`app/Infrastructure/Repositories/`)
8. **Repository** → **Domain Entity** (`app/Domain/Entities/`)
9. **Entity** → **Database** (via Eloquent ORM)
10. **Response** → **Resource** (`app/Http/Resources/`) - Data Transformation
11. **Resource** → **Controller** → **JSON Response**

---

### **📦 Key Components**

#### **1. Controllers** (`app/Http/Controllers/Api/V1/`)
- Handle HTTP requests/responses
- Validate input via Form Requests
- Call Services for business logic
- Return standardized API responses

#### **2. Services** (`app/Application/Services/`)
- Contain business logic
- Coordinate between Controllers and Repositories
- Implement service interfaces for dependency injection
- Handle transactions, logging, events

#### **3. Repositories** (`app/Infrastructure/Repositories/`)
- Abstract database operations
- Implement repository interfaces
- Use Eloquent ORM for database queries
- Provide reusable data access methods

#### **4. DTOs** (`app/Application/DTOs/`)
- Data Transfer Objects
- Encapsulate data structure
- Provide validation and transformation methods

#### **5. Domain Entities** (`app/Domain/Entities/`)
- Core business entities
- Extend Eloquent Models
- Define relationships
- Contain business rules

#### **6. Events & Listeners**
- Decouple application logic
- Handle side effects (notifications, logging)
- Async processing via Queue Jobs

---

### **🔐 Security & Authentication**

- **JWT Authentication**: `tymon/jwt-auth`
- **Google OAuth**: Laravel Socialite
- **Role-Based Access Control**: Spatie Laravel Permission
- **Middleware**: Custom authentication and permission checks
- **API Versioning**: `/api/v1` prefix

---

### **📊 Database Structure**

- **Migrations**: `database/migrations/`
- **Seeders**: `database/seeders/`
- **Factories**: `database/factories/`
- Main tables: `users`, `worker_profiles`, `companies`, `jobs`, `applications`, `notifications`, `subscriptions`

---

## ⚡ Frontend Architecture (Angular)

### **Technology Stack**
- **Framework**: Angular 20
- **Language**: TypeScript 5.9
- **UI Library**: PrimeNG 17
- **Styling**: Tailwind CSS 3.4, SCSS
- **State Management**: RxJS Signals
- **Real-time**: Laravel Echo, Pusher JS
- **HTTP Client**: Angular HttpClient
- **Routing**: Angular Router with lazy loading
- **Animations**: Angular Animations

### **Architecture Pattern: Feature-Based Architecture**

The frontend follows a **Feature-Based Architecture** with **Core Modules**:

```
┌─────────────────────────────────────────────────────────────┐
│                    Core Layer                                │
│  (Services, Guards, Interceptors, Models, Utils)             │
└─────────────────────────────────────────────────────────────┘
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                  Feature Modules                             │
│  (Auth, Jobs, Companies, Worker, Company, Admin)            │
└─────────────────────────────────────────────────────────────┘
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                 Shared Components                            │
│  (Header, Footer, Cards, Dialogs)                           │
└─────────────────────────────────────────────────────────────┘
```

---

### **📁 Directory Structure**

```
frontend/
├── src/
│   ├── app/
│   │   ├── app.config.ts          # Application Configuration
│   │   ├── app.routes.ts          # Main Routing Configuration
│   │   ├── app.ts                 # Root Component
│   │   ├── app.html               # Root Template
│   │   ├── app.scss               # Global Styles
│   │   │
│   │   ├── core/                  # Core Module (Singleton Services)
│   │   │   ├── guards/           # Route Guards
│   │   │   │   ├── auth.guard.ts
│   │   │   │   ├── guest.guard.ts
│   │   │   │   ├── role.guard.ts
│   │   │   │   └── company-subscription.guard.ts
│   │   │   │
│   │   │   ├── interceptors/     # HTTP Interceptors
│   │   │   │   ├── auth.interceptor.ts    # JWT Token Injection
│   │   │   │   ├── error.interceptor.ts   # Error Handling
│   │   │   │   └── index.ts
│   │   │   │
│   │   │   ├── models/           # TypeScript Models/Interfaces
│   │   │   │   ├── user.model.ts
│   │   │   │   ├── job.model.ts
│   │   │   │   ├── company.model.ts
│   │   │   │   ├── worker-profile.model.ts
│   │   │   │   ├── application.model.ts
│   │   │   │   ├── notification.model.ts
│   │   │   │   ├── subscription.model.ts
│   │   │   │   ├── api-response.model.ts
│   │   │   │   └── index.ts
│   │   │   │
│   │   │   ├── services/         # Core Services (Injectable)
│   │   │   │   ├── api.service.ts          # Base HTTP Service
│   │   │   │   ├── auth.service.ts         # Authentication
│   │   │   │   ├── job.service.ts          # Job Operations
│   │   │   │   ├── company.service.ts      # Company Operations
│   │   │   │   ├── worker-profile.service.ts
│   │   │   │   ├── application.service.ts
│   │   │   │   ├── notification.service.ts # Real-time Notifications
│   │   │   │   ├── theme.service.ts        # Theme Management
│   │   │   │   ├── enum.service.ts         # Enum Helpers
│   │   │   │   └── ...
│   │   │   │
│   │   │   ├── styles/          # Global Theme Styles
│   │   │   │   ├── dark-theme.scss
│   │   │   │   └── amaniya-theme.scss
│   │   │   │
│   │   │   └── utils/           # Utility Functions
│   │   │       └── formatting.util.ts
│   │   │
│   │   ├── features/            # Feature Modules (Lazy Loaded)
│   │   │   ├── home/           # Public Home Page
│   │   │   │   ├── home.component.ts
│   │   │   │   ├── home.component.html
│   │   │   │   └── home.component.scss
│   │   │   │
│   │   │   ├── auth/           # Worker Authentication
│   │   │   │   ├── login/
│   │   │   │   │   ├── login.component.ts
│   │   │   │   │   ├── login.component.html
│   │   │   │   │   └── login.component.scss
│   │   │   │   └── register/
│   │   │   │       ├── register.component.ts
│   │   │   │       └── multi-step-register/
│   │   │   │           └── ...
│   │   │   │
│   │   │   ├── company-auth/  # Company Authentication
│   │   │   │   ├── login/
│   │   │   │   └── register/
│   │   │   │
│   │   │   ├── admin-auth/    # Admin Authentication
│   │   │   │   └── login/
│   │   │   │
│   │   │   ├── jobs/          # Job Listings (Public)
│   │   │   │   ├── job-list/
│   │   │   │   └── job-detail/
│   │   │   │
│   │   │   ├── companies/     # Company Listings (Public)
│   │   │   │   ├── company-list/
│   │   │   │   └── company-detail/
│   │   │   │
│   │   │   ├── worker/        # Worker Features
│   │   │   │   ├── applications/
│   │   │   │   ├── profile/
│   │   │   │   ├── subscription-plans/
│   │   │   │   └── subscription-cards/
│   │   │   │
│   │   │   ├── company/       # Company Features
│   │   │   │   ├── dashboard/
│   │   │   │   ├── profile/
│   │   │   │   ├── jobs/      # Job Management
│   │   │   │   │   ├── company-jobs.component.ts
│   │   │   │   │   ├── create-job/
│   │   │   │   │   ├── edit-job/
│   │   │   │   │   └── view-job/
│   │   │   │   ├── applications/  # Application Management
│   │   │   │   ├── workers/       # Worker Search & View
│   │   │   │   │   ├── company-workers.component.ts
│   │   │   │   │   ├── view-worker-profile/
│   │   │   │   │   ├── freelancer-workers/
│   │   │   │   │   └── professional-workers/
│   │   │   │   ├── subscription/  # Subscription Management
│   │   │   │   └── tawteen/       # Tawteen Feature
│   │   │   │
│   │   │   ├── dashboards/    # Dashboards by Role
│   │   │   │   ├── worker-dashboard/
│   │   │   │   ├── company-dashboard/
│   │   │   │   ├── admin-dashboard/
│   │   │   │   └── superadmin-dashboard/
│   │   │   │
│   │   │   ├── admin/         # Admin Features
│   │   │   │   ├── user-management/
│   │   │   │   ├── subscription-management/
│   │   │   │   └── company-subscription-management/
│   │   │   │
│   │   │   ├── notifications/ # Notifications List
│   │   │   │   └── list/
│   │   │   │
│   │   │   └── error/        # Error Pages
│   │   │       ├── not-found/
│   │   │       └── unauthorized/
│   │   │
│   │   └── shared/           # Shared Components
│   │       └── components/
│   │           ├── header/              # Navigation Header
│   │           ├── footer/              # Footer
│   │           ├── job-card/            # Job Card Component
│   │           ├── company-grid/        # Company Grid
│   │           ├── application-card/    # Application Card
│   │           ├── create-job-dialog/   # Job Creation Dialog
│   │           ├── job-details-dialog/  # Job Details Dialog
│   │           ├── theme-toggle/        # Theme Switcher
│   │           └── ...
│   │
│   ├── assets/                # Static Assets
│   │   └── images/
│   │       ├── default-avatar.svg
│   │       └── uae-professionals-meeting.jpg
│   │
│   ├── environments/         # Environment Configuration
│   │   ├── environment.ts        # Development
│   │   └── environment.prod.ts   # Production
│   │
│   ├── index.html            # Entry HTML
│   ├── main.ts               # Bootstrap File
│   └── styles.scss           # Global Styles
│
├── angular.json              # Angular CLI Configuration
├── package.json             # Dependencies
├── tailwind.config.js       # Tailwind Configuration
└── tsconfig.json            # TypeScript Configuration
```

---

### **🔄 Request Flow**

1. **User Action** → Component
2. **Component** → **Service** (Core Service)
3. **Service** → **HTTP Interceptor** (Auth, Error)
4. **Interceptor** → **HTTP Client**
5. **HTTP Client** → **Backend API**
6. **Response** → **Interceptor** (Error Handling)
7. **Interceptor** → **Service**
8. **Service** → **Component** (via RxJS Observable/Signal)
9. **Component** → **View** (Template Update)

---

### **📦 Key Components**

#### **1. Core Services** (`src/app/core/services/`)
- **ApiService**: Base HTTP client wrapper
- **AuthService**: JWT authentication, Google OAuth, user state (Signals)
- **JobService**: Job CRUD, search, recommendations
- **CompanyService**: Company operations
- **WorkerProfileService**: Profile management
- **NotificationService**: Real-time notifications (Laravel Echo/Pusher)
- **ThemeService**: Dark/Light theme management

#### **2. Guards** (`src/app/core/guards/`)
- **authGuard**: Protects authenticated routes
- **guestGuard**: Prevents logged-in users from accessing auth pages
- **roleGuard**: Role-based access (worker, company, admin)
- **companySubscriptionGuard**: Subscription-based feature access

#### **3. Interceptors** (`src/app/core/interceptors/`)
- **authInterceptor**: Automatically injects JWT token
- **errorInterceptor**: Centralized error handling and notifications

#### **4. Models** (`src/app/core/models/`)
- TypeScript interfaces matching backend DTOs
- Type-safe data structures
- Enum definitions

#### **5. Features** (`src/app/features/`)
- Feature-based organization
- Lazy-loaded modules for performance
- Self-contained feature logic

#### **6. Shared Components** (`src/app/shared/components/`)
- Reusable UI components
- Consistent design patterns
- PrimeNG integration

---

### **🎨 Styling & Theming**

- **Tailwind CSS**: Utility-first CSS framework
- **SCSS**: Component-specific styles
- **PrimeNG Themes**: Custom theme integration
- **Dark Mode**: Full dark theme support via ThemeService
- **Responsive Design**: Mobile-first approach

---

### **🔐 Authentication & Authorization**

- **JWT Storage**: LocalStorage
- **Token Refresh**: Automatic via interceptor
- **Role Guards**: Route-level protection
- **Permission Checks**: Component-level access control

---

### **📡 Real-time Features**

- **Laravel Echo**: Real-time event listening
- **Pusher JS**: WebSocket connection
- **Notification Service**: Real-time notification updates

---

### **🛣️ Routing Structure**

Routes are defined in `app.routes.ts` with:
- **Lazy Loading**: All feature modules are lazy-loaded
- **Route Guards**: Protection at route level
- **Nested Routes**: Child routes for feature organization
- **Route Groups**: Grouped by user role

**Route Categories:**
- Public routes: `/`, `/jobs`, `/companies`
- Auth routes: `/auth/login`, `/auth/register`
- Worker routes: `/worker/*` (protected)
- Company routes: `/company/*` (protected)
- Admin routes: `/admin/*`, `/superadmin/*` (protected)

---

## 🛠️ Technology Stack Summary

### **Backend**
- Laravel 12
- PHP 8.2+
- PostgreSQL
- JWT Auth
- Redis (Queue)
- Swagger/OpenAPI
- Spatie Permissions

### **Frontend**
- Angular 20
- TypeScript 5.9
- PrimeNG 17
- Tailwind CSS 3.4
- RxJS 7.8
- Laravel Echo
- Pusher JS

---

## 🎯 Key Patterns & Principles

### **Backend**

1. **Dependency Injection**: Services and repositories injected via interfaces
2. **Repository Pattern**: Abstracts data access
3. **Service Layer**: Business logic separation
4. **DTO Pattern**: Data transfer objects for validation
5. **Event-Driven**: Events and listeners for decoupling
6. **SOLID Principles**: Interface segregation, dependency inversion

### **Frontend**

1. **Feature Modules**: Organized by feature
2. **Lazy Loading**: Performance optimization
3. **Service Pattern**: Injectable services for business logic
4. **Reactive Programming**: RxJS Observables and Signals
5. **Guard Pattern**: Route protection
6. **Interceptor Pattern**: Cross-cutting concerns (auth, errors)

---

## 📝 API Communication

### **Backend API**
- **Base URL**: `/api/v1`
- **Authentication**: Bearer Token (JWT)
- **Response Format**: Standardized JSON (ApiResponse)
- **Versioning**: URL-based versioning (`/api/v1`)

### **Frontend API Calls**
- **Base Service**: `ApiService` wraps HttpClient
- **Service Methods**: Feature-specific services
- **Error Handling**: Centralized via interceptor
- **Token Management**: Automatic via auth interceptor

---

## 🔄 Data Flow Example: Creating a Job

**Backend Flow:**
1. Request → `JobController::store()`
2. Validation → `CreateJobRequest`
3. DTO Creation → `CreateJobDTO`
4. Business Logic → `JobService::createJob()`
5. Data Access → `JobRepository::create()`
6. Entity → `Job` model
7. Database → Insert via Eloquent
8. Event → `NewJobPosted` event fired
9. Response → `JobResource` (transformed)
10. JSON → Standardized API response

**Frontend Flow:**
1. User Action → `CreateJobDialogComponent`
2. Form Submission → `JobService.createJob()`
3. HTTP Request → `ApiService.post()`
4. Interceptor → Adds JWT token
5. Backend API → `/api/v1/jobs`
6. Response → Observable stream
7. Success → Update UI, show notification
8. Error → Error interceptor handles it

---

## 📚 Additional Resources

- **API Documentation**: Swagger UI at `/api/v1/docs`
- **Migration Files**: `database/migrations/`
- **Environment Config**: `.env` (backend), `environment.ts` (frontend)
- **Route Files**: `routes/api_v1.php` (backend), `app.routes.ts` (frontend)

---

**Last Updated**: November 2024
**Architecture Version**: 1.0

