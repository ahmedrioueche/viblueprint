# Production deploy checklist

## Environment

Copy from `.env.example` and set production values:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.your-domain.com
FRONTEND_URL=https://app.your-domain.com

EMAIL_ENABLED=true
DEMO_USERS_ENABLED=false

DB_CONNECTION=pgsql
DB_HOST=<managed-postgres-host>
DB_PORT=5432
DB_DATABASE=viblueprint
DB_USERNAME=<secret>
DB_PASSWORD=<secret>

REDIS_CLIENT=phpredis
REDIS_HOST=<managed-redis-host>
REDIS_PASSWORD=<secret>
REDIS_PORT=6379

CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

MAIL_MAILER=smtp
MAIL_HOST=<smtp-host>
MAIL_PORT=587
MAIL_USERNAME=<secret>
MAIL_PASSWORD=<secret>
MAIL_FROM_ADDRESS=hello@your-domain.com

AI_API_KEY=<google-ai-api-key>
AI_MODEL=gemini-2.0-flash
```

Restrict CORS in `config/cors.php` to `FRONTEND_URL` only (no `*`).

## Deploy steps

- [ ] Set `APP_DEBUG=false`
- [ ] Set `EMAIL_ENABLED=true` with real mail provider
- [ ] Set `DEMO_USERS_ENABLED=false`
- [ ] Configure `AI_API_KEY` for Gemini
- [ ] Configure managed PostgreSQL and Redis
- [ ] Run `composer install --no-dev --optimize-autoloader`
- [ ] Run `php artisan config:cache`
- [ ] Run `php artisan route:cache`
- [ ] Run `php artisan migrate --force`
- [ ] Start a persistent queue worker (see below)
- [ ] Point health checks at `GET /up` (Laravel built-in)

## Queue worker (Supervisor)

Blueprint generation is asynchronous. Run at least one worker process:

```ini
[program:viblueprint-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/viblueprint/apps/backend/artisan queue:work redis --sleep=3 --tries=3 --timeout=180 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/log/supervisor/viblueprint-queue.log
stopwaitsecs=3600
```

Adjust paths, user, and `numprocs` for your host.

## Post-deploy verification

```bash
php artisan about
php artisan queue:monitor redis:default
curl -f https://api.your-domain.com/up
```

Smoke-test: register → complete onboarding (`PATCH /onboarding` steps → `POST /onboarding/complete`) → poll blueprint status until `completed`.
