# Local Email Setup Guide

Quick setup guide for email notifications in local development.

## Quick Setup (Choose One)

### Option 1: Log Driver (Simplest) ⚡

Just add these lines to your `.env` file:

```env
MAIL_MAILER=log
MAIL_FROM_ADDRESS="noreply@amaniya.local"
MAIL_FROM_NAME="Amaniya"
APP_URL=http://localhost:8000
```

**How to view emails:**
```bash
tail -f storage/logs/laravel.log
```

Or open `storage/logs/laravel.log` and search for "Message-ID"

### Option 2: Mailtrap (Recommended) 📬

1. **Sign up for free**: https://mailtrap.io/

2. **Get SMTP credentials**:
   - Go to Email Testing > Inboxes
   - Select an inbox
   - Go to SMTP Settings
   - Copy Username and Password

3. **Add to your `.env` file:**
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_mailtrap_username
MAIL_PASSWORD=your_mailtrap_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@amaniya.local"
MAIL_FROM_NAME="Amaniya"
APP_URL=http://localhost:8000
```

**How to view emails:**
- Just open your Mailtrap inbox - emails appear there instantly!

## Automated Setup Script

We've created a setup script to make this easier:

```bash
php setup-local-email.php
```

This will:
1. Ask you to choose between Log or Mailtrap
2. If Mailtrap, ask for your credentials
3. Automatically update your `.env` file
4. Show you next steps

## Important: Queue Worker

Email notifications are queued, so you **must** run the queue worker:

```bash
php artisan queue:work
```

Or use the sync connection for testing (slower but no queue needed):
```bash
# In your .env, change:
QUEUE_CONNECTION=sync
```

## Testing Email Notifications

### Test Worker Email (Job Match):
1. Create a worker profile with an email
2. Create a job that matches the worker's profile
3. Check your email inbox (log file or Mailtrap)

### Test Company Admin Email (Application):
1. Create a company and company admin with an email
2. Create a job as the company admin
3. Submit an application as a worker
4. Check the company admin's email inbox (log file or Mailtrap)

## Troubleshooting

### Emails Not Sending?

1. **Check Queue Worker**: Make sure it's running
   ```bash
   php artisan queue:work
   ```

2. **Check Logs**: 
   ```bash
   tail -f storage/logs/laravel.log
   ```

3. **Clear Config Cache**:
   ```bash
   php artisan config:clear
   php artisan cache:clear
   ```

4. **Verify .env Settings**:
   - Make sure there are no quotes around values (except for strings with spaces)
   - No trailing spaces
   - Correct values

### Still Not Working?

Run a test email manually:
```bash
php artisan tinker
```

Then in tinker:
```php
Mail::raw('Test email', function($message) {
    $message->to('your@email.com')->subject('Test');
});
```

## Configuration Summary

Your `.env` should have these email-related settings:

```env
# Email Configuration
MAIL_MAILER=log                    # or 'smtp' for Mailtrap
MAIL_HOST=smtp.mailtrap.io        # Only if using Mailtrap
MAIL_PORT=2525                     # Only if using Mailtrap
MAIL_USERNAME=your_username        # Only if using Mailtrap
MAIL_PASSWORD=your_password        # Only if using Mailtrap
MAIL_ENCRYPTION=tls               # Only if using Mailtrap
MAIL_FROM_ADDRESS="noreply@amaniya.local"
MAIL_FROM_NAME="Amaniya"

# Application URL (used in email links)
APP_URL=http://localhost:8000

# Queue Configuration
QUEUE_CONNECTION=database          # or 'sync' for immediate processing
```

## Next Steps

1. ✅ Configure email settings (above)
2. ✅ Start queue worker: `php artisan queue:work`
3. ✅ Test notifications by creating jobs/applications
4. ✅ Check emails in logs or Mailtrap inbox

That's it! Your email notifications are now set up for local development! 🎉

