<?php

namespace App\Notifications;

use App\Domain\Entities\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class JobMatchNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Job $job
    ) {}

    /**
     * Get the notification's delivery channels.
     * Only sending email - database notifications are handled separately.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        // Ensure relationships are loaded
        if (!$this->job->relationLoaded('company')) {
            $this->job->load('company');
        }

        $frontendUrl = config('app.frontend_url');
        
        return (new MailMessage)
            ->subject('New Job Match Found')
            ->line('A new job that matches your profile has been posted!')
            ->line("Job: {$this->job->title}")
            ->line("Company: " . ($this->job->company->name ?? 'Unknown Company'))
            ->action('View Job', rtrim($frontendUrl, '/') . "/en/jobs/{$this->job->id}")
            ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'job_match',
            'title' => 'New Job Match',
            'message' => "A new job '{$this->job->title}' matches your profile.",
            'data' => [
                'job_id' => $this->job->id,
                'job_title' => $this->job->title,
                'company_name' => $this->job->company?->name,
                'job_category' => $this->job->category?->value,
                'job_location' => $this->job->location,
            ],
            'action_url' => "/jobs/{$this->job->id}",
        ];
    }
}
