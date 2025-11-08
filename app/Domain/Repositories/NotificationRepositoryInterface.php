<?php

namespace App\Domain\Repositories;

use App\Domain\Entities\Notification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Notification Repository Interface
 * 
 * Defines the contract for notification data access operations.
 * This interface follows the Repository pattern to abstract data access logic.
 */
interface NotificationRepositoryInterface
{
    /**
     * Find a notification by ID.
     */
    public function findById(int $id): ?Notification;

    /**
     * Create a new notification.
     */
    public function create(array $data): Notification;

    /**
     * Update a notification.
     */
    public function update(Notification $notification, array $data): Notification;

    /**
     * Delete a notification.
     */
    public function delete(Notification $notification): bool;

    /**
     * Get paginated notifications for a user.
     */
    public function getUserNotifications(
        int $userId,
        int $perPage = 15,
        string $sortBy = 'created_at',
        string $sortDirection = 'desc'
    ): LengthAwarePaginator;

    /**
     * Get unread notifications for a user.
     */
    public function getUnreadNotifications(int $userId): Collection;

    /**
     * Get read notifications for a user.
     */
    public function getReadNotifications(int $userId): Collection;

    /**
     * Mark notification as read.
     */
    public function markAsRead(int $notificationId): bool;

    /**
     * Mark all notifications as read for a user.
     */
    public function markAllAsRead(int $userId): int;

    /**
     * Mark notification as unread.
     */
    public function markAsUnread(int $notificationId): bool;

    /**
     * Get notifications by type for a user.
     */
    public function getNotificationsByType(int $userId, string $type): Collection;

    /**
     * Get notification count for a user.
     */
    public function getNotificationCount(int $userId): int;

    /**
     * Get unread notification count for a user.
     */
    public function getUnreadNotificationCount(int $userId): int;

    /**
     * Delete old notifications (older than specified days).
     */
    public function deleteOldNotifications(int $daysOld = 30): int;

    /**
     * Get notification types and their counts for a user.
     */
    public function getNotificationTypeStats(int $userId): array;

    /**
     * Bulk mark notifications as read.
     */
    public function bulkMarkAsRead(array $notificationIds, int $userId): int;

    /**
     * Bulk delete notifications.
     */
    public function bulkDelete(array $notificationIds, int $userId): int;

    /**
     * Get notifications with pagination and filters.
     */
    public function getNotificationsWithFilters(
        int $userId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;
}
