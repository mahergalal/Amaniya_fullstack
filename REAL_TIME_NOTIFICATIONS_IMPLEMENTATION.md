# Real-Time Notification System Implementation

This document describes the implementation of a professional real-time notification system for the hiring platform using Laravel 12 (backend) and Angular 18 (frontend).

## Overview

The system provides real-time notifications for:
1. **Workers**: Receive notifications when new jobs are posted that match their profiles
2. **Companies**: Receive notifications when workers apply to their job postings

## Architecture

### Backend (Laravel 12)

#### Components Implemented

1. **Notification Classes**
   - `JobMatchNotification.php` - Notifies workers about matching jobs
   - `JobApplicationNotification.php` - Notifies companies about new applications

2. **Broadcast Events**
   - `NewJobPosted.php` - Broadcasts to workers when a new matching job is created
   - `NewJobApplication.php` - Broadcasts to companies when a new application is submitted

3. **Event Listeners**
   - `SendJobMatchNotification.php` - Finds matching workers and sends notifications
   - `NotifyCompanyOfApplication.php` - Sends notifications to companies

4. **Services**
   - `JobMatchingService.php` - Finds workers whose profiles match job requirements

#### How It Works

**When a Job is Posted:**
1. Company creates a job via `JobController@store`
2. `NewJobPosted` event is fired
3. `SendJobMatchNotification` listener:
   - Uses `JobMatchingService` to find matching workers
   - Sends `JobMatchNotification` to each matching worker
   - Broadcasts event to each worker's private channel

**When an Application is Submitted:**
1. Worker applies to a job via `ApplicationController@store`
2. `NewJobApplication` event is fired with the application and company user
3. `NotifyCompanyOfApplication` listener:
   - Sends `JobApplicationNotification` to the company
   - Broadcasts event to company user's private channel

### Frontend (Angular 18 + PrimeNG)

#### Components Implemented

1. **Enhanced NotificationService** (`notification.service.ts`)
   - Integrates Laravel Echo with Pusher
   - Subscribes to user's private channel (`private-user.{id}`)
   - Listens for real-time events:
     - `.new-job-posted` (for workers)
     - `.new-job-application` (for companies)
   - Updates signals reactively
   - Shows toast notifications

#### Setup Required

1. Install dependencies:
```bash
npm install pusher-js @types/pusher-js laravel-echo --legacy-peer-deps
```

2. Configure Pusher in `notification.service.ts`:
   - Replace `'your-pusher-key'` with actual Pusher key
   - Configure cluster and auth endpoint

3. Initialize Echo in app component or auth service:
```typescript
// After user logs in
this.notificationService.initializeEcho(token, userId);
```

4. Clean up on logout:
```typescript
// When user logs out
this.notificationService.disconnect();
```

## Configuration

### Laravel (.env)

```env
BROADCAST_DRIVER=pusher
PUSHER_APP_ID=your-app-id
PUSHER_APP_KEY=your-app-key
PUSHER_APP_SECRET=your-app-secret
PUSHER_APP_CLUSTER=mt1
PUSHER_HOST=your-host
PUSHER_PORT=443
PUSHER_SCHEME=https

# Or use Laravel WebSockets for local development
# BROADCAST_DRIVER=log
```

### Required Laravel Packages

```bash
composer require pusher/pusher-php-server
composer require beyondcode/laravel-websockets  # For local development
```

## Database

The system uses the existing `notifications` table (already created in migration `2025_10_02_110033_create_notifications_table.php`).

## Broadcasting Setup

### Laravel

1. Uncomment `BroadcastServiceProvider` in `config/app.php`
2. Run `php artisan config:clear`
3. Publish broadcasting config: `php artisan config:publish broadcasting`

### Routes

Broadcasting auth is handled via middleware. Add to `routes/channels.php`:

```php
Broadcast::channel('user.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});
```

## Usage Examples

### Backend - Job Creation

```php
// In JobController@store
$job = $this->jobService->createJob($dto);

// Fire event for matching workers
if ($job->status === JobStatus::ACTIVE) {
    Event::dispatch(new NewJobPosted($job, $request->user()));
}
```

### Backend - Application Submission

```php
// In ApplicationController@store
$application = $this->applicationService->submitApplication($dto);
$application->load(['job.company.user', 'worker']);

// Fire event for company
if ($companyUser = $application->job->company?->user) {
    Event::dispatch(new NewJobApplication($application, $companyUser));
}
```

### Frontend - Initialize Real-Time

```typescript
// In app.component.ts or auth service
ngOnInit() {
    this.authService.user$.subscribe(user => {
        if (user && user.token) {
            this.notificationService.initializeEcho(user.token, user.id);
        }
    });
}

ngOnDestroy() {
    this.notificationService.disconnect();
}
```

### Frontend - Display Notifications

```typescript
// In any component
notifications = this.notificationService.notifications();
unreadCount = this.notificationService.unreadCount();

// Mark as read
this.notificationService.markAsRead(notificationId).subscribe();
```

## Testing

### Test Job Matching

1. Create a worker profile with specific skills
2. Create a job with matching requirements
3. Check notifications table for `job_match` notifications

### Test Application Notification

1. Create a job as a company
2. Apply to the job as a worker
3. Check notifications table for `job_application` notifications

## Production Deployment

### Requirements

1. Redis or database queue worker (Supervisor recommended)
2. Pusher account or self-hosted WebSocket server
3. SSL certificate for secure WebSocket connections

### Queue Worker Setup

```bash
# Start queue worker
php artisan queue:work --queue=default,notifications

# Or use Supervisor for production
```

## Security

- Private channels ensure users only receive their own notifications
- JWT authentication for broadcast auth
- Middleware validation for all notification endpoints

## Future Enhancements

- Add email notifications as fallback
- Implement notification preferences per user
- Add notification history and analytics
- Support for grouped notifications
- Mobile push notifications via Firebase/Pushy

## Support

For issues or questions:
- Check Laravel Broadcasting documentation
- Verify Pusher configuration
- Check browser console for WebSocket connection status
- Review Laravel logs for event firing issues

