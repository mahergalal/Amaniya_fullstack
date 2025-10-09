<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Set up required environment variables for testing
        config([
            'services.google.client_id' => 'test_google_client_id',
            'services.google.client_secret' => 'test_google_client_secret',
            'services.google.redirect' => 'http://localhost:8000/api/v1/auth/google/callback',
        ]);
    }

    /** @test */
    public function it_can_redirect_to_google_oauth()
    {
        $response = $this->get('/api/v1/auth/google?role=worker');
        
        // Should redirect to Google OAuth
        $response->assertRedirect();
        $this->assertStringContainsString('accounts.google.com', $response->headers->get('Location'));
    }

    /** @test */
    public function it_can_redirect_to_google_oauth_with_company_role()
    {
        $response = $this->get('/api/v1/auth/google?role=company_admin');
        
        $response->assertRedirect();
        $this->assertStringContainsString('accounts.google.com', $response->headers->get('Location'));
        
        // Check that the role is stored in session
        $this->assertEquals('company_admin', session('google_oauth_role'));
    }

    /** @test */
    public function it_defaults_to_worker_role_when_no_role_specified()
    {
        $response = $this->get('/api/v1/auth/google');
        
        $response->assertRedirect();
        $this->assertEquals('worker', session('google_oauth_role'));
    }

    /** @test */
    public function it_validates_role_parameter()
    {
        $response = $this->get('/api/v1/auth/google?role=invalid_role');
        
        $response->assertRedirect();
        // Should default to worker for invalid roles
        $this->assertEquals('worker', session('google_oauth_role'));
    }

    /** @test */
    public function it_can_link_google_account_to_existing_user()
    {
        // Create an existing user
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
            'google_id' => null,
        ]);

        // Mock the Google user response
        $mockGoogleUser = Mockery::mock();
        $mockGoogleUser->shouldReceive('getId')->andReturn('google_123456');
        $mockGoogleUser->shouldReceive('getEmail')->andReturn($user->email);
        $mockGoogleUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.jpg');

        // Mock Socialite driver
        $mockSocialite = Mockery::mock('Laravel\Socialite\Two\GoogleProvider');
        $mockSocialite->shouldReceive('user')->andReturn($mockGoogleUser);
        
        // Mock Socialite facade
        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturn($mockSocialite);

        $response = $this->actingAs($user, 'api')
            ->post('/api/v1/auth/google/link');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Google account linked successfully',
            ]);

        // Verify user was updated
        $user->refresh();
        $this->assertEquals('google_123456', $user->google_id);
        $this->assertEquals('https://example.com/avatar.jpg', $user->avatar);
    }

    /** @test */
    public function it_cannot_link_google_account_if_already_linked()
    {
        $user = User::factory()->create([
            'google_id' => 'existing_google_id',
        ]);

        $response = $this->actingAs($user, 'api')
            ->post('/api/v1/auth/google/link');

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Link failed',
                'error' => 'Google account already linked to this user',
            ]);
    }

    /** @test */
    public function it_can_unlink_google_account()
    {
        $user = User::factory()->create([
            'google_id' => 'google_123456',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->actingAs($user, 'api')
            ->delete('/api/v1/auth/google/unlink');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Google account unlinked successfully',
            ]);

        // Verify user was updated
        $user->refresh();
        $this->assertNull($user->google_id);
    }

    /** @test */
    public function it_cannot_unlink_google_account_without_password()
    {
        $user = User::factory()->create([
            'google_id' => 'google_123456',
            'password' => null, // OAuth-only user
        ]);

        $response = $this->actingAs($user, 'api')
            ->delete('/api/v1/auth/google/unlink');

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Unlink failed',
                'error' => 'Cannot unlink Google account. Please set a password first.',
            ]);
    }

    /** @test */
    public function it_cannot_unlink_google_account_if_not_linked()
    {
        $user = User::factory()->create([
            'google_id' => null,
        ]);

        $response = $this->actingAs($user, 'api')
            ->delete('/api/v1/auth/google/unlink');

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Unlink failed',
                'error' => 'No Google account linked to this user',
            ]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
