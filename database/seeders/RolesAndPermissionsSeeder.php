<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use App\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Use database transaction for better performance and consistency
        DB::transaction(function () {
            $this->createPermissions();
            $this->createRoles();
            $this->assignPermissionsToRoles();
        });

        $this->command->info('RBAC system seeded successfully!');
        $this->command->info('Created roles: worker, company_admin, hr_company, super_admin');
        $this->command->info('Created system:manage permission for full system access');
    }

    /**
     * Create all permissions in bulk for better performance.
     */
    private function createPermissions(): void
    {
        $permissions = [
            // System Management (Super Permission)
            ['resource' => 'system', 'action' => 'manage', 'description' => 'Full system access - bypasses all other permissions'],
            
            // User Management
            ['resource' => 'users', 'action' => 'view', 'description' => 'View user profiles and information'],
            ['resource' => 'users', 'action' => 'create', 'description' => 'Create new user accounts'],
            ['resource' => 'users', 'action' => 'edit', 'description' => 'Edit user information'],
            ['resource' => 'users', 'action' => 'delete', 'description' => 'Delete user accounts'],
            
            // Worker Profile Management
            ['resource' => 'worker-profiles', 'action' => 'view', 'description' => 'View worker profiles'],
            ['resource' => 'worker-profiles', 'action' => 'create', 'description' => 'Create worker profile'],
            ['resource' => 'worker-profiles', 'action' => 'edit-own', 'description' => 'Edit own worker profile'],
            ['resource' => 'worker-profiles', 'action' => 'edit-any', 'description' => 'Edit any worker profile'],
            ['resource' => 'worker-profiles', 'action' => 'delete', 'description' => 'Delete worker profiles'],
            ['resource' => 'worker-profiles', 'action' => 'upload-cv', 'description' => 'Upload CV to worker profile'],
            ['resource' => 'worker-profiles', 'action' => 'upload-photo', 'description' => 'Upload profile and cover photos'],
            ['resource' => 'worker-profiles', 'action' => 'manage-skills', 'description' => 'Manage skills in worker profile'],
            
            // Company Management
            ['resource' => 'companies', 'action' => 'view', 'description' => 'View company profiles'],
            ['resource' => 'companies', 'action' => 'create', 'description' => 'Create company profile'],
            ['resource' => 'companies', 'action' => 'edit-own', 'description' => 'Edit own company profile'],
            ['resource' => 'companies', 'action' => 'edit-any', 'description' => 'Edit any company profile'],
            ['resource' => 'companies', 'action' => 'delete', 'description' => 'Delete company profiles'],
            ['resource' => 'companies', 'action' => 'upload-logo', 'description' => 'Upload company logo'],
            
            // Job Management
            ['resource' => 'jobs', 'action' => 'view', 'description' => 'View job listings'],
            ['resource' => 'jobs', 'action' => 'create', 'description' => 'Create job postings'],
            ['resource' => 'jobs', 'action' => 'edit-own', 'description' => 'Edit own job postings'],
            ['resource' => 'jobs', 'action' => 'edit-any', 'description' => 'Edit any job postings'],
            ['resource' => 'jobs', 'action' => 'delete-own', 'description' => 'Delete own job postings'],
            ['resource' => 'jobs', 'action' => 'delete-any', 'description' => 'Delete any job postings'],
            ['resource' => 'jobs', 'action' => 'publish', 'description' => 'Publish job postings'],
            ['resource' => 'jobs', 'action' => 'unpublish', 'description' => 'Unpublish job postings'],
            
            // Application Management
            ['resource' => 'applications', 'action' => 'view', 'description' => 'View job applications'],
            ['resource' => 'applications', 'action' => 'apply', 'description' => 'Apply to job postings'],
            ['resource' => 'applications', 'action' => 'view-own', 'description' => 'View own applications'],
            ['resource' => 'applications', 'action' => 'view-company', 'description' => 'View company applications'],
            ['resource' => 'applications', 'action' => 'view-all', 'description' => 'View all applications'],
            ['resource' => 'applications', 'action' => 'update-status', 'description' => 'Update application status'],
            ['resource' => 'applications', 'action' => 'bulk-update', 'description' => 'Bulk update applications'],
            ['resource' => 'applications', 'action' => 'withdraw', 'description' => 'Withdraw applications'],
            
            // Notification Management
            ['resource' => 'notifications', 'action' => 'view', 'description' => 'View notifications'],
            ['resource' => 'notifications', 'action' => 'create', 'description' => 'Create notifications'],
            ['resource' => 'notifications', 'action' => 'send', 'description' => 'Send notifications'],
            ['resource' => 'notifications', 'action' => 'manage-settings', 'description' => 'Manage notification settings'],
            
            // System Administration
            ['resource' => 'admin', 'action' => 'access-panel', 'description' => 'Access admin panel'],
            ['resource' => 'admin', 'action' => 'manage-settings', 'description' => 'Manage system settings'],
            ['resource' => 'admin', 'action' => 'view-logs', 'description' => 'View system logs'],
            ['resource' => 'admin', 'action' => 'manage-roles', 'description' => 'Manage user roles'],
            ['resource' => 'admin', 'action' => 'manage-permissions', 'description' => 'Manage permissions'],
            
            // Analytics and Reports
            ['resource' => 'analytics', 'action' => 'view', 'description' => 'View analytics data'],
            ['resource' => 'reports', 'action' => 'view', 'description' => 'View reports'],
            ['resource' => 'reports', 'action' => 'export', 'description' => 'Export reports'],
        ];

        // Create permissions using the new model method
        foreach ($permissions as $permission) {
            Permission::firstOrCreateByResourceAndAction(
                $permission['resource'],
                $permission['action'],
                $permission['description']
            );
        }

        $this->command->info('Created ' . count($permissions) . ' permissions with resource/action structure');
    }

    /**
     * Create all roles in bulk for better performance.
     */
    private function createRoles(): void
    {
        $roles = [
            'worker',
            'company_admin',
            'hr_company',
            'super_admin',
        ];

        $roleData = collect($roles)->map(function ($role) {
            return [
                'name' => $role,
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        })->toArray();

        // Use upsert to handle existing roles gracefully
        DB::table('roles')->upsert(
            $roleData,
            ['name', 'guard_name'],
            ['updated_at']
        );

        $this->command->info('Created ' . count($roles) . ' roles');
    }

    /**
     * Assign permissions to roles with optimized queries.
     */
    private function assignPermissionsToRoles(): void
    {
        // Get all roles and permissions for efficient assignment
        $roles = Role::all()->keyBy('name');
        $permissions = Permission::all()->keyBy('name');

        // Worker Role Permissions
        $workerPermissions = [
            'worker-profiles:view',
            'worker-profiles:create',
            'worker-profiles:edit-own',
            'worker-profiles:upload-cv',
            'worker-profiles:upload-photo',
            'worker-profiles:manage-skills',
            'jobs:view',
            'applications:apply',
            'applications:view-own',
            'applications:withdraw',
            'notifications:view',
            'notifications:manage-settings',
        ];

        // Company Admin Role Permissions (Full company management)
        $companyAdminPermissions = [
            'users:view',
            'users:create',
            'users:edit',
            'users:delete',
            'companies:view',
            'companies:create',
            'companies:edit-own',
            'companies:edit-any',
            'companies:delete',
            'companies:upload-logo',
            'jobs:view',
            'jobs:create',
            'jobs:edit-own',
            'jobs:edit-any',
            'jobs:delete-own',
            'jobs:delete-any',
            'jobs:publish',
            'jobs:unpublish',
            'applications:view',
            'applications:view-company',
            'applications:view-all',
            'applications:update-status',
            'applications:bulk-update',
            'worker-profiles:view',
            'worker-profiles:edit-any',
            'notifications:view',
            'notifications:create',
            'notifications:send',
            'notifications:manage-settings',
            'analytics:view',
            'reports:view',
            'admin:access-panel',
            'admin:manage-settings',
            'admin:manage-roles',
            'admin:manage-permissions',
        ];

        // HR Company Role Permissions (Limited HR functions)
        $hrCompanyPermissions = [
            'jobs:view',
            'jobs:create',
            'jobs:edit-own',
            'jobs:delete-own',
            'jobs:publish',
            'jobs:unpublish',
            'applications:view',
            'applications:view-company',
            'applications:update-status',
            'applications:bulk-update',
            'worker-profiles:view',
            'notifications:view',
            'notifications:create',
            'notifications:send',
            'notifications:manage-settings',
            'analytics:view',
            'reports:view',
        ];

        // Super Admin Role Permissions (all permissions including system:manage)
        $superAdminPermissions = $permissions->pluck('name')->toArray();

        // Assign permissions to roles
        $this->assignPermissionsToRole($roles['worker'], $workerPermissions, $permissions);
        $this->assignPermissionsToRole($roles['company_admin'], $companyAdminPermissions, $permissions);
        $this->assignPermissionsToRole($roles['hr_company'], $hrCompanyPermissions, $permissions);
        $this->assignPermissionsToRole($roles['super_admin'], $superAdminPermissions, $permissions);

        $this->command->info('Assigned permissions to all roles');
    }

    /**
     * Assign permissions to a specific role efficiently.
     */
    private function assignPermissionsToRole(Role $role, array $permissionNames, $permissions): void
    {
        $permissionIds = collect($permissionNames)
            ->map(function ($name) use ($permissions) {
                // Find permission by name (resource:action format)
                return $permissions->first(function ($permission) use ($name) {
                    return $permission->name === $name;
                })->id ?? null;
            })
            ->filter()
            ->toArray();

        if (!empty($permissionIds)) {
            // Use sync to efficiently assign permissions
            $role->permissions()->sync($permissionIds);
        }
    }
}