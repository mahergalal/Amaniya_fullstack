# Email Notifications Setup Guide

This document explains how email notifications work in the application and how to configure them for local development and production.

## Overview

The application now sends email notifications alongside in-app notifications for:
- **Workers**: Receive email notifications when a new job matches their profile
- **Company Admins**: Receive email notifications when a new job application is submitted

## How It Works

### Architecture

1. **Notification Classes** (`app/Notifications/`)
   - `JobMatchNotification.php`: Sent to workers when a matching job is posted
   - `JobApplicationNotification.php`: Sent to company admins when an application is submitted

2. **Notification Service** (`app/Application/Services/NotificationService.php`)
   - Handles creating database notifications
   - Also triggers email notifications via Laravel's notification system

3. **Event Listeners** (`app/Listeners/`)
   - `SendJobMatchNotification`: Listens to `NewJobPosted` events
   - `SendJobApplicationNotification`: Listens to `JobApplicationSubmitted` events

### Flow

**For Job Match Notifications (Workers):**
```
New Job Posted → SendJobMatchNotification Listener → 
  → NotificationService.createNotification() (database) → 
  → User.notify(JobMatchNotification) (email)
```

**For Job Application Notifications (Company Admins):**
```
Job Application Submitted → SendJobApplicationNotification Listener → 
  → ProcessJobApplicationNotificationJob → 
  → NotificationService.notifyJobApplication() → 
  → NotificationService.createNotification() (database) → 
  → User.notify(JobApplicationNotification) (email)
```

## Local Development Setup

### Option 1: Use Mailtrap (Recommended)

Mailtrap is perfect for testing emails locally without sending real emails.

1. **Sign up for Mailtrap** (free): https://mailtrap.io/

2. **Get SMTP credentials** from your Mailtrap inbox

3. **Update your `.env` file:**
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_mailtrap_username
MAIL_PASSWORD=your_mailtrap_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourapp.com
MAIL_FROM_NAME="${APP_NAME}"
```

4. **Test it:**
   - Create a job as a company admin
   - Or submit a job application
   - Check your Mailtrap inbox to see the email

### Option 2: Use Log Driver (Simple Testing)

For quick testing without external services:

1. **Update your `.env` file:**
```env
MAIL_MAILER=log
MAIL_FROM_ADDRESS=noreply@yourapp.com
MAIL_FROM_NAME="${APP_NAME}"
```

2. **Check logs:**
   - Emails will be logged to `storage/logs/laravel.log`
   - Look for email content in the log file

### Option 3: Use Gmail SMTP (Real Email Testing)

⚠️ **Note**: This requires enabling "Less secure app access" or using App Passwords

1. **Update your `.env` file:**
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your_gmail@gmail.com
MAIL_PASSWORD=your_app_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your_gmail@gmail.com
MAIL_FROM_NAME="${APP_NAME}"
```

## Production Setup

### Option 1: SMTP Server (Most Common)

Use your hosting provider's SMTP or a service like SendGrid, Mailgun, etc.

1. **Update your `.env` file on production:**
```env
MAIL_MAILER=smtp
MAIL_HOST=your_smtp_host
MAIL_PORT=587
MAIL_USERNAME=your_smtp_username
MAIL_PASSWORD=your_smtp_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="${APP_NAME}"
```

### Option 2: AWS SES (Scalable)

1. **Configure AWS SES** in your AWS account

2. **Update your `.env` file:**
```env
MAIL_MAILER=ses
AWS_ACCESS_KEY_ID=your_access_key
AWS_SECRET_ACCESS_KEY=your_secret_key
AWS_DEFAULT_REGION=us-east-1
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="${APP_NAME}"
```

3. **Install AWS SDK:**
```bash
composer require aws/aws-sdk-php
```

### Option 3: Mailgun (Recommended for Production)

1. **Sign up for Mailgun**: https://www.mailgun.com/

2. **Verify your domain**

3. **Update your `.env` file:**
```env
MAIL_MAILER=mailgun
MAILGUN_DOMAIN=your_domain.mailgun.org
MAILGUN_SECRET=your_mailgun_secret
MAILGUN_ENDPOINT=api.mailgun.net
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="${APP_NAME}"
```

4. **Install Mailgun package:**
```bash
composer require symfony/mailgun-mailer symfony/http-client
```

### Option 4: Postmark (Simple & Reliable)

1. **Sign up for Postmark**: https://postmarkapp.com/

2. **Update your `.env` file:**
```env
MAIL_MAILER=postmark
POSTMARK_TOKEN=your_postmark_token
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="${APP_NAME}"
```

3. **Install Postmark package:**
```bash
composer require symfony/postmark-mailer symfony/http-client
```

## Queue Configuration (Important!)

Email notifications are queued for better performance. Make sure your queue worker is running:

### Local Development:
```bash
php artisan queue:work
```

Or for synchronous processing (for testing):
```bash
php artisan queue:listen --queue=default
```

### Production:

Use a process manager like Supervisor to keep the queue worker running:

```ini
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/your/app/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/path/to/your/app/storage/logs/worker.log
stopwaitsecs=3600
```

## Environment Variables Summary

```env
# Mail Driver (log, smtp, mailgun, ses, postmark, etc.)
MAIL_MAILER=smtp

# SMTP Configuration (if using SMTP)
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls

# From Address
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="Your App Name"

# App URL (used in email links)
APP_URL=http://localhost:8000  # Local
APP_URL=https://yourdomain.com # Production
```

## Testing Email Notifications

### Test Job Match Notification (Worker):
1. Create a worker profile
2. Create a job that matches the worker's profile
3. Check the worker's email inbox

### Test Job Application Notification (Company Admin):
1. Create a company and company admin user
2. Create a job as the company admin
3. Submit an application as a worker
4. Check the company admin's email inbox

## Troubleshooting

### Emails Not Sending?

1. **Check Queue Worker**: Make sure queue worker is running
   ```bash
   php artisan queue:work
   ```

2. **Check Logs**: 
   ```bash
   tail -f storage/logs/laravel.log
   ```

3. **Test Mail Configuration**:
   ```bash
   php artisan tinker
   ```
   Then run:
   ```php
   Mail::raw('Test email', function($message) {
       $message->to('your@email.com')->subject('Test');
   });
   ```

4. **Check Queue Jobs**:
   ```bash
   php artisan queue:failed
   ```

### Email Configuration Not Working?

1. **Clear config cache**:
   ```bash
   php artisan config:clear
   php artisan cache:clear
   ```

2. **Restart queue worker** if running

3. **Verify `.env` file** has correct values (no quotes around values)

## Email Templates

Email templates are defined in:
- `app/Notifications/JobMatchNotification.php` - Job match emails
- `app/Notifications/JobApplicationNotification.php` - Application notification emails

You can customize these templates by editing the `toMail()` methods in these classes.

## Notes

- Email notifications are sent **asynchronously** via Laravel's queue system
- Database notifications are created **synchronously** for immediate display in-app
- If email sending fails, it won't prevent database notifications from being created
- All email sending attempts are logged for debugging

