<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $permission
     * @param  string|null  $guard
     */
    public function handle(Request $request, Closure $next, string $permission, ?string $guard = null): Response
    {
        if (auth($guard)->guest()) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication required',
                'error' => 'Unauthenticated'
            ], 401);
        }

        $user = auth($guard)->user();

        // System:manage permission bypass - grants access to everything
        // Use 'web' guard for permission checks since permissions are stored with guard_name='web'
        // Both 'web' and 'api' guards use the same 'users' provider, so permissions work across guards
        $permissionGuard = 'web';
        if ($user->hasPermissionTo('system:manage', $permissionGuard)) {
            return $next($request);
        }

        // Check if user has the required permission
        if (!$user->hasPermissionTo($permission, $permissionGuard)) {
            // Get permission details for better error reporting
            $permissionDetails = $this->getPermissionDetails($permission);
            
            return response()->json([
                'success' => false,
                'message' => 'Insufficient permissions',
                'error' => 'Access denied',
                'required_permission' => $permission,
                'permission_details' => $permissionDetails,
                'user_permissions' => $user->getAllPermissions($permissionGuard)->pluck('name')->toArray(),
                'user_roles' => $user->getRoleNames()->toArray()
            ], 403);
        }

        return $next($request);
    }

    /**
     * Get permission details for better error reporting.
     */
    private function getPermissionDetails(string $permission): ?array
    {
        try {
            // Parse the permission name to get resource and action
            $parts = explode(':', $permission);
            if (count($parts) === 2) {
                $permissionModel = \App\Models\Permission::findByResourceAndAction($parts[0], $parts[1]);
                
                if ($permissionModel) {
                    return [
                        'resource' => $permissionModel->resource,
                        'action' => $permissionModel->action,
                        'description' => $permissionModel->description,
                    ];
                }
            }
        } catch (\Exception $e) {
            // Ignore errors and return null
        }

        return null;
    }
}