# ViBlueprint API

Laravel backend for the ViBlueprint architecture planning platform.

## Requirements

- PHP 8.3+
- Composer
- SQLite (local default) or PostgreSQL

## Setup

```bash
cd apps/backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

## Email verification flag

Set `EMAIL_ENABLED` in `.env`:

| Value | Behaviour |
|-------|-----------|
| `false` | No verification emails. `email_verified_at` stays `null`. Users authenticate and access all routes normally. |
| `true` | Verification email sent on register. Login works, but protected routes require a verified email. |

```env
EMAIL_ENABLED=false
```

When enabled, configure mail settings (`MAIL_*`) and set `FRONTEND_URL` for verification links.

## API

Base URL: `/api/v1`

| Method | Path | Description |
|--------|------|-------------|
| POST | `/auth/register` | Create account |
| POST | `/auth/login` | Login |
| POST | `/auth/logout` | Logout (auth required) |
| GET | `/auth/me` | Current user (auth required) |
| GET | `/auth/email/verify/{id}/{hash}` | Verify email (when `EMAIL_ENABLED=true`) |
| POST | `/auth/email/resend` | Resend verification (when `EMAIL_ENABLED=true`) |
| GET | `/dashboard` | Protected route (requires verified email when enabled) |

## Tests

```bash
php artisan test
```

## Quality

```bash
./vendor/bin/pint
```
