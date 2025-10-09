<?php

namespace Tests\Feature;

use App\Models\User;
use App\Domain\Entities\WorkerProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WorkerProfileTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Run the roles and permissions seeder
        $this->artisan('db:seed', ['--class' => 'RolesAndPermissionsSeeder']);
    }

    /** @test */
    public function worker_can_create_profile()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        Sanctum::actingAs($user);

        $profileData = [
            'title' => 'Senior Software Developer',
            'bio' => 'Experienced developer with 5+ years in web development',
            'skills' => ['PHP', 'Laravel', 'JavaScript', 'Vue.js'],
            'experience_years' => 5,
            'location' => 'New York, NY',
            'availability' => 'full_time',
            'expected_salary' => 80000
        ];

        $response = $this->postJson('/api/v1/worker-profiles', $profileData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'profile' => [
                        'id', 'user_id', 'title', 'bio', 'skills', 
                        'experience_years', 'location', 'availability', 
                        'expected_salary', 'created_at', 'updated_at'
                    ]
                ]
            ]);

        $this->assertDatabaseHas('worker_profiles', [
            'user_id' => $user->id,
            'title' => 'Senior Software Developer',
            'experience_years' => 5
        ]);
    }

    /** @test */
    public function company_admin_cannot_create_worker_profile()
    {
        $user = User::factory()->create(['role' => 'company_admin']);
        $user->assignRole('company_admin');
        Sanctum::actingAs($user);

        $profileData = [
            'title' => 'Senior Software Developer',
            'bio' => 'Experienced developer',
            'skills' => ['PHP', 'Laravel'],
            'experience_years' => 5,
            'location' => 'New York, NY',
            'availability' => 'full_time'
        ];

        $response = $this->postJson('/api/v1/worker-profiles', $profileData);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Insufficient permissions'
            ]);
    }

    /** @test */
    public function unauthenticated_user_cannot_create_profile()
    {
        $profileData = [
            'title' => 'Senior Software Developer',
            'bio' => 'Experienced developer',
            'skills' => ['PHP', 'Laravel'],
            'experience_years' => 5
        ];

        $response = $this->postJson('/api/v1/worker-profiles', $profileData);

        $response->assertStatus(401);
    }

    /** @test */
    public function profile_creation_validates_required_fields()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/worker-profiles', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'bio', 'skills', 'experience_years']);
    }

    /** @test */
    public function worker_can_update_own_profile()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        $profile = WorkerProfile::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $updateData = [
            'title' => 'Lead Software Developer',
            'bio' => 'Updated bio with more experience',
            'skills' => ['PHP', 'Laravel', 'React', 'Node.js'],
            'experience_years' => 7,
            'location' => 'San Francisco, CA',
            'availability' => 'contract',
            'expected_salary' => 100000
        ];

        $response = $this->putJson("/api/v1/worker-profiles/{$profile->id}", $updateData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['profile']
            ]);

        $this->assertDatabaseHas('worker_profiles', [
            'id' => $profile->id,
            'title' => 'Lead Software Developer',
            'experience_years' => 7
        ]);
    }

    /** @test */
    public function worker_cannot_update_other_workers_profile()
    {
        $user1 = User::factory()->create(['role' => 'worker']);
        $user2 = User::factory()->create(['role' => 'worker']);
        $user1->assignRole('worker');
        $user2->assignRole('worker');
        
        $profile = WorkerProfile::factory()->create(['user_id' => $user2->id]);
        Sanctum::actingAs($user1);

        $updateData = [
            'title' => 'Hacker Title',
            'bio' => 'Trying to update someone else profile'
        ];

        $response = $this->putJson("/api/v1/worker-profiles/{$profile->id}", $updateData);

        $response->assertStatus(403);
    }

    /** @test */
    public function anyone_can_view_worker_profiles_list()
    {
        $users = User::factory()->count(3)->create(['role' => 'worker']);
        foreach ($users as $user) {
            WorkerProfile::factory()->create(['user_id' => $user->id]);
        }

        $response = $this->getJson('/api/v1/worker-profiles');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'profiles' => [
                        '*' => ['id', 'title', 'bio', 'skills', 'experience_years', 'location']
                    ],
                    'pagination'
                ]
            ]);
    }

    /** @test */
    public function anyone_can_view_specific_worker_profile()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $profile = WorkerProfile::factory()->create(['user_id' => $user->id]);

        $response = $this->getJson("/api/v1/worker-profiles/{$profile->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'profile' => ['id', 'title', 'bio', 'skills', 'experience_years', 'location']
                ]
            ]);
    }

    /** @test */
    public function worker_can_upload_cv()
    {
        Storage::fake('public');
        
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        $profile = WorkerProfile::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $file = UploadedFile::fake()->create('cv.pdf', 1000, 'application/pdf');

        $response = $this->postJson('/api/v1/worker-profiles/me/upload-cv', [
            'cv' => $file
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['cv_path']
            ]);

        // Verify file was stored
        $cvPath = $response->json('data.cv_path');
        Storage::disk('public')->assertExists($cvPath);
    }

    /** @test */
    public function worker_can_add_skills()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        $profile = WorkerProfile::factory()->create([
            'user_id' => $user->id,
            'skills' => ['PHP', 'Laravel']
        ]);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/worker-profiles/me/skills', [
            'skill' => 'React'
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['skills']
            ]);

        $profile->refresh();
        $this->assertContains('React', $profile->skills);
    }

    /** @test */
    public function worker_can_remove_skills()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        $profile = WorkerProfile::factory()->create([
            'user_id' => $user->id,
            'skills' => ['PHP', 'Laravel', 'React']
        ]);
        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/v1/worker-profiles/me/skills', [
            'skill' => 'React'
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['skills']
            ]);

        $profile->refresh();
        $this->assertNotContains('React', $profile->skills);
    }

    /** @test */
    public function worker_profiles_can_be_filtered_by_skills()
    {
        $user1 = User::factory()->create(['role' => 'worker']);
        $user2 = User::factory()->create(['role' => 'worker']);
        $user3 = User::factory()->create(['role' => 'worker']);

        WorkerProfile::factory()->create([
            'user_id' => $user1->id,
            'skills' => ['PHP', 'Laravel']
        ]);
        WorkerProfile::factory()->create([
            'user_id' => $user2->id,
            'skills' => ['JavaScript', 'React']
        ]);
        WorkerProfile::factory()->create([
            'user_id' => $user3->id,
            'skills' => ['PHP', 'Vue.js']
        ]);

        $response = $this->getJson('/api/v1/worker-profiles?skills=PHP');

        $response->assertStatus(200);
        
        $profiles = $response->json('data.profiles');
        $this->assertCount(2, $profiles);
        
        foreach ($profiles as $profile) {
            $this->assertContains('PHP', $profile['skills']);
        }
    }

    /** @test */
    public function worker_profiles_can_be_filtered_by_location()
    {
        $user1 = User::factory()->create(['role' => 'worker']);
        $user2 = User::factory()->create(['role' => 'worker']);

        WorkerProfile::factory()->create([
            'user_id' => $user1->id,
            'location' => 'New York, NY'
        ]);
        WorkerProfile::factory()->create([
            'user_id' => $user2->id,
            'location' => 'San Francisco, CA'
        ]);

        $response = $this->getJson('/api/v1/worker-profiles?location=New York');

        $response->assertStatus(200);
        
        $profiles = $response->json('data.profiles');
        $this->assertCount(1, $profiles);
        $this->assertStringContains('New York', $profiles[0]['location']);
    }

    /** @test */
    public function worker_can_delete_own_profile()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        $profile = WorkerProfile::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $response = $this->deleteJson("/api/v1/worker-profiles/{$profile->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Worker profile deleted successfully'
            ]);

        $this->assertDatabaseMissing('worker_profiles', ['id' => $profile->id]);
    }

    /** @test */
    public function admin_can_delete_any_worker_profile()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->assignRole('admin');
        
        $worker = User::factory()->create(['role' => 'worker']);
        $profile = WorkerProfile::factory()->create(['user_id' => $worker->id]);
        
        Sanctum::actingAs($admin);

        $response = $this->deleteJson("/api/v1/worker-profiles/{$profile->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('worker_profiles', ['id' => $profile->id]);
    }
}