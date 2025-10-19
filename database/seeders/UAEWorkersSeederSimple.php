<?php

namespace Database\Seeders;

use App\Models\User;
use App\Domain\Entities\WorkerProfile;
use App\Enums\Country;
use App\Enums\Gender;
use App\Enums\SkilledProfessional;
use App\Enums\UnskilledWorker;
use App\Enums\ProfessionalLevel;
use App\Enums\WorkerType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UAEWorkersSeederSimple extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🇦🇪 Creating 30 UAE workers with balanced profession and work type distribution (Simple)...');

        // Get all professions and work types
        $skilledProfessions = SkilledProfessional::values();
        $unskilledProfessions = UnskilledWorker::values();
        
        // Simplified skill sets
        $skilledSkills = ['PHP', 'Laravel', 'JavaScript', 'Vue.js', 'MySQL'];
        $unskilledSkills = ['Manual Labor', 'Customer Service', 'Teamwork', 'Safety', 'Communication'];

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

            // Determine if this worker should be skilled (50% chance)
            $isSkilled = $i <= 15; // First 15 are skilled, last 15 are unskilled
            
            // Select profession and related data based on type
            if ($isSkilled) {
                $profession = $skilledProfessions[array_rand($skilledProfessions)];
                $skills = $skilledSkills;
                $education = 'Bachelor\'s Degree in Computer Science';
                $salaryRange = [12000, 35000];
                $bio = "Experienced professional from the UAE with expertise in specialized fields.";
            } else {
                $profession = $unskilledProfessions[array_rand($unskilledProfessions)];
                $skills = $unskilledSkills;
                $education = 'High School Diploma';
                $salaryRange = [3000, 12000];
                $bio = "Hardworking individual from the UAE with practical experience in various industries.";
            }

            // Select work type with balanced distribution
            $workType = $this->getBalancedWorkType($i);
            
            // Create worker profile with balanced data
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
                'profession' => $profession,
                'worker_type' => $workType,
                'education' => $education,
                'experience' => $isSkilled ? rand(2, 15) : rand(1, 8),
                'skills' => $skills,
                'interests' => $isSkilled ? 
                    ['Web Development', 'Mobile Development', 'Cloud Computing'] :
                    ['Physical Work', 'Team Collaboration', 'Safety', 'Reliability'],
                'languages' => [
                    'Arabic' => 'native',
                    'English' => 'fluent',
                ],
                'desired_professional_level' => $isSkilled ? 
                    ProfessionalLevel::cases()[array_rand([ProfessionalLevel::MID_LEVEL, ProfessionalLevel::SENIOR, ProfessionalLevel::LEAD])] :
                    ProfessionalLevel::cases()[array_rand([ProfessionalLevel::ENTRY, ProfessionalLevel::JUNIOR])],
                'desired_job_titles' => $isSkilled ? 
                    ['Software Developer', 'Full Stack Developer', 'Technical Lead'] :
                    ['General Worker', 'Assistant', 'Service Representative'],
                'desired_countries' => ['United Arab Emirates', 'Saudi Arabia', 'Qatar', 'Kuwait'],
                'desired_work_type' => $workType,
                'expected_salary' => rand($salaryRange[0], $salaryRange[1]),
                'bio' => $bio,
            ]);
        }

        $this->command->info("✓ Created 30 UAE workers with balanced profiles (Simple)");
        $this->command->info('');
        $this->command->info('🇦🇪 UAE Workers Distribution (Simple):');
        $this->command->info('👨‍💼 Skilled Workers: 15 (50%) - Higher salaries, more experience');
        $this->command->info('👷 Unskilled Workers: 15 (50%) - Lower salaries, entry-level');
        $this->command->info('💼 Work Types: Balanced distribution across all types');
        $this->command->info('📧 Email format: uae.worker1@example.com to uae.worker30@example.com');
        $this->command->info('🔑 Password: password');
        $this->command->info('🏠 All workers have UAE nationality and residence');
        $this->command->info('📱 Phone numbers: +971 5xxxxxxxx (UAE mobile format)');
        $this->command->info('💰 Salary range: 3,000 - 35,000 AED per month (varies by profession type)');
        $this->command->info('🌍 Desired countries: UAE, Saudi Arabia, Qatar, Kuwait');
    }

    /**
     * Get balanced work type distribution (simplified)
     */
    private function getBalancedWorkType(int $index): string
    {
        // Create a balanced distribution pattern
        $patterns = [
            'employee', 'freelancer', 'contractor', 'consultant', 'intern', 'student',
            'employee', 'freelancer', 'contractor', 'consultant', 'employee', 'freelancer',
            'contractor', 'employee', 'freelancer', 'consultant', 'employee', 'contractor',
            'freelancer', 'employee', 'consultant', 'freelancer', 'employee', 'contractor',
            'freelancer', 'employee', 'consultant', 'freelancer', 'employee', 'contractor'
        ];
        
        return $patterns[($index - 1) % count($patterns)];
    }
}
