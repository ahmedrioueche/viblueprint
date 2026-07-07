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

## GitHub OAuth

Sign-in with GitHub uses [Laravel Socialite](https://laravel.com/docs/socialite) on **web routes** (not `/api/v1`):

| Method | Path | Description |
|--------|------|-------------|
| GET | `/auth/github/redirect` | Start GitHub OAuth |
| GET | `/auth/github/callback` | GitHub callback; redirects to the SPA with a Sanctum token |

### 1. Create a GitHub OAuth App

1. Open [GitHub Developer Settings → OAuth Apps](https://github.com/settings/developers)
2. **New OAuth App**
3. Set:
   - **Homepage URL:** `http://localhost:5173` (or your frontend URL)
   - **Authorization callback URL:** `http://localhost:8000/auth/github/callback` (must match `GITHUB_REDIRECT_URI`)
4. Copy the **Client ID** and generate a **Client Secret**

### 2. Configure the backend

```env
GITHUB_CLIENT_ID=your_github_client_id
GITHUB_CLIENT_SECRET=your_github_client_secret
GITHUB_REDIRECT_URI=http://localhost:8000/auth/github/callback
FRONTEND_URL=http://localhost:5173
```

Run migrations after pulling:

```bash
php artisan migrate
```

### 3. Flow

1. User clicks **GitHub** on `/login` or `/register`
2. Browser goes to `/auth/github/redirect` → GitHub consent screen
3. GitHub returns to `/auth/github/callback`
4. Backend finds or creates the user, issues a Sanctum token, redirects to `FRONTEND_URL/auth/callback?token=...`
5. SPA stores the token, calls `/api/v1/auth/me`, then routes to onboarding or dashboard

**Note:** GitHub must share an email address. If the user hides their email on GitHub, sign-in will fail with a clear error.

## Google OAuth

Google sign-in uses the same Socialite web routes:

| Method | Path | Description |
|--------|------|-------------|
| GET | `/auth/google/redirect` | Start Google OAuth |
| GET | `/auth/google/callback` | Google callback; redirects to the SPA with a Sanctum token |

### 1. Create Google OAuth credentials

1. Open [Google Cloud Console → Credentials](https://console.cloud.google.com/apis/credentials)
2. Create a project (or pick an existing one)
3. **Create credentials → OAuth client ID**
4. Application type: **Web application**
5. Add:
   - **Authorized JavaScript origins:** `http://localhost:5173`
   - **Authorized redirect URIs:** `http://localhost:8000/auth/google/callback`
6. Copy the **Client ID** and **Client secret**

If prompted, configure the OAuth consent screen first (External is fine for local dev; add your email as a test user).

### 2. Configure the backend

```env
GOOGLE_CLIENT_ID=your_google_client_id
GOOGLE_CLIENT_SECRET=your_google_client_secret
GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
```

Run migrations if you have not already:

```bash
php artisan migrate
```

The Google button on `/login` and `/register` already points at `/auth/google/redirect`.

## Quality

```bash
./vendor/bin/pint
```
