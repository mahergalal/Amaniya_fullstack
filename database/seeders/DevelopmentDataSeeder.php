<?php

namespace Database\Seeders;

use App\Models\User;
use App\Enums\Gender;
use App\Enums\UserStatus;
use App\Domain\Entities\WorkerProfile;
use App\Domain\Entities\Company;
use App\Domain\Entities\Job;
use App\Domain\Entities\Application;
use App\Domain\Entities\Notification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DevelopmentDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating development data...');

        // Create super admin user
        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@amaniya.com'],
            [
                'name' => 'Super Admin User',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'status' => UserStatus::ACTIVE,
            ]
        );
        $superAdmin->forceFill(['status' => UserStatus::ACTIVE])->save();
        $superAdmin->syncRoles(['super_admin']);
        $this->command->info('✓ Created super admin user (admin@amaniya.com / password)');

        // Create company admin users with companies
        $this->command->info('Creating company admins and companies...');
        $companyAdmins = [];
        $companies = [];
        
        for ($i = 1; $i <= 5; $i++) {
            $companyAdmin = User::firstOrCreate(
                ['email' => "company{$i}@example.com"],
                [
                    'name' => "Company Admin {$i}",
                    'password' => Hash::make('password'),
                    'role' => 'company_admin',
                    'status' => UserStatus::ACTIVE,
                ]
            );
            $companyAdmin->forceFill(['status' => UserStatus::ACTIVE])->save();
            $companyAdmin->syncRoles(['company_admin']);
            $companyAdmins[] = $companyAdmin;

            $company = Company::factory()->create([
                'user_id' => $companyAdmin->id,
            ]);
            // Ensure the company admin references their company
            $companyAdmin->forceFill(['company_id' => $company->id])->save();
            $companies[] = $company;
        }
        $this->command->info('✓ Created ' . count($companies) . ' company admins and companies');

        // Create worker users with profiles
        $this->command->info('Creating workers and profiles...');
        $workers = [];
        $workerProfiles = [];
        
        for ($i = 1; $i <= 15; $i++) {
            $firstName = fake()->firstName();
            $lastName = fake()->lastName();
            $birthDate = fake()->dateTimeBetween('-50 years', '-18 years');
            $gender = fake()->randomElement(Gender::values());
            $phoneNumber = fake()->numerify('##########');
            $phoneCountryCode = fake()->randomElement(['+1', '+44', '+33', '+49', '+81', '+86', '+91']);

            $worker = User::firstOrCreate(
                ['email' => "worker{$i}@example.com"],
                [
                    'name' => "Worker {$i}",
                    'password' => Hash::make('password'),
                    'role' => 'worker',
                    'status' => UserStatus::ACTIVE,
                ]
            );
            $worker->forceFill(['status' => UserStatus::ACTIVE])->save();
            $worker->syncRoles(['worker']);
            $workers[] = $worker;

            $profile = WorkerProfile::factory()->create([
                'user_id' => $worker->id,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'birth_date' => $birthDate,
                'gender' => $gender,
                'phone_number' => $phoneNumber,
                'phone_country_code' => $phoneCountryCode,
            ]);
            $workerProfiles[] = $profile;
        }
        $this->command->info('✓ Created ' . count($workers) . ' workers and profiles');

        // Create jobs for each company
        $this->command->info('Creating jobs...');
        $jobs = [];
        
        foreach ($companies as $company) {
            $jobCount = rand(3, 8);
            for ($j = 0; $j < $jobCount; $j++) {
                $job = Job::factory()->create([
                    'company_id' => $company->id,
                    'status' => rand(1, 10) <= 8 ? 'active' : 'inactive', // 80% active
                ]);
                $jobs[] = $job;
            }
        }
        $this->command->info('✓ Created ' . count($jobs) . ' jobs');

        // Create applications
        $this->command->info('Creating job applications...');
        $applications = [];
        
        foreach ($workers as $worker) {
            $applicationCount = rand(2, 6);
            $appliedJobs = [];
            
            for ($a = 0; $a < $applicationCount; $a++) {
                // Ensure worker doesn't apply to same job twice
                do {
                    $job = $jobs[array_rand($jobs)];
                } while (in_array($job->id, $appliedJobs));
                
                $appliedJobs[] = $job->id;
                
                $application = Application::factory()->create([
                    'job_id' => $job->id,
                    'worker_id' => $worker->id,
                ]);
                $applications[] = $application;
            }
        }
        $this->command->info('✓ Created ' . count($applications) . ' applications');

        // Create notifications for users
        if (Schema::hasTable('user_notifications') && Schema::hasColumn('user_notifications', 'user_id')) {
            $this->command->info('Creating notifications...');
            $allUsers = array_merge([$superAdmin], $companyAdmins, $workers);
            
            foreach ($allUsers as $user) {
                $notificationCount = rand(3, 10);
                
                for ($n = 0; $n < $notificationCount; $n++) {
                    Notification::factory()->create([
                        'user_id' => $user->id,
                    ]);
                }
            }
            $this->command->info('✓ Created notifications for all users');
        } else {
            $this->command->warn('Skipping notification seeding because user_notifications table is missing required columns.');
        }

        // Create some specific demo scenarios
        $this->createDemoScenarios($workers, $companies, $jobs);

        $this->command->info('');
        $this->command->info('🎉 Development data seeding completed!');
        $this->command->info('');
        $this->command->info('Demo accounts created:');
        $this->command->info('👤 Super Admin: admin@amaniya.com / password');
        $this->command->info('🏢 Company Admins: company1@example.com to company5@example.com / password');
        $this->command->info('👷 Workers: worker1@example.com to worker15@example.com / password');
        $this->command->info('');
        $this->command->info('Database contains:');
        $this->command->info("• " . User::count() . " users");
        $this->command->info("• " . Company::count() . " companies");
        $this->command->info("• " . WorkerProfile::count() . " worker profiles");
        $this->command->info("• " . Job::count() . " jobs");
        $this->command->info("• " . Application::count() . " applications");
        $this->command->info("• " . Notification::count() . " notifications");
    }

    /**
     * Create specific demo scenarios for testing.
     */
    private function createDemoScenarios(array $workers, array $companies, array $jobs): void
    {
        $this->command->info('Creating demo scenarios...');

        // Scenario 1: High-demand job with many applications
        $popularJob = Job::factory()->create([
            'company_id' => $companies[0]->id,
            'title' => 'Senior Full Stack Developer',
            'status' => 'active',
            'salary_min' => 90000,
            'salary_max' => 130000,
        ]);

        // Create 8 applications for this job (only for workers who haven't applied yet)
        $appliedWorkers = [];
        for ($i = 0; $i < 8 && $i < count($workers); $i++) {
            // Check if this worker already applied to this job
            $existingApplication = Application::where('job_id', $popularJob->id)
                ->where('worker_id', $workers[$i]->id)
                ->first();
            
            if (!$existingApplication) {
                Application::factory()->create([
                    'job_id' => $popularJob->id,
                    'worker_id' => $workers[$i]->id,
                    'status' => ['applied', 'under_review', 'accepted'][rand(0, 2)],
                ]);
                $appliedWorkers[] = $workers[$i]->id;
            }
        }

        // Scenario 2: Recently hired worker
        $randomJob = $jobs[array_rand($jobs)];
        $workerId = $workers[10]->id;
        
        // Check if this worker already applied to this job
        $existingApplication = Application::where('job_id', $randomJob->id)
            ->where('worker_id', $workerId)
            ->first();
        
        if ($existingApplication) {
            // Update existing application to accepted status
            $existingApplication->update(['status' => 'accepted']);
            $hiredApplication = $existingApplication;
        } else {
            // Create new application
            $hiredApplication = Application::factory()->create([
                'job_id' => $randomJob->id,
                'worker_id' => $workerId,
                'status' => 'accepted',
            ]);
        }

        // Create success notification
        if (Schema::hasTable('user_notifications') && Schema::hasColumn('user_notifications', 'user_id')) {
            Notification::factory()->statusUpdate()->create([
                'user_id' => $workers[10]->id,
                'message' => 'Congratulations! You have been hired for the position.',
                'data' => [
                    'application_id' => $hiredApplication->id,
                    'new_status' => 'accepted',
                    'old_status' => 'under_review',
                ],
            ]);
        }

        // Scenario 3: Company with urgent hiring needs
        $urgentCompany = $companies[1];
        Job::factory()->count(3)->create([
            'company_id' => $urgentCompany->id,
            'status' => 'active',
            'title' => 'Urgent: ' . fake()->randomElement([
                'PHP Developer',
                'React Developer', 
                'DevOps Engineer'
            ]),
        ]);

        // Scenario 4: Worker with diverse skill set
        $skilledWorker = $workers[5];
        WorkerProfile::where('user_id', $skilledWorker->id)->update([
            'education' => 'Master\'s Degree in Software Engineering',
            'skills' => [
                'PHP', 'Laravel', 'JavaScript', 'React', 'Vue.js', 'Node.js',
                'Python', 'Docker', 'AWS', 'MySQL', 'PostgreSQL', 'Redis',
                'Git', 'CI/CD', 'Microservices'
            ],
            'experience' => 7,
            'interests' => ['Web Development', 'DevOps', 'Cloud Computing', 'Microservices'],
        ]);

        // Scenario 5: Remote-first company
        $remoteUser = User::firstOrCreate(
            ['email' => 'remote@example.com'],
            [
                'name' => 'Remote First Tech',
                'password' => Hash::make('password'),
                'status' => UserStatus::ACTIVE,
            ]
        );
        $remoteUser->forceFill(['status' => UserStatus::ACTIVE])->save();
        $remoteUser->syncRoles(['company_admin']);
        
        $remoteCompany = Company::factory()->create([
            'user_id' => $remoteUser->id,
            'name' => 'Remote First Technologies',
            'description' => 'We are a fully remote company building the future of work.',
        ]);
        $remoteUser->forceFill(['company_id' => $remoteCompany->id])->save();

        Job::factory()->count(4)->create([
            'company_id' => $remoteCompany->id,
            'location' => 'Remote',
            'status' => 'active',
        ]);

        $this->command->info('✓ Created demo scenarios');
    }
}