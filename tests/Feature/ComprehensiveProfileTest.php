<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Domain\Entities\WorkerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class ComprehensiveProfileTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a worker user and profile
        $this->user = User::factory()->create(['role' => 'worker']);
        $this->user->assignRole('worker');
        $this->profile = WorkerProfile::factory()->create(['user_id' => $this->user->id]);
        
        $this->token = $this->user->createToken('test-token')->accessToken;
    }

    public function test_update_personal_information()
    {
        $personalData = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'birth_date' => '1990-05-15',
            'country_of_residence' => 'United States',
            'nationality' => 'American',
            'gender' => 'male',
            'phone_number' => '1234567890',
            'phone_country_code' => '+1'
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->putJson('/api/v1/worker-profiles/me/personal-information', $personalData);

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'message',
                    'data' => [
                        'id',
                        'first_name',
                        'last_name',
                        'full_name',
                        'birth_date',
                        'country_of_residence',
                        'gender',
                        'phone_number',
                        'phone_country_code',
                        'formatted_phone',
                        'nationality'
                    ]
                ]);

        // Verify data was saved correctly
        $this->user->refresh();
        $this->assertEquals('John', $this->user->first_name);
        $this->assertEquals('Doe', $this->user->last_name);
        $this->assertEquals('male', $this->user->gender);
        
        $this->profile->refresh();
        $this->assertEquals('American', $this->profile->nationality);
    }

    public function test_update_education_records()
    {
        $educationData = [
            'education_records' => [
                [
                    'education_level' => 'bachelor',
                    'university' => 'Harvard University',
                    'major' => 'Computer Science',
                    'education_country' => 'United States',
                    'graduation_date' => '2020-06-15'
                ],
                [
                    'education_level' => 'masters',
                    'university' => 'MIT',
                    'major' => 'Software Engineering',
                    'education_country' => 'United States',
                    'graduation_date' => '2022-06-15'
                ]
            ]
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->putJson('/api/v1/worker-profiles/me/education', $educationData);

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'message',
                    'data' => [
                        'education_records'
                    ]
                ]);

        // Verify data was saved correctly
        $this->profile->refresh();
        $this->assertCount(2, $this->profile->education_records);
        $this->assertEquals('bachelor', $this->profile->education_records[0]['education_level']);
        $this->assertEquals('Harvard University', $this->profile->education_records[0]['university']);
    }

    public function test_update_work_experience()
    {
        $workExperienceData = [
            'work_experiences' => [
                [
                    'job_title' => 'Software Engineer',
                    'company_name' => 'Tech Corp',
                    'company_industry' => 'Technology',
                    'job_location' => 'United States',
                    'city' => 'San Francisco',
                    'start_date' => '2020-01-01',
                    'is_current_job' => false,
                    'end_date' => '2022-12-31',
                    'description' => 'Developed web applications using Laravel'
                ],
                [
                    'job_title' => 'Senior Software Engineer',
                    'company_name' => 'Innovation Inc',
                    'company_industry' => 'Technology',
                    'job_location' => 'United States',
                    'city' => 'New York',
                    'start_date' => '2023-01-01',
                    'is_current_job' => true,
                    'description' => 'Leading development of microservices architecture'
                ]
            ]
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->putJson('/api/v1/worker-profiles/me/work-experience', $workExperienceData);

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'message',
                    'data' => [
                        'work_experiences'
                    ]
                ]);

        // Verify data was saved correctly
        $this->profile->refresh();
        $this->assertCount(2, $this->profile->work_experiences);
        $this->assertEquals('Software Engineer', $this->profile->work_experiences[0]['job_title']);
        $this->assertEquals('Tech Corp', $this->profile->work_experiences[0]['company_name']);
        $this->assertTrue($this->profile->work_experiences[1]['is_current_job']);
    }

    public function test_update_job_preferences()
    {
        $jobPreferencesData = [
            'desired_professional_level' => 'mid_level',
            'desired_job_titles' => ['Software Engineer', 'Full Stack Developer', 'Backend Developer'],
            'desired_countries' => ['United States', 'Canada', 'United Kingdom']
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->putJson('/api/v1/worker-profiles/me/job-preferences', $jobPreferencesData);

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'message',
                    'data' => [
                        'desired_professional_level',
                        'desired_job_titles',
                        'desired_countries'
                    ]
                ]);

        // Verify data was saved correctly
        $this->profile->refresh();
        $this->assertEquals('mid_level', $this->profile->desired_professional_level);
        $this->assertCount(3, $this->profile->desired_job_titles);
        $this->assertCount(3, $this->profile->desired_countries);
        $this->assertContains('Software Engineer', $this->profile->desired_job_titles);
        $this->assertContains('United States', $this->profile->desired_countries);
    }

    public function test_get_comprehensive_profile()
    {
        // First, populate some data
        $this->user->update([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'birth_date' => '1990-05-15',
            'country_of_residence' => 'United States',
            'gender' => 'male',
            'phone_number' => '1234567890',
            'phone_country_code' => '+1'
        ]);

        $this->profile->update([
            'nationality' => 'American',
            'education_records' => [
                [
                    'education_level' => 'bachelor',
                    'university' => 'Harvard University',
                    'major' => 'Computer Science',
                    'education_country' => 'United States',
                    'graduation_date' => '2020-06-15'
                ]
            ],
            'work_experiences' => [
                [
                    'job_title' => 'Software Engineer',
                    'company_name' => 'Tech Corp',
                    'company_industry' => 'Technology',
                    'job_location' => 'United States',
                    'city' => 'San Francisco',
                    'start_date' => '2020-01-01',
                    'is_current_job' => true,
                    'description' => 'Developed web applications'
                ]
            ],
            'desired_professional_level' => 'mid_level',
            'desired_job_titles' => ['Software Engineer'],
            'desired_countries' => ['United States'],
            'skills' => ['PHP', 'Laravel', 'JavaScript'],
            'bio' => 'Passionate software developer'
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->getJson('/api/v1/worker-profiles/' . $this->user->id);

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'message',
                    'data' => [
                        'id',
                        'first_name',
                        'last_name',
                        'full_name',
                        'birth_date',
                        'country_of_residence',
                        'gender',
                        'phone_number',
                        'phone_country_code',
                        'formatted_phone',
                        'nationality',
                        'education_records',
                        'work_experiences',
                        'desired_professional_level',
                        'desired_job_titles',
                        'desired_countries',
                        'skills',
                        'bio',
                        'profile_completeness'
                    ]
                ]);

        // Verify the data is correctly returned
        $responseData = $response->json('data');
        $this->assertEquals('John', $responseData['first_name']);
        $this->assertEquals('Doe', $responseData['last_name']);
        $this->assertEquals('John Doe', $responseData['full_name']);
        $this->assertEquals('+1 1234567890', $responseData['formatted_phone']);
        $this->assertCount(1, $responseData['education_records']);
        $this->assertCount(1, $responseData['work_experiences']);
    }

    public function test_validation_errors()
    {
        // Test personal information validation
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->putJson('/api/v1/worker-profiles/me/personal-information', [
            'first_name' => '', // Invalid: required
            'gender' => 'invalid' // Invalid: not in enum
        ]);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['first_name', 'gender']);

        // Test education validation
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->putJson('/api/v1/worker-profiles/me/education', [
            'education_records' => [] // Invalid: minimum 1 required
        ]);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['education_records']);

        // Test work experience validation
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
        ])->putJson('/api/v1/worker-profiles/me/work-experience', [
            'work_experiences' => [
                [
                    'job_title' => 'Software Engineer',
                    'start_date' => '2025-01-01', // Invalid: future date
                    'end_date' => '2020-01-01' // Invalid: before start date
                ]
            ]
        ]);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['work_experiences.0.start_date', 'work_experiences.0.end_date']);
    }
}