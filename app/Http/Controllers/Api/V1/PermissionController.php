<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\HasApiResponse;
use App\Application\Services\PermissionService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class PermissionController extends Controller
{
    use HasApiResponse;

    public function __construct(
        private PermissionService $permissionService
    ) {
        // Middleware is applied in routes/api_v1.php
    }

    /**
     * Get all available roles.
     *
     * @OA\Get(
     *     path="/api/v1/permissions/roles",
     *     tags={"Permissions"},
     *     summary="Get all roles",
     *     description="Retrieve all available roles in the system",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Roles retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="super_admin"),
     *                 @OA\Property(property="permissions_count", type="integer", example=25),
     *                 @OA\Property(property="users_count", type="integer", example=5)
     *             )),
     *             @OA\Property(property="message", type="string", example="Roles retrieved successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="array", @OA\Items(ref="#/components/schemas/response.Error")),
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Insufficient permissions",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="array", @OA\Items(ref="#/components/schemas/response.Error")),
     *             @OA\Property(property="message", type="string", example="Insufficient permissions")
     *         )
     *     )
     * )
     */
    public function getRoles(): JsonResponse
    {
        $roles = $this->permissionService->getAllRoles();

        $data = $roles->map(function ($role) {
            return [
                'id' => $role->id,
                'name' => $role->name,
                'permissions_count' => $role->permissions->count(),
                'users_count' => $role->users->count(),
                'created_at' => $role->created_at,
            ];
        });

        return $this->success($data, 'Roles retrieved successfully');
    }

    /**
     * Get all available permissions.
     */
    public function getPermissions(): JsonResponse
    {
        $permissions = $this->permissionService->getAllPermissions();

        $data = $permissions->map(function ($permission) {
            return [
                'id' => $permission->id,
                'name' => $permission->name,
                'roles_count' => $permission->roles->count(),
                'users_count' => $permission->users->count(),
                'created_at' => $permission->created_at,
            ];
        });

        return $this->success($data, 'Permissions retrieved successfully');
    }

    /**
     * Get permissions for a specific role.
     */
    public function getRolePermissions(string $roleName): JsonResponse
    {
        if (!$this->permissionService->roleExists($roleName)) {
            return $this->notFound('Role');
        }

        $permissions = $this->permissionService->getRolePermissions($roleName);

        $data = [
            'role' => $roleName,
            'permissions' => $permissions->pluck('name')
        ];

        return $this->success($data, 'Role permissions retrieved successfully');
    }

    /**
     * Get user's roles and permissions.
     */
    public function getUserPermissions(User $user): JsonResponse
    {
        $roles = $this->permissionService->getUserRoles($user);
        $permissions = $this->permissionService->getUserPermissions($user);

        $data = [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'roles' => $roles,
            'permissions' => $permissions->pluck('name'),
            'direct_permissions' => $user->getDirectPermissions()->pluck('name'),
            'role_permissions' => $user->getPermissionsViaRoles()->pluck('name')
        ];

        return $this->success($data, 'User roles and permissions retrieved successfully');
    }

    /**
     * Assign role to user.
     */
    public function assignRole(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'role' => 'required|string|exists:roles,name'
        ]);

        $success = $this->permissionService->assignRoleToUser($user, $request->role);

        if (!$success) {
            return $this->singleError(
                'Failed to assign role',
                'ASSIGNMENT_FAILED',
                null,
                400
            );
        }

        $data = [
            'user_id' => $user->id,
            'assigned_role' => $request->role,
            'all_roles' => $this->permissionService->getUserRoles($user)
        ];

        return $this->success($data, "Role '{$request->role}' assigned to user successfully");
    }

    /**
     * Remove role from user.
     */
    public function removeRole(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'role' => 'required|string'
        ]);

        $success = $this->permissionService->removeRoleFromUser($user, $request->role);

        if (!$success) {
            return $this->singleError(
                'Failed to remove role',
                'REMOVAL_FAILED',
                null,
                400
            );
        }

        $data = [
            'user_id' => $user->id,
            'removed_role' => $request->role,
            'remaining_roles' => $this->permissionService->getUserRoles($user)
        ];

        return $this->success($data, "Role '{$request->role}' removed from user successfully");
    }

    /**
     * Sync user roles (replace all existing roles).
     */
    public function syncRoles(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'roles' => 'required|array',
            'roles.*' => 'string|exists:roles,name'
        ]);

        $success = $this->permissionService->syncUserRoles($user, $request->roles);

        if (!$success) {
            return $this->singleError(
                'Failed to sync roles',
                'SYNC_FAILED',
                null,
                400
            );
        }

        $data = [
            'user_id' => $user->id,
            'new_roles' => $request->roles,
            'current_roles' => $this->permissionService->getUserRoles($user)
        ];

        return $this->success($data, 'User roles synchronized successfully');
    }

    /**
     * Give permission directly to user.
     */
    public function givePermission(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'permission' => 'required|string|exists:permissions,name'
        ]);

        $success = $this->permissionService->givePermissionToUser($user, $request->permission);

        if (!$success) {
            return $this->singleError(
                'Failed to give permission',
                'PERMISSION_GRANT_FAILED',
                null,
                400
            );
        }

        $data = [
            'user_id' => $user->id,
            'granted_permission' => $request->permission,
            'all_permissions' => $this->permissionService->getUserPermissions($user)->pluck('name')
        ];

        return $this->success($data, "Permission '{$request->permission}' granted to user successfully");
    }

    /**
     * Revoke permission from user.
     */
    public function revokePermission(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'permission' => 'required|string'
        ]);

        $success = $this->permissionService->revokePermissionFromUser($user, $request->permission);

        if (!$success) {
            return $this->singleError(
                'Failed to revoke permission',
                'PERMISSION_REVOKE_FAILED',
                null,
                400
            );
        }

        $data = [
            'user_id' => $user->id,
            'revoked_permission' => $request->permission,
            'remaining_permissions' => $this->permissionService->getUserPermissions($user)->pluck('name')
        ];

        return $this->success($data, "Permission '{$request->permission}' revoked from user successfully");
    }

    /**
     * Check if user has specific permission.
     */
    public function checkPermission(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'permission' => 'required|string'
        ]);

        $hasPermission = $this->permissionService->userHasPermission($user, $request->permission);

        $data = [
            'user_id' => $user->id,
            'permission' => $request->permission,
            'has_permission' => $hasPermission,
            'granted_via' => $hasPermission ? $this->getPermissionSource($user, $request->permission) : null
        ];

        return $this->success($data, 'Permission check completed successfully');
    }

    /**
     * Get users with specific role.
     */
    public function getUsersWithRole(string $roleName): JsonResponse
    {
        if (!$this->permissionService->roleExists($roleName)) {
            return $this->notFound('Role');
        }

        $users = $this->permissionService->getUsersWithRole($roleName);

        $data = [
            'role' => $roleName,
            'users_count' => $users->count(),
            'users' => $users->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'created_at' => $user->created_at
                ];
            })
        ];

        return $this->success($data, 'Users with role retrieved successfully');
    }

    /**
     * Initialize roles for all users based on their role field.
     */
    public function initializeUserRoles(): JsonResponse
    {
        $count = $this->permissionService->initializeAllUserRoles();

        $data = [
            'initialized_count' => $count
        ];

        return $this->success($data, "Initialized roles for {$count} users");
    }

    /**
     * Get permission source (direct or via role).
     */
    private function getPermissionSource(User $user, string $permission): array
    {
        $sources = [];

        // Check direct permissions
        if ($user->getDirectPermissions()->contains('name', $permission)) {
            $sources[] = 'direct';
        }

        // Check role permissions
        $rolePermissions = $user->getPermissionsViaRoles();
        if ($rolePermissions->contains('name', $permission)) {
            $roles = $user->roles()->whereHas('permissions', function ($query) use ($permission) {
                $query->where('name', $permission);
            })->pluck('name')->toArray();
            
            $sources[] = 'roles: ' . implode(', ', $roles);
        }

        return $sources;
    }
}