# Quick Local Email Setup ⚡

## Easiest Method: Log Driver (Recommended for Quick Testing)

Add these lines to your `.env` file:

```env
# Email Configuration - Log Driver (Local Development)
MAIL_MAILER=log
MAIL_FROM_ADDRESS="noreply@amaniya.local"
MAIL_FROM_NAME="Amaniya"

# Make sure APP_URL is set for email links
APP_URL=http://localhost:8000

# Queue Configuration (use 'sync' for immediate processing during testing)
QUEUE_CONNECTION=database
```

**To view emails:**
- Open `storage/logs/laravel.log`
- Search for "Message-ID" to find emails
- Or run: `tail -f storage/logs/laravel.log` (Linux/Mac/Git Bash)

## Alternative: Mailtrap (Better Testing Experience)

1. **Sign up free**: https://mailtrap.io/
2. **Get credentials**: Go to Inboxes > SMTP Settings
3. **Add to `.env`:**

```env
# Email Configuration - Mailtrap (Local Development)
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

## ⚠️ IMPORTANT: Start Queue Worker

Email notifications are queued, so you **MUST** run:

```bash
php artisan queue:work
```

Or use sync connection (no queue worker needed, but slower):
```env
QUEUE_CONNECTION=sync
```

## Test It!

1. ✅ Update your `.env` file (copy from above)
2. ✅ Run: `php artisan config:clear`
3. ✅ Start queue worker: `php artisan queue:work`
4. ✅ Create a job or submit an application
5. ✅ Check your emails (log file or Mailtrap inbox)

Done! 🎉

