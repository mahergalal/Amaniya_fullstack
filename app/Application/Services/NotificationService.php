<?php

namespace App\Application\Services;

use App\Models\User;
use App\Domain\Entities\Notification;
use App\Domain\Entities\Job;
use App\Domain\Entities\Application;
use App\Domain\Repositories\NotificationRepositoryInterface;
use App\Notifications\JobApplicationNotification;
use App\Notifications\JobMatchNotification;
use Illuminate\Support\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public function __construct(
        private NotificationRepositoryInterface $notificationRepository
    ) {}

    /**
     * Create a new notification.
     */
    public function createNotification(
        User $user,
        string $type,
        string $title,
        string $message,
        ?array $data = null,
        ?string $actionUrl = null
    ): Notification {
        return $this->notificationRepository->create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
            'action_url' => $actionUrl,
            'is_read' => false,
        ]);
    }

    /**
     * Get paginated notifications for a user.
     */
    public function getUserNotifications(
        User $user,
        int $perPage = 15,
        string $sortBy = 'created_at',
        string $sortDirection = 'desc'
    ): LengthAwarePaginator
    {
        $allowedSortColumns = ['created_at', 'is_read', 'type', 'title'];
        $sortBy = in_array($sortBy, $allowedSortColumns, true) ? $sortBy : 'created_at';
        $sortDirection = strtolower($sortDirection) === 'asc' ? 'asc' : 'desc';

        return $this->notificationRepository->getUserNotifications(
            $user->id,
            $perPage,
            $sortBy,
            $sortDirection
        );
    }

    /**
     * Get unread notifications for a user.
     */
    public function getUnreadNotifications(User $user): Collection
    {
        return $this->notificationRepository->getUnreadNotifications($user->id);
    }

    /**
     * Mark notification as read.
     */
    public function markAsRead(Notification $notification): bool
    {
        return $this->notificationRepository->markAsRead($notification->id);
    }

    /**
     * Mark all notifications as read for a user.
     */
    public function markAllAsRead(User $user): int
    {
        return $this->notificationRepository->markAllAsRead($user->id);
    }

    /**
     * Delete a notification.
     */
    public function deleteNotification(Notification $notification): bool
    {
        return $this->notificationRepository->delete($notification->id);
    }

    /**
     * Get notification statistics for a user.
     */
    public function getNotificationStats(User $user): array
    {
        $total = $this->notificationRepository->getTotalCount($user->id);
        $unread = $this->notificationRepository->getUnreadCount($user->id);
        $read = $total - $unread;

        return [
            'total' => $total,
            'unread' => $unread,
            'read' => $read,
        ];
    }

    /**
     * Send job application notification to company admin.
     */
    public function notifyJobApplication(Application $application): void
    {
        $job = $application->job;
        $company = $job->company;
        $worker = $application->worker;

        if ($company && $company->user) {
            // Create database notification
            $this->createNotification(
                $company->user,
                'job_application',
                'New Job Application',
                "A new application has been submitted for '{$job->title}' by {$worker->name}",
                [
                    'application_id' => $application->id,
                    'job_id' => $job->id,
                    'worker_id' => $worker->id,
                    'worker_name' => $worker->name,
                    'job_title' => $job->title,
                ],
                "/company/jobs/view/{$job->id}"
            );

            // Send email notification using Laravel's notification system
            try {
                if ($company->user->email) {
                    $company->user->notify(new JobApplicationNotification($application));
                    Log::info('Job application email notification sent', [
                        'company_user_id' => $company->user->id,
                        'company_user_email' => $company->user->email,
                        'application_id' => $application->id,
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Failed to send job application email notification', [
                    'company_user_id' => $company->user->id,
                    'application_id' => $application->id,
                    'error' => $e->getMessage(),
                ]);
                // Don't throw - we still want the database notification to be created
            }
        }
    }

    /**
     * Send application status update notification to worker.
     */
    public function notifyApplicationStatusUpdate(Application $application, string $oldStatus): void
    {
        $worker = $application->worker;
        $job = $application->job;
        $newStatus = $application->status;

        $statusMessages = [
            'pending' => 'Your application is being reviewed',
            'reviewed' => 'Your application has been reviewed',
            'shortlisted' => 'Congratulations! You have been shortlisted',
            'interview_scheduled' => 'An interview has been scheduled',
            'hired' => 'Congratulations! You have been hired',
            'rejected' => 'Unfortunately, your application was not successful this time',
        ];

        $message = $statusMessages[$newStatus] ?? "Your application status has been updated to {$newStatus}";

        $this->createNotification(
            $worker,
            'application_status_update',
            'Application Status Update',
            "{$message} for '{$job->title}'",
            [
                'application_id' => $application->id,
                'job_id' => $job->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'job_title' => $job->title,
                'company_name' => $job->company->name ?? 'Unknown Company',
            ],
            "/applications/{$application->id}"
        );
    }

    /**
     * Send new job posting notification to relevant workers.
     */
    public function notifyNewJobPosting(Job $job, Collection $relevantWorkers): void
    {
        foreach ($relevantWorkers as $worker) {
            $this->createNotification(
                $worker,
                'new_job_posting',
                'New Job Opportunity',
                "A new job '{$job->title}' has been posted that matches your profile",
                [
                    'job_id' => $job->id,
                    'job_title' => $job->title,
                    'company_name' => $job->company->name ?? 'Unknown Company',
                    'location' => $job->location,
                    'type' => $job->type,
                ],
                "/jobs/{$job->id}"
            );
        }
    }

    /**
     * Send job status update notification to applicants.
     */
    public function notifyJobStatusUpdate(Job $job, string $oldStatus): void
    {
        $applications = $job->applications()->with('worker')->get();
        
        foreach ($applications as $application) {
            $worker = $application->worker;
            
            if ($job->status === 'closed') {
                $this->createNotification(
                    $worker,
                    'job_closed',
                    'Job Posting Closed',
                    "The job '{$job->title}' has been closed",
                    [
                        'job_id' => $job->id,
                        'job_title' => $job->title,
                        'application_id' => $application->id,
                        'old_status' => $oldStatus,
                        'new_status' => $job->status,
                    ],
                    "/applications/{$application->id}"
                );
            } elseif ($job->status === 'active' && $oldStatus !== 'active') {
                $this->createNotification(
                    $worker,
                    'job_reopened',
                    'Job Posting Reopened',
                    "The job '{$job->title}' has been reopened",
                    [
                        'job_id' => $job->id,
                        'job_title' => $job->title,
                        'application_id' => $application->id,
                        'old_status' => $oldStatus,
                        'new_status' => $job->status,
                    ],
                    "/jobs/{$job->id}"
                );
            }
        }
    }

    /**
     * Send welcome notification to new users.
     */
    public function sendWelcomeNotification(User $user): void
    {
        $roleMessages = [
            'worker' => 'Welcome to Amaniya! Start building your profile and discover amazing job opportunities.',
            'company_admin' => 'Welcome to Amaniya! You can now post jobs and find the perfect candidates for your company.',
            'super_admin' => 'Welcome to Amaniya Admin Panel! You have full access to manage the platform.',
        ];

        $message = $roleMessages[$user->role] ?? 'Welcome to Amaniya! Explore our platform and connect with opportunities.';

        $actionUrls = [
            'worker' => '/worker-profiles/create',
            'company_admin' => '/companies/create',
            'super_admin' => '/admin/dashboard',
        ];

        $actionUrl = $actionUrls[$user->role] ?? '/dashboard';

        $this->createNotification(
            $user,
            'welcome',
            'Welcome to Amaniya!',
            $message,
            [
                'user_role' => $user->role,
                'registration_date' => now()->toISOString(),
            ],
            $actionUrl
        );
    }

    /**
     * Send system maintenance notification to all users.
     */
    public function sendMaintenanceNotification(string $message, ?\DateTime $scheduledTime = null): int
    {
        $users = User::all();
        $count = 0;

        foreach ($users as $user) {
            $this->createNotification(
                $user,
                'system_maintenance',
                'System Maintenance Notice',
                $message,
                [
                    'scheduled_time' => $scheduledTime?->toISOString(),
                    'sent_at' => now()->toISOString(),
                ]
            );
            $count++;
        }

        return $count;
    }

    /**
     * Clean up old notifications (older than specified days).
     */
    public function cleanupOldNotifications(int $daysOld = 30): int
    {
        return $this->notificationRepository->deleteOldNotifications($daysOld);
    }

    /**
     * Get notification types and their counts for a user.
     */
    public function getNotificationTypeStats(User $user): array
    {
        return $this->notificationRepository->getNotificationTypeStats($user->id);
    }

    /**
     * Bulk mark notifications as read.
     */
    public function bulkMarkAsRead(array $notificationIds, User $user): int
    {
        return $this->notificationRepository->bulkMarkAsRead($notificationIds, $user->id);
    }

    /**
     * Bulk delete notifications.
     */
    public function bulkDeleteNotifications(array $notificationIds, User $user): int
    {
        return $this->notificationRepository->bulkDelete($notificationIds, $user->id);
    }
}
