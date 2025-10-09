<?php

namespace Database\Factories;

use App\Domain\Entities\Application;
use App\Domain\Entities\Job;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domain\Entities\Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Application::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $coverLetters = [
            'I am writing to express my strong interest in this position. With my background in software development and passion for creating innovative solutions, I believe I would be a valuable addition to your team.',
            'I am excited to apply for this role as it aligns perfectly with my career goals and technical expertise. My experience in web development and collaborative work style make me an ideal candidate.',
            'Having reviewed the job description, I am confident that my skills and experience make me a perfect fit for this position. I am eager to contribute to your team\'s success.',
            'I am passionate about technology and continuous learning, which drives me to seek opportunities like this one. My technical skills and problem-solving abilities would be valuable assets to your organization.',
            'This position represents an exciting opportunity to apply my technical skills in a challenging environment. I am particularly drawn to your company\'s innovative approach and growth potential.'
        ];

        return [
            'job_id' => Job::factory(),
            'worker_id' => User::factory(),
            'cover_letter' => $this->faker->randomElement($coverLetters) . "\n\n" . $this->faker->paragraph(2),
            'status' => $this->faker->randomElement(['applied', 'under_review', 'accepted', 'rejected']),
        ];
    }

    /**
     * Indicate that the application was just applied.
     */
    public function applied(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'applied',
        ]);
    }

    /**
     * Indicate that the application is under review.
     */
    public function underReview(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'under_review',
        ]);
    }

    /**
     * Indicate that the application has been accepted.
     */
    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'accepted',
        ]);
    }

    /**
     * Indicate that the application has been rejected.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'rejected',
        ]);
    }

    /**
     * Create a recent application.
     */
    public function recent(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'applied',
            'created_at' => $this->faker->dateTimeBetween('-3 days', 'now'),
        ]);
    }

    /**
     * Create an old application.
     */
    public function old(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $this->faker->randomElement(['accepted', 'rejected']),
            'created_at' => $this->faker->dateTimeBetween('-6 months', '-3 months'),
        ]);
    }

    /**
     * Create an application with detailed cover letter.
     */
    public function detailedCoverLetter(): static
    {
        return $this->state(fn (array $attributes) => [
            'cover_letter' => $this->faker->paragraphs(4, true) . "\n\nI look forward to hearing from you and discussing how I can contribute to your team's success.\n\nBest regards,\n[Applicant Name]",
        ]);
    }
}