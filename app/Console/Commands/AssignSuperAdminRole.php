<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class AssignSuperAdminRole extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:make-super-admin {email}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign super_admin role to a user by email';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');
        
        // Find or create the user
        $user = User::where('email', $email)->first();
        
        if (!$user) {
            $this->error("User with email {$email} not found.");
            
            if ($this->confirm('Would you like to create this user as super admin?', true)) {
                $name = $this->ask('Enter full name', 'Super Admin');
                $password = $this->secret('Enter password (leave empty for "password")') ?: 'password';
                
                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'role' => 'super_admin',
                ]);
                
                $this->info("Created new user: {$email}");
            } else {
                return Command::FAILURE;
            }
        }
        
        // Update the role field
        $user->update(['role' => 'super_admin']);
        
        // Assign the super_admin role using Spatie
        $user->syncRoles(['super_admin']);
        
        $this->info("✓ Successfully assigned super_admin role to {$email}");
        $this->info("User ID: {$user->id}");
        $this->info("Current roles: " . $user->roles->pluck('name')->implode(', '));
        
        return Command::SUCCESS;
    }
}