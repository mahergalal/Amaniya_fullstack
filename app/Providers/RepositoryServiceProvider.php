<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Domain\Repositories\WorkerProfileRepositoryInterface;
use App\Domain\Repositories\CompanyRepositoryInterface;
use App\Domain\Repositories\JobRepositoryInterface;
use App\Domain\Repositories\ApplicationRepositoryInterface;
use App\Domain\Repositories\NotificationRepositoryInterface;
use App\Infrastructure\Repositories\UserRepository;
use App\Infrastructure\Repositories\WorkerProfileRepository;
use App\Infrastructure\Repositories\CompanyRepository;
use App\Infrastructure\Repositories\JobRepository;
use App\Infrastructure\Repositories\ApplicationRepository;
use App\Infrastructure\Repositories\NotificationRepository;

/**
 * Repository Service Provider
 * 
 * Binds repository interfaces to their concrete implementations.
 * This follows the Dependency Inversion Principle from SOLID.
 */
class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Bind repository interfaces to their implementations
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(WorkerProfileRepositoryInterface::class, WorkerProfileRepository::class);
        $this->app->bind(CompanyRepositoryInterface::class, CompanyRepository::class);
        $this->app->bind(JobRepositoryInterface::class, JobRepository::class);
        $this->app->bind(ApplicationRepositoryInterface::class, ApplicationRepository::class);
        $this->app->bind(NotificationRepositoryInterface::class, NotificationRepository::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
