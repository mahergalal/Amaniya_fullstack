<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Repositories\NotificationRepositoryInterface;
use App\Domain\Entities\Notification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Notification Repository Implementation
 * 
 * Concrete implementation of NotificationRepositoryInterface using Eloquent ORM.
 * This class handles all notification-related database operations.
 */
class NotificationRepository implements NotificationRepositoryInterface
{
    /**
     * Find a notification by ID.
     */
    public function findById(int $id): ?Notification
    {
        return Notification::find($id);
    }

    /**
     * Create a new notification.
     */
    public function create(array $data): Notification
    {
        return Notification::create($data);
    }

    /**
     * Update a notification.
     */
    public function update(Notification $notification, array $data): Notification
    {
        $notification->update($data);
        return $notification->fresh();
    }

    /**
     * Delete a notification.
     */
    public function delete(Notification $notification): bool
    {
        return $notification->delete();
    }

    /**
     * Get paginated notifications for a user.
     */
    public function getUserNotifications(
        int $userId,
        int $perPage = 15,
        string $sortBy = 'created_at',
        string $sortDirection = 'desc'
    ): LengthAwarePaginator
    {
        $allowedSortColumns = ['created_at', 'is_read', 'type', 'title'];
        $sortBy = in_array($sortBy, $allowedSortColumns, true) ? $sortBy : 'created_at';
        $sortDirection = strtolower($sortDirection) === 'asc' ? 'asc' : 'desc';

        return Notification::where('user_id', $userId)
            ->orderBy($sortBy, $sortDirection)
            ->paginate($perPage);
    }

    /**
     * Get unread notifications for a user.
     */
    public function getUnreadNotifications(int $userId): Collection
    {
        return Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get read notifications for a user.
     */
    public function getReadNotifications(int $userId): Collection
    {
        return Notification::where('user_id', $userId)
            ->where('is_read', true)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Mark notification as read.
     */
    public function markAsRead(int $notificationId): bool
    {
        return Notification::where('id', $notificationId)
            ->update(['is_read' => true]) > 0;
    }

    /**
     * Mark all notifications as read for a user.
     */
    public function markAllAsRead(int $userId): int
    {
        return Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }

    /**
     * Mark notification as unread.
     */
    public function markAsUnread(int $notificationId): bool
    {
        return Notification::where('id', $notificationId)
            ->update(['is_read' => false]) > 0;
    }

    /**
     * Get notifications by type for a user.
     */
    public function getNotificationsByType(int $userId, string $type): Collection
    {
        return Notification::where('user_id', $userId)
            ->where('type', $type)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get notification count for a user.
     */
    public function getNotificationCount(int $userId): int
    {
        return Notification::where('user_id', $userId)->count();
    }

    /**
     * Get unread notification count for a user.
     */
    public function getUnreadNotificationCount(int $userId): int
    {
        return Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }

    /**
     * Delete old notifications (older than specified days).
     */
    public function deleteOldNotifications(int $daysOld = 30): int
    {
        $cutoffDate = now()->subDays($daysOld);
        
        return Notification::where('created_at', '<', $cutoffDate)->delete();
    }

    /**
     * Get notification types and their counts for a user.
     */
    public function getNotificationTypeStats(int $userId): array
    {
        return Notification::where('user_id', $userId)
            ->selectRaw('type, COUNT(*) as count')
            ->groupBy('type')
            ->pluck('count', 'type')
            ->toArray();
    }

    /**
     * Bulk mark notifications as read.
     */
    public function bulkMarkAsRead(array $notificationIds, int $userId): int
    {
        return Notification::where('user_id', $userId)
            ->whereIn('id', $notificationIds)
            ->update(['is_read' => true]);
    }

    /**
     * Bulk delete notifications.
     */
    public function bulkDelete(array $notificationIds, int $userId): int
    {
        return Notification::where('user_id', $userId)
            ->whereIn('id', $notificationIds)
            ->delete();
    }

    /**
     * Get notifications with pagination and filters.
     */
    public function getNotificationsWithFilters(
        int $userId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = Notification::where('user_id', $userId);

        // Apply filters
        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['is_read'])) {
            $query->where('is_read', $filters['is_read']);
        }

        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }
}
