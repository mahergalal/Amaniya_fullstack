<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Tymon\JWTAuth\Facades\JWTAuth;

class GenerateTestToken extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'jwt:generate {email}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate a JWT token for a user by email';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');
        
        $user = User::where('email', $email)->first();
        
        if (!$user) {
            $this->error("User with email {$email} not found.");
            return Command::FAILURE;
        }
        
        // Generate JWT token
        $token = JWTAuth::fromUser($user);
        
        $this->info("JWT Token generated for {$email}:");
        $this->line('');
        $this->line($token);
        $this->line('');
        $this->info("User Details:");
        $this->line("ID: {$user->id}");
        $this->line("Name: {$user->name}");
        $this->line("Role: {$user->role}");
        $this->line("Roles: " . $user->getRoleNames()->implode(', '));
        $this->line("Has system:manage: " . ($user->hasPermissionTo('system:manage', 'web') ? 'Yes' : 'No'));
        
        return Command::SUCCESS;
    }
}