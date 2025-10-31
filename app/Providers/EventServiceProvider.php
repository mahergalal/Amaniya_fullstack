<?php

namespace App\Providers;

use App\Events\JobApplicationSubmitted;
use App\Events\ApplicationStatusUpdated;
use App\Events\UserRegistered;
use App\Events\NewJobPosted;
use App\Events\NewJobApplication;
use App\Listeners\SendJobApplicationNotification;
use App\Listeners\SendApplicationStatusUpdateNotification;
use App\Listeners\SendWelcomeNotification;
use App\Listeners\SendJobMatchNotification;
use App\Listeners\NotifyCompanyOfApplication;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        JobApplicationSubmitted::class => [
            SendJobApplicationNotification::class,
        ],
        
        ApplicationStatusUpdated::class => [
            SendApplicationStatusUpdateNotification::class,
        ],
        
        UserRegistered::class => [
            SendWelcomeNotification::class,
        ],

        NewJobPosted::class => [
            SendJobMatchNotification::class,
        ],

        NewJobApplication::class => [
            NotifyCompanyOfApplication::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        parent::boot();
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}