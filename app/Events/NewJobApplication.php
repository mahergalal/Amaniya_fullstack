<?php

namespace App\Events;

use App\Domain\Entities\Application;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewJobApplication implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Application $application,
        public User $companyUser
    ) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('user.' . $this->companyUser->id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'new-job-application';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'application' => [
                'id' => $this->application->id,
                'job_id' => $this->application->job_id,
                'worker_id' => $this->application->worker_id,
                'worker_name' => $this->application->worker->name,
                'cover_letter' => $this->application->cover_letter,
            ],
            'job' => [
                'id' => $this->application->job->id,
                'title' => $this->application->job->title,
            ],
            'notification' => [
                'title' => 'New Job Application',
                'message' => "You have received a new application for '{$this->application->job->title}' from {$this->application->worker->name}.",
                'type' => 'job_application',
                'action_url' => "/applications/{$this->application->id}",
            ],
        ];
    }
}
