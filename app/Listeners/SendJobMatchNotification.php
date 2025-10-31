<?php

namespace App\Listeners;

use App\Events\NewJobPosted;
use App\Notifications\JobMatchNotification;
use App\Application\Services\JobMatchingService;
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
     * Create the event listener.
     */
    public function __construct(
        private readonly JobMatchingService $jobMatchingService
    ) {}

    /**
     * Handle the event.
     */
    public function handle(NewJobPosted $event): void
    {
        try {
            // Find workers whose profiles match the job
            $matchingWorkers = $this->jobMatchingService->findMatchingWorkers($event->job);

            if ($matchingWorkers->isEmpty()) {
                Log::info('No matching workers found for job', [
                    'job_id' => $event->job->id
                ]);
                return;
            }

            // Send notification to each matching worker
            foreach ($matchingWorkers as $profile) {
                if ($profile->user) {
                    $profile->user->notify(new JobMatchNotification($event->job));
                    
                    Log::info('Job match notification sent', [
                        'job_id' => $event->job->id,
                        'worker_id' => $profile->user_id
                    ]);
                }
            }

            Log::info('All job match notifications sent', [
                'job_id' => $event->job->id,
                'total_notifications' => $matchingWorkers->count()
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send job match notifications', [
                'job_id' => $event->job->id,
                'error' => $e->getMessage()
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
