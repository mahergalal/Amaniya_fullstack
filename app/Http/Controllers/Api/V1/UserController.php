<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Traits\HasApiResponse;
use App\Http\Traits\HasPagination;
use App\Application\Interfaces\UserServiceInterface;
use App\Enums\UserStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="Users",
 *     description="Super Admin user management endpoints"
 * )
 */
class UserController extends Controller
{
    use HasApiResponse, HasPagination;

    public function __construct(
        private readonly UserServiceInterface $userService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/users",
     *     summary="List all users",
     *     description="Get paginated list of all users with optional filtering and search",
     *     tags={"Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         required=false,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="limit",
     *         in="query",
     *         description="Items per page (max 100)",
     *         required=false,
     *         @OA\Schema(type="integer", example=15)
     *     ),
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="Search by name or email",
     *         required=false,
     *         @OA\Schema(type="string", example="john")
     *     ),
     *     @OA\Parameter(
     *         name="role",
     *         in="query",
     *         description="Filter by role",
     *         required=false,
     *         @OA\Schema(type="string", enum={"worker", "company_admin", "hr_company", "super_admin"})
     *     ),
     *     @OA\Parameter(
     *         name="sort_by",
     *         in="query",
     *         description="Sort field",
     *         required=false,
     *         @OA\Schema(type="string", example="created_at")
     *     ),
     *     @OA\Parameter(
     *         name="sort_direction",
     *         in="query",
     *         description="Sort direction",
     *         required=false,
     *         @OA\Schema(type="string", enum={"asc", "desc"}, example="desc")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Users retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Users retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/User")),
     *             @OA\Property(property="pagination", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Authentication required")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden - Insufficient permissions",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Insufficient permissions")
     *         )
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = $request->only(['search', 'role', 'sort_by', 'sort_direction']);
            $perPage = $request->get('limit', $request->get('per_page', 15));
            $perPage = min(max(1, (int) $perPage), 100);
            $page = (int) $request->get('page', 1);

            $users = $this->userService->getUsersPaginated($filters, $perPage, $page);

            return $this->success(
                UserResource::collection($users->items()),
                'Users retrieved successfully',
                200,
                $this->createPaginationMetadata($users)
            );
        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve users', $e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/users/{id}",
     *     summary="Get user details",
     *     description="Get detailed information about a specific user",
     *     tags={"Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="User ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="User retrieved successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/User")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="User not found")
     *         )
     *     )
     * )
     */
    public function show(int $id): JsonResponse
    {
        try {
            $user = $this->userService->getUserById($id);
            if (!$user) {
                return $this->notFound('User');
            }
            return $this->success(new UserResource($user), 'User retrieved successfully');
        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve user', $e->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/users",
     *     summary="Create a new user",
     *     description="Create a new user with specified role and details",
     *     tags={"Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "email", "role"},
     *             @OA\Property(property="name", type="string", example="John Doe"),
     *             @OA\Property(property="email", type="string", format="email", example="john@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="password123"),
     *             @OA\Property(property="role", type="string", enum={"worker", "company_admin", "hr_company", "super_admin"}, example="worker")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="User created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="User created successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/User")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation failed"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'nullable|string|min:8',
            'role' => 'required|string|in:worker,company_admin,admin,super_admin',
        ]);

        try {
            $user = $this->userService->createUser($validated);
            return $this->created(new UserResource($user), 'User created successfully');
        } catch (\Exception $e) {
            return $this->serverError('Failed to create user', $e->getMessage());
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/users/{id}",
     *     summary="Update a user",
     *     description="Update an existing user's information",
     *     tags={"Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="User ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string", example="John Smith"),
     *             @OA\Property(property="email", type="string", format="email", example="john.smith@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="newpassword123"),
     *             @OA\Property(property="role", type="string", enum={"worker", "company_admin", "hr_company", "super_admin"}, example="super_admin")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="User updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/User")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="User not found")
     *         )
     *     )
     * )
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $id,
            'password' => 'nullable|string|min:8',
            'role' => 'sometimes|string|in:worker,company_admin,admin,super_admin',
        ]);

        try {
            $user = $this->userService->updateUser($id, $validated);
            if (!$user) {
                return $this->notFound('User');
            }
            return $this->success(new UserResource($user), 'User updated successfully');
        } catch (\Exception $e) {
            return $this->serverError('Failed to update user', $e->getMessage());
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/users/{id}",
     *     summary="Delete a user",
     *     description="Delete a user from the system",
     *     tags={"Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="User ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="User deleted successfully"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="User not found")
     *         )
     *     )
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $deleted = $this->userService->deleteUser($id);
            if (!$deleted) {
                return $this->notFound('User');
            }
            return $this->noContent('User deleted successfully');
        } catch (\Exception $e) {
            return $this->serverError('Failed to delete user', $e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/users/company-admins",
     *     summary="List company admins",
     *     description="Get paginated list of all users with company_admin role",
     *     tags={"Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         required=false,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="limit",
     *         in="query",
     *         description="Items per page (max 100)",
     *         required=false,
     *         @OA\Schema(type="integer", example=15)
     *     ),
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="Search by name or email",
     *         required=false,
     *         @OA\Schema(type="string", example="admin")
     *     ),
     *     @OA\Parameter(
     *         name="sort_by",
     *         in="query",
     *         description="Sort field",
     *         required=false,
     *         @OA\Schema(type="string", example="created_at")
     *     ),
     *     @OA\Parameter(
     *         name="sort_direction",
     *         in="query",
     *         description="Sort direction",
     *         required=false,
     *         @OA\Schema(type="string", enum={"asc", "desc"}, example="desc")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Company admins retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Company admins retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/User")),
     *             @OA\Property(property="pagination", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Authentication required")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden - Insufficient permissions",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Insufficient permissions")
     *         )
     *     )
     * )
     */
    public function companyAdmins(Request $request): JsonResponse
    {
        try {
            $filters = $request->only(['search', 'sort_by', 'sort_direction']);
            $perPage = $request->get('limit', $request->get('per_page', 15));
            $perPage = min(max(1, (int) $perPage), 100);
            $page = (int) $request->get('page', 1);

            $users = $this->userService->getCompanyAdminsPaginated($filters, $perPage, $page);

            return $this->success(
                UserResource::collection($users->items()),
                'Company admins retrieved successfully',
                200,
                $this->createPaginationMetadata($users)
            );
        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve company admins', $e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/users/workers",
     *     summary="List workers",
     *     description="Get paginated list of all users with worker role",
     *     tags={"Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         required=false,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="limit",
     *         in="query",
     *         description="Items per page (max 100)",
     *         required=false,
     *         @OA\Schema(type="integer", example=15)
     *     ),
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="Search by name or email",
     *         required=false,
     *         @OA\Schema(type="string", example="worker")
     *     ),
     *     @OA\Parameter(
     *         name="sort_by",
     *         in="query",
     *         description="Sort field",
     *         required=false,
     *         @OA\Schema(type="string", example="created_at")
     *     ),
     *     @OA\Parameter(
     *         name="sort_direction",
     *         in="query",
     *         description="Sort direction",
     *         required=false,
     *         @OA\Schema(type="string", enum={"asc", "desc"}, example="desc")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Workers retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Workers retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/User")),
     *             @OA\Property(property="pagination", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Authentication required")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden - Insufficient permissions",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Insufficient permissions")
     *         )
     *     )
     * )
     */
    public function workers(Request $request): JsonResponse
    {
        try {
            $filters = $request->only(['search', 'sort_by', 'sort_direction']);
            $perPage = $request->get('limit', $request->get('per_page', 15));
            $perPage = min(max(1, (int) $perPage), 100);
            $page = (int) $request->get('page', 1);

            $users = $this->userService->getWorkersPaginated($filters, $perPage, $page);

            return $this->success(
                UserResource::collection($users->items()),
                'Workers retrieved successfully',
                200,
                $this->createPaginationMetadata($users)
            );
        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve workers', $e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/users/by-status/{status}",
     *     summary="Get users by status",
     *     description="Get all users with a specific status",
     *     tags={"Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="status",
     *         in="path",
     *         description="User status",
     *         required=true,
     *         @OA\Schema(type="string", enum={"active", "inactive", "pending"})
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Users retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Users retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/User"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid status",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Invalid status")
     *         )
     *     )
     * )
     */
    public function getByStatus(string $status): JsonResponse
    {
        try {
            $userStatus = UserStatus::tryFrom($status);
            if (!$userStatus) {
                return $this->badRequest('Invalid status. Valid values: active, inactive, pending');
            }

            $users = $this->userService->getUsersByStatus($userStatus);
            return $this->success(UserResource::collection($users), 'Users retrieved successfully');
        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve users', $e->getMessage());
        }
    }

    /**
     * @OA\Patch(
     *     path="/api/v1/users/{id}/status",
     *     summary="Update user status",
     *     description="Update a user's status (active, inactive, pending)",
     *     tags={"Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="User ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"status"},
     *             @OA\Property(property="status", type="string", enum={"active", "inactive", "pending"}, example="active")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User status updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="User status updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/User")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="User not found")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation failed"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|string|in:active,inactive,pending',
        ]);

        try {
            // First, get the user to check their role
            $user = $this->userService->getUserById($id);
            if (!$user) {
                return $this->notFound('User');
            }

            // Prevent super admin status changes
            if ($user->role === 'super_admin') {
                return $this->badRequest('Super admin status cannot be changed for security reasons');
            }

            $userStatus = UserStatus::from($validated['status']);
            $updatedUser = $this->userService->updateUserStatus($id, $userStatus);
            
            return $this->success(new UserResource($updatedUser), 'User status updated successfully');
        } catch (\Exception $e) {
            return $this->serverError('Failed to update user status', $e->getMessage());
        }
    }

    /**
     * @OA\Patch(
     *     path="/api/v1/users/{id}/activate",
     *     summary="Activate user",
     *     description="Activate a user account",
     *     tags={"Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="User ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User activated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="User activated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/User")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="User not found")
     *         )
     *     )
     * )
     */
    public function activate(int $id): JsonResponse
    {
        try {
            // First, get the user to check their role
            $user = $this->userService->getUserById($id);
            if (!$user) {
                return $this->notFound('User');
            }

            // Prevent super admin status changes
            if ($user->role === 'super_admin') {
                return $this->badRequest('Super admin status cannot be changed for security reasons');
            }

            $activatedUser = $this->userService->activateUser($id);
            return $this->success(new UserResource($activatedUser), 'User activated successfully');
        } catch (\Exception $e) {
            return $this->serverError('Failed to activate user', $e->getMessage());
        }
    }

    /**
     * @OA\Patch(
     *     path="/api/v1/users/{id}/deactivate",
     *     summary="Deactivate user",
     *     description="Deactivate a user account",
     *     tags={"Users"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="User ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="User deactivated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="User deactivated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/User")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="User not found")
     *         )
     *     )
     * )
     */
    public function deactivate(int $id): JsonResponse
    {
        try {
            // First, get the user to check their role
            $user = $this->userService->getUserById($id);
            if (!$user) {
                return $this->notFound('User');
            }

            // Prevent super admin status changes
            if ($user->role === 'super_admin') {
                return $this->badRequest('Super admin status cannot be changed for security reasons');
            }

            $deactivatedUser = $this->userService->deactivateUser($id);
            return $this->success(new UserResource($deactivatedUser), 'User deactivated successfully');
        } catch (\Exception $e) {
            return $this->serverError('Failed to deactivate user', $e->getMessage());
        }
    }
}



