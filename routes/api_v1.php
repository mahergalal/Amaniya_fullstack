<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ForgotPasswordController;
use App\Http\Controllers\Api\V1\GoogleAuthController;
use App\Http\Controllers\Api\V1\WorkerProfileController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\JobController;
use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\EnumController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProfessionalPaymentController;
use App\Http\Controllers\Api\V1\CompanySubscriptionPlanController;
use App\Http\Controllers\Api\V1\CompanySubscriptionController;
use App\Http\Controllers\Api\V1\CompanySubscriptionRequestController;
use App\Http\Controllers\Api\V1\DemoRequestController;
use App\Http\Controllers\Api\V1\ContactMessageController;
use App\Http\Controllers\Api\V1\SubscriptionRequestController;
use App\Http\Middleware\CheckCompanySubscription;

/**
 * Amaniya Job Platform API Routes - Version 1
 * 
 * All routes are prefixed with /api/v1
 * Authentication uses JWT with Bearer tokens
 */

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    // Login route – per-user throttling is handled in LoginRequest (identifier + IP),
    // so we don't apply global IP-based throttling here to avoid blocking other users.
    Route::post('login', [AuthController::class, 'login'])->name('auth.login');

    // Forgot-password request – keep moderate IP-based throttling for abuse protection.
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('forgot-password/request', [ForgotPasswordController::class, 'sendOtp'])->name('auth.forgot-password.request');
    });
    
    Route::middleware('throttle:30,1')->group(function () {
        Route::get('check-email', [AuthController::class, 'checkEmail'])->name('auth.check-email');
    });

    Route::middleware('throttle:10,60')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->name('auth.register');
        Route::post('register/multi-step', [AuthController::class, 'multiStepRegister'])->name('auth.multi-step-register');
    });
    
    Route::middleware('throttle:3,1')->group(function () {
        Route::post('forgot-password/reset', [ForgotPasswordController::class, 'resetPassword'])->name('auth.forgot-password.reset');
    });
    
    // Google OAuth routes (with session middleware for OAuth flow)
    Route::middleware(['web'])->group(function () {
        Route::get('google', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
        Route::get('google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
    });
    
    // Refresh endpoint - allows expired tokens within refresh_ttl window
    Route::post('refresh', [AuthController::class, 'refresh'])->name('auth.refresh');
    
    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('change-password', [AuthController::class, 'changePassword'])->name('auth.change-password');
        Route::delete('delete-account', [AuthController::class, 'deleteAccount'])->name('auth.delete-account');
        
        // Google OAuth management routes
        Route::post('google/link', [GoogleAuthController::class, 'link'])->name('auth.google.link');
        Route::delete('google/unlink', [GoogleAuthController::class, 'unlink'])->name('auth.google.unlink');
    });
});

/*
|--------------------------------------------------------------------------
| Worker Profile Routes (Public - for company search/discovery)
|--------------------------------------------------------------------------
*/
Route::prefix('worker-profiles')->group(function () {
    // Public routes (for company search/discovery)
    Route::get('/', [WorkerProfileController::class, 'index'])->name('worker-profiles.index');
    Route::get('search-options', [WorkerProfileController::class, 'getSearchOptions'])->name('worker-profiles.search-options');
    Route::get('debug-locations', [WorkerProfileController::class, 'debugLocations'])->name('worker-profiles.debug-locations');
    Route::get('{id}', [WorkerProfileController::class, 'show'])
        ->middleware(['auth:api', CheckCompanySubscription::class . ':view_profile'])
        ->name('worker-profiles.show');
    Route::get('{id}/download-cv', [WorkerProfileController::class, 'downloadCV'])
        ->middleware(['auth:api', CheckCompanySubscription::class . ':download_cv'])
        ->name('worker-profiles.download-cv');
});

Route::prefix('worker')->group(function () {
    // Worker profile management (authenticated routes)
    Route::prefix('me')->middleware('auth:api')->group(function () {
        Route::get('/', [WorkerProfileController::class, 'showMyProfile'])->name('worker.me.show');
        Route::post('/', [WorkerProfileController::class, 'store'])->middleware('permission:worker-profiles:create')->name('worker.me.store');
        Route::put('/', [WorkerProfileController::class, 'updateMyProfile'])->middleware('permission:worker-profiles:edit-own')->name('worker.me.update');
        Route::delete('/', [WorkerProfileController::class, 'destroyMyProfile'])->middleware('permission:worker-profiles:delete')->name('worker.me.destroy');
        
        // Profile-specific actions
        Route::get('matching-jobs', [WorkerProfileController::class, 'matchingJobs'])->name('worker.me.matching-jobs');
        Route::post('upload-cv', [WorkerProfileController::class, 'uploadCV'])->middleware('permission:worker-profiles:upload-cv')->name('worker.me.upload-cv');
        Route::post('upload-profile-photo', [WorkerProfileController::class, 'uploadProfilePhoto'])->middleware('permission:worker-profiles:upload-photo')->name('worker.me.upload-profile-photo');
        Route::post('upload-cover-photo', [WorkerProfileController::class, 'uploadCoverPhoto'])->middleware('permission:worker-profiles:upload-photo')->name('worker.me.upload-cover-photo');
        Route::post('skills', [WorkerProfileController::class, 'addSkill'])->middleware('permission:worker-profiles:manage-skills')->name('worker.me.add-skill');
        Route::delete('skills', [WorkerProfileController::class, 'removeSkill'])->middleware('permission:worker-profiles:manage-skills')->name('worker.me.remove-skill');
        
        // Comprehensive profile sections
        Route::put('personal-information', [WorkerProfileController::class, 'updatePersonalInformation'])->middleware('permission:worker-profiles:edit-own')->name('worker.me.update-personal-information');
        Route::put('education', [WorkerProfileController::class, 'updateEducation'])->middleware('permission:worker-profiles:edit-own')->name('worker.me.update-education');
        Route::put('work-experience', [WorkerProfileController::class, 'updateWorkExperience'])->middleware('permission:worker-profiles:edit-own')->name('worker.me.update-work-experience');
        Route::put('job-preferences', [WorkerProfileController::class, 'updateJobPreferences'])->middleware('permission:worker-profiles:edit-own')->name('worker.me.update-job-preferences');
        Route::put('profile-summary', [WorkerProfileController::class, 'updateProfileSummary'])->middleware('permission:worker-profiles:edit-own')->name('worker.me.update-profile-summary');
    });
});

/*
|--------------------------------------------------------------------------
| User Profile Management Routes (Consolidated under /me)
|--------------------------------------------------------------------------
*/
Route::prefix('me')->middleware('auth:api')->group(function () {
    // Profile data with filtering
    Route::get('/', [AuthController::class, 'me'])->name('me.profile');
    
    // Company profile management
    Route::prefix('company')->group(function () {
        Route::get('/', [CompanyController::class, 'showMyCompany'])->name('me.company.show');
        Route::post('/', [CompanyController::class, 'store'])->middleware('permission:companies:create')->name('me.company.store');
        Route::put('/', [CompanyController::class, 'updateMyCompany'])->middleware('permission:companies:edit-own')->name('me.company.update');
        Route::delete('/', [CompanyController::class, 'destroyMyCompany'])->middleware('permission:companies:delete')->name('me.company.destroy');
        
        // Company-specific actions
        Route::post('upload-logo', [CompanyController::class, 'uploadLogo'])->middleware('permission:companies:upload-logo')->name('me.company.upload-logo');
        Route::post('upload-cover-photo', [CompanyController::class, 'uploadCoverPhoto'])->middleware('permission:companies:upload-photo')->name('me.company.upload-cover-photo');
        Route::get('statistics', [CompanyController::class, 'statistics'])->middleware('permission:analytics:view')->name('me.company.statistics');
        
        // Company jobs management
        Route::get('jobs', [JobController::class, 'myCompanyJobs'])->middleware('permission:jobs:view')->name('me.company.jobs');
        
        // HR User management (company admin only)
        Route::post('hr-users', [CompanyController::class, 'createHRUser'])->middleware('permission:users:create')->name('me.company.create-hr-user');
        Route::get('hr-users/{hrUser}', [CompanyController::class, 'getHRUser'])->middleware('permission:users:view')->name('me.company.get-hr-user');
        Route::put('hr-users/{hrUser}', [CompanyController::class, 'updateHRUser'])->middleware('permission:users:edit')->name('me.company.update-hr-user');
        Route::delete('hr-users/{hrUser}', [CompanyController::class, 'deleteHRUser'])->middleware('permission:users:delete')->name('me.company.delete-hr-user');
    });
    
    // Application management
    Route::prefix('applications')->group(function () {
        Route::get('/', [ApplicationController::class, 'myApplications'])->name('me.applications.index');
        Route::get('statistics', [ApplicationController::class, 'statistics'])->name('me.applications.statistics');
    });
    
    // Job recommendations
    Route::get('recommended-jobs', [JobController::class, 'recommended'])->name('me.recommended-jobs');
});


/*
|--------------------------------------------------------------------------
| Company Routes
|--------------------------------------------------------------------------
*/
Route::prefix('companies')->group(function () {
    // Public routes
    Route::get('/', [CompanyController::class, 'index'])->name('companies.index');
    Route::get('{id}', [CompanyController::class, 'show'])->name('companies.show');
    Route::get('{id}/jobs', [CompanyController::class, 'getCompanyJobs'])->name('companies.jobs');
    
    // Protected routes
    Route::middleware('auth:api')->group(function () {
        Route::post('/', [CompanyController::class, 'store'])->middleware('permission:companies:create')->name('companies.store');
        Route::put('{id}', [CompanyController::class, 'update'])->middleware('permission:companies:edit-own')->name('companies.update');
        Route::delete('{id}', [CompanyController::class, 'destroy'])->middleware('permission:companies:delete')->name('companies.destroy');
        
        // Company-specific actions
        Route::post('me/upload-logo', [CompanyController::class, 'uploadLogo'])->middleware('permission:companies:upload-logo')->name('companies.upload-logo');
        Route::post('me/upload-cover-photo', [CompanyController::class, 'uploadCoverPhoto'])->middleware('permission:companies:upload-photo')->name('companies.upload-cover-photo');
        Route::get('me/statistics', [CompanyController::class, 'statistics'])->middleware('permission:analytics:view')->name('companies.statistics');
    });
});

/*
|--------------------------------------------------------------------------
| Job Routes
|--------------------------------------------------------------------------
*/
Route::prefix('jobs')->group(function () {
    // Public routes
    Route::get('/', [JobController::class, 'index'])->name('jobs.index');
    Route::get('search', [JobController::class, 'search'])->name('jobs.search');
    Route::get('recent', [JobController::class, 'recent'])->name('jobs.recent');
    Route::get('{id}', [JobController::class, 'show'])->name('jobs.show');
    Route::get('{id}/statistics', [JobController::class, 'statistics'])->name('jobs.statistics');
    Route::post('{id}/view', [JobController::class, 'incrementView'])->name('jobs.increment-view');
    
    // Protected routes
    Route::middleware('auth:api')->group(function () {
        // Job management (company_admin only)
        Route::post('/', [JobController::class, 'store'])
            ->middleware(['permission:jobs:create', CheckCompanySubscription::class . ':post_job'])
            ->name('jobs.store');
        Route::put('{id}', [JobController::class, 'update'])->middleware('permission:jobs:edit-own')->name('jobs.update');
        Route::delete('{id}', [JobController::class, 'destroy'])->middleware('permission:jobs:delete-own')->name('jobs.destroy');
        Route::patch('{id}/status', [JobController::class, 'updateStatus'])->middleware('permission:jobs:publish')->name('jobs.update-status');
        
        // Worker-specific routes
        Route::get('recommended/me', [JobController::class, 'recommended'])->name('jobs.recommended');
    });
});

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
*/
Route::prefix('applications')->middleware('auth:api')->group(function () {
    // General application routes
    Route::get('/', [ApplicationController::class, 'index'])->middleware('permission:applications:view')->name('applications.index');
    Route::get('{id}', [ApplicationController::class, 'show'])->middleware('permission:applications:view')->name('applications.show');
    Route::delete('{id}', [ApplicationController::class, 'destroy'])->middleware('permission:applications:withdraw')->name('applications.destroy');
    
    // Application management
    Route::patch('{id}/status', [ApplicationController::class, 'updateStatus'])->middleware('permission:applications:update-status')->name('applications.update-status');
    Route::patch('bulk/status', [ApplicationController::class, 'bulkUpdateStatus'])->middleware('permission:applications:bulk-update')->name('applications.bulk-update-status');
    
    // Statistics
    Route::get('me/statistics', [ApplicationController::class, 'statistics'])->name('applications.statistics');
    
    // Job-specific applications
    Route::get('job/{jobId}', [ApplicationController::class, 'byJob'])->middleware('permission:applications:view-company')->name('applications.by-job');
});

/*
|--------------------------------------------------------------------------
| Job Application Submission Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:api')->group(function () {
    Route::post('jobs/{job}/apply', [ApplicationController::class, 'store'])->middleware('permission:applications:apply')->name('jobs.apply');
});

/*
|--------------------------------------------------------------------------
| User Management Routes (Super Admin)
|--------------------------------------------------------------------------
*/
Route::prefix('users')->middleware(['auth:api', 'permission:system:manage'])->group(function () {
    // User CRUD operations (super admin only)
    Route::get('/', [UserController::class, 'index'])->name('users.index');
    Route::post('/', [UserController::class, 'store'])->name('users.store');
    
    // User role-specific listings (must come before {id} route)
    Route::get('company-admins', [UserController::class, 'companyAdmins'])->name('users.company-admins');
    Route::get('workers', [UserController::class, 'workers'])->name('users.workers');
    
    // User status management routes (must come before {id} route)
    Route::get('by-status/{status}', [UserController::class, 'getByStatus'])->name('users.by-status');
    
    // Individual user operations (must come after specific routes)
    Route::get('{id}', [UserController::class, 'show'])->name('users.show');
    Route::put('{id}', [UserController::class, 'update'])->name('users.update');
    Route::delete('{id}', [UserController::class, 'destroy'])->name('users.destroy');
    
    // User status management
    Route::patch('{id}/status', [UserController::class, 'updateStatus'])->name('users.update-status');
    Route::patch('{id}/activate', [UserController::class, 'activate'])->name('users.activate');
    Route::patch('{id}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
});

/*
|--------------------------------------------------------------------------
| Permission & Role Management Routes
|--------------------------------------------------------------------------
*/
Route::prefix('permissions')->middleware(['auth:api'])->group(function () {
    // View permissions and roles (admin only)
    Route::middleware('permission:admin:manage-roles')->group(function () {
        Route::get('roles', [PermissionController::class, 'getRoles'])->name('permissions.roles');
        Route::get('permissions', [PermissionController::class, 'getPermissions'])->name('permissions.permissions');
        Route::get('roles/{roleName}/permissions', [PermissionController::class, 'getRolePermissions'])->name('permissions.role-permissions');
        Route::get('roles/{roleName}/users', [PermissionController::class, 'getUsersWithRole'])->name('permissions.role-users');
    });
    
    // User permission management (admin only)
    Route::middleware('permission:admin:manage-roles')->group(function () {
        Route::get('users/{user}/permissions', [PermissionController::class, 'getUserPermissions'])->name('permissions.user-permissions');
        Route::post('users/{user}/roles', [PermissionController::class, 'assignRole'])->name('permissions.assign-role');
        Route::delete('users/{user}/roles', [PermissionController::class, 'removeRole'])->name('permissions.remove-role');
        Route::put('users/{user}/roles', [PermissionController::class, 'syncRoles'])->name('permissions.sync-roles');
        Route::post('users/{user}/permissions', [PermissionController::class, 'givePermission'])->name('permissions.give-permission');
        Route::delete('users/{user}/permissions', [PermissionController::class, 'revokePermission'])->name('permissions.revoke-permission');
        Route::post('users/{user}/check-permission', [PermissionController::class, 'checkPermission'])->name('permissions.check-permission');
    });
    
    // System administration (super admin only)
    Route::middleware('permission:admin:manage-settings')->group(function () {
        Route::post('initialize-roles', [PermissionController::class, 'initializeUserRoles'])->name('permissions.initialize-roles');
    });
});

/*
|--------------------------------------------------------------------------
| Notification Routes
|--------------------------------------------------------------------------
*/
Route::prefix('notifications')->middleware(['auth:api'])->group(function () {
    // User notification management
    Route::get('/', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('unread', [NotificationController::class, 'unread'])->name('notifications.unread');
    Route::get('statistics', [NotificationController::class, 'statistics'])->name('notifications.statistics');
    Route::get('{notification}', [NotificationController::class, 'show'])->name('notifications.show');
    
    // Mark notifications as read
    Route::patch('{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::patch('mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    Route::patch('bulk/mark-read', [NotificationController::class, 'bulkMarkAsRead'])->name('notifications.bulk-mark-read');
    
    // Delete notifications
    Route::delete('{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::delete('bulk/delete', [NotificationController::class, 'bulkDelete'])->name('notifications.bulk-delete');
    
    // Admin-only notification management
    Route::middleware('permission:notifications:send')->group(function () {
        Route::post('/', [NotificationController::class, 'create'])->name('notifications.create');
        Route::post('maintenance', [NotificationController::class, 'sendMaintenanceNotification'])->name('notifications.maintenance');
    });
    
    // System administration
    Route::middleware('permission:admin:manage-settings')->group(function () {
        Route::delete('cleanup', [NotificationController::class, 'cleanup'])->name('notifications.cleanup');
    });
});

/*
|--------------------------------------------------------------------------
| Subscription Management Routes
|--------------------------------------------------------------------------
*/
// Public subscription plans (for workers to view)
Route::prefix('subscriptions')->group(function () {
    Route::get('plans/active', function(Request $request) {
        return app(App\Http\Controllers\Api\V1\SubscriptionPlanController::class)->index($request->merge(['active_only' => true]));
    })->name('subscriptions.plans.active');
});

Route::prefix('subscriptions')->middleware(['auth:api'])->group(function () {
    // Subscription Plans (admin only)
    Route::middleware('permission:admin:manage-settings')->group(function () {
        Route::get('plans', [App\Http\Controllers\Api\V1\SubscriptionPlanController::class, 'index'])->name('subscriptions.plans.index');
        Route::post('plans', [App\Http\Controllers\Api\V1\SubscriptionPlanController::class, 'store'])->name('subscriptions.plans.store');
        Route::get('plans/{subscription_plan}', [App\Http\Controllers\Api\V1\SubscriptionPlanController::class, 'show'])->name('subscriptions.plans.show');
        Route::put('plans/{subscription_plan}', [App\Http\Controllers\Api\V1\SubscriptionPlanController::class, 'update'])->name('subscriptions.plans.update');
        Route::delete('plans/{subscription_plan}', [App\Http\Controllers\Api\V1\SubscriptionPlanController::class, 'destroy'])->name('subscriptions.plans.destroy');
        Route::patch('plans/{subscription_plan}/toggle-status', [App\Http\Controllers\Api\V1\SubscriptionPlanController::class, 'toggleStatus'])->name('subscriptions.plans.toggle-status');
        Route::get('plans-stats', [App\Http\Controllers\Api\V1\SubscriptionPlanController::class, 'stats'])->name('subscriptions.plans.stats');
    });
    
    // User Subscriptions (admin only)
    Route::middleware('permission:admin:manage-settings')->group(function () {
        Route::get('user-subscriptions', [App\Http\Controllers\Api\V1\UserSubscriptionController::class, 'index'])->name('subscriptions.user-subscriptions.index');
        Route::post('user-subscriptions', [App\Http\Controllers\Api\V1\UserSubscriptionController::class, 'store'])->name('subscriptions.user-subscriptions.store');
        Route::get('user-subscriptions/{user_subscription}', [App\Http\Controllers\Api\V1\UserSubscriptionController::class, 'show'])->name('subscriptions.user-subscriptions.show');
        Route::put('user-subscriptions/{user_subscription}', [App\Http\Controllers\Api\V1\UserSubscriptionController::class, 'update'])->name('subscriptions.user-subscriptions.update');
        Route::delete('user-subscriptions/{user_subscription}', [App\Http\Controllers\Api\V1\UserSubscriptionController::class, 'destroy'])->name('subscriptions.user-subscriptions.destroy');
        Route::patch('user-subscriptions/{user_subscription}/cancel', [App\Http\Controllers\Api\V1\UserSubscriptionController::class, 'cancel'])->name('subscriptions.user-subscriptions.cancel');
        Route::patch('user-subscriptions/{user_subscription}/extend', [App\Http\Controllers\Api\V1\UserSubscriptionController::class, 'extend'])->name('subscriptions.user-subscriptions.extend');
        Route::patch('user-subscriptions/{user}/toggle-status', [App\Http\Controllers\Api\V1\UserSubscriptionController::class, 'toggleStatus'])->name('subscriptions.user-subscriptions.toggle-status');
        Route::get('user-subscriptions/user/{user}', [App\Http\Controllers\Api\V1\UserSubscriptionController::class, 'getUserSubscriptions'])->name('subscriptions.user-subscriptions.user');
        Route::get('user-subscriptions/user/{user}/active', [App\Http\Controllers\Api\V1\UserSubscriptionController::class, 'getUserActiveSubscription'])->name('subscriptions.user-subscriptions.user-active');
        Route::get('user-subscriptions-stats', [App\Http\Controllers\Api\V1\UserSubscriptionController::class, 'stats'])->name('subscriptions.user-subscriptions.stats');
        Route::get('user-subscriptions/expiring', [App\Http\Controllers\Api\V1\UserSubscriptionController::class, 'expiring'])->name('subscriptions.user-subscriptions.expiring');
    });
    
    // User's own subscription (for workers)
    Route::get('my-subscription', function(Request $request) {
        $userId = auth()->id();
        return app(App\Http\Controllers\Api\V1\UserSubscriptionController::class)->getUserActiveSubscription($userId);
    })->name('subscriptions.my-subscription');
    Route::get('my-subscriptions', function(Request $request) {
        $userId = auth()->id();
        return app(App\Http\Controllers\Api\V1\UserSubscriptionController::class)->getUserSubscriptions($userId);
    })->name('subscriptions.my-subscriptions');
    
    // User's own subscription requests (for workers)
    Route::get('my-subscription-requests', [SubscriptionRequestController::class, 'myRequests'])->name('subscriptions.my-subscription-requests');
    
    // Subscription Requests (workers can create, admins can manage)
    Route::post('subscription-requests', [SubscriptionRequestController::class, 'store'])->name('subscriptions.requests.store');
    Route::get('subscription-requests/stats', [SubscriptionRequestController::class, 'stats'])->name('subscriptions.requests.stats');
    
    // Subscription Requests (admin only)
    Route::middleware('permission:admin:manage-settings')->group(function () {
        Route::get('subscription-requests', [SubscriptionRequestController::class, 'index'])->name('subscriptions.requests.index');
        Route::post('subscription-requests/{id}/approve', [SubscriptionRequestController::class, 'approve'])->name('subscriptions.requests.approve');
        Route::post('subscription-requests/{id}/reject', [SubscriptionRequestController::class, 'reject'])->name('subscriptions.requests.reject');
    });
});

/*
|--------------------------------------------------------------------------
| Payment Routes
|--------------------------------------------------------------------------
*/
Route::prefix('payments')->middleware('auth:api')->name('payments.')->group(function () {
    // Professional Payment Gateway Routes
    Route::post('stripe/create', [ProfessionalPaymentController::class, 'createStripePayment'])->name('stripe.create');
    Route::post('paypal/create', [ProfessionalPaymentController::class, 'createPayPalPayment'])->name('paypal.create');
    Route::get('methods', [ProfessionalPaymentController::class, 'getPaymentMethods'])->name('methods');
    Route::post('verify', [ProfessionalPaymentController::class, 'verifyPayment'])->name('verify');
    Route::get('history', [ProfessionalPaymentController::class, 'getPaymentHistory'])->name('history');
    
    // Legacy routes (keeping for backward compatibility)
    Route::get('test', [PaymentController::class, 'test'])->name('test');
    Route::post('process', [PaymentController::class, 'processPayment'])->name('process');
    Route::post('cancel-subscription', [PaymentController::class, 'cancelSubscription'])->name('cancel-subscription');
});

// PayPal Callback Routes (no auth required)
Route::prefix('payments/paypal')->name('payments.paypal.')->group(function () {
    Route::get('success', [ProfessionalPaymentController::class, 'paypalSuccess'])->name('success');
    Route::get('cancel', [ProfessionalPaymentController::class, 'paypalCancel'])->name('cancel');
});

// Nomod Callback Route (no auth required)
Route::get('payments/nomod/callback', [ProfessionalPaymentController::class, 'nomodCallback'])->name('payments.nomod.callback');

// Stripe Webhook Route (no auth required)
Route::post('stripe/webhook', [ProfessionalPaymentController::class, 'stripeWebhook'])->name('stripe.webhook');

/*
|--------------------------------------------------------------------------
| Demo Request Routes
|--------------------------------------------------------------------------
*/
Route::prefix('demo-requests')->name('demo-requests.')->group(function () {
    // Public route for submitting demo requests
    Route::post('/', [DemoRequestController::class, 'store'])->name('store');
    
    // SuperAdmin routes for managing demo requests
    Route::middleware(['auth:api', 'permission:system:manage'])->group(function () {
        Route::get('/', [DemoRequestController::class, 'index'])->name('index');
        Route::get('{id}', [DemoRequestController::class, 'show'])->name('show');
        Route::patch('{id}/status', [DemoRequestController::class, 'updateStatus'])->name('update-status');
    });
});

/*
|--------------------------------------------------------------------------
| Contact Messages Routes
|--------------------------------------------------------------------------
*/
Route::prefix('contact-requests')->name('contact-requests.')->group(function () {
    // Public route for submitting contact messages
    Route::post('/', [ContactMessageController::class, 'store'])->name('store');
    
    // SuperAdmin routes for managing contact messages
    Route::middleware(['auth:api', 'permission:system:manage'])->group(function () {
        Route::get('/', [ContactMessageController::class, 'index'])->name('index');
        Route::get('stats', [ContactMessageController::class, 'stats'])->name('stats');
        Route::get('{id}', [ContactMessageController::class, 'show'])->name('show');
        Route::patch('{id}/status', [ContactMessageController::class, 'updateStatus'])->name('update-status');
    });
});

/*
|--------------------------------------------------------------------------
| Enum Routes (Public)
|--------------------------------------------------------------------------
*/
Route::prefix('enums')->name('enums.')->group(function () {
    Route::get('/', [EnumController::class, 'index'])->name('index');
    Route::get('user-roles', [EnumController::class, 'userRoles'])->name('user-roles');
    Route::get('user-statuses', [EnumController::class, 'userStatuses'])->name('user-statuses');
    
    // Profession validation endpoint
    Route::post('validate-profession', [EnumController::class, 'validateProfession'])->name('validate-profession');
    Route::get('job-types', [EnumController::class, 'jobTypes'])->name('job-types');
    Route::get('job-statuses', [EnumController::class, 'jobStatuses'])->name('job-statuses');
    Route::get('application-statuses', [EnumController::class, 'applicationStatuses'])->name('application-statuses');
    Route::get('company-sizes', [EnumController::class, 'companySizes'])->name('company-sizes');
    Route::get('genders', [EnumController::class, 'genders'])->name('genders');
    Route::get('education-levels', [EnumController::class, 'educationLevels'])->name('education-levels');
    Route::get('professional-levels', [EnumController::class, 'professionalLevels'])->name('professional-levels');
    Route::get('professions', [EnumController::class, 'professions'])->name('professions');
    Route::get('skilled-professionals', [EnumController::class, 'skilledProfessionals'])->name('skilled-professionals');
    Route::get('unskilled-workers', [EnumController::class, 'unskilledWorkers'])->name('unskilled-workers');
    Route::get('countries', [EnumController::class, 'countries'])->name('countries');
    Route::get('nationalities', [EnumController::class, 'nationalities'])->name('nationalities');
    Route::get('notification-types', [EnumController::class, 'notificationTypes'])->name('notification-types');
    Route::get('languages', [EnumController::class, 'languages'])->name('languages');
});

/*
|--------------------------------------------------------------------------
| API Information Route
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return response()->json([
        'name' => 'Amaniya Job Platform API',
        'version' => '1.0.0',
        'description' => 'RESTful API for the Amaniya job platform - connecting workers with companies',
        'documentation' => url('/api/v1/docs'),
        'endpoints' => [
            'auth' => '/api/v1/auth',
            'enums' => '/api/v1/enums (system enums and constants)',
            'me' => '/api/v1/me (consolidated user profile management)',
            'users' => '/api/v1/users (super admin user management)',
            'worker_profiles' => '/api/v1/worker-profiles (public search)',
            'companies' => '/api/v1/companies (public search)',
            'jobs' => '/api/v1/jobs',
            'applications' => '/api/v1/applications',
            'permissions' => '/api/v1/permissions',
            'notifications' => '/api/v1/notifications',
        ],
        'features' => [
            'authentication' => 'JWT (Bearer tokens) + Google OAuth',
            'authorization' => 'Role-based access control with Spatie permissions',
            'validation' => 'Comprehensive request validation',
            'pagination' => 'Cursor and offset pagination',
            'search' => 'Advanced filtering and search',
            'file_upload' => 'CV and logo upload support',
            'notifications' => 'Real-time notification system with queues',
            'oauth' => 'Google OAuth integration for seamless authentication',
        ],
        'status' => 'active',
        'timestamp' => now()->toISOString(),
    ]);
})->name('api.info');

/*
|--------------------------------------------------------------------------
| Health Check Route
|--------------------------------------------------------------------------
*/
Route::get('health', function () {
    return response()->json([
        'status' => 'healthy',
        'version' => '1.0.0',
        'timestamp' => now()->toISOString(),
        'database' => 'connected',
        'cache' => 'operational',
        'queue' => 'operational',
    ]);
})->name('api.health');

/*
||--------------------------------------------------------------------------
|| Company Subscription Management Routes
||--------------------------------------------------------------------------
*/
// Public company subscription plans (for companies to view)
Route::prefix('company-subscriptions')->group(function () {
    Route::get('plans/active', [CompanySubscriptionPlanController::class, 'active'])->name('company-subscriptions.plans.active');
});

Route::prefix('company-subscriptions')->middleware(['auth:api'])->group(function () {
    // Company Subscription Plans (super admin only)
    Route::middleware('permission:admin:manage-settings')->group(function () {
        Route::get('plans', [CompanySubscriptionPlanController::class, 'index'])->name('company-subscriptions.plans.index');
        Route::post('plans', [CompanySubscriptionPlanController::class, 'store'])->name('company-subscriptions.plans.store');
        Route::get('plans/{id}', [CompanySubscriptionPlanController::class, 'show'])->name('company-subscriptions.plans.show');
        Route::put('plans/{id}', [CompanySubscriptionPlanController::class, 'update'])->name('company-subscriptions.plans.update');
        Route::delete('plans/{id}', [CompanySubscriptionPlanController::class, 'destroy'])->name('company-subscriptions.plans.destroy');
        Route::patch('plans/{id}/toggle-status', [CompanySubscriptionPlanController::class, 'toggleStatus'])->name('company-subscriptions.plans.toggle-status');
        Route::patch('plans/{id}/update-limits', [CompanySubscriptionPlanController::class, 'updateLimits'])->name('company-subscriptions.plans.update-limits');
        Route::get('plans-stats', [CompanySubscriptionPlanController::class, 'stats'])->name('company-subscriptions.plans.stats');
        Route::get('plans/search', [CompanySubscriptionPlanController::class, 'search'])->name('company-subscriptions.plans.search');
    });
    
    // Company Subscriptions (super admin only)
    Route::middleware('permission:admin:manage-settings')->group(function () {
        Route::get('subscriptions', [CompanySubscriptionController::class, 'index'])->name('company-subscriptions.subscriptions.index');
        Route::post('subscriptions', [CompanySubscriptionController::class, 'store'])->name('company-subscriptions.subscriptions.store');
        Route::get('subscriptions/{id}', [CompanySubscriptionController::class, 'show'])->name('company-subscriptions.subscriptions.show');
        Route::put('subscriptions/{id}', [CompanySubscriptionController::class, 'update'])->name('company-subscriptions.subscriptions.update');
        Route::patch('subscriptions/{id}/cancel', [CompanySubscriptionController::class, 'cancel'])->name('company-subscriptions.subscriptions.cancel');
        Route::patch('subscriptions/{id}/renew', [CompanySubscriptionController::class, 'renew'])->name('company-subscriptions.subscriptions.renew');
        Route::get('subscriptions-stats', [CompanySubscriptionController::class, 'stats'])->name('company-subscriptions.subscriptions.stats');
        Route::get('subscriptions/expiring-soon', [CompanySubscriptionController::class, 'expiringSoon'])->name('company-subscriptions.subscriptions.expiring-soon');
    });
    
    // Company-specific subscription management
    Route::get('company/{companyId}/subscriptions', [CompanySubscriptionController::class, 'companySubscriptions'])->name('company-subscriptions.company.subscriptions');
    Route::get('company/{companyId}/active-subscription', [CompanySubscriptionController::class, 'companyActiveSubscription'])->name('company-subscriptions.company.active-subscription');
    Route::get('company/{companyId}/usage-stats', [CompanySubscriptionController::class, 'usageStats'])->name('company-subscriptions.company.usage-stats');
    Route::get('company/{companyId}/check-permission', [CompanySubscriptionController::class, 'checkPermission'])->name('company-subscriptions.company.check-permission');
    Route::post('company/{companyId}/record-usage', [CompanySubscriptionController::class, 'recordUsage'])->name('company-subscriptions.company.record-usage');
    
    // Subscription Requests (Super Admin)
    Route::middleware('permission:admin:manage-settings')->group(function () {
        Route::get('requests', [CompanySubscriptionRequestController::class, 'index'])->name('company-subscriptions.requests.index');
        Route::post('requests/{id}/approve', [CompanySubscriptionRequestController::class, 'approve'])->name('company-subscriptions.requests.approve');
        Route::post('requests/{id}/reject', [CompanySubscriptionRequestController::class, 'reject'])->name('company-subscriptions.requests.reject');
        Route::get('requests-stats', [CompanySubscriptionRequestController::class, 'stats'])->name('company-subscriptions.requests.stats');
    });
    
    // Company's own subscription requests
    Route::post('requests', [CompanySubscriptionRequestController::class, 'store'])->name('company-subscriptions.requests.store');
    Route::get('my-requests', [CompanySubscriptionRequestController::class, 'myRequests'])->name('company-subscriptions.requests.my-requests');
    
    // Company subscription payment (Stripe)
    Route::post('stripe/create-payment', [CompanySubscriptionController::class, 'createStripePayment'])->name('company-subscriptions.stripe.create');
    Route::post('stripe/confirm-payment', [CompanySubscriptionController::class, 'confirmStripePayment'])->name('company-subscriptions.stripe.confirm');
});

/*
|--------------------------------------------------------------------------
| System Settings Routes (Super Admin Only)
|--------------------------------------------------------------------------
*/
Route::prefix('system-settings')->middleware(['auth:api', 'permission:admin:manage-settings'])->group(function () {
    Route::get('/', [App\Http\Controllers\Api\V1\SystemSettingController::class, 'index'])->name('system-settings.index');
    Route::get('{key}', [App\Http\Controllers\Api\V1\SystemSettingController::class, 'show'])->name('system-settings.show');
    Route::put('{key}', [App\Http\Controllers\Api\V1\SystemSettingController::class, 'update'])->name('system-settings.update');
    Route::get('company-job-posting/requires-subscription', [App\Http\Controllers\Api\V1\SystemSettingController::class, 'getCompanyJobPostingSetting'])->name('system-settings.company-job-posting.get');
    Route::put('company-job-posting/requires-subscription', [App\Http\Controllers\Api\V1\SystemSettingController::class, 'updateCompanyJobPostingSetting'])->name('system-settings.company-job-posting.update');
    Route::put('company-subscription/payment-mode', [App\Http\Controllers\Api\V1\SystemSettingController::class, 'updateCompanySubscriptionPaymentMode'])->name('system-settings.company-subscription.payment-mode.update');
    Route::put('worker-subscription/payment-mode', [App\Http\Controllers\Api\V1\SystemSettingController::class, 'updateWorkerSubscriptionPaymentMode'])->name('system-settings.worker-subscription.payment-mode.update');
});

// Payment mode GET endpoints - accessible to all authenticated users (companies and workers need to read them)
Route::prefix('system-settings')->middleware('auth:api')->group(function () {
    Route::get('company-subscription/payment-mode', [App\Http\Controllers\Api\V1\SystemSettingController::class, 'getCompanySubscriptionPaymentMode'])->name('system-settings.company-subscription.payment-mode.get');
    Route::get('worker-subscription/payment-mode', [App\Http\Controllers\Api\V1\SystemSettingController::class, 'getWorkerSubscriptionPaymentMode'])->name('system-settings.worker-subscription.payment-mode.get');
});

/*
||--------------------------------------------------------------------------
|| Voice & CV Processing Routes
||--------------------------------------------------------------------------
*/
// Voice route - no auth required for registration
Route::post('voice/speech-to-text', [App\Http\Controllers\Api\V1\VoiceController::class, 'speechToText'])->name('voice.speech-to-text');

// CV parse - no auth required for registration
Route::post('cv/parse', [App\Http\Controllers\Api\V1\CVParseController::class, 'parse'])->name('cv.parse');

/*
||--------------------------------------------------------------------------
|| Chatbot Routes (Workers Only)
||--------------------------------------------------------------------------
*/
Route::prefix('chatbot')->middleware('auth:api')->group(function () {
    Route::post('start', [App\Http\Controllers\Api\V1\ChatbotController::class, 'start'])->name('chatbot.start');
    Route::post('message', [App\Http\Controllers\Api\V1\ChatbotController::class, 'message'])->name('chatbot.message');
    Route::get('session/{sessionId}', [App\Http\Controllers\Api\V1\ChatbotController::class, 'getSession'])->name('chatbot.get-session');
    Route::post('session/{sessionId}/complete', [App\Http\Controllers\Api\V1\ChatbotController::class, 'complete'])->name('chatbot.complete');
    Route::post('generate-cv', [App\Http\Controllers\Api\V1\ChatbotController::class, 'generatePdfCv'])->name('chatbot.generate-cv');
    Route::get('download-cv/{path}', [App\Http\Controllers\Api\V1\ChatbotController::class, 'downloadCv'])->name('chatbot.download-cv');
    Route::delete('session/{sessionId}', [App\Http\Controllers\Api\V1\ChatbotController::class, 'delete'])->name('chatbot.delete');
});

/*
||--------------------------------------------------------------------------
|| Scorecard Routes
||--------------------------------------------------------------------------
*/
Route::prefix('applications')->middleware('auth:api')->group(function () {
    Route::post('{application}/score', [App\Http\Controllers\Api\V1\ScorecardController::class, 'scoreApplication'])->name('applications.score');
    Route::get('{application}/score', [App\Http\Controllers\Api\V1\ScorecardController::class, 'getApplicationScore'])->name('applications.get-score');
});

Route::prefix('jobs')->middleware('auth:api')->group(function () {
    Route::get('{job}/scores', [App\Http\Controllers\Api\V1\ScorecardController::class, 'getJobScores'])->name('jobs.scores');
    Route::get('{job}/scores/statistics', [App\Http\Controllers\Api\V1\ScorecardController::class, 'getJobScoreStatistics'])->name('jobs.scores-statistics');
});
