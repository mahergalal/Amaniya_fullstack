# Notification System Debugging Guide

## Problem: Worker applied but company didn't receive notification

### Root Cause
The issue was in `ApplicationRepository::create()` method. After creating an application, it wasn't loading the necessary relationships (company and company.user) that are required for sending the notification.

### Solution Applied
Modified `app/Infrastructure/Repositories/ApplicationRepository.php` to reload the application with relationships after creation:

```php
public function create(array $data): Application
{
    $application = Application::create($data);
    // Reload with relationships for notification system
    return $application->load(['job.company.user', 'worker']);
}
```

## How to Debug Notification Issues

### Step 1: Check Laravel Logs
```bash
tail -f storage/logs/laravel.log
```

Look for these log entries:
- "Application submitted - preparing notification"
- "NotifyCompanyOfApplication listener triggered"
- "Job application notification sent to company successfully"

### Step 2: Check If Queue Worker is Running
```bash
php artisan queue:work
```

Or check if jobs are being processed:
```bash
php artisan queue:failed
```

### Step 3: Verify Database Relationships

Check if the application was created with proper relationships:
```sql
SELECT a.id, a.job_id, a.worker_id, j.company_id 
FROM applications a 
LEFT JOIN jobs j ON a.job_id = j.id 
ORDER BY a.created_at DESC 
LIMIT 1;

SELECT c.id, c.user_id 
FROM companies c 
WHERE c.id = [company_id_from_above];
```

### Step 4: Check Notification in Database

See if notification was actually created:
```sql
SELECT * FROM notifications 
ORDER BY created_at DESC 
LIMIT 5;
```

### Step 5: Test Broadcasting

Check if the company user is properly configured:
```bash
php artisan tinker
```

```php
// Get a recent application
$application = \App\Domain\Entities\Application::latest()->first();

// Check if company relationship is loaded
$application->load(['job.company.user']);
dd($application->job->company->user_id);

// Manually trigger notification
$companyUser = $application->job->company->user;
$companyUser->notify(new \App\Notifications\JobApplicationNotification($application));
```

## Common Issues and Fixes

### Issue 1: "No company user found for notification"

**Symptom:** Log shows warning "No company user found for notification"

**Causes:**
- Job doesn't have a company_id
- Company doesn't have a user_id
- Relationships not loaded properly

**Fix:**
- Ensure job is created with company_id
- Ensure company has user_id set
- Check application loading in controller

### Issue 2: Queue jobs not processing

**Symptom:** Notifications don't appear at all

**Fix:**
```bash
php artisan queue:work
```

If using `QUEUE_CONNECTION=database`, ensure migrations are run:
```bash
php artisan queue:table
php artisan migrate
```

### Issue 3: Broadcasting not working

**Symptom:** Database notification created but no real-time update

**Fix:**
1. Check Pusher configuration in `.env`
2. Verify frontend is using correct Pusher key
3. Check browser console for connection errors
4. Ensure auth endpoint is accessible: `/api/v1/broadcasting/auth`

## Testing Checklist

- [ ] Queue worker is running (`php artisan queue:work`)
- [ ] Application is created with `job.company.user` loaded
- [ ] Event is dispatched in `ApplicationController`
- [ ] Listener is triggered (`NotifyCompanyOfApplication`)
- [ ] Notification is sent via `JobApplicationNotification`
- [ ] Notification saved in database
- [ ] Broadcasting event fires
- [ ] Frontend Echo receives the event

## Manual Testing Script

```bash
# In one terminal - start queue worker
php artisan queue:work

# In another terminal - test the application
php artisan tinker
```

```php
// Create a test application
$job = \App\Domain\Entities\Job::first();
$worker = \App\Models\User::where('role', 'worker')->first();
$companyUser = $job->company->user;

// Create application
$application = \App\Domain\Entities\Application::create([
    'job_id' => $job->id,
    'worker_id' => $worker->id,
    'cover_letter' => 'Test application',
    'status' => \App\Enums\ApplicationStatus::PENDING
]);

// Reload with relationships
$application->load(['job.company.user', 'worker']);

// Trigger event manually
event(new \App\Events\NewJobApplication($application, $companyUser));

// Check if notification was created
\App\Models\User::find($companyUser->id)->notifications()->latest()->first();
```

## Expected Flow

1. Worker applies → `ApplicationController@store` called
2. Application created → Relationships loaded
3. Event dispatched → `NewJobApplication` event fired
4. Listener triggered → `NotifyCompanyOfApplication` handles
5. Notification sent → `JobApplicationNotification` created
6. Database updated → Notification saved to `notifications` table
7. Broadcasting fired → Real-time event sent to company
8. Frontend receives → Toast notification shows
9. Badge updates → Unread count increases
10. Dropdown updates → Notification appears in list

## Monitoring Commands

```bash
# Watch logs in real-time
tail -f storage/logs/laravel.log | grep -i "notification"

# Check queue status
php artisan queue:work --verbose

# Monitor database for new notifications
# (Run in separate terminal or database client)
watch -n 1 'mysql -u root -p -e "SELECT COUNT(*) FROM notifications" your_database'
```

