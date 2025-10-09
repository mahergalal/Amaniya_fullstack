<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Application\Interfaces\AuthServiceInterface;
use App\Application\Interfaces\JobServiceInterface;
use App\Application\Interfaces\CompanyServiceInterface;
use App\Application\Interfaces\ApplicationServiceInterface;
use App\Application\Interfaces\WorkerProfileServiceInterface;
use App\Application\Interfaces\UserServiceInterface;
use App\Application\Services\AuthService;
use App\Application\Services\JobService;
use App\Application\Services\CompanyService;
use App\Application\Services\ApplicationService;
use App\Application\Services\WorkerProfileService;
use App\Application\Services\UserService;

/**
 * Application Service Provider
 * 
 * Binds application service interfaces to their concrete implementations.
 * This follows the Dependency Inversion Principle from SOLID.
 */
class ApplicationServiceProvider extends ServiceProvider
{
    /**
     * Register application services.
     */
    public function register(): void
    {
        // Bind service interfaces to their implementations
        $this->app->bind(AuthServiceInterface::class, AuthService::class);
        $this->app->bind(JobServiceInterface::class, JobService::class);
        $this->app->bind(CompanyServiceInterface::class, CompanyService::class);
        $this->app->bind(ApplicationServiceInterface::class, ApplicationService::class);
        $this->app->bind(WorkerProfileServiceInterface::class, WorkerProfileService::class);
        $this->app->bind(UserServiceInterface::class, UserService::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
