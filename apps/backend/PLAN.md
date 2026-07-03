# ViBlueprint — Backend Plan

> Laravel API for the ViBlueprint architecture planning platform.

This plan defines backend architecture, domain boundaries, data model, API contract, and implementation phases for the MVP in `PROJECT.md`, following conventions in `apps/backend/RULES.md`.

---

## 1. Goals

The backend must support:

1. **Authentication** — register, login, logout, token lifecycle (Sanctum), with optional email verification controlled by `EMAIL_ENABLED`
2. **Projects** — create and manage architecture planning projects
3. **Blueprint generation** — produce structured system blueprints from a description and selected stack
4. **Systems graph** — store systems, dependencies, and graph positions
5. **System learning content** — what, why, when, connections, implementation guidance
6. **AI prompt generation** — context-aware, single-system prompts per stack
7. **Progress tracking** — per-system implementation status

**Core principle (from `PROJECT.md`):** ViBlueprint decides **what should be built**; AI decides **how to build it**. The backend orchestrates generation, persists structured results, and exposes a stable API contract to the Vue SPA.

---

## 2. Technology Stack

| Layer | Choice |
|-------|--------|
| Framework | Laravel 11+ (LTS-compatible) |
| Language | PHP 8.2+ (`declare(strict_types=1)`) |
| Database | PostgreSQL 16+ |
| Auth | Laravel Sanctum (SPA cookie + API tokens) |
| Cache / Queue | Redis |
| AI | Google Gemini API (config-driven provider) |
| Testing | Pest |
| Static analysis | Larastan (level 6+) |
| Code style | Laravel Pint |
| API docs | OpenAPI (Scribe or equivalent) |

Verify actual packages in `composer.json` before implementation — do not assume tools not yet installed.

---

## 3. API Contract

All endpoints are versioned under `/api/v1/`. Controllers return **Resources only** — never raw models or arrays.

### 3.1 Success envelope

```json
{
  "data": {},
  "meta": {},
  "links": {}
}
```

- `data` — single resource or array
- `meta` — pagination (`currentPage`, `perPage`, `total`, `lastPage`), async job status, etc.
- `links` — pagination links (`first`, `last`, `prev`, `next`) where applicable

All domain resources extend a base `ApiResource` / `ApiCollection` in `app/Http/Resources/` so the envelope cannot drift per feature.

**Field naming:** `camelCase` across all JSON fields — enforced in every Resource.

### 3.2 Error envelope

```json
{
  "message": "Human-readable summary",
  "errors": {
    "fieldName": ["Validation message"]
  },
  "code": "ERROR_CODE"
}
```

- Validation failures → `422` with field-level `errors`
- Machine-readable `code` on every error so the Vue client can branch without string-matching
- Never expose stack traces or internal paths in production

### 3.3 HTTP status conventions

| Status | Usage |
|--------|-------|
| `200` | Successful read/update |
| `201` | Resource created |
| `202` | Async job accepted (blueprint/prompt generation) |
| `204` | Successful delete with no body |
| `401` | Unauthenticated |
| `403` | Unauthorized (policy failure) |
| `404` | Resource not found |
| `422` | Validation error |
| `429` | Rate limited |
| `500` | Unexpected server error |
| `502` | Upstream AI provider failure |

### 3.4 List endpoint conventions

- Empty results return `data: []` — never `null`
- Filtering: `?filter[status]=completed&filter[category]=backend`
- Sorting: `?sort=-createdAt` (leading `-` = descending)
- Pagination: `?page=1&perPage=20` (cursor pagination for large/real-time lists if needed later)

### 3.5 Async operations

Blueprint and bulk prompt generation are **queued jobs**. The API returns `202 Accepted` with a status resource; clients poll `GET /api/v1/jobs/{id}` or a domain-specific status endpoint. HTTP requests must not block on LLM calls.

---

## 4. High-Level Architecture

```
┌──────────────┐   HTTPS/JSON    ┌─────────────────────────────────────────┐
│  Vue 3 SPA   │ ◄────────────► │  Laravel API  (/api/v1)                 │
│  apps/web    │  Sanctum       │                                         │
└──────────────┘                │  Controllers (thin)                     │
                                │       ↓                                 │
                                │  Form Requests (validate + authorize)   │
                                │       ↓                                 │
                                │  Actions / Services                     │
                                │       ↓                                 │
                                │  Eloquent Models (persistence only)     │
                                │       ↓                                 │
                                │  PostgreSQL                             │
                                └────────────────┬────────────────────────┘
                                                 │
                                ┌────────────────▼────────────────────────┐
                                │  Redis Queue Workers                    │
                                │  - GenerateBlueprintJob                 │
                                │  - GenerateSystemPromptJob              │
                                └────────────────┬────────────────────────┘
                                                 │
                                ┌────────────────▼────────────────────────┐
                                │  AI Provider (config/ai.php)            │
                                └─────────────────────────────────────────┘

Cross-domain side effects → Domain Events → Listeners (not direct cross-domain Action calls)
```

---

## 5. Domain Structure

Feature-oriented layout per `RULES.md` §1 and §17:

```
apps/backend/
├── app/
│   ├── Domain/
│   │   ├── User/
│   │   │   ├── Models/User.php
│   │   │   ├── Actions/
│   │   │   │   ├── RegisterUserAction.php
│   │   │   │   ├── LoginAction.php
│   │   │   │   ├── RevokeTokensAction.php
│   │   │   │   ├── VerifyEmailAction.php
│   │   │   │   └── ResendVerificationEmailAction.php
│   │   │   ├── DataTransferObjects/
│   │   │   │   ├── RegisterUserData.php
│   │   │   │   └── LoginData.php
│   │   │   ├── Enums/
│   │   │   ├── Events/
│   │   │   ├── Policies/UserPolicy.php
│   │   │   └── ...
│   │   ├── Project/
│   │   │   ├── Models/Project.php
│   │   │   ├── Actions/
│   │   │   │   ├── CreateProjectAction.php
│   │   │   │   ├── UpdateProjectAction.php
│   │   │   │   └── DeleteProjectAction.php
│   │   │   ├── DataTransferObjects/ProjectData.php
│   │   │   ├── Enums/
│   │   │   │   ├── FrontendStack.php
│   │   │   │   ├── BackendStack.php
│   │   │   │   └── DatabaseStack.php
│   │   │   ├── Policies/ProjectPolicy.php
│   │   │   └── Queries/ProjectQuery.php
│   │   ├── Blueprint/
│   │   │   ├── Models/
│   │   │   │   ├── Blueprint.php
│   │   │   │   ├── System.php
│   │   │   │   └── SystemDependency.php
│   │   │   ├── Actions/
│   │   │   │   ├── RequestBlueprintGenerationAction.php
│   │   │   │   └── PersistBlueprintSystemsAction.php
│   │   │   ├── Services/
│   │   │   │   ├── BlueprintGeneratorService.php
│   │   │   │   └── SystemGraphBuilder.php
│   │   │   ├── Jobs/GenerateBlueprintJob.php
│   │   │   ├── Enums/
│   │   │   │   ├── BlueprintStatus.php
│   │   │   │   ├── SystemCategory.php
│   │   │   │   └── DependencyType.php
│   │   │   ├── Events/BlueprintGenerated.php
│   │   │   ├── Policies/BlueprintPolicy.php
│   │   │   └── Exceptions/BlueprintGenerationException.php
│   │   ├── Progress/
│   │   │   ├── Models/SystemProgress.php
│   │   │   ├── Actions/UpdateSystemProgressAction.php
│   │   │   ├── Enums/SystemProgressStatus.php
│   │   │   └── Policies/SystemProgressPolicy.php
│   │   └── Prompt/
│   │       ├── Models/GeneratedPrompt.php
│   │       ├── Actions/RequestPromptGenerationAction.php
│   │       ├── Services/PromptGeneratorService.php
│   │       ├── Jobs/GenerateSystemPromptJob.php
│   │       └── Policies/GeneratedPromptPolicy.php
│   ├── Http/
│   │   ├── Controllers/Api/V1/
│   │   │   ├── AuthController.php
│   │   │   ├── ProjectController.php
│   │   │   ├── BlueprintController.php
│   │   │   ├── SystemController.php
│   │   │   └── PromptController.php
│   │   ├── Requests/
│   │   ├── Resources/
│   │   │   ├── ApiResource.php          # base envelope
│   │   │   ├── ApiCollection.php
│   │   │   ├── UserResource.php
│   │   │   ├── ProjectResource.php
│   │   │   ├── BlueprintResource.php
│   │   │   ├── SystemResource.php
│   │   │   ├── SystemDetailResource.php
│   │   │   └── PromptResource.php
│   │   └── Middleware/
│   │       ├── SetLocaleFromHeader.php
│   │       ├── EnsureEmailIsVerifiedWhenEnabled.php
│   │       └── ...
│   ├── Support/
│   │   └── Ai/
│   │       ├── AiClientInterface.php
│   │       └── GeminiClient.php
│   └── Providers/
├── config/
│   ├── ai.php
│   ├── features.php                 # email_enabled flag
│   └── stacks.php
├── database/
│   ├── migrations/
│   ├── factories/
│   └── seeders/
├── lang/
│   └── en/
│       ├── auth.php
│       ├── errors.php
│       └── validation.php
├── routes/
│   └── api/
│       ├── v1.php
│       ├── auth.php
│       ├── projects.php
│       └── blueprints.php
├── tests/
│   ├── Unit/Domain/
│   └── Feature/Api/V1/
├── docs/
│   └── architecture.md
├── openapi.yaml
├── PLAN.md
├── RULES.md
└── README.md
```

**Boundary rules:**

- Domains communicate via **Events** (`BlueprintGenerated` → notification/analytics listeners), not by importing each other's Actions
- Shared, domain-agnostic code lives in `app/Support/`
- Enforce boundaries with Deptrac / PHPStan custom rules where feasible

---

## 6. Domain Model

### 6.1 Entity relationships

```
User
 └── has many → Project
                  └── has many → Blueprint (versioned)
                                    └── has many → System
                                                      ├── has many → SystemDependency (edges)
                                                      ├── has one  → SystemProgress
                                                      └── has many → GeneratedPrompt
```

### 6.2 Tables

#### `users`

| Column | Type | Notes |
|--------|------|-------|
| id | uuid | PK |
| name | string | |
| email | string | unique, indexed |
| password | string | hashed |
| locale | string | default `en` |
| email_verified_at | timestamp | nullable |
| created_at / updated_at | timestamps | |

#### `projects`

| Column | Type | Notes |
|--------|------|-------|
| id | uuid | PK |
| user_id | uuid | FK → users, indexed |
| name | string | |
| description | text | application idea |
| frontend_stack | string | enum: `react`, `vue` |
| backend_stack | string | enum: `node`, `nestjs`, `laravel` |
| database_stack | string | enum: `postgresql`, `mysql` |
| optional_features | jsonb | e.g. `["authentication","payments"]` |
| deleted_at | timestamp | soft delete |
| created_at / updated_at | timestamps | |

Index: `(user_id, created_at DESC)`

#### `blueprints`

| Column | Type | Notes |
|--------|------|-------|
| id | uuid | PK |
| project_id | uuid | FK → projects, indexed |
| version | integer | increments per regeneration |
| status | string | `pending`, `processing`, `completed`, `failed` |
| status_message | text | nullable |
| generated_at | timestamp | nullable |
| created_at / updated_at | timestamps | |

Unique: `(project_id, version)`

#### `systems`

| Column | Type | Notes |
|--------|------|-------|
| id | uuid | PK |
| blueprint_id | uuid | FK, indexed |
| slug | string | e.g. `authentication` |
| name | string | |
| category | string | `frontend`, `backend`, `database`, `infrastructure` |
| position_x | float | graph X |
| position_y | float | graph Y |
| what | text | learning content |
| why | text | |
| when | text | |
| connections | text | |
| implementation | text | stack-specific guidance |
| sort_order | integer | |
| created_at / updated_at | timestamps | |

Unique: `(blueprint_id, slug)`

#### `system_dependencies`

| Column | Type | Notes |
|--------|------|-------|
| id | uuid | PK |
| blueprint_id | uuid | FK, indexed |
| source_system_id | uuid | FK → systems |
| target_system_id | uuid | FK → systems |
| relationship_type | string | `depends_on`, `communicates_with`, `extends` |

Unique: `(source_system_id, target_system_id, relationship_type)`

#### `system_progress`

| Column | Type | Notes |
|--------|------|-------|
| id | uuid | PK |
| system_id | uuid | FK → systems, unique |
| user_id | uuid | FK → users |
| status | string | `not_started`, `in_progress`, `completed` |
| notes | text | nullable |
| updated_at | timestamp | |

#### `generated_prompts`

| Column | Type | Notes |
|--------|------|-------|
| id | uuid | PK |
| system_id | uuid | FK, indexed |
| user_id | uuid | FK → users |
| content | text | |
| stack_context | jsonb | snapshot at generation time |
| created_at | timestamp | |

#### `personal_access_tokens` (Sanctum)

Standard Sanctum migration.

### 6.3 MVP stack configuration

`config/stacks.php`:

```php
return [
    'frontend' => ['react', 'vue'],
    'backend' => ['node', 'nestjs', 'laravel'],
    'database' => ['postgresql', 'mysql'],
    'optional_features' => [
        'authentication',
        'payments',
        'file_uploads',
        'notifications',
        'search',
        'realtime',
        'i18n',
        'admin_panel',
    ],
];
```

Base system templates (seeded) provide defaults per category before AI customization.

---

## 7. API Endpoints

Routes grouped in `routes/api/` by domain. Middleware at group level: `auth:sanctum`, `throttle:api`, `SetLocaleFromHeader`.

### 7.1 Authentication

| Method | Path | Auth | Action |
|--------|------|------|--------|
| POST | `/api/v1/auth/register` | — | `RegisterUserAction` |
| POST | `/api/v1/auth/login` | — | `LoginAction` |
| POST | `/api/v1/auth/logout` | ✓ | `RevokeTokensAction` |
| GET | `/api/v1/auth/me` | ✓ | current user |
| POST | `/api/v1/auth/email/verify` | — | `VerifyEmailAction` *(only when `EMAIL_ENABLED`)* |
| POST | `/api/v1/auth/email/resend` | ✓ | `ResendVerificationEmailAction` *(only when `EMAIL_ENABLED`)* |

Auth endpoints use stricter `throttle:auth` rate limiting.

#### Email verification feature flag (`EMAIL_ENABLED`)

Controlled via `.env` → `config/features.php` → `config('features.email_enabled')`. Never branch on `env()` in application code.

| `EMAIL_ENABLED` | Behaviour |
|-----------------|-----------|
| `true` | On register: create user with `email_verified_at = null`, queue verification email. Login issues a token. Protected routes (everything under `auth:sanctum` except auth/verify/resend) require a verified email — unverified users receive `403` with code `EMAIL_NOT_VERIFIED`. Verify and resend endpoints are active. |
| `false` | On register: create user with `email_verified_at = null`, **no** verification email sent. Login and all authenticated routes work immediately. `email_verified_at` remains `null` in the database. No verify/resend endpoints registered (return `404` if called). |

**Implementation notes:**

- `RegisterUserAction` checks `config('features.email_enabled')` — if true, dispatch `SendEmailVerificationNotification` (queued job, not synchronous).
- `LoginAction` always authenticates valid credentials and issues a Sanctum token regardless of `email_verified_at`.
- Custom middleware `EnsureEmailIsVerifiedWhenEnabled` wraps the main `auth:sanctum` route group — it is a no-op when `EMAIL_ENABLED=false`.
- `UserResource` always exposes `emailVerifiedAt` (ISO 8601 or `null`) so the frontend can show verification UI when enabled.
- Password reset emails follow the same flag — only sent when `EMAIL_ENABLED=true`.

**Register body**

```json
{
  "name": "Jane Developer",
  "email": "jane@example.com",
  "password": "secure-password",
  "passwordConfirmation": "secure-password"
}
```

**Login response** (`200`)

```json
{
  "data": {
    "user": { "id": "...", "name": "...", "email": "...", "emailVerifiedAt": null },
    "token": "..."
  },
  "meta": {},
  "links": {}
}
```

### 7.2 Projects

| Method | Path | Auth | Notes |
|--------|------|------|-------|
| GET | `/api/v1/projects` | ✓ | Paginated list, filters |
| POST | `/api/v1/projects` | ✓ | `201` |
| GET | `/api/v1/projects/{project}` | ✓ | Route model binding |
| PUT | `/api/v1/projects/{project}` | ✓ | |
| DELETE | `/api/v1/projects/{project}` | ✓ | Soft delete, `204` |

**Create body**

```json
{
  "name": "Task Manager App",
  "description": "A collaborative task manager with teams, notifications, and file attachments.",
  "frontendStack": "vue",
  "backendStack": "laravel",
  "databaseStack": "postgresql",
  "optionalFeatures": ["authentication", "fileUploads", "notifications"]
}
```

### 7.3 Blueprints

| Method | Path | Auth | Notes |
|--------|------|------|-------|
| POST | `/api/v1/projects/{project}/blueprints` | ✓ | `202`, queues job |
| GET | `/api/v1/projects/{project}/blueprints` | ✓ | Version list |
| GET | `/api/v1/blueprints/{blueprint}` | ✓ | Systems + dependencies |
| GET | `/api/v1/blueprints/{blueprint}/status` | ✓ | Poll generation status |

**Completed blueprint `data` shape**

```json
{
  "id": "...",
  "projectId": "...",
  "version": 1,
  "status": "completed",
  "systems": [
    {
      "id": "...",
      "slug": "authentication",
      "name": "Authentication",
      "category": "backend",
      "position": { "x": 120, "y": 80 },
      "progress": { "status": "not_started" }
    }
  ],
  "dependencies": [
    {
      "sourceSystemId": "...",
      "targetSystemId": "...",
      "relationshipType": "depends_on"
    }
  ]
}
```

### 7.4 Systems

| Method | Path | Auth | Notes |
|--------|------|------|-------|
| GET | `/api/v1/systems/{system}` | ✓ | Full learning content |
| PATCH | `/api/v1/systems/{system}/progress` | ✓ | Update status |

**System detail** includes all five learning dimensions from `PROJECT.md`:

1. `what`
2. `why`
3. `when`
4. `connections`
5. `implementation`

Plus `dependencies`, `relatedSystems`, and `progress`.

### 7.5 Prompts

| Method | Path | Auth | Notes |
|--------|------|------|-------|
| POST | `/api/v1/systems/{system}/prompts` | ✓ | `202` or sync with timeout |
| GET | `/api/v1/systems/{system}/prompts` | ✓ | History list |

Prompts are single-system, stack-aware, and suitable for Cursor / Claude Code / ChatGPT.

---

## 8. Core Actions & Services

### 8.1 Blueprint generation flow

1. `RequestBlueprintGenerationAction` — validate project ownership, create `Blueprint` row (`status: pending`), dispatch `GenerateBlueprintJob`, return `202`
2. `GenerateBlueprintJob` — calls `BlueprintGeneratorService`
3. `BlueprintGeneratorService`:
   - Load project (description, stacks, optional features)
   - Resolve base templates from `config/stacks.php` + seeder
   - Call `AiClientInterface` with strict JSON output contract
   - `PersistBlueprintSystemsAction` — insert systems + dependencies in `DB::transaction()`
   - `SystemGraphBuilder` — validate refs, detect cycles, assign graph positions
   - Dispatch `BlueprintGenerated` event
   - Set `status: completed` or `failed`

**AI JSON contract**

```json
{
  "systems": [
    {
      "slug": "authentication",
      "name": "Authentication",
      "category": "backend",
      "what": "...",
      "why": "...",
      "when": "...",
      "connections": "...",
      "implementation": "...",
      "dependsOn": ["user-model", "session-management"]
    }
  ]
}
```

### 8.2 Prompt generation flow

1. `RequestPromptGenerationAction` — authorize, dispatch job or run sync
2. `PromptGeneratorService` — build context from project + system + dependencies + stacks
3. Persist `GeneratedPrompt`, return `PromptResource`

### 8.3 `AiClientInterface`

```php
interface AiClientInterface
{
    public function chat(array $messages, array $options = []): string;
}
```

Configured via `config/ai.php` — never read `env()` outside config files.

### 8.4 Email verification (`EMAIL_ENABLED`)

`config/features.php`:

```php
<?php

return [
    'email_enabled' => (bool) env('EMAIL_ENABLED', false),
];
```

**Register flow**

```php
// RegisterUserAction (simplified)
$user = User::create([...]); // email_verified_at always null on create

if (config('features.email_enabled')) {
    $user->sendEmailVerificationNotification(); // queued
}

return $user; // login token issued by controller regardless
```

**Route middleware grouping**

```php
// routes/api/auth.php — always accessible
Route::post('register', ...);
Route::post('login', ...);
Route::post('email/verify', ...)->middleware('feature:email'); // 404 when disabled

// routes/api/v1.php
Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('auth/logout', ...);
    Route::get('auth/me', ...);
    Route::post('auth/email/resend', ...)->middleware('feature:email');

    Route::middleware(['verified.when.enabled'])->group(function () {
        // projects, blueprints, systems, prompts…
    });
});
```

**Test matrix (Phase 1)**

| Scenario | `EMAIL_ENABLED` | Expected |
|----------|-----------------|----------|
| Register | `false` | User created, `email_verified_at` null, no mail queued, can access `/projects` |
| Register | `true` | User created, verification mail queued, `/projects` returns `403 EMAIL_NOT_VERIFIED` until verified |
| Login | either | Valid credentials always receive token |
| Verify email | `true` | Sets `email_verified_at`, unlocks protected routes |
| Verify/resend | `false` | `404 EMAIL_VERIFICATION_DISABLED` |

---

## 9. Authorization (RBAC)

MVP is single-user per project (owner-only). Use Policies as the enforcement layer:

| Policy | Rules |
|--------|-------|
| `ProjectPolicy` | User can only access own projects |
| `BlueprintPolicy` | Access via project ownership chain |
| `SystemPolicy` | Access via blueprint → project ownership |
| `SystemProgressPolicy` | User owns progress record |
| `GeneratedPromptPolicy` | User owns prompt record |

For future team features, add `spatie/laravel-permission` with permission strings synchronized with the frontend (`project.view`, `project.delete`, etc.). Do not hardcode admin emails.

Every policy method has explicit Pest tests (authorized + unauthorized).

---

## 10. Error Codes

Defined in `lang/en/errors.php` and returned as `code` in the error envelope:

| Code | HTTP | When |
|------|------|------|
| `AUTH_INVALID_CREDENTIALS` | 401 | Login failed |
| `AUTH_UNAUTHORIZED` | 401 | Missing/invalid token |
| `EMAIL_NOT_VERIFIED` | 403 | `EMAIL_ENABLED=true` and `email_verified_at` is null |
| `EMAIL_VERIFICATION_DISABLED` | 404 | Verify/resend called while `EMAIL_ENABLED=false` |
| `FORBIDDEN` | 403 | Policy denial |
| `VALIDATION_FAILED` | 422 | Form Request failure |
| `PROJECT_NOT_FOUND` | 404 | Missing or not owned |
| `BLUEPRINT_NOT_FOUND` | 404 | Missing or not owned |
| `BLUEPRINT_GENERATION_FAILED` | 500 | AI/parse failure |
| `BLUEPRINT_STILL_PROCESSING` | 409 | Action requires completed blueprint |
| `SYSTEM_NOT_FOUND` | 404 | Missing or not owned |
| `AI_PROVIDER_ERROR` | 502 | External LLM failure |
| `AI_RATE_LIMITED` | 429 | Provider rate limit |

Map domain exceptions (`BlueprintGenerationException`) to these codes in the centralized exception handler — no per-controller `try/catch` formatting.

---

## 11. Internationalization

Per `RULES.md` §8:

- All API user-facing strings (errors, validation messages) use `lang/{locale}/`
- `SetLocaleFromHeader` middleware reads `Accept-Language` and calls `App::setLocale()`
- Dates returned as ISO 8601 strings; formatting left to the Vue client
- Form Request messages use translatable keys, not inline English

---

## 12. Frontend Type Sync

The Vue app (`apps/web`) keeps API types in `src/shared/types/` (or per-feature `api.ts` types). Backend Resources are the source of truth for field names and nesting.

When an endpoint ships:

1. Implement Resource output shape
2. Update OpenAPI spec
3. Mirror types in the web client's shared types
4. Document in the same PR

---

## 13. Implementation Phases

### Phase 1 — Foundation

- [x] Initialize Laravel 11 in `apps/backend/`
- [x] Configure PostgreSQL, Redis, Sanctum, CORS (`config/cors.php` — no wildcard in production)
- [ ] Add Pint, Pest, Larastan, base `ApiResource`/`ApiCollection`
- [x] Centralized exception handler with error envelope
- [x] `SetLocaleFromHeader` middleware
- [x] `config/features.php` with `email_enabled` from `EMAIL_ENABLED`
- [x] Domain scaffold: `User` with `RegisterUserAction`, `LoginAction`, `RevokeTokensAction`, `VerifyEmailAction`, `ResendVerificationEmailAction`
- [x] `EnsureEmailIsVerifiedWhenEnabled` middleware on protected routes
- [x] Auth routes + Feature tests (happy path, validation, rate limit, both `EMAIL_ENABLED` modes)
- [x] `README.md` with local setup

**Exit criteria:** SPA can register, login, logout, and fetch `/auth/me`.

### Phase 2 — Projects

- [x] `Project` domain: migration, model, factory, policy, query class
- [x] CRUD Actions + Form Requests + Resources
- [x] Soft deletes
- [x] List endpoint with `filter`, `sort`, pagination
- [x] Feature + policy tests
- [ ] OpenAPI entries for project endpoints

**Exit criteria:** Authenticated user manages projects with consistent list/filter/pagination contract.

### Phase 3 — Blueprint Generation

- [x] `Blueprint` domain: migrations, models, factories, enums
- [x] `config/stacks.php` + `StackTemplateSeeder`
- [x] `AiClientInterface` + `GeminiClient` with `Http::retry()` and backoff
- [x] `GenerateBlueprintJob` with `--tries`, `failed()` handler
- [x] `BlueprintGeneratorService`, `SystemGraphBuilder`, `PersistBlueprintSystemsAction`
- [x] `202` + status polling endpoint
- [x] `BlueprintGenerated` event
- [x] Feature tests with `Http::fake()` / mocked AI client
- [x] N+1 prevention: eager-load on blueprint show

**Exit criteria:** User triggers generation, polls until `completed`, receives systems graph data.

### Phase 4 — System Detail & Progress

- [x] `Progress` domain: `SystemProgress` model, `UpdateSystemProgressAction`
- [x] System detail endpoint with all five learning fields
- [x] `SystemDetailResource` with `whenLoaded()` for relations
- [x] Policy tests

**Exit criteria:** User opens a graph node, reads learning content, updates progress.

### Phase 5 — Prompt Generation

- [x] `Prompt` domain: model, action, service, job
- [x] Rate limiting on prompt endpoint
- [x] Prompt history list endpoint
- [x] Feature tests

**Exit criteria:** User generates a stack-aware implementation prompt per system.

### Phase 6 — Hardening & Documentation

- [x] Complete OpenAPI spec (all endpoints)
- [x] `docs/architecture.md` — domain ownership, events, key flows
- [x] Production deploy checklist (`docs/deploy.md`)

**Exit criteria:** MVP backend ready for full frontend integration and QA.

### Phase 7 — Onboarding

- [x] `ProjectStatus` (`draft` / `active`) on projects table
- [x] `Onboarding` domain: state resolver, step save, complete + auto blueprint
- [x] `GET /api/v1/onboarding`, `PATCH /api/v1/onboarding`, `POST /api/v1/onboarding/complete`
- [x] `GET /api/v1/stacks` with localized labels
- [x] `onboardingStatus` on `GET /api/v1/auth/me`
- [x] Draft projects excluded from project list
- [x] Feature tests for onboarding and stacks

**Exit criteria:** New user completes onboarding step-by-step; finishing creates an active project and queues blueprint generation.

### Phase 8 — Architecture Graph (exploration)

- [x] `config/graph.php` + `GraphViewBuilder` for canvas-ready payloads
- [x] `GET /api/v1/blueprints/{blueprint}/graph` with `nodes`, `edges`, `meta.bounds`
- [x] `GET /api/v1/projects/{project}/graph` entry point (latest completed / generating / failed)
- [x] Graph filters: `category`, `progress`
- [x] System detail enriched with `projectId`, `blueprintId`, `version`, `neighborIds`
- [x] Edge `id` on dependency resources
- [x] Feature tests for graph states and authorization

**Exit criteria:** SPA can open a project graph, render nodes/edges, click through to system detail, and handle generating/failed/missing states.

---

## 14. Testing Strategy

| Type | Scope |
|------|-------|
| Unit | Actions, DTOs, `SystemGraphBuilder`, AI response parsing |
| Feature | Full HTTP cycle per endpoint — auth, validation, success |
| Policy | Every policy method — allow + deny |

Rules:

- Model factories for all test data
- `RefreshDatabase` on feature tests
- Mock AI and external HTTP — never hit real LLM in CI
- New Actions/endpoints ship with tests in the same PR

---

## 15. Environment Variables

```env
APP_NAME=ViBlueprint
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173

# Email verification & messaging
# true  = send verification emails; protected routes require verified email
# false = no emails sent; email_verified_at stays null; full auth access immediately
EMAIL_ENABLED=false

# Demo accounts (php artisan db:seed)
# true  = seed demo@viblueprint.test and demo-unverified@viblueprint.test
# false = no demo users (staging/production)
DEMO_USERS_ENABLED=false
DEMO_USER_EMAIL=demo@viblueprint.test
DEMO_UNVERIFIED_USER_EMAIL=demo-unverified@viblueprint.test
DEMO_USER_PASSWORD=password

# Mail driver (only relevant when EMAIL_ENABLED=true)
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS=hello@viblueprint.test
MAIL_FROM_NAME="${APP_NAME}"

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=viblueprint
DB_USERNAME=
DB_PASSWORD=

REDIS_HOST=127.0.0.1
REDIS_PORT=6379

CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

SANCTUM_STATEFUL_DOMAINS=localhost,localhost:5173,127.0.0.1

AI_PROVIDER=gemini
AI_API_KEY=
AI_MODEL=gemini-2.0-flash
AI_TIMEOUT=120
```

Keep `.env.example` in sync with every new variable.

---

## 16. Local Development

```bash
cd apps/backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve

# Separate terminal
php artisan queue:work

# Quality checks
./vendor/bin/pint
./vendor/bin/pest
./vendor/bin/phpstan analyse
```

---

## 17. Out of Scope (MVP)

Per `PROJECT.md` future ideas:

- Repository analysis
- Architecture validation against real code
- GitHub / VS Code integration
- Team collaboration / shared projects
- Custom user templates
- AI architecture reviews / health scoring
- Export to PDF/Markdown
- WebSocket streaming (polling is sufficient)
- Stacks beyond MVP set

---

## 18. Open Decisions

| Decision | Recommendation | Rationale |
|----------|----------------|-----------|
| Soft-delete projects | Yes | Safer UX; reversible |
| Blueprint regeneration | New version row | History preserved |
| AI generation | Async (`202`) | Avoids HTTP timeouts |
| Prompt generation | Sync with job fallback | Single prompt is usually fast |
| Primary keys | UUID | No enumeration in public APIs |
| Permission package | Defer to post-MVP | Owner-only policies suffice for MVP |
| Email verification | `EMAIL_ENABLED` feature flag | Local/dev off by default; production on |

---

## 19. Success Metrics

The backend MVP is complete when:

1. A user can authenticate and create a project with stack selections
2. Blueprint generation produces ≥ 8 systems with a valid dependency graph
3. Each system exposes all five learning dimensions
4. Progress is trackable per system
5. Prompt generation returns a usable, stack-specific AI coding prompt
6. All responses use the `data` / `meta` / `links` envelope
7. All errors include machine-readable `code` fields
8. OpenAPI spec matches live endpoints
9. Authorization tests confirm no cross-user data leakage

---

*Update this plan and `docs/architecture.md` in the same PR as structural changes.*
