<?php

namespace Database\Factories;

use App\Domain\Entities\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domain\Entities\Company>
 */
class CompanyFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Company::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $companyTypes = [
            'Technology',
            'Healthcare',
            'Finance',
            'Education',
            'E-commerce',
            'Consulting',
            'Manufacturing',
            'Media',
            'Real Estate',
            'Non-profit'
        ];

        $companySizes = [
            'startup',
            'small',
            'medium',
            'large',
            'enterprise'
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
            'Miami, FL'
        ];

        return [
            'user_id' => User::factory()->create(['role' => 'company_admin'])->id,
            'name' => $this->faker->company(),
            'description' => $this->faker->paragraph(4),
            'industry' => $this->faker->randomElement($companyTypes),
            'size' => $this->faker->randomElement($companySizes),
            'location' => $this->faker->randomElement($locations),
            'logo_path' => null,
        ];
    }

    /**
     * Indicate that the company has a logo.
     */
    public function withLogo(): static
    {
        return $this->state(fn (array $attributes) => [
            'logo_path' => 'logos/' . $this->faker->uuid() . '.png',
        ]);
    }

    /**
     * Create a tech startup company.
     */
    public function techStartup(): static
    {
        return $this->state(fn (array $attributes) => [
            'industry' => 'Technology',
            'size' => $this->faker->randomElement(['startup', 'small']),
            'name' => $this->faker->company() . ' Tech',
        ]);
    }

    /**
     * Create a large enterprise company.
     */
    public function enterprise(): static
    {
        return $this->state(fn (array $attributes) => [
            'size' => $this->faker->randomElement(['large', 'enterprise']),
        ]);
    }

    /**
     * Create a healthcare company.
     */
    public function healthcare(): static
    {
        return $this->state(fn (array $attributes) => [
            'industry' => 'Healthcare',
            'name' => $this->faker->company() . ' Health',
        ]);
    }

    /**
     * Create a finance company.
     */
    public function finance(): static
    {
        return $this->state(fn (array $attributes) => [
            'industry' => 'Finance',
            'name' => $this->faker->company() . ' Financial',
        ]);
    }
}