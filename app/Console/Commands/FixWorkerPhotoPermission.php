<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FixWorkerPhotoPermission extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'permissions:fix-worker-photo';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ensure worker-profiles:upload-photo permission exists and is assigned to worker role';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Fixing worker photo upload permission...');

        try {
            // Parse the permission name to get resource and action
            $permissionName = 'worker-profiles:upload-photo';
            [$resource, $action] = explode(':', $permissionName);
            
            // Find or create the permission
            $permission = Permission::findByResourceAndAction($resource, $action);

            if (!$permission) {
                $this->warn("Permission '{$permissionName}' does not exist. Creating it...");
                
                $permission = Permission::firstOrCreateByResourceAndAction(
                    $resource,
                    $action,
                    'Upload profile and cover photos'
                );
                
                $this->info("✓ Created permission: {$permissionName} (ID: {$permission->id})");
            } else {
                $this->info("✓ Permission exists: {$permissionName} (ID: {$permission->id})");
            }

            // Check if worker role exists
            $workerRole = Role::where('name', 'worker')->first();

            if (!$workerRole) {
                $this->error("Worker role does not exist. Please run RolesAndPermissionsSeeder first.");
                return Command::FAILURE;
            }

            // Check if worker role has the permission
            if (!$workerRole->hasPermissionTo($permissionName)) {
                $this->warn("Worker role does not have '{$permissionName}' permission. Assigning it...");
                $workerRole->givePermissionTo($permissionName);
                $this->info("✓ Assigned permission to worker role");
            } else {
                $this->info("✓ Worker role already has the permission");
            }

            // Also assign directly to all existing worker users (just to be safe)
            $workerUsers = User::where('role', 'worker')->get();
            $directlyAssigned = 0;

            foreach ($workerUsers as $user) {
                if (!$user->hasPermissionTo($permissionName)) {
                    $user->givePermissionTo($permissionName);
                    $directlyAssigned++;
                }
            }

            if ($directlyAssigned > 0) {
                $this->info("✓ Directly assigned permission to {$directlyAssigned} worker user(s)");
            }

            // Clear permission cache
            $this->info('Clearing permission cache...');
            DB::table('cache')->where('key', 'like', 'spatie.permission.cache%')->delete();
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
            
            $this->info("✓ Permission cache cleared");

            $this->info('');
            $this->info('✓ Successfully fixed worker photo upload permission!');
            $this->info('');
            $this->warn('IMPORTANT: Users need to logout and login again to refresh their permissions.');

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Failed to fix permission: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}

