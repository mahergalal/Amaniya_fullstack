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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
