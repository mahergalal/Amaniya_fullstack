<?php

namespace Tests\Feature;

use App\Models\User;
use App\Domain\Entities\Company;
use App\Domain\Entities\Job;
use App\Domain\Entities\WorkerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JobTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Run the roles and permissions seeder
        $this->artisan('db:seed', ['--class' => 'RolesAndPermissionsSeeder']);
    }

    /** @test */
    public function company_admin_can_create_job()
    {
        $user = User::factory()->create(['role' => 'company_admin']);
        $user->assignRole('company_admin');
        $company = Company::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $jobData = [
            'title' => 'Senior PHP Developer',
            'description' => 'We are looking for an experienced PHP developer to join our team.',
            'requirements' => 'Minimum 5 years of PHP experience, Laravel framework knowledge required.',
            'salary_min' => 70000,
            'salary_max' => 90000,
            'location' => 'New York, NY',
            'type' => 'full_time',
            'status' => 'active'
        ];

        $response = $this->postJson('/api/v1/jobs', $jobData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'job' => [
                        'id', 'company_id', 'title', 'description', 'requirements',
                        'salary_min', 'salary_max', 'location', 'type', 'status',
                        'created_at', 'updated_at'
                    ]
                ]
            ]);

        $this->assertDatabaseHas('jobs', [
            'company_id' => $company->id,
            'title' => 'Senior PHP Developer',
            'type' => 'full_time',
            'status' => 'active'
        ]);
    }

    /** @test */
    public function worker_cannot_create_job()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        Sanctum::actingAs($user);

        $jobData = [
            'title' => 'Senior PHP Developer',
            'description' => 'Job description',
            'requirements' => 'Job requirements',
            'location' => 'New York, NY',
            'type' => 'full_time'
        ];

        $response = $this->postJson('/api/v1/jobs', $jobData);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Insufficient permissions'
            ]);
    }

    /** @test */
    public function job_creation_validates_required_fields()
    {
        $user = User::factory()->create(['role' => 'company_admin']);
        $user->assignRole('company_admin');
        Company::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/jobs', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'description']);
    }

    /** @test */
    public function anyone_can_view_active_jobs_list()
    {
        $user = User::factory()->create(['role' => 'company_admin']);
        $company = Company::factory()->create(['user_id' => $user->id]);
        
        Job::factory()->count(3)->create([
            'company_id' => $company->id,
            'status' => 'active'
        ]);
        
        Job::factory()->create([
            'company_id' => $company->id,
            'status' => 'inactive'
        ]);

        $response = $this->getJson('/api/v1/jobs');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'jobs' => [
                        '*' => ['id', 'title', 'description', 'location', 'type', 'status']
                    ],
                    'pagination'
                ]
            ]);

        $jobs = $response->json('data.jobs');
        $this->assertCount(3, $jobs); // Only active jobs should be returned
        
        foreach ($jobs as $job) {
            $this->assertEquals('active', $job['status']);
        }
    }

    /** @test */
    public function anyone_can_view_specific_job()
    {
        $user = User::factory()->create(['role' => 'company_admin']);
        $company = Company::factory()->create(['user_id' => $user->id]);
        $job = Job::factory()->create([
            'company_id' => $company->id,
            'status' => 'active'
        ]);

        $response = $this->getJson("/api/v1/jobs/{$job->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'job' => ['id', 'title', 'description', 'requirements', 'location', 'type', 'status']
                ]
            ]);
    }

    /** @test */
    public function company_admin_can_update_own_job()
    {
        $user = User::factory()->create(['role' => 'company_admin']);
        $user->assignRole('company_admin');
        $company = Company::factory()->create(['user_id' => $user->id]);
        $job = Job::factory()->create(['company_id' => $company->id]);
        Sanctum::actingAs($user);

        $updateData = [
            'title' => 'Updated Job Title',
            'description' => 'Updated job description',
            'requirements' => 'Updated requirements',
            'salary_min' => 80000,
            'salary_max' => 100000,
            'location' => 'San Francisco, CA',
            'type' => 'contract'
        ];

        $response = $this->putJson("/api/v1/jobs/{$job->id}", $updateData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['job']
            ]);

        $this->assertDatabaseHas('jobs', [
            'id' => $job->id,
            'title' => 'Updated Job Title',
            'salary_min' => 80000,
            'type' => 'contract'
        ]);
    }

    /** @test */
    public function company_admin_cannot_update_other_company_job()
    {
        $user1 = User::factory()->create(['role' => 'company_admin']);
        $user2 = User::factory()->create(['role' => 'company_admin']);
        $user1->assignRole('company_admin');
        $user2->assignRole('company_admin');
        
        $company1 = Company::factory()->create(['user_id' => $user1->id]);
        $company2 = Company::factory()->create(['user_id' => $user2->id]);
        
        $job = Job::factory()->create(['company_id' => $company2->id]);
        Sanctum::actingAs($user1);

        $updateData = [
            'title' => 'Hacked Job Title',
            'description' => 'Trying to update someone else job'
        ];

        $response = $this->putJson("/api/v1/jobs/{$job->id}", $updateData);

        $response->assertStatus(403);
    }

    /** @test */
    public function company_admin_can_delete_own_job()
    {
        $user = User::factory()->create(['role' => 'company_admin']);
        $user->assignRole('company_admin');
        $company = Company::factory()->create(['user_id' => $user->id]);
        $job = Job::factory()->create(['company_id' => $company->id]);
        Sanctum::actingAs($user);

        $response = $this->deleteJson("/api/v1/jobs/{$job->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Job deleted successfully'
            ]);

        $this->assertDatabaseMissing('jobs', ['id' => $job->id]);
    }

    /** @test */
    public function company_admin_cannot_delete_other_company_job()
    {
        $user1 = User::factory()->create(['role' => 'company_admin']);
        $user2 = User::factory()->create(['role' => 'company_admin']);
        $user1->assignRole('company_admin');
        $user2->assignRole('company_admin');
        
        $company1 = Company::factory()->create(['user_id' => $user1->id]);
        $company2 = Company::factory()->create(['user_id' => $user2->id]);
        
        $job = Job::factory()->create(['company_id' => $company2->id]);
        Sanctum::actingAs($user1);

        $response = $this->deleteJson("/api/v1/jobs/{$job->id}");

        $response->assertStatus(403);
        
        // Job should still exist
        $this->assertDatabaseHas('jobs', ['id' => $job->id]);
    }

    /** @test */
    public function company_admin_can_update_job_status()
    {
        $user = User::factory()->create(['role' => 'company_admin']);
        $user->assignRole('company_admin');
        $company = Company::factory()->create(['user_id' => $user->id]);
        $job = Job::factory()->create([
            'company_id' => $company->id,
            'status' => 'active'
        ]);
        Sanctum::actingAs($user);

        $response = $this->patchJson("/api/v1/jobs/{$job->id}/status", [
            'status' => 'closed'
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['job']
            ]);

        $this->assertDatabaseHas('jobs', [
            'id' => $job->id,
            'status' => 'closed'
        ]);
    }

    /** @test */
    public function jobs_can_be_searched_by_title()
    {
        $user = User::factory()->create(['role' => 'company_admin']);
        $company = Company::factory()->create(['user_id' => $user->id]);
        
        Job::factory()->create([
            'company_id' => $company->id,
            'title' => 'Senior PHP Developer',
            'status' => 'active'
        ]);
        Job::factory()->create([
            'company_id' => $company->id,
            'title' => 'Junior JavaScript Developer',
            'status' => 'active'
        ]);
        Job::factory()->create([
            'company_id' => $company->id,
            'title' => 'Python Data Scientist',
            'status' => 'active'
        ]);

        $response = $this->getJson('/api/v1/jobs/search?title=PHP');

        $response->assertStatus(200);
        
        $jobs = $response->json('data.jobs');
        $this->assertCount(1, $jobs);
        $this->assertStringContains('PHP', $jobs[0]['title']);
    }

    /** @test */
    public function jobs_can_be_filtered_by_location()
    {
        $user = User::factory()->create(['role' => 'company_admin']);
        $company = Company::factory()->create(['user_id' => $user->id]);
        
        Job::factory()->create([
            'company_id' => $company->id,
            'location' => 'New York, NY',
            'status' => 'active'
        ]);
        Job::factory()->create([
            'company_id' => $company->id,
            'location' => 'San Francisco, CA',
            'status' => 'active'
        ]);

        $response = $this->getJson('/api/v1/jobs?location=New York');

        $response->assertStatus(200);
        
        $jobs = $response->json('data.jobs');
        $this->assertCount(1, $jobs);
        $this->assertStringContains('New York', $jobs[0]['location']);
    }

    /** @test */
    public function jobs_can_be_filtered_by_type()
    {
        $user = User::factory()->create(['role' => 'company_admin']);
        $company = Company::factory()->create(['user_id' => $user->id]);
        
        Job::factory()->create([
            'company_id' => $company->id,
            'type' => 'full_time',
            'status' => 'active'
        ]);
        Job::factory()->create([
            'company_id' => $company->id,
            'type' => 'part_time',
            'status' => 'active'
        ]);
        Job::factory()->create([
            'company_id' => $company->id,
            'type' => 'contract',
            'status' => 'active'
        ]);

        $response = $this->getJson('/api/v1/jobs?type=full_time');

        $response->assertStatus(200);
        
        $jobs = $response->json('data.jobs');
        $this->assertCount(1, $jobs);
        $this->assertEquals('full_time', $jobs[0]['type']);
    }

    /** @test */
    public function authenticated_worker_can_get_recommended_jobs()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        $profile = WorkerProfile::factory()->create([
            'user_id' => $user->id,
            'skills' => ['PHP', 'Laravel']
        ]);
        Sanctum::actingAs($user);

        $company = Company::factory()->create();
        Job::factory()->create([
            'company_id' => $company->id,
            'title' => 'PHP Developer',
            'description' => 'Looking for PHP and Laravel developer',
            'status' => 'active'
        ]);
        Job::factory()->create([
            'company_id' => $company->id,
            'title' => 'Java Developer',
            'description' => 'Looking for Java developer',
            'status' => 'active'
        ]);

        $response = $this->getJson('/api/v1/jobs/recommended/me');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'jobs' => [
                        '*' => ['id', 'title', 'description', 'location', 'type']
                    ],
                    'pagination'
                ]
            ]);
    }

    /** @test */
    public function unauthenticated_user_cannot_get_recommended_jobs()
    {
        $response = $this->getJson('/api/v1/jobs/recommended/me');

        $response->assertStatus(401);
    }

    /** @test */
    public function job_statistics_are_accessible()
    {
        $user = User::factory()->create(['role' => 'company_admin']);
        $company = Company::factory()->create(['user_id' => $user->id]);
        $job = Job::factory()->create([
            'company_id' => $company->id,
            'status' => 'active'
        ]);

        $response = $this->getJson("/api/v1/jobs/{$job->id}/statistics");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'job_id',
                    'total_applications',
                    'applications_by_status',
                    'views_count'
                ]
            ]);
    }

    /** @test */
    public function recent_jobs_endpoint_returns_latest_jobs()
    {
        $user = User::factory()->create(['role' => 'company_admin']);
        $company = Company::factory()->create(['user_id' => $user->id]);
        
        // Create jobs with different timestamps
        Job::factory()->create([
            'company_id' => $company->id,
            'status' => 'active',
            'created_at' => now()->subDays(5)
        ]);
        Job::factory()->create([
            'company_id' => $company->id,
            'status' => 'active',
            'created_at' => now()->subDays(1)
        ]);
        Job::factory()->create([
            'company_id' => $company->id,
            'status' => 'active',
            'created_at' => now()
        ]);

        $response = $this->getJson('/api/v1/jobs/recent');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'jobs' => [
                        '*' => ['id', 'title', 'created_at']
                    ]
                ]
            ]);

        $jobs = $response->json('data.jobs');
        $this->assertCount(3, $jobs);
        
        // Verify jobs are ordered by creation date (newest first)
        $timestamps = array_column($jobs, 'created_at');
        $this->assertEquals($timestamps, array_reverse(array_sort($timestamps)));
    }
}