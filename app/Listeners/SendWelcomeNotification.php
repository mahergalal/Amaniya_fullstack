<?php

namespace App\Listeners;

use App\Events\UserRegistered;
use App\Jobs\SendNotificationJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendWelcomeNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * The number of times the queued listener may be attempted.
     */
    public int $tries = 3;

    /**
     * The time (seconds) before the job should be processed.
     */
    public int $delay = 10;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(UserRegistered $event): void
    {
        try {
            $user = $event->user;

            // Prepare welcome message based on user role
            $roleMessages = [
                'worker' => 'Welcome to Amaniya! Start building your profile and discover amazing job opportunities.',
                'company_admin' => 'Welcome to Amaniya! You can now post jobs and find the perfect candidates for your company.',
                'super_admin' => 'Welcome to Amaniya Admin Panel! You have full access to manage the platform.',
            ];

            $message = $roleMessages[$user->role] ?? 'Welcome to Amaniya! Explore our platform and connect with opportunities.';

            $actionUrls = [
                'worker' => '/worker-profiles/create',
                'company_admin' => '/companies/create',
                'super_admin' => '/admin/dashboard',
            ];

            $actionUrl = $actionUrls[$user->role] ?? '/dashboard';

            // Dispatch welcome notification job
            SendNotificationJob::dispatch(
                $user,
                'welcome',
                'Welcome to Amaniya!',
                $message,
                [
                    'user_role' => $user->role,
                    'registration_date' => now()->toISOString(),
                ],
                $actionUrl
            )->onQueue('notifications')->delay(now()->addSeconds(30)); // Delay welcome message

            Log::info('Welcome notification queued for new user', [
                'user_id' => $user->id,
                'user_role' => $user->role,
                'email' => $user->email
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to queue welcome notification', [
                'user_id' => $event->user->id,
                'error' => $e->getMessage()
            ]);

            // Re-throw to trigger listener retry
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(UserRegistered $event, \Throwable $exception): void
    {
        Log::error('Welcome notification listener failed permanently', [
            'user_id' => $event->user->id,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}