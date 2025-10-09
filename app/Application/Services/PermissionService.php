<?php

namespace App\Application\Services;

use App\Models\User;
use App\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class PermissionService
{
    /**
     * Assign a role to a user.
     */
    public function assignRoleToUser(User $user, string $roleName): bool
    {
        try {
            $role = Role::findByName($roleName);
            $user->assignRole($role);
            
            return true;
        } catch (ModelNotFoundException $e) {
            return false;
        }
    }

    /**
     * Remove a role from a user.
     */
    public function removeRoleFromUser(User $user, string $roleName): bool
    {
        try {
            $user->removeRole($roleName);
            return true;
        } catch (ModelNotFoundException $e) {
            return false;
        }
    }

    /**
     * Sync user roles (remove all existing and assign new ones).
     */
    public function syncUserRoles(User $user, array $roleNames): bool
    {
        try {
            $user->syncRoles($roleNames);
            
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Give permission directly to a user.
     */
    public function givePermissionToUser(User $user, string $permissionName): bool
    {
        try {
            $permission = Permission::findByName($permissionName);
            $user->givePermissionTo($permission);
            return true;
        } catch (ModelNotFoundException $e) {
            return false;
        }
    }

    /**
     * Revoke permission from a user.
     */
    public function revokePermissionFromUser(User $user, string $permissionName): bool
    {
        try {
            $user->revokePermissionTo($permissionName);
            return true;
        } catch (ModelNotFoundException $e) {
            return false;
        }
    }

    /**
     * Check if user has specific permission.
     * Includes system:manage bypass for full system access.
     */
    public function userHasPermission(User $user, string $permissionName): bool
    {
        // System:manage permission bypass - grants access to everything
        if ($user->can('system:manage')) {
            return true;
        }

        return $user->can($permissionName);
    }

    /**
     * Check if user has any of the specified permissions.
     * Includes system:manage bypass for full system access.
     */
    public function userHasAnyPermission(User $user, array $permissions): bool
    {
        // System:manage permission bypass - grants access to everything
        if ($user->can('system:manage')) {
            return true;
        }

        return $user->hasAnyPermission($permissions);
    }

    /**
     * Check if user has all specified permissions.
     * Includes system:manage bypass for full system access.
     */
    public function userHasAllPermissions(User $user, array $permissions): bool
    {
        // System:manage permission bypass - grants access to everything
        if ($user->can('system:manage')) {
            return true;
        }

        return $user->hasAllPermissions($permissions);
    }

    /**
     * Get all permissions for a user (via roles and direct permissions).
     */
    public function getUserPermissions(User $user): Collection
    {
        return $user->getAllPermissions();
    }

    /**
     * Get all roles for a user.
     */
    public function getUserRoles(User $user): Collection
    {
        return $user->getRoleNames();
    }

    /**
     * Create a new role.
     */
    public function createRole(string $name, array $permissions = []): Role
    {
        $role = Role::create(['name' => $name]);
        
        if (!empty($permissions)) {
            $role->givePermissionTo($permissions);
        }
        
        return $role;
    }

    /**
     * Create a new permission.
     */
    public function createPermission(string $name): Permission
    {
        return Permission::create(['name' => $name]);
    }

    /**
     * Assign permissions to a role.
     */
    public function assignPermissionsToRole(string $roleName, array $permissions): bool
    {
        try {
            $role = Role::findByName($roleName);
            $role->givePermissionTo($permissions);
            return true;
        } catch (ModelNotFoundException $e) {
            return false;
        }
    }

    /**
     * Remove permissions from a role.
     */
    public function removePermissionsFromRole(string $roleName, array $permissions): bool
    {
        try {
            $role = Role::findByName($roleName);
            $role->revokePermissionTo($permissions);
            return true;
        } catch (ModelNotFoundException $e) {
            return false;
        }
    }

    /**
     * Get all available roles.
     */
    public function getAllRoles(): Collection
    {
        return Role::all();
    }

    /**
     * Get all available permissions.
     */
    public function getAllPermissions(): Collection
    {
        return Permission::all();
    }

    /**
     * Get permissions for a specific role.
     */
    public function getRolePermissions(string $roleName): Collection
    {
        try {
            $role = Role::findByName($roleName);
            return $role->permissions;
        } catch (ModelNotFoundException $e) {
            return collect();
        }
    }

    /**
     * Check if a role exists.
     */
    public function roleExists(string $roleName): bool
    {
        return Role::where('name', $roleName)->exists();
    }

    /**
     * Check if a permission exists.
     */
    public function permissionExists(string $permissionName): bool
    {
        return Permission::where('name', $permissionName)->exists();
    }

    /**
     * Get users with a specific role.
     */
    public function getUsersWithRole(string $roleName): Collection
    {
        try {
            $role = Role::findByName($roleName);
            return $role->users;
        } catch (ModelNotFoundException $e) {
            return collect();
        }
    }

    /**
     * Get users with a specific permission.
     */
    public function getUsersWithPermission(string $permissionName): Collection
    {
        try {
            $permission = Permission::findByName($permissionName);
            return $permission->users;
        } catch (ModelNotFoundException $e) {
            return collect();
        }
    }

    /**
     * Check if user has system:manage permission (super admin access).
     */
    public function userHasSystemManage(User $user): bool
    {
        return $user->can('system:manage');
    }

    /**
     * Grant system:manage permission to a user (super admin access).
     */
    public function grantSystemManage(User $user): bool
    {
        return $this->givePermissionToUser($user, 'system:manage');
    }

    /**
     * Revoke system:manage permission from a user.
     */
    public function revokeSystemManage(User $user): bool
    {
        return $this->revokePermissionFromUser($user, 'system:manage');
    }

    /**
     * Get users with system:manage permission.
     */
    public function getSystemManagers(): Collection
    {
        return $this->getUsersWithPermission('system:manage');
    }

    /**
     * Create permission by resource and action.
     */
    public function createPermissionByResourceAndAction(string $resource, string $action, string $description = null): Permission
    {
        return Permission::firstOrCreateByResourceAndAction($resource, $action, $description);
    }

    /**
     * Get permission by resource and action.
     */
    public function getPermissionByResourceAndAction(string $resource, string $action): ?Permission
    {
        return Permission::findByResourceAndAction($resource, $action);
    }

    /**
     * Get all permissions for a specific resource.
     */
    public function getPermissionsForResource(string $resource): Collection
    {
        return Permission::forResource($resource)->get();
    }

    /**
     * Get all permissions for a specific action.
     */
    public function getPermissionsForAction(string $action): Collection
    {
        return Permission::forAction($action)->get();
    }

    /**
     * Get all unique resources.
     */
    public function getAllResources(): array
    {
        return Permission::getResources();
    }

    /**
     * Get all unique actions for a resource.
     */
    public function getActionsForResource(string $resource): array
    {
        return Permission::getActionsForResource($resource);
    }

    /**
     * Check if user has permission by resource and action.
     */
    public function userHasPermissionByResourceAndAction(User $user, string $resource, string $action): bool
    {
        // System:manage permission bypass - grants access to everything
        if ($user->can('system:manage')) {
            return true;
        }

        $permission = Permission::findByResourceAndAction($resource, $action);
        return $permission ? $user->can($permission->name) : false;
    }

    /**
     * Get user permissions grouped by resource.
     */
    public function getUserPermissionsByResource(User $user): array
    {
        $permissions = $user->getAllPermissions();
        $grouped = [];

        foreach ($permissions as $permission) {
            if ($permission->resource) {
                $grouped[$permission->resource][] = [
                    'name' => $permission->name, // This will use the accessor
                    'action' => $permission->action,
                    'description' => $permission->description,
                ];
            }
        }

        return $grouped;
    }
}
