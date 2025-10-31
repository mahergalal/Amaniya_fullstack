<?php

namespace App\Listeners;

use App\Events\NewJobApplication;
use App\Notifications\JobApplicationNotification;
use App\Application\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class NotifyCompanyOfApplication implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * The number of times the queued listener may be attempted.
     */
    public int $tries = 3;

    /**
     * Create the event listener.
     */
    public function __construct(
        private NotificationService $notificationService
    ) {}

    /**
     * Handle the event.
     */
    public function handle(NewJobApplication $event): void
    {
        try {
            Log::info('NotifyCompanyOfApplication listener triggered', [
                'application_id' => $event->application->id,
                'company_user_id' => $event->companyUser->id,
                'company_user_email' => $event->companyUser->email
            ]);

            // Load relationships if not loaded
            $event->application->load(['job.company', 'worker']);

            // Send Laravel notification (for future use)
            $event->companyUser->notify(new JobApplicationNotification($event->application));

            // Also create custom notification for compatibility with current frontend
            Log::info('Creating custom notification', [
                'application_id' => $event->application->id,
                'job_title' => $event->application->job->title,
                'worker_name' => $event->application->worker->name,
            ]);
            
            $notification = $this->notificationService->createNotification(
                $event->companyUser,
                'job_application',
                'New Job Application',
                "A new application has been submitted for '{$event->application->job->title}' by {$event->application->worker->name}.",
                [
                    'application_id' => $event->application->id,
                    'job_id' => $event->application->job_id,
                    'worker_id' => $event->application->worker_id,
                    'worker_name' => $event->application->worker->name,
                    'job_title' => $event->application->job->title,
                ],
                "/applications/{$event->application->id}"
            );

            Log::info('Job application notification sent to company successfully', [
                'application_id' => $event->application->id,
                'company_user_id' => $event->companyUser->id,
                'notification_id' => $notification->id,
                'notification_sent' => true
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send job application notification', [
                'application_id' => $event->application->id,
                'company_user_id' => $event->companyUser->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Re-throw to trigger listener retry
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(NewJobApplication $event, \Throwable $exception): void
    {
        Log::error('Job application notification listener failed permanently', [
            'application_id' => $event->application->id,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}
