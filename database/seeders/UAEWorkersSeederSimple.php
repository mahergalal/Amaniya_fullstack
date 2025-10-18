<?php

namespace Database\Seeders;

use App\Models\User;
use App\Domain\Entities\WorkerProfile;
use App\Enums\Country;
use App\Enums\Gender;
use App\Enums\Profession;
use App\Enums\ProfessionalLevel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UAEWorkersSeederSimple extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🇦🇪 Creating 30 UAE workers with UAE nationality and residence...');

        for ($i = 1; $i <= 30; $i++) {
            $firstName = "UAE Worker {$i}";
            $lastName = "Al-UAE";
            $email = "uae.worker{$i}@example.com";

            // Create user
            $worker = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => "{$firstName} {$lastName}",
                    'password' => Hash::make('password'),
                    'role' => 'worker',
                ]
            );
            $worker->syncRoles(['worker']);

            // Create worker profile with UAE-specific data
            $profile = WorkerProfile::create([
                'user_id' => $worker->id,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'birth_date' => now()->subYears(rand(22, 45)),
                'country_of_residence' => Country::UAE->value,
                'gender' => rand(0, 1) ? Gender::MALE : Gender::FEMALE,
                'phone_number' => '5' . str_pad(rand(0, 99999999), 8, '0', STR_PAD_LEFT),
                'phone_country_code' => '+971',
                'nationality' => Country::UAE->value,
                'profession' => Profession::cases()[array_rand(Profession::cases())],
                'education' => 'Bachelor\'s Degree in Computer Science',
                'experience' => rand(0, 12),
                'skills' => ['PHP', 'Laravel', 'JavaScript', 'Vue.js', 'MySQL'],
                'interests' => ['Web Development', 'Mobile Development', 'Cloud Computing'],
                'languages' => [
                    'Arabic' => 'native',
                    'English' => 'fluent',
                ],
                'desired_professional_level' => ProfessionalLevel::cases()[array_rand(ProfessionalLevel::cases())],
                'desired_job_titles' => ['Software Developer', 'Full Stack Developer'],
                'desired_countries' => ['United Arab Emirates', 'Saudi Arabia', 'Qatar', 'Kuwait'],
                'desired_work_type' => 'full_time',
                'expected_salary' => rand(8000, 25000), // AED per month
                'bio' => "Passionate software developer from the UAE with a strong background in web technologies.",
            ]);
        }

        $this->command->info("✓ Created 30 UAE workers with profiles");
        $this->command->info('');
        $this->command->info('🇦🇪 UAE Workers created:');
        $this->command->info('📧 Email format: uae.worker1@example.com to uae.worker30@example.com');
        $this->command->info('🔑 Password: password');
        $this->command->info('🏠 All workers have UAE nationality and residence');
        $this->command->info('📱 Phone numbers: +971 5xxxxxxxx (UAE mobile format)');
        $this->command->info('💰 Expected salary range: 8,000 - 25,000 AED per month');
        $this->command->info('🌍 Desired countries: UAE, Saudi Arabia, Qatar, Kuwait');
    }
}
