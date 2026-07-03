# ViBlueprint API

Laravel backend for the ViBlueprint architecture planning platform.

## Requirements

- PHP 8.3+ with `pdo_pgsql` (and standard Laravel extensions)
- Composer
- Docker (recommended) for PostgreSQL, Redis, and Mailpit — see [docs/local-ops.md](docs/local-ops.md)

## Setup

```bash
cd apps/backend
composer install
cp .env.example .env
php artisan key:generate
composer ops:up          # PostgreSQL + Redis + Mailpit
php artisan migrate
php artisan serve
```

In a second terminal, run the queue worker (required for blueprint generation):

```bash
php artisan queue:work --tries=3 --timeout=180
```

Or use `composer dev` to run server, queue, logs, and Vite together.

Full ops details: [docs/local-ops.md](docs/local-ops.md). Production checklist: [docs/deploy.md](docs/deploy.md).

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

## Demo user accounts

Set `DEMO_USERS_ENABLED` in `.env`:

| Value | Behaviour |
|-------|-----------|
| `false` | `php artisan db:seed` creates no demo users (default; use in production) |
| `true` | Seeds predefined demo accounts for local development |

```env
DEMO_USERS_ENABLED=true
DEMO_USER_EMAIL=demo@viblueprint.test
DEMO_UNVERIFIED_USER_EMAIL=demo-unverified@viblueprint.test
DEMO_USER_PASSWORD=password
```

Then run:

```bash
php artisan db:seed
```

**Demo accounts (when enabled):**

| Email | Password | Verified |
|-------|----------|----------|
| `demo@viblueprint.test` | `password` (or `DEMO_USER_PASSWORD`) | Yes |
| `demo-unverified@viblueprint.test` | `password` | No |

## API

Base URL: `/api/v1`

| Method | Path | Description |
|--------|------|-------------|
| POST | `/auth/register` | Create account |
| POST | `/auth/login` | Login |
| POST | `/auth/logout` | Logout (auth required) |
| GET | `/auth/me` | Current user (includes `onboardingStatus`) |
| GET | `/auth/email/verify/{id}/{hash}` | Verify email (when `EMAIL_ENABLED=true`) |
| POST | `/auth/email/resend` | Resend verification (when `EMAIL_ENABLED=true`) |
| GET | `/dashboard` | Protected route (requires verified email when enabled) |

### Onboarding (first project)

| Method | Path | Description |
|--------|------|-------------|
| GET | `/onboarding` | Current onboarding state + draft project |
| PATCH | `/onboarding` | Save wizard step (`basics`, `stacks`, `features`) |
| POST | `/onboarding/complete` | Activate project + generate blueprint (`202`) |
| DELETE | `/onboarding` | Abandon draft and restart |
| GET | `/stacks` | Stack and optional-feature catalog |

### Projects

| Method | Path | Description |
|--------|------|-------------|
| GET | `/projects` | List user's projects (filter, sort, pagination) |
| POST | `/projects` | Create project |
| GET | `/projects/{id}` | Project detail |
| GET | `/projects/{id}/graph` | Architecture graph (latest blueprint) |
| PUT | `/projects/{id}` | Update project |
| DELETE | `/projects/{id}` | Soft delete project |

### Blueprints

| Method | Path | Description |
|--------|------|-------------|
| GET | `/projects/{id}/blueprints` | List blueprint versions |
| POST | `/projects/{id}/blueprints` | Generate blueprint (`202`) |
| GET | `/blueprints/{id}` | Blueprint with systems graph |
| GET | `/blueprints/{id}/graph` | Canvas-optimized graph (`nodes`, `edges`, `meta`) |
| GET | `/blueprints/{id}/status` | Poll generation status |

### Systems

| Method | Path | Description |
|--------|------|-------------|
| GET | `/systems/{id}` | System learning content (includes `neighborIds`) |
| PATCH | `/systems/{id}/progress` | Update implementation progress |

### Prompts

| Method | Path | Description |
|--------|------|-------------|
| GET | `/systems/{id}/prompts` | Prompt history |
| POST | `/systems/{id}/prompts` | Generate implementation prompt |

Run queue worker for blueprint generation (see [docs/local-ops.md](docs/local-ops.md)):

```bash
php artisan queue:work --tries=3 --timeout=180
```

## Tests

```bash
php artisan test
```

## AI (Google Gemini)

Blueprint and prompt generation use the Google Gemini API.

```env
AI_PROVIDER=gemini
AI_API_KEY=your-google-ai-api-key
AI_MODEL=gemini-2.0-flash
AI_TIMEOUT=120
```

Get an API key from [Google AI Studio](https://aistudio.google.com/apikey).

## Quality

```bash
./vendor/bin/pint
```
