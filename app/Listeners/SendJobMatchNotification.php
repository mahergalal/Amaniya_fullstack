<?php

namespace App\Listeners;

use App\Events\NewJobPosted;
use App\Application\Services\JobMatchingService;
use App\Application\Services\NotificationService;
use App\Notifications\JobMatchNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendJobMatchNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * The number of times the queued listener may be attempted.
     */
    public int $tries = 3;
    
    /**
     * Process synchronously to ensure notifications are sent immediately
     */
    public $connection = 'sync';

    /**
     * Create the event listener.
     */
    public function __construct(
        private readonly JobMatchingService $jobMatchingService,
        private readonly NotificationService $notificationService
    ) {}

    /**
     * Handle the event.
     */
    public function handle(NewJobPosted $event): void
    {
        try {
            // Load job relationships
            $job = $event->job;
            $job->load(['company']);

            Log::info('Processing job match notifications', [
                'job_id' => $job->id,
                'job_title' => $job->title,
                'job_category' => $job->category?->value,
                'job_status' => $job->status?->value,
                'job_requirements' => substr($job->requirements ?? '', 0, 100),
                'job_description' => substr($job->description ?? '', 0, 100)
            ]);

            // Find workers whose profiles match the job
            $matchingWorkers = $this->jobMatchingService->findMatchingWorkers($job);

            Log::info('Matching workers found', [
                'job_id' => $job->id,
                'matched_workers_count' => $matchingWorkers->count(),
                'worker_ids' => $matchingWorkers->pluck('user_id')->toArray()
            ]);

            if ($matchingWorkers->isEmpty()) {
                Log::info('No matching workers found for job', [
                    'job_id' => $job->id,
                    'job_title' => $job->title,
                    'job_category' => $job->category?->value
                ]);
                return;
            }

            // Send notification to each matching worker using NotificationService
            foreach ($matchingWorkers as $profile) {
                if ($profile->user) {
                    // Create database notification
                    $this->notificationService->createNotification(
                        $profile->user,
                        'new_job_posting',
                        'New Job Opportunity',
                        "A new job '{$job->title}' has been posted that matches your profile",
                        [
                            'job_id' => $job->id,
                            'job_title' => $job->title,
                            'company_name' => $job->company->name ?? 'Unknown Company',
                            'location' => $job->location,
                            'type' => $job->type?->value,
                            'category' => $job->category?->value,
                        ],
                        "/jobs/{$job->id}"
                    );
                    
                    // Send email notification using Laravel's notification system
                    try {
                        if ($profile->user->email) {
                            $profile->user->notify(new JobMatchNotification($job));
                            Log::info('Job match email notification sent', [
                                'job_id' => $job->id,
                                'worker_id' => $profile->user_id,
                                'worker_email' => $profile->user->email,
                            ]);
                        }
                    } catch (\Exception $e) {
                        Log::error('Failed to send job match email notification', [
                            'job_id' => $job->id,
                            'worker_id' => $profile->user_id,
                            'error' => $e->getMessage(),
                        ]);
                        // Don't throw - we still want the database notification to be created
                    }
                    
                    Log::info('Job match notification sent', [
                        'job_id' => $job->id,
                        'worker_id' => $profile->user_id
                    ]);
                }
            }

            Log::info('All job match notifications sent', [
                'job_id' => $job->id,
                'total_notifications' => $matchingWorkers->count()
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send job match notifications', [
                'job_id' => $event->job->id,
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
    public function failed(NewJobPosted $event, \Throwable $exception): void
    {
        Log::error('Job match notification listener failed permanently', [
            'job_id' => $event->job->id,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}
