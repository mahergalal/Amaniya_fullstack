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
use App\Enums\UserStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UAEWorkersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🇦🇪 Creating 30 UAE workers with balanced profession and work type distribution...');

        // Get all professions and work types
        $skilledProfessions = SkilledProfessional::values();
        $unskilledProfessions = UnskilledWorker::values();
        $workerTypes = WorkerType::values();
        
        // Define skill sets for different profession types
        $skilledSkills = [
            ['PHP', 'Laravel', 'JavaScript', 'Vue.js', 'MySQL'],
            ['Python', 'Django', 'React', 'Node.js', 'PostgreSQL'],
            ['Java', 'Spring Boot', 'Angular', 'MongoDB', 'Redis'],
            ['C#', '.NET', 'TypeScript', 'Azure', 'SQL Server'],
            ['Go', 'Docker', 'Kubernetes', 'AWS', 'GraphQL'],
        ];
        
        $unskilledSkills = [
            ['Manual Labor', 'Construction', 'Safety Protocols', 'Teamwork'],
            ['Customer Service', 'Communication', 'Problem Solving', 'Time Management'],
            ['Manufacturing', 'Quality Control', 'Equipment Operation', 'Attention to Detail'],
            ['Cleaning', 'Maintenance', 'Organization', 'Physical Fitness'],
            ['Driving', 'Navigation', 'Vehicle Maintenance', 'Route Planning'],
        ];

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
                    'status' => UserStatus::ACTIVE,
                ]
            );
            $worker->syncRoles(['worker']);
            $worker->forceFill(['status' => UserStatus::ACTIVE])->save();

            // Determine if this worker should be skilled (50% chance)
            $isSkilled = $i <= 15; // First 15 are skilled, last 15 are unskilled
            
            // Select profession based on type
            if ($isSkilled) {
                $profession = $skilledProfessions[array_rand($skilledProfessions)];
                $skills = $skilledSkills[array_rand($skilledSkills)];
                $education = $this->getRandomEducation('skilled');
                $salaryRange = [12000, 35000]; // Higher salary for skilled workers
                $bio = "Experienced professional from the UAE with expertise in specialized fields.";
            } else {
                $profession = $unskilledProfessions[array_rand($unskilledProfessions)];
                $skills = $unskilledSkills[array_rand($unskilledSkills)];
                $education = $this->getRandomEducation('unskilled');
                $salaryRange = [3000, 12000]; // Lower salary for unskilled workers
                $bio = "Hardworking individual from the UAE with practical experience in various industries.";
            }

            // Select work type with balanced distribution
            $workType = $this->getBalancedWorkType($i, $isSkilled);
            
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
                'experience' => $isSkilled ? rand(2, 15) : rand(1, 8), // Skilled workers have more experience
                'skills' => $skills,
                'interests' => $this->getRandomInterests($isSkilled),
                'languages' => [
                    'Arabic' => 'native',
                    'English' => 'fluent',
                ],
                'desired_professional_level' => $isSkilled ? 
                    ProfessionalLevel::cases()[array_rand([ProfessionalLevel::MID_LEVEL, ProfessionalLevel::SENIOR, ProfessionalLevel::LEAD, ProfessionalLevel::EXECUTIVE])] :
                    ProfessionalLevel::cases()[array_rand([ProfessionalLevel::ENTRY, ProfessionalLevel::JUNIOR])],
                'desired_job_titles' => $this->getDesiredJobTitles($isSkilled),
                'desired_countries' => ['United Arab Emirates', 'Saudi Arabia', 'Qatar', 'Kuwait'],
                'desired_work_type' => $workType,
                'expected_salary' => rand($salaryRange[0], $salaryRange[1]), // AED per month
                'bio' => $bio,
            ]);
        }

        $this->command->info("✓ Created 30 UAE workers with balanced profiles");
        $this->command->info('');
        $this->command->info('🇦🇪 UAE Workers Distribution:');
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
     * Get balanced work type distribution
     */
    private function getBalancedWorkType(int $index, bool $isSkilled): string
    {
        $workTypes = WorkerType::values();
        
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

    /**
     * Get appropriate education based on profession type
     */
    private function getRandomEducation(string $type): string
    {
        if ($type === 'skilled') {
            $educations = [
                'Bachelor\'s Degree in Computer Science',
                'Master\'s Degree in Engineering',
                'Bachelor\'s Degree in Business Administration',
                'Master\'s Degree in Finance',
                'Bachelor\'s Degree in Medicine',
                'Master\'s Degree in Education',
                'Bachelor\'s Degree in Architecture',
                'Master\'s Degree in Law',
            ];
        } else {
            $educations = [
                'High School Diploma',
                'Technical Certificate',
                'Vocational Training',
                'Secondary Education',
                'Trade School Certificate',
                'On-the-job Training',
                'Apprenticeship Program',
                'Basic Education',
            ];
        }
        
        return $educations[array_rand($educations)];
    }

    /**
     * Get appropriate interests based on profession type
     */
    private function getRandomInterests(bool $isSkilled): array
    {
        if ($isSkilled) {
            $interests = [
                ['Technology', 'Innovation', 'Leadership', 'Professional Development'],
                ['Research', 'Problem Solving', 'Strategic Planning', 'Team Management'],
                ['Digital Transformation', 'Data Analysis', 'Project Management', 'Mentoring'],
                ['Business Strategy', 'Process Improvement', 'Quality Assurance', 'Training'],
                ['Creative Solutions', 'Market Analysis', 'Client Relations', 'Continuous Learning'],
            ];
        } else {
            $interests = [
                ['Physical Work', 'Team Collaboration', 'Safety', 'Reliability'],
                ['Customer Service', 'Communication', 'Problem Solving', 'Flexibility'],
                ['Hands-on Work', 'Quality Control', 'Efficiency', 'Attention to Detail'],
                ['Community Service', 'Helping Others', 'Practical Skills', 'Work-Life Balance'],
                ['Learning New Skills', 'Career Growth', 'Stability', 'Job Security'],
            ];
        }
        
        return $interests[array_rand($interests)];
    }

    /**
     * Get appropriate job titles based on profession type
     */
    private function getDesiredJobTitles(bool $isSkilled): array
    {
        if ($isSkilled) {
            $titles = [
                ['Senior Developer', 'Technical Lead', 'Project Manager'],
                ['Business Analyst', 'Consultant', 'Team Lead'],
                ['Software Engineer', 'Solutions Architect', 'Product Manager'],
                ['Data Scientist', 'Research Manager', 'Operations Director'],
                ['Financial Analyst', 'Investment Advisor', 'Risk Manager'],
            ];
        } else {
            $titles = [
                ['General Worker', 'Assistant', 'Helper'],
                ['Service Representative', 'Support Staff', 'Clerk'],
                ['Laborer', 'Operator', 'Technician'],
                ['Driver', 'Delivery Person', 'Maintenance Worker'],
                ['Cleaner', 'Security Guard', 'Receptionist'],
            ];
        }
        
        return $titles[array_rand($titles)];
    }
}
