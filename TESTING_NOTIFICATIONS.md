# Testing Notification System

## Quick Test Guide

### Prerequisites
1. Ensure queue worker is running: `php artisan queue:work`
2. Ensure you have test users (one company admin, one worker)
3. Ensure workers have complete profiles with skills

---

## Test 1: Company Receives Notification When Worker Applies

### Steps:

1. **Start Laravel queue worker** (in terminal 1):
   ```bash
   php artisan queue:work
   ```

2. **Login as company admin** (Browser 1):
   - URL: `http://localhost:4200/company/auth/login`
   - Create a test company if needed

3. **Post a job**:
   - Navigate to Company Dashboard
   - Click "Post a Job" or go to `/company/jobs/create`
   - Fill in job details and post it
   - Note the Job ID

4. **Login as worker** (Browser 2 or Incognito):
   - URL: `http://localhost:4200/auth/login`
   - Use a worker account with a complete profile

5. **Apply to the job**:
   - Navigate to Jobs page
   - Find the job you just posted
   - Click "Apply" button
   - Submit the application

6. **Check company browser** (Browser 1):
   - **Expected Results:**
     - ⚡ Toast notification appears (green/white toast)
     - 🔴 Badge count on bell icon increases
     - 📋 Click bell to see notification in dropdown
     - 🗄️ Notification is saved in database

### Database Verification

Check the `notifications` table:
```sql
SELECT * FROM notifications ORDER BY created_at DESC LIMIT 5;
```

You should see a notification with:
- `type`: 'job_application'
- `title`: 'New Job Application'
- `message`: Contains worker name and job title

---

## Test 2: Worker Receives Notification When Job Matches

### Steps:

1. **Login as worker** (Browser 1):
   - Use worker with complete profile
   - Ensure profile has specific skills (e.g., "PHP", "Laravel")

2. **Login as company** (Browser 2 or Incognito):
   - Use company admin account

3. **Post a job** that matches worker's skills:
   - Create job with title "PHP Developer"
   - Include the same skills in description

4. **Check worker browser** (Browser 1):
   - **Expected Results:**
     - ⚡ Toast notification appears (blue/white toast)
     - 🔴 Badge count on bell icon increases
     - 📋 Click bell to see notification in dropdown
     - 📂 Notification links to the job page

---

## Common Issues & Solutions

### Issue 1: No Notification Appears

**Check:**
1. Queue worker is running
2. Check Laravel logs: `storage/logs/laravel.log`
3. Verify company relationship exists

**Solution:**
```bash
# Check logs
tail -f storage/logs/laravel.log

# Ensure queue worker is running
php artisan queue:work
```

### Issue 2: Toast Notification Appears but Badge Doesn't Update

**Solution:**
- Badge should update automatically when notification service loads fresh data
- If not, click outside and click bell again

### Issue 3: Notification in Dropdown but Not in Database

**Possible Causes:**
- Database notification creation failed
- Event listener failed
- Queue job failed

**Solution:**
```bash
# Check failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all

# Check logs
tail -f storage/logs/laravel.log
```

---

## Debug Commands

```bash
# Check Laravel logs
tail -f storage/logs/laravel.log

# Check if notifications exist in database
php artisan tinker
>>> \App\Domain\Entities\Notification::latest()->take(5)->get()

# Check queue status
php artisan queue:work

# Test broadcasting
php artisan tinker
>>> event(new \App\Events\NewJobApplication(
       \App\Domain\Entities\Application::first(),
       \App\Models\User::first()
   ))
```

---

## Expected Behavior

### Company Admin Experience:

1. Worker applies to job → **Immediate toast notification**
2. Badge count increases → **Red badge shows unread count**
3. Click bell → **Dropdown shows recent notifications**
4. Click notification → **Marks as read**
5. Click "View All" → **Navigates to /notifications page**

### Worker Experience:

1. Company posts matching job → **Immediate toast notification**
2. Badge count increases → **Red badge shows unread count**
3. Click bell → **Dropdown shows recent notifications**
4. Click "View All" → **See all notifications**

---

## Verification Checklist

- [ ] Queue worker is running
- [ ] Toast notifications appear for new events
- [ ] Badge count updates correctly
- [ ] Dropdown shows notifications
- [ ] Notifications are marked as read when clicked
- [ ] Notifications are stored in database
- [ ] "View All" navigates to notifications page
- [ ] Real-time updates work (test with two browsers)

---

## Production Deployment Notes

1. **Start queue worker with Supervisor**:
   ```ini
   [program:laravel-worker]
   command=php /path/to/artisan queue:work --sleep=3 --tries=3
   ```

2. **Use Redis for queues**:
   ```env
   QUEUE_CONNECTION=redis
   ```

3. **Use supervisor** for queue worker management

4. **Monitor failed jobs**:
   ```bash
   php artisan queue:failed
   ```

