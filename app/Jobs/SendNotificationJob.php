<?php

namespace App\Jobs;

use App\Application\Services\NotificationService;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendNotificationJob implements ShouldQueue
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
        public User $user,
        public string $type,
        public string $title,
        public string $message,
        public ?array $data = null,
        public ?string $actionUrl = null
    ) {}

    /**
     * Execute the job.
     */
    public function handle(NotificationService $notificationService): void
    {
        try {
            $notification = $notificationService->createNotification(
                $this->user,
                $this->type,
                $this->title,
                $this->message,
                $this->data,
                $this->actionUrl
            );

            Log::info('Notification sent successfully', [
                'notification_id' => $notification->id,
                'user_id' => $this->user->id,
                'type' => $this->type,
                'title' => $this->title
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send notification', [
                'user_id' => $this->user->id,
                'type' => $this->type,
                'title' => $this->title,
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
        Log::error('Notification job failed permanently', [
            'user_id' => $this->user->id,
            'type' => $this->type,
            'title' => $this->title,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}