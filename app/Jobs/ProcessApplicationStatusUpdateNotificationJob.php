<?php

namespace App\Jobs;

use App\Application\Services\NotificationService;
use App\Domain\Entities\Application;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessApplicationStatusUpdateNotificationJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The maximum number of seconds the job can run.
     */
    public int $timeout = 60;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Application $application,
        public string $oldStatus
    ) {}

    /**
     * Execute the job.
     */
    public function handle(NotificationService $notificationService): void
    {
        try {
            // Load relationships if not already loaded
            $this->application->load(['worker', 'job.company']);

            // Send notification to worker about status update
            $notificationService->notifyApplicationStatusUpdate($this->application, $this->oldStatus);

            Log::info('Application status update notification processed successfully', [
                'application_id' => $this->application->id,
                'worker_id' => $this->application->worker_id,
                'old_status' => $this->oldStatus,
                'new_status' => $this->application->status,
                'job_id' => $this->application->job_id
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to process application status update notification', [
                'application_id' => $this->application->id,
                'old_status' => $this->oldStatus,
                'new_status' => $this->application->status,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Re-throw the exception to trigger job retry
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Application status update notification job failed permanently', [
            'application_id' => $this->application->id,
            'old_status' => $this->oldStatus,
            'new_status' => $this->application->status,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}