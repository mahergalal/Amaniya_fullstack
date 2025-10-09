<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Company;
use App\Models\Job;
use App\Models\WorkerProfile;
use App\Models\Application;
use Illuminate\Support\Facades\Hash;

class ApiResponseFormatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test data
        $this->createTestData();
    }

    private function createTestData(): void
    {
        // Create users
        $worker = User::create([
            'name' => 'John Worker',
            'email' => 'worker@test.com',
            'password' => Hash::make('password'),
            'role' => 'worker'
        ]);

        $companyAdmin = User::create([
            'name' => 'Jane Admin',
            'email' => 'admin@test.com',
            'password' => Hash::make('password'),
            'role' => 'company_admin'
        ]);

        // Create company
        $company = Company::create([
            'user_id' => $companyAdmin->id,
            'name' => 'Test Company',
            'industry' => 'Technology',
            'size' => 'medium',
            'location' => 'New York',
            'description' => 'A test company'
        ]);

        // Create worker profile
        WorkerProfile::create([
            'user_id' => $worker->id,
            'nationality' => 'American',
            'education' => 'Bachelor\'s Degree',
            'experience' => 5,
            'skills' => ['PHP', 'Laravel', 'JavaScript'],
            'location' => 'New York'
        ]);

        // Create jobs
        Job::create([
            'company_id' => $company->id,
            'title' => 'Senior PHP Developer',
            'description' => 'We are looking for a senior PHP developer',
            'requirements' => '5+ years of PHP experience',
            'salary_min' => 50000,
            'salary_max' => 80000,
            'location' => 'Remote',
            'type' => 'full_time',
            'status' => 'active'
        ]);

        Job::create([
            'company_id' => $company->id,
            'title' => 'Frontend Developer',
            'description' => 'We are looking for a frontend developer',
            'requirements' => '3+ years of JavaScript experience',
            'salary_min' => 40000,
            'salary_max' => 70000,
            'location' => 'New York',
            'type' => 'full_time',
            'status' => 'active'
        ]);
    }

    public function test_jobs_endpoint_returns_correct_format(): void
    {
        $response = $this->getJson('/api/v1/jobs');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data',
                    'message',
                    'pagination' => [
                        'total',
                        'cursor'
                    ]
                ]);
    }

    public function test_jobs_endpoint_supports_pagination(): void
    {
        $response = $this->getJson('/api/v1/jobs?page=1&limit=1');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data',
                    'message',
                    'pagination' => [
                        'total',
                        'cursor'
                    ]
                ]);
    }

    public function test_jobs_endpoint_supports_sorting(): void
    {
        $response = $this->getJson('/api/v1/jobs?sort_by=title&sort=asc');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data',
                    'message',
                    'pagination'
                ]);
    }

    public function test_jobs_endpoint_supports_filtering(): void
    {
        $response = $this->getJson('/api/v1/jobs?search=PHP&type=full_time&location=Remote');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data',
                    'message',
                    'pagination'
                ]);
    }

    public function test_companies_endpoint_returns_correct_format(): void
    {
        $response = $this->getJson('/api/v1/companies');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data',
                    'message',
                    'pagination' => [
                        'total',
                        'cursor'
                    ]
                ]);
    }

    public function test_companies_endpoint_supports_pagination(): void
    {
        $response = $this->getJson('/api/v1/companies?page=1&limit=1');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data',
                    'message',
                    'pagination' => [
                        'total',
                        'cursor'
                    ]
                ]);
    }

    public function test_companies_endpoint_supports_filtering(): void
    {
        $response = $this->getJson('/api/v1/companies?search=tech&industry=Technology&size=medium');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data',
                    'message',
                    'pagination'
                ]);
    }

    public function test_worker_profiles_endpoint_returns_correct_format(): void
    {
        $response = $this->getJson('/api/v1/worker-profiles');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data',
                    'message'
                ]);
    }

    public function test_worker_profiles_endpoint_supports_filtering(): void
    {
        $response = $this->getJson('/api/v1/worker-profiles?skills=PHP&nationality=American&min_experience=2');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data',
                    'message'
                ]);
    }

    public function test_error_response_format(): void
    {
        $response = $this->getJson('/api/v1/jobs/999999');

        $response->assertStatus(404)
                ->assertJsonStructure([
                    'errors' => [
                        '*' => [
                            'message',
                            'code'
                        ]
                    ]
                ]);
    }

    public function test_parameter_validation(): void
    {
        // Test invalid limit
        $response = $this->getJson('/api/v1/jobs?limit=1000');
        $response->assertStatus(200); // Should be capped at 100

        // Test invalid sort direction
        $response = $this->getJson('/api/v1/jobs?sort=invalid');
        $response->assertStatus(200); // Should default to desc
    }

    public function test_backward_compatibility(): void
    {
        // Test per_page parameter (backward compatibility)
        $response = $this->getJson('/api/v1/jobs?per_page=5');
        $response->assertStatus(200);

        // Test sort_direction parameter (backward compatibility)
        $response = $this->getJson('/api/v1/jobs?sort_direction=asc');
        $response->assertStatus(200);
    }
}
