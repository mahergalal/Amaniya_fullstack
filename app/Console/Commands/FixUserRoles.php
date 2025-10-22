<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Enums\UserRole;

class FixUserRoles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:fix-roles';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix user roles by ensuring all users have their roles properly assigned via Spatie permissions';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting to fix user roles...');

        $users = User::all();
        $fixedCount = 0;

        foreach ($users as $user) {
            $databaseRole = $user->role;
            $spatieRoles = $user->getRoleNames();

            // If user has a database role but no Spatie role, assign it
            if ($databaseRole && $spatieRoles->isEmpty()) {
                $this->info("Fixing role for user {$user->email}: assigning role '{$databaseRole}'");
                $user->assignRole($databaseRole);
                $fixedCount++;
            }
            // If user has Spatie roles but no database role, update database
            elseif ($spatieRoles->isNotEmpty() && !$databaseRole) {
                $firstRole = $spatieRoles->first();
                $this->info("Fixing role for user {$user->email}: updating database role to '{$firstRole}'");
                $user->update(['role' => $firstRole]);
                $fixedCount++;
            }
            // If user has both but they don't match, sync them
            elseif ($databaseRole && $spatieRoles->isNotEmpty() && !$spatieRoles->contains($databaseRole)) {
                $this->info("Fixing role mismatch for user {$user->email}: syncing roles");
                $user->syncRoles([$databaseRole]);
                $fixedCount++;
            }
        }

        $this->info("Fixed roles for {$fixedCount} users.");
        
        // Verify the fix
        $this->info('Verifying role assignments...');
        $usersWithIssues = User::whereDoesntHave('roles')->whereNotNull('role')->count();
        
        if ($usersWithIssues > 0) {
            $this->warn("Warning: {$usersWithIssues} users still have database roles but no Spatie roles.");
        } else {
            $this->info('All user roles are now properly synchronized!');
        }

        return Command::SUCCESS;
    }
}
