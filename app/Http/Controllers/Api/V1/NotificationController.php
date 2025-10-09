<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Application\Services\NotificationService;
use App\Domain\Entities\Notification;
use App\Http\Traits\HasApiResponse;
use App\Http\Traits\HasPagination;
use App\Http\Traits\HasFiltering;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    use HasApiResponse, HasPagination, HasFiltering;

    public function __construct(
        private NotificationService $notificationService
    ) {
        // Middleware is applied in routes/api_v1.php
    }

    /**
     * Get paginated notifications for the authenticated user.
     *
     * @OA\Get(
     *     path="/api/v1/notifications",
     *     tags={"Notifications"},
     *     summary="Get user notifications",
     *     description="Retrieve paginated notifications for the authenticated user",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Items per page",
     *         required=false,
     *         @OA\Schema(type="integer", example=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Notifications retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="notifications", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="pagination", ref="#/components/schemas/response.PaginationMetadata")
     *             ),
     *             @OA\Property(property="message", type="string", example="Notifications retrieved successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="errors", type="array", @OA\Items(ref="#/components/schemas/response.Error")),
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        // Support both 'limit' and 'per_page' for backward compatibility
        $perPage = $request->get('limit', $request->get('per_page', 15));
        $perPage = min(max(1, $perPage), 100); // Limit to 100 items per page
        
        // Get sorting parameters
        $sortBy = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort', $request->get('sort_direction', 'desc'));
        
        $notifications = $this->notificationService->getUserNotifications($user, $perPage, $sortBy, $sortDirection);

        return $this->success(
            $notifications->items(),
            'Notifications retrieved successfully',
            200,
            $this->createPaginationMetadata($notifications)
        );
    }

    /**
     * Get unread notifications for the authenticated user.
     */
    public function unread(): JsonResponse
    {
        $user = Auth::user();
        $notifications = $this->notificationService->getUnreadNotifications($user);

        return $this->success(
            $notifications,
            'Unread notifications retrieved successfully'
        );
    }

    /**
     * Get notification statistics for the authenticated user.
     */
    public function statistics(): JsonResponse
    {
        $user = Auth::user();
        $stats = $this->notificationService->getNotificationStats($user);
        $typeStats = $this->notificationService->getNotificationTypeStats($user);

        return $this->success(
            [
                'overview' => $stats,
                'by_type' => $typeStats
            ],
            'Notification statistics retrieved successfully'
        );
    }

    /**
     * Mark a specific notification as read.
     */
    public function markAsRead(Notification $notification): JsonResponse
    {
        // Ensure the notification belongs to the authenticated user
        if ($notification->user_id !== Auth::id()) {
            return $this->notFound('Notification');
        }

        $success = $this->notificationService->markAsRead($notification);

        if (!$success) {
            return $this->serverError('Failed to mark notification as read');
        }

        return $this->success(
            [
                'notification_id' => $notification->id,
                'is_read' => true
            ],
            'Notification marked as read'
        );
    }

    /**
     * Mark all notifications as read for the authenticated user.
     */
    public function markAllAsRead(): JsonResponse
    {
        $user = Auth::user();
        $count = $this->notificationService->markAllAsRead($user);

        return $this->success(
            [
                'marked_count' => $count
            ],
            "Marked {$count} notifications as read"
        );
    }

    /**
     * Bulk mark notifications as read.
     */
    public function bulkMarkAsRead(Request $request): JsonResponse
    {
        $request->validate([
            'notification_ids' => 'required|array',
            'notification_ids.*' => 'integer|exists:notifications,id'
        ]);

        $user = Auth::user();
        $count = $this->notificationService->bulkMarkAsRead($request->notification_ids, $user);

        return $this->success(
            [
                'marked_count' => $count,
                'requested_ids' => $request->notification_ids
            ],
            "Marked {$count} notifications as read"
        );
    }

    /**
     * Delete a specific notification.
     */
    public function destroy(Notification $notification): JsonResponse
    {
        // Ensure the notification belongs to the authenticated user
        if ($notification->user_id !== Auth::id()) {
            return $this->notFound('Notification');
        }

        $success = $this->notificationService->deleteNotification($notification);

        if (!$success) {
            return $this->serverError('Failed to delete notification');
        }

        return $this->noContent('Notification deleted successfully');
    }

    /**
     * Bulk delete notifications.
     */
    public function bulkDelete(Request $request): JsonResponse
    {
        $request->validate([
            'notification_ids' => 'required|array',
            'notification_ids.*' => 'integer|exists:notifications,id'
        ]);

        $user = Auth::user();
        $count = $this->notificationService->bulkDeleteNotifications($request->notification_ids, $user);

        $data = [
            'deleted_count' => $count,
            'requested_ids' => $request->notification_ids
        ];

        return $this->success($data, "Deleted {$count} notifications");
    }

    /**
     * Send a system-wide maintenance notification (admin only).
     */
    public function sendMaintenanceNotification(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:500',
            'scheduled_time' => 'nullable|date|after:now'
        ]);

        $scheduledTime = $request->scheduled_time ? new \DateTime($request->scheduled_time) : null;
        $count = $this->notificationService->sendMaintenanceNotification($request->message, $scheduledTime);

        $data = [
            'recipients_count' => $count,
            'message' => $request->message,
            'scheduled_time' => $scheduledTime?->toISOString()
        ];

        return $this->success($data, "Maintenance notification sent to {$count} users");
    }

    /**
     * Clean up old notifications (admin only).
     */
    public function cleanup(Request $request): JsonResponse
    {
        $request->validate([
            'days_old' => 'integer|min:1|max:365'
        ]);

        $daysOld = $request->get('days_old', 30);
        $count = $this->notificationService->cleanupOldNotifications($daysOld);

        $data = [
            'deleted_count' => $count,
            'days_old' => $daysOld
        ];

        return $this->success($data, "Cleaned up {$count} old notifications");
    }

    /**
     * Get a specific notification.
     */
    public function show(Notification $notification): JsonResponse
    {
        // Ensure the notification belongs to the authenticated user
        if ($notification->user_id !== Auth::id()) {
            return $this->notFound('Notification');
        }

        // Mark as read when viewed
        if (!$notification->is_read) {
            $this->notificationService->markAsRead($notification);
            $notification->refresh();
        }

        return $this->success($notification, 'Notification retrieved successfully');
    }

    /**
     * Create a custom notification (admin only).
     */
    public function create(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'type' => 'required|string|max:50',
            'title' => 'required|string|max:255',
            'message' => 'required|string|max:1000',
            'data' => 'nullable|array',
            'action_url' => 'nullable|string|max:255'
        ]);

        $user = \App\Models\User::findOrFail($request->user_id);
        
        $notification = $this->notificationService->createNotification(
            $user,
            $request->type,
            $request->title,
            $request->message,
            $request->data,
            $request->action_url
        );

        return $this->created($notification, 'Notification created successfully');
    }
}