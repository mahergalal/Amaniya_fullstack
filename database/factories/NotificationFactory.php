<?php

namespace Database\Factories;

use App\Domain\Entities\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domain\Entities\Notification>
 */
class NotificationFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Notification::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $types = [
            'welcome',
            'job_application',
            'application_status_update',
            'new_job_posting',
            'job_closed',
            'system_maintenance'
        ];

        $titles = [
            'welcome' => 'Welcome to Amaniya!',
            'job_application' => 'New Job Application',
            'application_status_update' => 'Application Status Update',
            'new_job_posting' => 'New Job Opportunity',
            'job_closed' => 'Job Posting Closed',
            'system_maintenance' => 'System Maintenance Notice'
        ];

        $messages = [
            'welcome' => 'Welcome to our platform! Start exploring job opportunities and building your career.',
            'job_application' => 'A new application has been submitted for your job posting.',
            'application_status_update' => 'Your job application status has been updated.',
            'new_job_posting' => 'A new job that matches your profile has been posted.',
            'job_closed' => 'The job you applied to has been closed.',
            'system_maintenance' => 'Scheduled system maintenance will occur tonight.'
        ];

        $type = $this->faker->randomElement($types);

        return [
            'user_id' => User::factory(),
            'type' => $type,
            'title' => $titles[$type],
            'message' => $messages[$type] . ' ' . $this->faker->sentence(),
            'data' => $this->generateDataForType($type),
            'action_url' => $this->generateActionUrlForType($type),
            'is_read' => $this->faker->boolean(30), // 30% chance of being read
        ];
    }

    /**
     * Generate appropriate data for notification type.
     */
    private function generateDataForType(string $type): ?array
    {
        return match($type) {
            'job_application' => [
                'job_id' => $this->faker->numberBetween(1, 100),
                'application_id' => $this->faker->numberBetween(1, 500),
                'worker_name' => $this->faker->name(),
                'job_title' => $this->faker->jobTitle(),
            ],
            'application_status_update' => [
                'application_id' => $this->faker->numberBetween(1, 500),
                'job_id' => $this->faker->numberBetween(1, 100),
                'old_status' => 'pending',
                'new_status' => $this->faker->randomElement(['reviewed', 'shortlisted', 'hired', 'rejected']),
                'job_title' => $this->faker->jobTitle(),
                'company_name' => $this->faker->company(),
            ],
            'new_job_posting' => [
                'job_id' => $this->faker->numberBetween(1, 100),
                'job_title' => $this->faker->jobTitle(),
                'company_name' => $this->faker->company(),
                'location' => $this->faker->city() . ', ' . $this->faker->stateAbbr(),
                'type' => $this->faker->randomElement(['full_time', 'part_time', 'contract']),
            ],
            'job_closed' => [
                'job_id' => $this->faker->numberBetween(1, 100),
                'job_title' => $this->faker->jobTitle(),
                'application_id' => $this->faker->numberBetween(1, 500),
            ],
            'system_maintenance' => [
                'scheduled_time' => $this->faker->dateTimeBetween('now', '+1 week')->format('c'),
                'duration' => $this->faker->randomElement(['2 hours', '4 hours', '30 minutes']),
            ],
            'welcome' => [
                'user_role' => $this->faker->randomElement(['worker', 'company_admin']),
                'registration_date' => $this->faker->dateTimeBetween('-1 week', 'now')->format('c'),
            ],
            default => null,
        };
    }

    /**
     * Generate appropriate action URL for notification type.
     */
    private function generateActionUrlForType(string $type): ?string
    {
        return match($type) {
            'job_application' => '/applications/' . $this->faker->numberBetween(1, 500),
            'application_status_update' => '/applications/' . $this->faker->numberBetween(1, 500),
            'new_job_posting' => '/jobs/' . $this->faker->numberBetween(1, 100),
            'job_closed' => '/applications/' . $this->faker->numberBetween(1, 500),
            'welcome' => '/dashboard',
            'system_maintenance' => '/maintenance',
            default => null,
        };
    }

    /**
     * Indicate that the notification is unread.
     */
    public function unread(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_read' => false,
        ]);
    }

    /**
     * Indicate that the notification is read.
     */
    public function read(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_read' => true,
        ]);
    }

    /**
     * Create a welcome notification.
     */
    public function welcome(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'welcome',
            'title' => 'Welcome to Amaniya!',
            'message' => 'Welcome to our platform! Start exploring job opportunities and building your career.',
            'data' => [
                'user_role' => $this->faker->randomElement(['worker', 'company_admin']),
                'registration_date' => now()->format('c'),
            ],
            'action_url' => '/dashboard',
        ]);
    }

    /**
     * Create a job application notification.
     */
    public function jobApplication(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'job_application',
            'title' => 'New Job Application',
            'message' => 'A new application has been submitted for your job posting.',
            'data' => [
                'job_id' => $this->faker->numberBetween(1, 100),
                'application_id' => $this->faker->numberBetween(1, 500),
                'worker_name' => $this->faker->name(),
                'job_title' => $this->faker->jobTitle(),
            ],
            'action_url' => '/applications/' . $this->faker->numberBetween(1, 500),
        ]);
    }

    /**
     * Create an application status update notification.
     */
    public function statusUpdate(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'application_status_update',
            'title' => 'Application Status Update',
            'message' => 'Your job application status has been updated.',
            'data' => [
                'application_id' => $this->faker->numberBetween(1, 500),
                'job_id' => $this->faker->numberBetween(1, 100),
                'old_status' => 'pending',
                'new_status' => $this->faker->randomElement(['reviewed', 'shortlisted', 'hired', 'rejected']),
                'job_title' => $this->faker->jobTitle(),
                'company_name' => $this->faker->company(),
            ],
            'action_url' => '/applications/' . $this->faker->numberBetween(1, 500),
        ]);
    }

    /**
     * Create a system maintenance notification.
     */
    public function maintenance(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'system_maintenance',
            'title' => 'System Maintenance Notice',
            'message' => 'Scheduled system maintenance will occur tonight from 2:00 AM to 4:00 AM.',
            'data' => [
                'scheduled_time' => $this->faker->dateTimeBetween('now', '+1 week')->format('c'),
                'duration' => '2 hours',
            ],
            'action_url' => '/maintenance',
        ]);
    }

    /**
     * Create a recent notification.
     */
    public function recent(): static
    {
        return $this->state(fn (array $attributes) => [
            'created_at' => $this->faker->dateTimeBetween('-1 day', 'now'),
            'is_read' => false,
        ]);
    }

    /**
     * Create an old notification.
     */
    public function old(): static
    {
        return $this->state(fn (array $attributes) => [
            'created_at' => $this->faker->dateTimeBetween('-3 months', '-1 month'),
            'is_read' => true,
        ]);
    }
}