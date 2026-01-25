# Notifications & Emails – Deployment Troubleshooting

If **emails are not sent** and **in‑app notifications are not received** after deployment, work through these checks.

---

## 1. Queue worker must be running (most common cause)

Almost all **emails** and **notification listeners** are **queued**. If no queue worker is running, jobs stay in the `job_queue` table and never run.

### What depends on the queue

- `JobApplicationNotification`, `JobMatchNotification` (emails)
- Listeners: `NotifyCompanyOfApplication`, `SendJobMatchNotification`, `SendApplicationStatusUpdateNotification`, `SendWelcomeNotification`, `SendJobApplicationNotification`
- Broadcast events: `NewJobApplication`, `NewJobPosted` (for real‑time)

### Fix: run a supervised queue worker

Use **both** `default` and `notifications` (some jobs use `->onQueue('notifications')`):

```bash
php artisan queue:work database --queue=default,notifications --sleep=3 --tries=3 --max-time=3600
```

**Production:** run this as a long‑running, supervised process (e.g. systemd). Example (`/etc/systemd/system/amaniya-queue.service`):

```ini
[Unit]
Description=Amaniya Queue Worker
After=network.target

[Service]
User=www-data
Group=www-data
Restart=always
RestartSec=5
ExecStart=/usr/bin/php /var/www/api/laravel/artisan queue:work database --queue=default,notifications --sleep=3 --tries=3 --max-time=3600

[Install]
WantedBy=multi-user.target
```

Then:

```bash
sudo systemctl daemon-reload
sudo systemctl enable amaniya-queue
sudo systemctl start amaniya-queue
sudo systemctl status amaniya-queue
```

### Check that jobs are being processed

- Inspect `job_queue` (or `jobs` if you use that table): rows should decrease when the worker runs.
- Check `storage/logs/laravel.log` for listener/notification logs and errors.
- After a code/config change, restart the worker: `sudo systemctl restart amaniya-queue`.

---

## 2. Mail configuration (`.env`)

Emails will not send if mail is misconfigured.

### Required variables

```env
MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-email@domain.com
MAIL_PASSWORD=your-email-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="${APP_NAME}"
```

### After changing `.env`

```bash
php artisan config:clear
php artisan config:cache
```

### Typical production issues

- **Gmail:** use an [App Password](https://support.google.com/accounts/answer/185833), not the main password. Throttling may apply; consider SendGrid/Mailgun/SES/Postmark for higher volume.
- **Port 587:** ensure the host allows outbound connections (firewall, security groups).
- **MAIL_FROM_***:** must be allowed by your SMTP provider (e.g. verified domain or address).

---

## 3. `FRONTEND_URL` for links in emails

Notifications use `config('app.frontend_url')` (from `FRONTEND_URL`) to build links in emails. Wrong value ⇒ wrong or broken links.

```env
FRONTEND_URL=https://amaniyajobs.com
```

Then:

```bash
php artisan config:cache
```

---

## 4. In‑app notifications (API)

In‑app notifications are stored in the DB and served by `GET /api/v1/notifications`. If they “don’t work” in production:

### 4.1 API URL

In `frontend/src/environments/environment.prod.ts`, `apiUrl` must point to the production API:

```ts
apiUrl: 'https://amaniyajobs.com/api/v1',   // or https://api.yourdomain.com/api/v1
```

Rebuild the frontend after changes.

### 4.2 Auth and CORS

- 401: JWT invalid or expired; check token refresh and storage.
- CORS: `config/cors.php` `allowed_origins` must include the production frontend origin (e.g. `https://amaniyajobs.com`).

---

## 5. Real‑time (Pusher / Laravel Echo)

Real‑time push (Pusher + Echo) is optional. If it’s not set up, in‑app notifications still work via polling (`GET /notifications`).

### 5.1 Backend

```env
BROADCAST_DRIVER=pusher
PUSHER_APP_ID=your-app-id
PUSHER_APP_KEY=your-key
PUSHER_APP_SECRET=your-secret
PUSHER_APP_CLUSTER=mt1
```

Then:

```bash
php artisan config:cache
```

### 5.2 Frontend

In `frontend/src/environments/environment.prod.ts`:

- **`pusherKey`**: set to the same value as `PUSHER_APP_KEY` on the backend. If omitted or `'your-pusher-key'`, the real-time Echo client is not initialized (in-app notifications still work via API polling).
- **`baseUrl`**: used to build `authEndpoint` as `{baseUrl}/broadcasting/auth`. Must be the root URL of the Laravel API (e.g. `https://amaniyajobs.com` or `https://api.yourdomain.com`).

Example:

```ts
pusherKey: 'your-pusher-key-from-env',  // or inject at build time
baseUrl: 'https://amaniyajobs.com',
```

The Laravel route is `/broadcasting/auth` (not `/api/v1/broadcasting/auth`). Ensure the Broadcast / channels stack is configured so that route exists.

### 5.3 Queue and broadcasts

`NewJobApplication` and `NewJobPosted` implement `ShouldBroadcast` and are queued. The **same queue worker** (processing `default` and `notifications`) must be running for these to be sent to Pusher.

---

## 6. Database queue table

If `QUEUE_CONNECTION=database`, Laravel uses the table from `config/queue.php` (e.g. `job_queue` via `DB_QUEUE_TABLE` or default). Ensure the migration for that table has been run:

```bash
php artisan migrate --force
```

---

## 7. Sync vs queued mail (forgot password)

`ForgotPasswordController` sends the OTP mail **synchronously** (`Mail::to(...)->send(...)`). It does **not** depend on the queue. It only requires:

- Correct `MAIL_*` and `MAIL_FROM_*` in `.env`
- `config:cache` after changes

---

## 8. Quick checklist

| Check | Command / action |
|-------|------------------|
| Queue worker running | `systemctl status amaniya-queue` or `ps aux \| grep "queue:work"` |
| Worker processes `notifications` | `ExecStart=... --queue=default,notifications` |
| Mail env | `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_*` |
| `FRONTEND_URL` | Set and `php artisan config:cache` |
| Frontend `apiUrl` | Matches production API in `environment.prod.ts` |
| CORS | `config/cors.php` includes production frontend origin |
| Pusher (optional) | `BROADCAST_DRIVER=pusher`, `PUSHER_*`, frontend `pusherKey` and `authEndpoint` |
| Job table | Migration for `job_queue` (or `jobs`) applied |

---

## 9. Logs

- Laravel: `/var/www/api/laravel/storage/logs/laravel.log`
- Queue worker: if running via systemd, `journalctl -u amaniya-queue -f`
- Nginx/PHP: `/var/log/nginx/error.log`, PHP‑FPM logs

Search for `NotifyCompanyOfApplication`, `JobApplicationNotification`, `Mail`, and `queue` to trace email and notification flow.
