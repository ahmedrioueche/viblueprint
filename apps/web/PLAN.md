# ViBlueprint Frontend Plan

This plan defines SPA architecture, feature boundaries, routing, API integration, and implementation phases for the MVP in [`PROJECT.md`](../../PROJECT.md), following conventions in [`RULES.md`](RULES.md).

The backend contract lives in [`apps/backend/README.md`](../backend/README.md) and [`apps/backend/docs/architecture.md`](../backend/docs/architecture.md). Backend phases 1–8 are complete (auth, projects, onboarding, blueprint generation, graph exploration).

---

## 1. Goals

The frontend must deliver:

1. **Authentication** — register, login, logout; session restore via `/auth/me`
2. **Onboarding** — multi-step first-run wizard (project details → blueprint generation)
3. **Architecture graph** — central interactive canvas (nodes, edges, pan/zoom, selection)
4. **System learning panel** — five learning dimensions, dependencies, progress, prompts
5. **Project hub** — list projects, open graph, create additional projects, regenerate blueprint
6. **Professional developer-tool UX** — minimal, fast, visual, educational (per `PROJECT.md` design philosophy)

**Core principle:** The graph is the heart of the app. Every other screen exists to get the user to the graph or support exploration from it.

---

## 2. Stack & Conventions

Per [`RULES.md`](RULES.md):

| Layer | Choice |
|-------|--------|
| Framework | Vue 3, `<script setup>`, Composition API, TypeScript |
| Build | Vite |
| Routing | Vue Router (lazy-loaded feature routes) |
| State | Pinia (domain stores) + TanStack Query (server state) |
| i18n | vue-i18n |
| HTTP | Shared API client (`src/shared/api/client.ts`) |
| Styling | Design tokens (CSS variables) + Tailwind mapped to tokens |
| Graph canvas | `@vue-flow/core` (nodes/edges, pan/zoom, selection) |
| Tests | Vitest, Vue Testing Library, MSW, Playwright (critical paths) |

**Structure:** feature-based under `src/features/` — `auth`, `onboarding`, `projects`, `graph`, `systems`. Each feature exposes a barrel `index.ts`.

**Imports:** `@/` alias only. No cross-feature internal imports.

---

## 3. Backend Integration

### 3.1 Base URL & envelope

```env
VITE_API_BASE_URL=http://localhost:8000/api/v1
```

All responses use the backend envelope:

```ts
// Success
{ data: T, meta: Record<string, unknown>, links: Record<string, unknown> }

// Error
{ message: string, errors: Record<string, string[]>, code: string }
```

Normalize errors in the API client before they reach components. Map known `code` values to i18n keys (e.g. `BLUEPRINT_NOT_READY`, `ONBOARDING_ALREADY_COMPLETED`, `EMAIL_NOT_VERIFIED`).

### 3.2 Authentication (Sanctum)

Backend issues a **Bearer token** on register/login (`data.token`). Sanctum also supports stateful SPA cookies (`SANCTUM_STATEFUL_DOMAINS` includes `localhost:5173`).

**MVP decision:** Bearer token held **in memory** in `useAuthStore` (not `localStorage`), sent as `Authorization: Bearer {token}` on every request. Aligns with [`RULES.md`](RULES.md) §16. Session restore: on app boot, if no token → unauthenticated; optional future: cookie-based Sanctum session without explicit token.

Logout: `POST /auth/logout` then clear store.

### 3.3 Post-login routing

`GET /auth/me` returns `onboardingStatus`:

| Value | Redirect |
|-------|----------|
| `required` | `/onboarding` |
| `in_progress` | `/onboarding` (resume step) |
| `completed` | `/projects` or last project graph |

### 3.4 API surface (by feature)

| Feature | Endpoints |
|---------|-----------|
| Auth | `POST /auth/register`, `POST /auth/login`, `POST /auth/logout`, `GET /auth/me` |
| Onboarding | `GET /onboarding`, `PATCH /onboarding`, `POST /onboarding/complete`, `DELETE /onboarding`, `GET /stacks` |
| Projects | `GET /projects`, `POST /projects`, `GET /projects/{id}`, `PUT /projects/{id}`, `DELETE /projects/{id}`, `GET /projects/{id}/graph` |
| Blueprints | `GET /projects/{id}/blueprints`, `POST /projects/{id}/blueprints`, `GET /blueprints/{id}/status` |
| Graph | `GET /blueprints/{id}/graph` (filters: `category`, `progress`) |
| Systems | `GET /systems/{id}`, `PATCH /systems/{id}/progress` |
| Prompts | `GET /systems/{id}/prompts`, `POST /systems/{id}/prompts` |

### 3.5 Shared TypeScript types

Mirror backend camelCase resources in `src/shared/types/`:

```
api.ts          # ApiResponse<T>, ApiError, PaginationMeta
auth.ts         # User, AuthToken, OnboardingStatus
onboarding.ts   # OnboardingState, OnboardingStep, StackOption
project.ts      # Project, ProjectStatus
graph.ts        # ArchitectureGraph, GraphNode, GraphEdge, GraphMeta
blueprint.ts    # BlueprintStatus
system.ts       # SystemDetail, SystemProgress, LearningFields
prompt.ts       # GeneratedPrompt
```

Keep types aligned with backend resources when they change. No duplicate allow-lists for stacks — consume `GET /stacks`.

---

## 4. Information Architecture & Routes

```mermaid
flowchart TD
    landing[Landing / Login] --> auth{Authenticated?}
    auth -->|no| login[Auth pages]
    auth -->|yes| onboard{onboardingStatus}
    onboard -->|required or in_progress| wizard[Onboarding wizard]
    onboard -->|completed| projects[Project list]
    wizard -->|complete 202| generating[Blueprint generating]
    generating -->|poll completed| graph[Project graph]
    projects --> graph
    graph --> panel[System detail panel]
```

### Route table

| Path | Layout | Auth | Feature |
|------|--------|------|---------|
| `/` | `BlankLayout` | — | Redirect to `/login` or `/projects` |
| `/login` | `AuthLayout` | guest | `auth` |
| `/register` | `AuthLayout` | guest | `auth` |
| `/onboarding` | `AppLayout` | ✓ | `onboarding` |
| `/onboarding/generating` | `AppLayout` | ✓ | `onboarding` (poll blueprint) |
| `/projects` | `AppLayout` | ✓ | `projects` |
| `/projects/new` | `AppLayout` | ✓ | `projects` (create form) |
| `/projects/:id` | `AppLayout` | ✓ | Redirect → graph |
| `/projects/:id/graph` | `GraphLayout` | ✓ | `graph` (full-screen canvas) |
| `*` | `BlankLayout` | — | 404 |

**Graph layout:** minimal chrome — top bar (project name, filters, regenerate) + canvas + collapsible right panel for system detail.

### Navigation guards

Global `beforeEach`:

1. `meta.requiresAuth` → redirect `/login` if unauthenticated
2. `meta.guestOnly` → redirect `/projects` if authenticated
3. After auth restore: if `onboardingStatus !== 'completed'` and route not under `/onboarding` → redirect `/onboarding`

---

## 5. Feature Specifications

### 5.1 Auth (`features/auth`)

**Screens:** Login, Register.

**Store:** `useAuthStore` — `user`, `token`, `status`, `onboardingStatus`.

**Flows:**
- Register → store token + user → redirect per `onboardingStatus`
- Login → same
- Boot → no auto-login without token (MVP); future: `/auth/me` with cookie session

**Validation:** client-side required fields; surface backend `errors` inline.

**Out of scope (MVP):** password reset UI, email verification screens (backend supports when `EMAIL_ENABLED=true`; hide until needed).

---

### 5.2 Onboarding (`features/onboarding`)

Maps `PROJECT.md` user flow steps 2–8.

**Wizard steps** (match backend `OnboardingStep`):

| Step | UI | API |
|------|-----|-----|
| `basics` | Project name + application description | `PATCH /onboarding { step: "basics", name, description }` |
| `stacks` | Frontend / backend / database pickers | `PATCH /onboarding { step: "stacks", frontendStack, backendStack, databaseStack }` |
| `features` | Optional feature chips (multi-select) | `PATCH /onboarding { step: "features", optionalFeatures }` |
| `review` | Summary + "Generate blueprint" CTA | `POST /onboarding/complete` → `202` |

**Data:**
- `GET /stacks` on mount for picker labels/descriptions
- `GET /onboarding` on mount for resume state (`currentStep`, `draftProject`, `completedSteps`)

**UX:**
- Step indicator (basics → stacks → features → review)
- Save on "Continue" per step (optimistic UI optional; wait for PATCH response)
- `DELETE /onboarding` — "Start over" with confirmation modal
- On complete: navigate to `/onboarding/generating` with `blueprintId` from response

**Generating screen:**
- Poll `GET /blueprints/{id}/status` every 2s until `completed` or `failed`
- On `completed`: redirect to `/projects/{projectId}/graph`
- On `failed`: `ErrorState` with retry (`POST /projects/{id}/blueprints` or re-run complete)

---

### 5.3 Projects (`features/projects`)

**Project list** (`/projects`):
- `GET /projects` with pagination (`meta.currentPage`, `meta.total`)
- `EmptyState` + CTA → onboarding or create project
- Card: name, stacks summary, created date → click opens graph

**Create additional project** (`/projects/new`):
- Full form (same fields as onboarding) → `POST /projects`
- Then `POST /projects/{id}/blueprints` → generating → graph

**Project actions (from graph top bar):**
- Regenerate blueprint (confirm modal) → `POST /projects/{id}/blueprints`
- Delete project (confirm) → `DELETE /projects/{id}`

---

### 5.4 Architecture graph (`features/graph`) — centerpiece

**Primary data:** `GET /projects/{id}/graph`

**Response states:**

| `data.status` | UI |
|---------------|-----|
| `completed` | Render Vue Flow canvas |
| `generating` | Full-page loading + poll `data.pollUrl` |
| `failed` | `ErrorState` + `statusMessage` + regenerate CTA |
| (404 from API) | `EmptyState` — no blueprint yet |

**Canvas (`GraphCanvas.vue`):**
- Map `data.nodes` → Vue Flow nodes (`position`, `id`, `data: { label, category, progress }`)
- Map `data.edges` → Vue Flow edges (`source`, `target`, `label: relationshipType`)
- Category colors from `meta.categories` + design tokens
- Node visual state: progress badge (`not_started` / `in_progress` / `completed`)
- Selected node: highlight + emit `nodeSelected(id)`
- Neighbor highlight when panel open: use `neighborIds` from system detail

**Interactions (exploration only — no structural editing in MVP):**
- Pan, zoom, fit-view
- Click node → open system panel
- Optional filters in top bar: category, progress → refetch with query params

**Performance:** graphs typically &lt; 30 nodes; virtualization not required for MVP.

---

### 5.5 System detail panel (`features/systems`)

Slide-over or fixed right panel on graph route (not a separate page).

**Data:** `GET /systems/{id}` (TanStack Query, keyed by `systemId`).

**Sections** (match five learning dimensions):

1. What is it? → `what`
2. Why do I need it? → `why`
3. When do I need it? → `when`
4. How does it connect? → `connections` + `dependencies` / `relatedSystems` list (click → select that node on canvas)
5. How can I implement it? → `implementation`

**Progress:**
- Status selector: `not_started` | `in_progress` | `completed`
- Notes field
- `PATCH /systems/{id}/progress` on change (debounced notes)

**Prompts:**
- `POST /systems/{id}/prompts` → show result in copy-friendly code block
- `GET /systems/{id}/prompts` → history list below
- "Copy to clipboard" button (primary CTA for AI-native workflow)

**Context fields:** `projectId`, `blueprintId`, `version`, `neighborIds` — used for canvas sync, not shown to user.

---

## 6. Design System (MVP)

**Aesthetic:** Professional developer tool — dark-first optional, high contrast, restrained color. Graph categories get distinct node border/accent colors.

**Tokens** (`src/assets/tokens.css`):
- Neutral scale, primary accent, semantic colors
- Category: `--color-category-frontend`, `--color-category-backend`, `--color-category-database`, `--color-category-infrastructure`
- Spacing, radius, typography scale

**Base components (Phase 1):** `Button`, `Input`, `Textarea`, `Select`, `Checkbox`, `Badge`, `Skeleton`, `EmptyState`, `ErrorState`, `Spinner`.

**Composite (Phase 2+):** `Modal`, `ConfirmDialog`, `StepIndicator`, `CopyBlock`, `SidePanel`.

**Layouts:**
- `AuthLayout` — centered card
- `AppLayout` — header + main
- `GraphLayout` — full viewport canvas + overlay chrome

---

## 7. Cross-Cutting Concerns

### 7.1 TanStack Query keys

```ts
['auth', 'me']
['onboarding']
['stacks']
['projects', { page, filters }]
['projects', projectId]
['projects', projectId, 'graph', { category, progress }]
['blueprints', blueprintId, 'status']
['systems', systemId]
['systems', systemId, 'prompts']
```

Invalidate on mutations: progress update → graph query; onboarding complete → projects + graph.

### 7.2 Polling

- Blueprint status: `refetchInterval: 2000` while `pending` | `processing`; stop when `completed` | `failed`
- Project graph generating state: poll via `pollUrl` or project graph refetch

### 7.3 i18n

Namespaces: `common`, `auth`, `onboarding`, `projects`, `graph`, `systems`, `errors`.

All user-facing strings via `t()`. Error codes mapped in `errors.json`.

### 7.4 Accessibility

- Graph nodes keyboard-focusable; Enter opens panel
- Panel traps focus when modal; Esc closes panel
- `aria-live` for blueprint generation status and prompt copy confirmation

---

## 8. Implementation Phases

### Phase 1 — Scaffold & foundation

- [ ] Initialize Vite + Vue 3 + TS in `apps/web`
- [ ] ESLint, Prettier, `@/` alias, env typing (`VITE_API_BASE_URL`)
- [ ] Design tokens + Tailwind config
- [ ] API client + error normalization + auth header interceptor
- [ ] TanStack Query plugin, Pinia, vue-i18n, Vue Router shell
- [ ] Layouts: `AuthLayout`, `AppLayout`, `BlankLayout`
- [ ] Base components: Button, Input, Skeleton, EmptyState, ErrorState
- [ ] Shared API types (envelope + auth)

**Exit criteria:** App boots, health check against backend optional, lint/build pass.

---

### Phase 2 — Authentication

- [ ] `useAuthStore` + `features/auth/api.ts`
- [ ] Login + Register pages with validation
- [ ] Navigation guards (`requiresAuth`, `guestOnly`)
- [ ] Boot flow: restore from token if present → `GET /auth/me`
- [ ] Logout
- [ ] Tests: auth store, login form, guard redirects (MSW)

**Exit criteria:** User can register, login, logout; protected routes redirect correctly.

---

### Phase 3 — Onboarding wizard

- [ ] `features/onboarding` — step components (Basics, Stacks, Features, Review)
- [ ] `GET /stacks`, `GET /onboarding`, `PATCH /onboarding`
- [ ] Step indicator + resume from `currentStep`
- [ ] `POST /onboarding/complete` → generating route
- [ ] Poll blueprint status → redirect to graph
- [ ] Handle `ONBOARDING_ALREADY_COMPLETED` (redirect projects)
- [ ] Tests: wizard step progression (MSW)

**Exit criteria:** New user completes onboarding end-to-end and lands on graph (with backend + queue worker running).

---

### Phase 4 — Project list & create

- [ ] Project list with pagination
- [ ] Empty state for new users who completed onboarding
- [ ] Create project form (`POST /projects` + blueprint generation)
- [ ] Delete project with confirmation
- [ ] Tests: list rendering, empty state

**Exit criteria:** Returning user sees projects and can open one.

---

### Phase 5 — Architecture graph (centerpiece)

- [ ] Install `@vue-flow/core` + `@vue-flow/background` + `@vue-flow/controls`
- [ ] `GraphCanvas.vue` — nodes, edges, category styling, progress badges
- [ ] `GET /projects/{id}/graph` with loading/generating/failed states
- [ ] Poll while `status === 'generating'`
- [ ] Top bar: project name, category/progress filters, regenerate
- [ ] Node selection state
- [ ] Fit-view on load; responsive canvas
- [ ] Tests: graph mapper unit tests, generating state component

**Exit criteria:** User sees interactive graph with correct nodes/edges from API.

---

### Phase 6 — System panel, progress & prompts

- [ ] `SystemPanel.vue` — slide-over on graph route
- [ ] Five learning sections + dependency links (navigate graph selection)
- [ ] Progress update + notes
- [ ] Prompt generate + history + copy-to-clipboard
- [ ] Neighbor highlight on canvas when panel open
- [ ] Tests: panel sections, progress PATCH, prompt copy

**Exit criteria:** Full `PROJECT.md` exploration loop works: graph → node → learn → progress → prompt → copy.

---

### Phase 7 — Polish & hardening

- [ ] Light/dark theme toggle (`useTheme`)
- [ ] Global error boundary + toast for transient errors
- [ ] 404 page
- [ ] README: local setup, env vars, dev against backend
- [ ] Playwright E2E: register → onboard → view graph → open system → copy prompt
- [ ] Bundle analysis baseline

**Exit criteria:** MVP demo-ready; E2E passes against local backend.

---

## 9. Environment Variables

```env
# apps/web/.env.development
VITE_API_BASE_URL=http://localhost:8000/api/v1
VITE_APP_NAME=ViBlueprint
```

Production: point `VITE_API_BASE_URL` at deployed API. Backend `FRONTEND_URL` and CORS must match the SPA origin.

---

## 10. Local Development

```bash
# Terminal 1 — backend (from apps/backend)
composer ops:up
php artisan serve
php artisan queue:work --tries=3 --timeout=180

# Terminal 2 — frontend (from apps/web)
npm install
npm run dev
```

Open `http://localhost:5173`. API at `http://localhost:8000/api/v1`.

**Demo login** (when `DEMO_USERS_ENABLED=true`): `demo@viblueprint.test` / `password`.

---

## 11. Testing Strategy

| Type | Tool | Scope |
|------|------|-------|
| Unit | Vitest | Composables, graph mappers, store logic |
| Component | Vitest + Testing Library | Forms, panel, empty/error states |
| API integration | MSW | Feature flows with mocked envelope |
| E2E | Playwright | Register → onboard → graph → system panel |

MSW handlers mirror backend envelope shape. Factory fixtures in `tests/factories/`.

---

## 12. Out of Scope (MVP)

Per `PROJECT.md` future ideas and backend Phase 2–3 graph plans:

- Structural graph editing (add/remove nodes, edges, drag-to-save layout)
- Email verification UI (until `EMAIL_ENABLED` production rollout)
- Password reset
- Team collaboration / RBAC UI (backend is owner-only)
- Repository analysis, GitHub integration, export PDF
- Real-time WebSocket graph updates (polling only)
- Mobile-optimized graph (desktop-first)

---

## 13. Open Decisions

| Decision | Recommendation | Rationale |
|----------|----------------|-----------|
| Auth token storage | In-memory Pinia only (MVP) | RULES §16; backend returns bearer token |
| Graph library | `@vue-flow/core` | Vue-native, matches React Flow patterns |
| System panel | Slide-over on graph route | Keeps graph central; no route change on node click |
| Theme default | Dark-first | Developer-tool aesthetic |
| Pagination | Page/limit (backend default) | Matches `GET /projects` contract today |
| i18n default locale | `en` only MVP | Backend `SetLocaleFromHeader` ready for later |

---

## 14. Success Metrics

The frontend MVP is complete when:

1. A new user can register, complete onboarding, and see a generated architecture graph
2. The graph is the default landing experience after onboarding
3. Clicking a node opens all five learning dimensions plus progress and prompt copy
4. A returning user can list projects, open a graph, filter nodes, and regenerate a blueprint
5. Loading, empty, error, and generating states are handled on every data-driven view
6. All API errors show user-friendly messages with machine-readable `code` support
7. E2E test covers the full happy path against local backend

---

## 15. Backend Alignment Checklist

When implementing each feature, verify against live backend:

- [ ] camelCase field names (`frontendStack`, not `frontend_stack`)
- [ ] API envelope unwrapped in client (`data` only to features)
- [ ] `onboardingStatus` drives post-login redirect
- [ ] Onboarding complete returns `202` with `data.project` + `data.blueprint`
- [ ] Graph `generating` state includes `pollUrl`
- [ ] Blueprint graph returns `409` while pending/processing
- [ ] System detail includes `neighborIds` for canvas highlight
- [ ] Optional features use backend-normalized snake_case in responses (`file_uploads`)

---

*Update this plan and feature READMEs in the same PR as structural changes. Keep types in sync with [`apps/backend`](../backend) resources.*
