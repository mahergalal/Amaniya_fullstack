<?php

namespace Database\Factories;

use App\Domain\Entities\Company;
use App\Models\User;
use App\Enums\CompanySize;
use App\Enums\CompanyType;
use App\Enums\Country;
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

        $cities = [
            'Dubai', 'Abu Dhabi', 'Riyadh', 'Jeddah', 'Doha', 'Kuwait City',
            'Manama', 'Muscat', 'Beirut', 'Amman', 'Cairo', 'Istanbul',
            'New York', 'London', 'Singapore', 'Hong Kong', 'Tokyo'
        ];

        $countries = [
            Country::UAE, Country::SAUDI_ARABIA, Country::QATAR, Country::KUWAIT,
            Country::BAHRAIN, Country::OMAN, Country::LEBANON, Country::JORDAN,
            Country::EGYPT, Country::TURKEY, Country::UNITED_STATES,
            Country::UNITED_KINGDOM, Country::SINGAPORE, Country::HONG_KONG, Country::JAPAN
        ];

        $designations = [
            'HR Manager', 'Recruitment Specialist', 'Talent Acquisition Manager',
            'HR Director', 'People Operations Manager', 'Head of HR'
        ];

        return [
            'user_id' => User::factory()->create(['role' => 'company_admin'])->id,
            'name' => $this->faker->company(),
            'description' => $this->faker->paragraph(4),
            'industry' => $this->faker->randomElement($companyTypes),
            'size' => $this->faker->randomElement(CompanySize::cases()),
            'location' => $this->faker->city() . ', ' . $this->faker->country(),
            'logo_path' => null,
            
            // New contact and location fields
            'city' => $this->faker->randomElement($cities),
            'country' => $this->faker->randomElement($countries),
            'address' => $this->faker->streetAddress(),
            'postal_code' => $this->faker->postcode(),
            'contact_person_name' => $this->faker->name(),
            'contact_person_designation' => $this->faker->randomElement($designations),
            'contact_phone' => $this->faker->phoneNumber(),
            'contact_email' => $this->faker->companyEmail(),
            'website_url' => $this->faker->url(),
            'company_type' => $this->faker->randomElement(CompanyType::cases()),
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