<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Enums\UserStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ActivateAllUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:activate-all';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Activate all users by setting their status to active';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Activating all users...');

        // Get count before update
        $totalUsers = User::count();
        $inactiveUsers = User::where('status', '!=', UserStatus::ACTIVE)->count();
        
        if ($inactiveUsers === 0) {
            $this->info('✓ All users are already active.');
            return Command::SUCCESS;
        }

        // Confirm action
        if (!$this->confirm("This will activate {$inactiveUsers} user(s). Continue?", true)) {
            $this->info('Operation cancelled.');
            return Command::SUCCESS;
        }

        try {
            // Update all users to active status
            $updated = User::where('status', '!=', UserStatus::ACTIVE)
                ->update(['status' => UserStatus::ACTIVE]);

            $this->info("✓ Successfully activated {$updated} user(s).");
            $this->info("Total users: {$totalUsers}");
            $this->info("All users are now active.");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Failed to activate users: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}

