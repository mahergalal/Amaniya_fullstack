<?php

namespace Database\Factories;

use App\Domain\Entities\Job;
use App\Domain\Entities\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domain\Entities\Job>
 */
class JobFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Job::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $jobTitles = [
            'Senior PHP Developer',
            'Full Stack Developer',
            'Frontend Developer',
            'Backend Developer',
            'Laravel Developer',
            'JavaScript Developer',
            'React Developer',
            'Vue.js Developer',
            'Software Engineer',
            'Lead Developer',
            'DevOps Engineer',
            'Data Scientist',
            'Product Manager',
            'UI/UX Designer',
            'Quality Assurance Engineer'
        ];

        $locations = [
            'New York, NY',
            'San Francisco, CA',
            'Los Angeles, CA',
            'Chicago, IL',
            'Austin, TX',
            'Seattle, WA',
            'Boston, MA',
            'Denver, CO',
            'Atlanta, GA',
            'Remote',
            'Hybrid - New York',
            'Hybrid - San Francisco'
        ];

        $requirements = [
            'Bachelor\'s degree in Computer Science or related field',
            'Minimum 3+ years of experience in web development',
            'Strong knowledge of PHP and Laravel framework',
            'Experience with JavaScript and modern frameworks',
            'Proficiency in MySQL or PostgreSQL',
            'Experience with Git version control',
            'Understanding of RESTful APIs',
            'Knowledge of HTML, CSS, and responsive design',
            'Experience with cloud platforms (AWS, Azure, GCP)',
            'Strong problem-solving and communication skills'
        ];

        $salaryMin = $this->faker->numberBetween(50000, 120000);
        $salaryMax = $salaryMin + $this->faker->numberBetween(10000, 50000);

        return [
            'company_id' => Company::factory(),
            'user_id' => function (array $attributes) {
                // Get the user_id from the company that was just created
                $company = Company::find($attributes['company_id']);
                return $company ? $company->user_id : \App\Models\User::factory();
            },
            'title' => $this->faker->randomElement($jobTitles),
            'description' => $this->faker->paragraphs(3, true),
            'requirements' => implode("\n• ", array_merge([''], $this->faker->randomElements($requirements, $this->faker->numberBetween(4, 8)))),
            'salary_min' => $salaryMin,
            'salary_max' => $salaryMax,
            'location' => $this->faker->randomElement($locations),
            'type' => $this->faker->randomElement(['full_time', 'part_time', 'contract', 'freelance', 'internship']),
            'status' => $this->faker->randomElement(['active', 'inactive', 'closed']),
        ];
    }

    /**
     * Indicate that the job is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
        ]);
    }

    /**
     * Indicate that the job is closed.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'closed',
        ]);
    }

    /**
     * Indicate that the job is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }

    /**
     * Create a remote job.
     */
    public function remote(): static
    {
        return $this->state(fn (array $attributes) => [
            'location' => 'Remote',
        ]);
    }

    /**
     * Create a full-time job.
     */
    public function fullTime(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'full_time',
        ]);
    }

    /**
     * Create a contract job.
     */
    public function contract(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'contract',
        ]);
    }

    /**
     * Create a senior-level job with higher salary.
     */
    public function senior(): static
    {
        return $this->state(fn (array $attributes) => [
            'title' => 'Senior ' . $this->faker->randomElement([
                'PHP Developer',
                'Full Stack Developer',
                'Software Engineer',
                'Laravel Developer'
            ]),
            'salary_min' => $this->faker->numberBetween(80000, 120000),
            'salary_max' => $this->faker->numberBetween(120000, 180000),
            'requirements' => implode("\n• ", [
                '',
                'Bachelor\'s degree in Computer Science or related field',
                'Minimum 5+ years of experience in web development',
                'Strong leadership and mentoring skills',
                'Expert knowledge of PHP and Laravel framework',
                'Experience with microservices architecture',
                'Advanced knowledge of database design and optimization',
                'Experience with cloud platforms and DevOps practices',
                'Strong problem-solving and communication skills'
            ]),
        ]);
    }

    /**
     * Create a junior-level job with lower salary.
     */
    public function junior(): static
    {
        return $this->state(fn (array $attributes) => [
            'title' => 'Junior ' . $this->faker->randomElement([
                'PHP Developer',
                'Web Developer',
                'Software Developer',
                'Frontend Developer'
            ]),
            'salary_min' => $this->faker->numberBetween(40000, 60000),
            'salary_max' => $this->faker->numberBetween(60000, 80000),
            'requirements' => implode("\n• ", [
                '',
                'Bachelor\'s degree in Computer Science or related field',
                '0-2 years of experience in web development',
                'Basic knowledge of PHP and web technologies',
                'Understanding of HTML, CSS, and JavaScript',
                'Eagerness to learn and grow',
                'Good communication and teamwork skills'
            ]),
        ]);
    }

    /**
     * Create a high-paying job.
     */
    public function highPaying(): static
    {
        return $this->state(fn (array $attributes) => [
            'salary_min' => $this->faker->numberBetween(100000, 150000),
            'salary_max' => $this->faker->numberBetween(150000, 250000),
        ]);
    }
}