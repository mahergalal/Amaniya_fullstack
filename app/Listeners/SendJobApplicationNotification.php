<?php

namespace App\Listeners;

use App\Events\JobApplicationSubmitted;
use App\Jobs\ProcessJobApplicationNotificationJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendJobApplicationNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * The number of times the queued listener may be attempted.
     */
    public int $tries = 3;

    /**
     * The time (seconds) before the job should be processed.
     */
    public int $delay = 5;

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
    public function handle(JobApplicationSubmitted $event): void
    {
        try {
            // Dispatch the notification job
            ProcessJobApplicationNotificationJob::dispatch($event->application)
                ->onQueue('notifications')
                ->delay(now()->addSeconds(2)); // Small delay to ensure database consistency

            Log::info('Job application notification queued', [
                'application_id' => $event->application->id,
                'job_id' => $event->application->job_id,
                'worker_id' => $event->application->worker_id
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to queue job application notification', [
                'application_id' => $event->application->id,
                'error' => $e->getMessage()
            ]);

            // Re-throw to trigger listener retry
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(JobApplicationSubmitted $event, \Throwable $exception): void
    {
        Log::error('Job application notification listener failed permanently', [
            'application_id' => $event->application->id,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}