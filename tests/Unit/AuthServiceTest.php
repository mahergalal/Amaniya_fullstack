<?php

namespace Tests\Unit;

use App\Application\Services\AuthService;
use App\Models\User;
use App\Events\UserRegistered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    private AuthService $authService;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Run the roles and permissions seeder
        $this->artisan('db:seed', ['--class' => 'RolesAndPermissionsSeeder']);
        
        $this->authService = new AuthService();
    }

    /** @test */
    public function it_can_register_a_new_user()
    {
        Event::fake();

        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'role' => 'worker'
        ];

        $result = $this->authService->register($userData);

        $this->assertArrayHasKey('user', $result);
        $this->assertArrayHasKey('token', $result);
        $this->assertInstanceOf(User::class, $result['user']);
        $this->assertEquals('john@example.com', $result['user']->email);
        $this->assertEquals('worker', $result['user']->role);
        $this->assertNotEmpty($result['token']);

        // Verify user was created in database
        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'role' => 'worker'
        ]);

        // Verify password was hashed
        $user = User::where('email', 'john@example.com')->first();
        $this->assertTrue(Hash::check('password123', $user->password));

        // Verify role was assigned
        $this->assertTrue($user->hasRole('worker'));

        // Verify event was dispatched
        Event::assertDispatched(UserRegistered::class, function ($event) use ($user) {
            return $event->user->id === $user->id;
        });
    }

    /** @test */
    public function it_can_register_company_admin()
    {
        Event::fake();

        $userData = [
            'name' => 'Jane Smith',
            'email' => 'jane@company.com',
            'password' => 'password123',
            'role' => 'company_admin'
        ];

        $result = $this->authService->register($userData);

        $this->assertEquals('company_admin', $result['user']->role);
        
        $user = User::where('email', 'jane@company.com')->first();
        $this->assertTrue($user->hasRole('company_admin'));
        $this->assertTrue($user->can('create jobs'));
        $this->assertFalse($user->can('apply to jobs')); // Worker permission
    }

    /** @test */
    public function it_can_login_with_valid_credentials()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'worker'
        ]);
        $user->assignRole('worker');

        $result = $this->authService->login('test@example.com', 'password123');

        $this->assertArrayHasKey('user', $result);
        $this->assertArrayHasKey('token', $result);
        $this->assertEquals($user->id, $result['user']->id);
        $this->assertNotEmpty($result['token']);
    }

    /** @test */
    public function it_returns_null_for_invalid_credentials()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123')
        ]);

        $result = $this->authService->login('test@example.com', 'wrongpassword');

        $this->assertNull($result);
    }

    /** @test */
    public function it_returns_null_for_nonexistent_user()
    {
        $result = $this->authService->login('nonexistent@example.com', 'password123');

        $this->assertNull($result);
    }

    /** @test */
    public function it_can_logout_user()
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        // Verify token exists
        $this->assertCount(1, $user->tokens);

        $this->authService->logout($user);

        // Verify all tokens were deleted
        $user->refresh();
        $this->assertCount(0, $user->tokens);
    }

    /** @test */
    public function it_can_refresh_user_token()
    {
        $user = User::factory()->create(['role' => 'worker']);
        $user->assignRole('worker');
        $oldToken = $user->createToken('old-token')->plainTextToken;

        // Verify old token exists
        $this->assertCount(1, $user->tokens);

        $result = $this->authService->refresh($user);

        $this->assertArrayHasKey('user', $result);
        $this->assertArrayHasKey('token', $result);
        $this->assertEquals($user->id, $result['user']->id);
        $this->assertNotEmpty($result['token']);

        // Verify old tokens were deleted and new one created
        $user->refresh();
        $this->assertCount(1, $user->tokens);
        
        // The new token should be different from the old one
        $this->assertNotEquals($oldToken, $result['token']);
    }

    /** @test */
    public function it_validates_required_registration_fields()
    {
        $this->expectException(ValidationException::class);

        $this->authService->register([]);
    }

    /** @test */
    public function it_validates_email_format_during_registration()
    {
        $this->expectException(ValidationException::class);

        $this->authService->register([
            'name' => 'John Doe',
            'email' => 'invalid-email',
            'password' => 'password123',
            'role' => 'worker'
        ]);
    }

    /** @test */
    public function it_validates_password_length_during_registration()
    {
        $this->expectException(ValidationException::class);

        $this->authService->register([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => '123', // Too short
            'role' => 'worker'
        ]);
    }

    /** @test */
    public function it_validates_role_during_registration()
    {
        $this->expectException(ValidationException::class);

        $this->authService->register([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'role' => 'invalid_role'
        ]);
    }

    /** @test */
    public function it_prevents_duplicate_email_registration()
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $this->expectException(ValidationException::class);

        $this->authService->register([
            'name' => 'John Doe',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'role' => 'worker'
        ]);
    }

    /** @test */
    public function it_creates_sanctum_token_on_registration()
    {
        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'role' => 'worker'
        ];

        $result = $this->authService->register($userData);

        $user = User::where('email', 'john@example.com')->first();
        $this->assertCount(1, $user->tokens);
        $this->assertNotEmpty($result['token']);
    }

    /** @test */
    public function it_creates_sanctum_token_on_login()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123')
        ]);

        $result = $this->authService->login('test@example.com', 'password123');

        $user->refresh();
        $this->assertCount(1, $user->tokens);
        $this->assertNotEmpty($result['token']);
    }

    /** @test */
    public function it_assigns_correct_permissions_based_on_role()
    {
        // Test worker permissions
        $workerData = [
            'name' => 'Worker User',
            'email' => 'worker@example.com',
            'password' => 'password123',
            'role' => 'worker'
        ];

        $workerResult = $this->authService->register($workerData);
        $worker = $workerResult['user'];

        $this->assertTrue($worker->can('create worker profile'));
        $this->assertTrue($worker->can('apply to jobs'));
        $this->assertFalse($worker->can('create jobs'));

        // Test company admin permissions
        $adminData = [
            'name' => 'Company Admin',
            'email' => 'admin@company.com',
            'password' => 'password123',
            'role' => 'company_admin'
        ];

        $adminResult = $this->authService->register($adminData);
        $admin = $adminResult['user'];

        $this->assertTrue($admin->can('create jobs'));
        $this->assertTrue($admin->can('view worker profiles'));
        $this->assertFalse($admin->can('apply to jobs'));
    }
}