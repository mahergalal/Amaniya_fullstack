<?php

namespace App\Notifications;

use App\Domain\Entities\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class JobApplicationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Application $application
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
        if (!$this->application->relationLoaded('job')) {
            $this->application->load('job');
        }
        if (!$this->application->relationLoaded('worker')) {
            $this->application->load('worker');
        }

        $frontendUrl = config('app.frontend_url');
        
        return (new MailMessage)
            ->subject('New Job Application Received')
            ->line('You have received a new job application!')
            ->line("Job: {$this->application->job->title}")
            ->line("Applicant: {$this->application->worker->name}")
            ->action('View Application', rtrim($frontendUrl, '/') . "/en/company/jobs/view/{$this->application->job_id}")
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
            'type' => 'job_application',
            'title' => 'New Job Application',
            'message' => "You have received a new application for '{$this->application->job->title}' from {$this->application->worker->name}.",
            'data' => [
                'application_id' => $this->application->id,
                'job_id' => $this->application->job_id,
                'job_title' => $this->application->job->title,
                'worker_id' => $this->application->worker_id,
                'worker_name' => $this->application->worker->name,
                'cover_letter' => $this->application->cover_letter,
            ],
            'action_url' => "/applications/{$this->application->id}",
        ];
    }
}
