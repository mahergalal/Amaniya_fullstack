<?php

namespace App\Jobs;

use App\Application\Services\NotificationService;
use App\Domain\Entities\Application;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessJobApplicationNotificationJob implements ShouldQueue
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
        public Application $application
    ) {}

    /**
     * Execute the job.
     */
    public function handle(NotificationService $notificationService): void
    {
        try {
            // Load relationships if not already loaded
            $this->application->load(['job.company.user', 'worker']);

            // Send notification to company admin
            $notificationService->notifyJobApplication($this->application);

            Log::info('Job application notification processed successfully', [
                'application_id' => $this->application->id,
                'job_id' => $this->application->job_id,
                'worker_id' => $this->application->worker_id,
                'company_id' => $this->application->job->company_id ?? null
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to process job application notification', [
                'application_id' => $this->application->id,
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
        Log::error('Job application notification job failed permanently', [
            'application_id' => $this->application->id,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}