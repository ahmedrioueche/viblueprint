# Laravel Backend Rules (Cursor AI)

These rules define how Cursor's AI should generate, refactor, and reason about code in this Laravel backend. Follow every section strictly. When a request conflicts with these rules, prefer the rules unless the user explicitly overrides them.

**Stack assumptions:** Laravel (latest LTS-compatible version), PHP 8.2+, Eloquent, Sanctum or Passport for auth, Pest or PHPUnit for testing, Redis for cache/queues. Adjust only if `composer.json` says otherwise — always check actual dependencies before assuming a tool.

---

## 1. Project Structure & Conventions

- Prefer a **domain/feature-oriented** structure inside `app/`, not everything flattened into generic Laravel folders:
  ```
  app/
    Domain/
      Order/
        Models/
        Actions/
        DataTransferObjects/
        Events/
        Listeners/
        Policies/
        Enums/
      User/
        ...
    Http/
      Controllers/
        Api/V1/
      Requests/
      Resources/
      Middleware/
    Providers/
    Support/          # generic helpers, macros
  ```
- Controllers stay **thin**: validate (via Form Requests) → delegate to an Action/Service → return a Resource. No business logic in controllers.
- Use **Actions** (single-responsibility invokable classes, e.g. `CreateOrderAction`) for business logic instead of fat models or fat controllers.
- Naming: `PascalCase` classes, `camelCase` methods/variables, `snake_case` database columns/tables, `kebab-case` route URIs.
- Follow PSR-12, enforced via **Laravel Pint** (`pint.json` if customized) — never hand-format against configured rules.
- Static analysis via **PHPStan/Larastan** at a defined level (e.g. level 6+) run in CI, not optional.
- No logic in route files beyond route definitions — no closures with real logic in `routes/*.php`.

---

## 2. Environment & Configuration System

- All environment-dependent values go through `.env` → `config/*.php` → accessed via `config('service.key')`. Never call `env()` outside of `config/` files.
- One `config/` file per concern (`config/services.php` for third-party keys, custom `config/features.php` for flags) — don't scatter config across unrelated files.
- Separate `.env.example` kept in sync with every new env var added; never commit real secrets.
- Feature flags resolved via a dedicated service/config (e.g. `config('features.new_checkout')` or a package like Laravel Pennant) — not scattered `if (app()->environment('local'))` checks throughout business logic.
- Environment-specific behavior (queue driver, cache driver, mail driver, logging channel) is fully config-driven per environment (`local`, `staging`, `production`), never branched with `if (app()->environment(...))` inside application code.

---

## 3. API Response Structure & Conventions

_(Backend analogue of "colors, themes & fonts" — the consistent contract layer clients rely on.)_

- Every API response goes through an **Eloquent API Resource** (`JsonResource`/`ResourceCollection`) — controllers never return raw models or arrays.
- Consistent envelope for all responses:
  ```json
  { "data": {...}, "meta": {...}, "links": {...} }
  ```
  and for errors:
  ```json
  { "message": "...", "errors": {...}, "code": "ERROR_CODE" }
  ```
- Define a base `ApiResource`/`ApiCollection` that all domain resources extend, so envelope shape can't drift feature by feature.
- Consistent field naming convention across the whole API (`camelCase` or `snake_case` — pick one and enforce it in every Resource, don't mix).
- Versioned API surface (`/api/v1/...`) from day one; breaking changes get a new version, not silent mutation of an existing contract.

---

## 4. Component System → Service & Action Layer

_(Backend analogue of "component system": reusable, composable building blocks from simple to complex.)_

- **Simple building blocks:** Value Objects / DTOs (`app/Domain/*/DataTransferObjects/`), Enums (`app/Domain/*/Enums/`) — no side effects.
- **Actions:** single-purpose, invokable (`__invoke`) classes doing one business operation (`CreateOrderAction`, `RefundPaymentAction`). Testable in isolation, called from controllers, jobs, or console commands alike.
- **Services:** stateful or multi-step orchestrators that coordinate several Actions/external integrations (`PaymentGatewayService`).
- **Models:** persistence + relationships + query scopes only. No business logic beyond simple accessors/mutators/casts — complex logic belongs in Actions/Services, not model methods.
- Form Requests (`app/Http/Requests/`) own all input validation and authorization gating for a request — controllers never validate inline with `$request->validate()`.
- Resources (`app/Http/Resources/`) own all output shaping — no `toArray()` business logic scattered in controllers.

---

## 5. API Behavior & Interaction Patterns

_(Backend analogue of "UX & interaction patterns": consistent behavior contracts, this time for API consumers.)_

- Standardize behavior for the same four states clients need: **loading is implicit (async jobs return a status endpoint), empty results, errors, and success** — every paginated/list endpoint returns a consistent empty-array shape, never `null`, when there's no data.
- Long-running operations are dispatched as **Queued Jobs**, with the API returning a `202 Accepted` + status/polling endpoint (or broadcasting completion), never blocking an HTTP request for a slow operation.
- Idempotency: mutating endpoints that may be retried by clients (payments, order creation) support idempotency keys.
- Confirmation-requiring destructive actions (bulk delete) require explicit intent in the payload (e.g. a `confirm: true` flag or a second-step endpoint) — never a single unguarded `DELETE` for destructive bulk operations.
- Rate limiting is defined per-route-group with sensible defaults (`throttle:api`), stricter on sensitive endpoints (auth, password reset).

---

## 6. Accessibility → API Usability & Client Contracts

_(Backend "accessibility": make the API easy and safe for any client/consumer to use correctly.)_

- Every endpoint has clear, predictable error messages with machine-readable `code` fields — not just human prose — so clients can branch on outcome without string-matching.
- Validation errors always map field → message(s), matching the request's actual field names, so frontend forms can bind directly.
- OpenAPI/Swagger spec (or equivalent) is kept up to date and reflects real request/response shapes — treat it as a contract, not an afterthought.
- Consistent HTTP status code usage: `200` success, `201` created, `202` accepted (async), `204` no content, `400` bad request, `401` unauthenticated, `403` unauthorized, `404` not found, `422` validation error, `429` rate limited, `500` server error. Don't invent ad hoc codes.
- Backwards compatibility is treated as a contract: never silently rename/remove a response field consumed by existing clients without versioning.

---

## 7. State Management → Application & Session State

- **Request-scoped state** stays in the request lifecycle (no static/global mutable state that leaks across requests — dangerous with Octane/queue workers).
- **Persistent domain state** lives in the database via Eloquent models — the single source of truth.
- **Ephemeral/shared state** (rate limit counters, feature flag cache, distributed locks) goes in **Redis/Cache**, accessed via the `Cache`/`Redis` facades with explicit TTLs, never assumed to persist indefinitely.
- **Session state** (web guard only) uses Laravel's session driver as configured (`config/session.php`) — API guards (Sanctum tokens) are stateless and must not rely on session state.
- Avoid singleton services holding mutable request-specific data — especially critical when running under Laravel Octane, where app state persists across requests unless explicitly reset.

---

## 8. Internationalization (i18n) System

- All user-facing strings returned by the API (validation messages, notification content, error messages) go through Laravel's translation system (`lang/{locale}/*.php` or `lang/{locale}.json`), not hardcoded English strings in code.
- Locale is resolved per-request (`Accept-Language` header or explicit user preference) via middleware, set with `App::setLocale()` — never globally hardcoded.
- Form Request validation messages are translatable (`validation.php` custom messages keyed properly), not inlined per-request.
- Notifications/emails/SMS content are locale-aware — a `Notification` class renders in the recipient's locale, not the server's default.
- Date/number/currency formatting sent to clients is either raw (ISO 8601, minor-unit integers for money) with formatting left to the client, or explicitly locale-formatted when the API is the sole consumer — pick one convention project-wide and stay consistent.

---

## 9. Authentication System

- Use **Sanctum** for SPA/mobile token auth (or **Passport** if full OAuth2 is required) — decide once, don't mix strategies without reason.
- Auth logic (login, registration, password reset, token issuance/revocation) lives in dedicated Actions (`LoginAction`, `RegisterUserAction`), not inline in controllers.
- Passwords always hashed via `Hash::make()` (bcrypt/argon2 per config) — never stored or logged in plain text.
- Tokens are scoped/abilities-limited where the client only needs partial access (Sanctum abilities) rather than issuing full-access tokens by default.
- Refresh/expiry strategy explicit: define token TTL, revoke-on-logout, and revoke-all-on-password-change behavior — don't leave tokens valid indefinitely by accident.
- Rate-limit auth endpoints (login, password reset) more strictly than general API endpoints to mitigate brute force.

---

## 10. RBAC / Permissions System

- Model as **roles → permissions**, using a dedicated package (e.g. `spatie/laravel-permission`) or an equivalent explicit table structure — never `if ($user->email === 'admin@x.com')`-style hardcoding.
- Authorization logic lives in **Policies** (`app/Policies/`) and is invoked via `$this->authorize()` in Form Requests/controllers or `Gate::allows()` — not scattered manual role checks inline in business logic.
- Every model with access-control needs gets a corresponding Policy registered in `AuthServiceProvider`.
- Permission checks happen at the **backend as the source of truth** — this is the enforcement layer the frontend's RBAC (§10 in the frontend rules) merely reflects for UX.
- Keep permission string naming synchronized with whatever the frontend expects (`project.delete`, `invoice.approve`) — single shared vocabulary across the stack.
- Test policies explicitly (authorized and unauthorized cases) — don't assume a policy works because the route "looks" protected.

---

## 11. Data Layer: Querying, Caching & Pagination

- All non-trivial queries go through **Eloquent query scopes** or dedicated **Query Builder/Repository classes** — no raw complex queries duplicated inline across controllers.
- Use eager loading (`with()`) deliberately to avoid N+1 queries; enforce detection via a package (e.g. `spatie/laravel-query-detector`) in local/dev environments.
- Pagination uses Laravel's built-in `paginate()`/`cursorPaginate()` — cursor pagination preferred for large or real-time-changing datasets; standard pagination fine for small/stable admin lists.
- Cache expensive/read-heavy queries via the `Cache` facade with explicit keys and TTLs, and explicit invalidation on the relevant write operations — never cache indefinitely without an invalidation strategy.
- Search/filtering on list endpoints uses a consistent, documented query-param convention (`?filter[status]=active&sort=-created_at`) applied via a reusable filtering package or trait, not bespoke per-endpoint parsing.
- Database transactions (`DB::transaction()`) wrap any multi-step write operation that must be atomic.

---

## 12. Routing System

- Routes grouped by version and domain in `routes/api.php` (or split into `routes/api/orders.php` etc., included from `api.php`) — not one giant flat file.
- Route names follow `resource.action` convention (`orders.index`, `orders.store`).
- Middleware applied at the group level for cross-cutting concerns (`auth:sanctum`, `throttle:api`, versioning) — not repeated per individual route.
- Prefer `Route::apiResource()` for standard CRUD; custom actions get explicit, clearly named routes, not overloaded into a resource controller's `update`/`store` with hidden branching.
- Route model binding (implicit or explicit) is used instead of manually looking up models by ID inside controllers.
- Every route group has an explicit fallback/404 JSON handler — API routes never fall through to Laravel's default HTML error page.

---

## 13. Error Handling System

- Centralize exception handling in `bootstrap/app.php` (Laravel 11+) or `app/Exceptions/Handler.php` (older versions) — map domain exceptions to consistent JSON error responses (§3/§6 shape), not ad hoc `try/catch` formatting per controller.
- Define custom domain exceptions (`InsufficientStockException`, `PaymentFailedException`) extending a base `DomainException` — don't rely on generic `Exception` with string-matching to determine handling.
- Validation errors are auto-formatted by Form Requests into `422` responses with field-level messages — don't manually catch `ValidationException` per controller.
- Never leak stack traces, internal file paths, or raw exception messages to clients in production (`APP_DEBUG=false` enforced in prod config); log full detail server-side (§14) and return a sanitized, user-safe message.
- Retry/fallback for external service calls (payment gateways, third-party APIs) uses explicit retry logic (e.g. `Http::retry()`) with backoff and a defined failure path — not a bare unhandled exception on first failure.

---

## 14. Logging & Monitoring

- Use Laravel's logging channels (`config/logging.php`) with structured, contextual logs (`Log::info('order.created', ['order_id' => $id])`) — not bare string messages without context.
- Integrate an error-tracking service (e.g. Sentry, Bugsnag) for exception capture in staging/production, configured via `config/services.php`.
- Track key application metrics (queue length, failed jobs, slow queries) — enable `DB::listen()`-based slow query logging in non-local environments if not already covered by APM tooling.
- Never log sensitive data (passwords, tokens, full card numbers, PII beyond what's necessary) — scrub/redact before logging (aligns with §16).
- Failed queue jobs go to the `failed_jobs` table and are alerted on, not silently dropped — configure `--tries`, backoff, and a `failed()` handler per job where appropriate.

---

## 15. Performance & Optimization

- Use **queued jobs** for anything not required synchronously (emails, exports, webhooks, image processing) — never block the request cycle for slow work.
- Cache configuration, routes, and views in production (`php artisan config:cache`, `route:cache`, `view:cache`) as part of the deploy process.
- Use eager loading and `select()`-scoped queries to avoid over-fetching columns/relations.
- Chunk large dataset processing (`chunk()`/`lazy()`) instead of loading entire tables into memory.
- Consider Laravel Octane for high-throughput services, but audit for stateful-singleton pitfalls (§7) before adopting.
- Database indexes are added deliberately for columns used in `WHERE`/`ORDER BY`/joins on large tables — verified via query plans (`EXPLAIN`), not guessed.
- Use API Resource `whenLoaded()` to avoid triggering lazy-loaded relations unintentionally in responses.

---

## 16. Security (Backend Scope)

- All input validated via Form Requests — never trust raw `$request->input()` for anything used in a query, file path, or command.
- Use Eloquent/Query Builder parameter binding exclusively — never string-concatenate raw SQL.
- Mass assignment protected via `$fillable`/`$guarded` on every model — no blanket `$guarded = []` in production code without explicit justification.
- File uploads validated for type/size and stored outside the public webroot (or via signed URLs) unless explicitly meant to be public — never trust the client-provided MIME type alone.
- CORS configured explicitly (`config/cors.php`) to allowed origins only — never wildcard `*` in production for authenticated endpoints.
- Secrets (API keys, DB credentials) only in `.env`, never committed, never hardcoded, never logged.
- Enforce HTTPS in production (`URL::forceScheme('https')` or infra-level), and set secure cookie flags (`secure`, `httpOnly`, `sameSite`) for any cookie-based auth.
- Apply the principle of least privilege for DB users, storage credentials, and third-party API keys used by the app.
- Keep dependencies patched — cross-reference with §19.

---

## 17. Feature & Module Isolation Strategy

- Each domain folder (`app/Domain/Order/`, `app/Domain/User/`) is self-contained: its own Models, Actions, DTOs, Events, Listeners, Policies.
- Cross-domain communication happens via **Events** (`OrderCreated` → listened to by `Notification`/`Inventory` domains) rather than one domain directly calling into another's Actions/Models.
- Avoid circular dependencies between domains — if `Order` and `Inventory` need to reference each other constantly, reconsider the boundary.
- Shared, domain-agnostic code (base classes, generic traits, helpers) lives in `app/Support/`, importable by any domain; domains never import from each other's internals directly, only through well-defined Events/published contracts.
- Enforce these boundaries with static analysis rules (e.g. Deptrac, PHPStan custom rules) where feasible, not just code review convention.

---

## 18. Testing System

- Use **Pest** (preferred) or **PHPUnit**. Test types:
  - **Unit tests**: Actions, Services, DTOs, Value Objects — pure logic, no HTTP/DB where avoidable (or minimal, mocked).
  - **Feature tests**: full HTTP request → response cycle per endpoint, including auth/permission edge cases, validation, and success paths.
  - **Policy tests**: authorized and unauthorized cases explicitly, for every Policy method.
- Use model factories (`database/factories/`) for all test data — never hand-crafted raw DB inserts scattered through tests.
- Use `RefreshDatabase`/`DatabaseTransactions` traits to keep test DB state isolated between tests.
- Mock external service calls (payment gateways, third-party APIs) via `Http::fake()` or bound test doubles — tests never hit real third-party services.
- New Actions/Policies/endpoints require accompanying tests before being considered complete; don't generate "production-ready" code without at least feature-test coverage of the happy path and key failure paths.

---

## 19. Dependency Management System

- New Composer packages require justification (why not build it in-house, why this package, maintenance status) before adding — avoid dependency bloat for trivial functionality.
- `composer.lock` is always committed and respected; never regenerate carelessly or mix package managers.
- Pin the Laravel framework and PHP version deliberately; allow caret ranges for low-risk utility packages per team convention.
- Run `composer audit` (or Dependabot/Renovate) regularly; security patches take priority over feature work.
- Framework major-version upgrades are deliberate, planned (following Laravel's upgrade guide), and tested — never a silent side effect of an unrelated change.

---

## 20. Documentation System

- Every Action/Service class has a doc block describing its purpose, inputs, and side effects (especially events dispatched, jobs queued, external calls made).
- API documentation (OpenAPI/Swagger, or Scribe-generated) is kept current with every endpoint change — treat undocumented endpoints as incomplete work.
- Root `README.md` covers: local setup (including `.env` requirements), how to run migrations/seeders, how to run tests, and deployment overview.
- `docs/` (or wiki) covers domain architecture: what each `app/Domain/*` folder owns, key Events and their listeners, and any non-obvious business rules.
- `CONTRIBUTING.md` covers branch/commit conventions, PR expectations, and code style enforcement (Pint/PHPStan) as required checks.
- Documentation updates ship in the same PR as the code change they describe — not deferred as a follow-up.

---

## How Cursor Should Apply These Rules

- When generating a new endpoint: Form Request for validation/authorization (§4, §16) → Action for business logic (§4) → Resource for output shape (§3) → Feature test covering happy path + validation + auth failure (§18).
- When touching money, auth, or permissions, default to the safer, more explicit option (§9, §10, §16) even if it's more verbose — flag any shortcut rather than silently taking it.
- When a request would violate one of these rules (e.g. "just validate inline in the controller" or "put business logic in the model"), briefly flag the tradeoff and offer the compliant alternative rather than silently violating the rule.
- Always check `composer.json` for the actual installed packages (Sanctum vs Passport, Pest vs PHPUnit, presence of `spatie/laravel-permission`, Octane, etc.) before assuming which tool/pattern to use.
