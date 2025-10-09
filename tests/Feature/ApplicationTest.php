<?php

namespace Tests\Feature;

use App\Models\User;
use App\Domain\Entities\Company;
use App\Domain\Entities\Job;
use App\Domain\Entities\Application;
use App\Domain\Entities\WorkerProfile;
use App\Events\JobApplicationSubmitted;
use App\Events\ApplicationStatusUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApplicationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'RolesAndPermissionsSeeder']);
    }

    /** @test */
    public function worker_can_apply_to_job()
    {
        Event::fake();

        $worker = User::factory()->create(['role' => 'worker']);
        $worker->assignRole('worker');
        WorkerProfile::factory()->create(['user_id' => $worker->id]);
        
        $companyAdmin = User::factory()->create(['role' => 'company_admin']);
        $company = Company::factory()->create(['user_id' => $companyAdmin->id]);
        $job = Job::factory()->create(['company_id' => $company->id, 'status' => 'active']);

        Sanctum::actingAs($worker);

        $response = $this->postJson("/api/v1/jobs/{$job->id}/apply", [
            'cover_letter' => 'I am interested in this position.',
            'expected_salary' => 75000
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('applications', [
            'job_id' => $job->id,
            'worker_id' => $worker->id,
            'status' => 'pending'
        ]);
        Event::assertDispatched(JobApplicationSubmitted::class);
    }

    /** @test */
    public function company_admin_can_update_application_status()
    {
        Event::fake();

        $companyAdmin = User::factory()->create(['role' => 'company_admin']);
        $companyAdmin->assignRole('company_admin');
        $company = Company::factory()->create(['user_id' => $companyAdmin->id]);
        $job = Job::factory()->create(['company_id' => $company->id]);

        $worker = User::factory()->create(['role' => 'worker']);
        $application = Application::factory()->create([
            'job_id' => $job->id,
            'worker_id' => $worker->id,
            'status' => 'pending'
        ]);

        Sanctum::actingAs($companyAdmin);

        $response = $this->patchJson("/api/v1/applications/{$application->id}/status", [
            'status' => 'shortlisted'
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => 'shortlisted'
        ]);
        Event::assertDispatched(ApplicationStatusUpdated::class);
    }

    /** @test */
    public function worker_can_view_own_applications()
    {
        $worker = User::factory()->create(['role' => 'worker']);
        $worker->assignRole('worker');
        
        $companyAdmin = User::factory()->create(['role' => 'company_admin']);
        $company = Company::factory()->create(['user_id' => $companyAdmin->id]);
        $job = Job::factory()->create(['company_id' => $company->id]);

        Application::factory()->create(['job_id' => $job->id, 'worker_id' => $worker->id]);

        Sanctum::actingAs($worker);

        $response = $this->getJson('/api/v1/applications');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => ['applications', 'pagination']
            ]);
    }

    /** @test */
    public function worker_cannot_apply_to_same_job_twice()
    {
        $worker = User::factory()->create(['role' => 'worker']);
        $worker->assignRole('worker');
        WorkerProfile::factory()->create(['user_id' => $worker->id]);
        
        $companyAdmin = User::factory()->create(['role' => 'company_admin']);
        $company = Company::factory()->create(['user_id' => $companyAdmin->id]);
        $job = Job::factory()->create(['company_id' => $company->id, 'status' => 'active']);

        Application::factory()->create(['job_id' => $job->id, 'worker_id' => $worker->id]);

        Sanctum::actingAs($worker);

        $response = $this->postJson("/api/v1/jobs/{$job->id}/apply", [
            'cover_letter' => 'Trying to apply again'
        ]);

        $response->assertStatus(400)
            ->assertJson(['success' => false]);
    }

    /** @test */
    public function unauthenticated_user_cannot_access_applications()
    {
        $response = $this->getJson('/api/v1/applications');
        $response->assertStatus(401);
    }
}