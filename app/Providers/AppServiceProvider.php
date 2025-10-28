<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register application services
        $this->app->singleton(\App\Application\Services\UserSubscriptionService::class);
        $this->app->singleton(\App\Application\Services\SubscriptionPlanService::class);
        $this->app->singleton(\App\Application\Services\CompanySubscriptionService::class);
        $this->app->singleton(\App\Application\Services\CompanySubscriptionPlanService::class);
        
        // Register repository interfaces
        $this->app->bind(
            \App\Application\Interfaces\CompanySubscriptionRepositoryInterface::class,
            \App\Infrastructure\Repositories\CompanySubscriptionRepository::class
        );
        $this->app->bind(
            \App\Application\Interfaces\CompanySubscriptionPlanRepositoryInterface::class,
            \App\Infrastructure\Repositories\CompanySubscriptionPlanRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
