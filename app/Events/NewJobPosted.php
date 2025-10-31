<?php

namespace App\Events;

use App\Domain\Entities\Job;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewJobPosted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Job $job,
        public User $user
    ) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('user.' . $this->user->id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'new-job-posted';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'job' => [
                'id' => $this->job->id,
                'title' => $this->job->title,
                'description' => $this->job->description,
                'category' => $this->job->category?->value,
                'location' => $this->job->location,
                'company_name' => $this->job->company?->name,
                'salary_min' => $this->job->salary_min,
                'salary_max' => $this->job->salary_max,
            ],
            'notification' => [
                'title' => 'New Job Match',
                'message' => "A new job '{$this->job->title}' matches your profile.",
                'type' => 'job_match',
                'action_url' => "/jobs/{$this->job->id}",
            ],
        ];
    }
}
