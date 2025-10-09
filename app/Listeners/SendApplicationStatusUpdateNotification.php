<?php

namespace App\Listeners;

use App\Events\ApplicationStatusUpdated;
use App\Jobs\ProcessApplicationStatusUpdateNotificationJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendApplicationStatusUpdateNotification implements ShouldQueue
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
    public function handle(ApplicationStatusUpdated $event): void
    {
        try {
            // Only send notification if status actually changed
            if ($event->oldStatus !== $event->application->status) {
                ProcessApplicationStatusUpdateNotificationJob::dispatch($event->application, $event->oldStatus)
                    ->onQueue('notifications')
                    ->delay(now()->addSeconds(2)); // Small delay to ensure database consistency

                Log::info('Application status update notification queued', [
                    'application_id' => $event->application->id,
                    'worker_id' => $event->application->worker_id,
                    'old_status' => $event->oldStatus,
                    'new_status' => $event->application->status
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Failed to queue application status update notification', [
                'application_id' => $event->application->id,
                'old_status' => $event->oldStatus,
                'new_status' => $event->application->status,
                'error' => $e->getMessage()
            ]);

            // Re-throw to trigger listener retry
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(ApplicationStatusUpdated $event, \Throwable $exception): void
    {
        Log::error('Application status update notification listener failed permanently', [
            'application_id' => $event->application->id,
            'old_status' => $event->oldStatus,
            'new_status' => $event->application->status,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}