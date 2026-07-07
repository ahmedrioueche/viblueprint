# ViBlueprint — Product Roadmap

> **Plan before you prompt.**

This roadmap turns ViBlueprint from a strong MVP into a daily architecture workspace for AI-assisted developers. Features are grouped into three tiers by **user value**, not technical difficulty.

**North star:** Every shipped feature must help users **plan better**, **build in the right order**, or **use AI more effectively**.

---

## Current state (MVP — shipped)

| Area | Status |
|------|--------|
| Auth (email, GitHub, Google OAuth) | ✅ |
| Onboarding wizard → first blueprint | ✅ |
| Stack-aware blueprint generation (async) | ✅ |
| Architecture graph (Vue Flow, filter, minimap) | ✅ |
| System panel (5 learning dimensions, progress, prompts) | ✅ |
| Project hub (overview, systems, blueprints, settings) | ✅ |
| Blueprint versioning (backend rows; limited UI) | ✅ Partial |
| Workspace UI (sidebar, dark theme, settings) | ✅ |

**Gap:** Value mostly stops inside the browser. Users need export, build order, reuse, and workflow hooks to come back weekly.

---

## Roadmap overview

```text
Tier 1 — Core value loop     │ Weeks 1–6   │ Export, build order, demo, versioning
Tier 2 — Differentiation     │ Weeks 7–14  │ Templates, health score, IDE/GitHub hooks
Tier 3 — Growth & monetize   │ Weeks 15–24 │ Teams, billing, marketplace templates
```

Tiers are sequential in priority, not strict gates — some Tier 2 items can start once Tier 1 export ships.

---

# Tier 1 — Core value loop

**Goal:** Make ViBlueprint indispensable during implementation, not only at project start.

**Success metric:** Users return within 7 days to copy the next prompt or export an updated plan.

---

## 1.1 Export bundle

**Problem:** Users cannot take the blueprint into Cursor/Claude/their repo.

| Deliverable | Description |
|-------------|-------------|
| Markdown export | Project overview + systems in dependency order |
| Prompt pack | All system prompts in one `.md` or `.zip` |
| JSON export | Machine-readable blueprint for tools / future IDE extension |
| Cursor pack (optional v1.1) | `AGENTS.md` or `.cursor/rules` snippet summarizing architecture |

**Backend**

- `GET /api/v1/projects/{id}/export?format=markdown|json|zip`
- Action: `ExportProjectAction` (reads latest blueprint + systems + prompts)

**Frontend**

- Export button on project overview + blueprints page
- Format picker modal (Markdown / JSON / ZIP)

**Acceptance criteria**

- [x] User downloads a ZIP containing `README.md`, `systems/`, and `prompts/`
- [x] Export reflects latest blueprint version
- [x] Works offline after download (no API needed)

**Estimate:** 1–1.5 weeks

---

## 1.2 Continue building (hero workflow)

**Problem:** After onboarding, users land on overview but the “what do I do next?” path is weak.

| Deliverable | Description |
|-------------|-------------|
| Next system CTA | Primary button: “Continue with {System}” |
| Dependency order | Topological sort of systems for suggested build order |
| Blocker warnings | “Implement Auth before API Gateway” |
| One-click prompt | Copy next system’s prompt from overview |
| Progress summary | X of Y systems complete; ring/bar on project card |

**Backend**

- `GET /api/v1/projects/{id}/build-plan` → `{ nextSystem, blockers[], orderedSystems[] }`
- Logic in `GetProjectBuildPlanAction` using graph edges + progress

**Frontend**

- Hero section on `ProjectOverviewPage`
- Optional: sticky “Continue” in project navbar on graph/systems routes

**Acceptance criteria**

- [x] Next system respects dependencies (no leaf blocked by incomplete parent)
- [x] Completed systems are skipped
- [x] Empty state when all systems done (“Blueprint complete”)

**Estimate:** 1 week

---

## 1.3 Demo blueprint (no signup)

**Problem:** New visitors cannot see the graph before registering.

| Deliverable | Description |
|-------------|-------------|
| Public demo route | `/demo` or `/demo/saas` read-only graph |
| Seeded demo project | Backend seeder or static JSON fallback |
| CTA | “Create your own blueprint” → register |

**Backend**

- Demo project flagged `is_demo` or served from static fixture
- Read-only public endpoints (no auth) or frontend-only static graph

**Frontend**

- Demo layout (no sidebar auth required)
- Banner: “This is a sample — sign up to create yours”

**Acceptance criteria**

- [x] Unauthenticated user explores graph + one system panel (read-only)
- [x] No write/export on demo without signup
- [x] Loads in &lt; 2s (static or cached)

**Estimate:** 3–5 days

---

## 1.4 Blueprint version history + diff

**Problem:** Regeneration overwrites mental model; users fear losing work.

| Deliverable | Description |
|-------------|-------------|
| Version list | All blueprints for a project with status + date |
| Compare view | Systems added/removed/changed between two versions |
| Restore (optional v1.1) | Mark older version as “reference” (not full rollback) |

**Backend**

- Extend `GET /projects/{id}/blueprints` with diff endpoint or include diff in compare query
- `CompareBlueprintVersionsAction`

**Frontend**

- `ProjectBlueprintsPage` — version timeline
- Side-by-side or summary diff (systems count, new/removed nodes)

**Acceptance criteria**

- [x] User sees v1 vs v2 diff after regenerate
- [x] Diff names systems and categories, not just IDs

**Estimate:** 1–1.5 weeks

---

### Tier 1 timeline

| Week | Focus |
|------|-------|
| 1 | Export (Markdown + ZIP) |
| 2 | Export (JSON + Cursor pack) + build-plan API |
| 3 | Continue building UI + dependency warnings |
| 4 | Demo blueprint (public) |
| 5–6 | Blueprint version diff UI + polish |

**Tier 1 exit criteria:** A user can sign up, generate a blueprint, export it, and follow “Continue building” through 3+ systems without confusion.

---

# Tier 2 — Differentiation

**Goal:** Features competitors (generic diagram tools, raw ChatGPT) cannot easily copy.

**Success metric:** Users cite ViBlueprint in tweets/posts with export or health score; weekly active projects &gt; 1 per user.

---

## 2.1 Project templates

**Problem:** Blank onboarding is slow; users don’t know what to ask for.

| Template | Stack default | Systems pre-seeded |
|----------|---------------|-------------------|
| SaaS with auth + billing | Laravel + Vue | Auth, API, DB, Stripe, admin |
| Internal admin tool | Laravel + Vue | Auth, CRUD, roles, audit log |
| AI wrapper app | Node + React | Auth, API, LLM gateway, usage metering |
| Marketplace | Nest + React | Users, listings, payments, search |

**Backend**

- `templates` table or config-driven catalog ✅ `config/templates.php`
- `POST /projects/from-template` → skips or shortens onboarding ✅

**Frontend**

- Template gallery on onboarding step 0 or projects “New from template” ✅

**Estimate:** 1.5–2 weeks

---

## 2.2 Implementation paths (per system)

**Problem:** One prompt per system ignores MVP vs production tradeoffs.

| Path | Purpose |
|------|---------|
| Minimal MVP | Smallest working slice |
| Production-ready | Hardening, tests, observability |
| Defer | Mark skipped; show graph badge “planned later” |

**Backend**

- Extend prompts: `GET /systems/{id}/prompts?path=mvp|production` ✅
- Prompt generation job accepts `implementationPath` enum ✅
- Defer system: `POST /systems/{id}/defer` ✅

**Frontend**

- Path selector in system panel before “Generate prompt” ✅
- Defer action + deferred graph badge ✅

**Estimate:** 1 week

---

## 2.3 Architecture health score

**Problem:** Users don’t know if their blueprint is incomplete.

| Signal | Example |
|--------|---------|
| Missing primitives | No auth on a SaaS template |
| Stack mismatch | Laravel project without queue for async jobs |
| Graph structure | Orphan nodes, cycles, no entry system |
| Progress stall | No progress in 14 days |

**Backend**

- `GET /projects/{id}/health` → `{ score, issues[] }` ✅
- Rule engine (no LLM required for v1) ✅

**Frontend**

- Score on project overview + dashboard
- Expandable issue list with links to systems ✅ (overview)

**Estimate:** 1–1.5 weeks

---

## 2.4 GitHub repo linking (read-only v1)

**Problem:** Plan vs reality diverges; graph doesn’t reflect what’s built.

| Deliverable | Description |
|-------------|-------------|
| Connect repo | OAuth scope: read repo metadata |
| Heuristic overlay | Match folder names / README to systems |
| Status on nodes | Not started / in progress / likely done |

**Backend**

- GitHub App or OAuth with `repo` scope ✅
- `POST /projects/{id}/repository` + sync job ✅
- `RepositoryAnalysisAction` (heuristic v1, LLM optional v2) ✅

**Frontend**

- Project settings → link repo ✅
- Graph node badges from sync result ✅

**Estimate:** 2–3 weeks

---

## 2.5 IDE integration (thin v1)

**Problem:** Context switching between browser and editor.

| Deliverable | Description |
|-------------|-------------|
| Deep link | `cursor://` or clipboard with prompt + system context |
| `viblueprint.json` | Standard export schema for tools ✅ (ZIP export) |
| VS Code extension v0 | Open exported folder; sidebar with systems + copy prompt |

**Shipped (partial):** “Copy for editor” in system panel (prompt + learning context). VS Code extension + `cursor://` deep link remain.

**Estimate:** 2 weeks (extension v0 can be separate repo)

---

### Tier 2 timeline

| Week | Focus |
|------|-------|
| 7–8 | Templates (3 templates + from-template flow) |
| 9 | Implementation paths (MVP / production prompts) |
| 10–11 | Health score + dashboard surfacing |
| 12–14 | GitHub link v1 **or** IDE export schema + Cursor deep link |

**Tier 2 exit criteria:** User creates project from template, gets health feedback, exports to editor, optionally sees repo overlay on 1+ nodes.

---

# Tier 3 — Growth & monetization

**Goal:** Sustainable product — teams, sharing, and paid limits.

**Success metric:** Paid conversion, shared project links, &gt;2 projects per paying user.

---

## 3.1 Sharing & collaboration (light)

| Phase | Feature |
|-------|---------|
| 3.1a | Read-only share link (`/share/{token}`) |
| 3.1b | Invite collaborator (owner + editor) |
| 3.1c | Comments on system nodes |

**Backend**

- Project invitations, policies, share tokens
- Realtime optional later; polling OK for v1

**Estimate:** 3–4 weeks total (phased)

---

## 3.2 Billing & plans

| Plan | Limits |
|------|--------|
| Free | 2 projects, Markdown export, 1 template |
| Pro | Unlimited projects, ZIP/Cursor pack, templates, health, GitHub sync |
| Team | Shared workspace, seats, admin |

**Backend**

- Stripe (or Lemon Squeezy) + `subscriptions` table
- Middleware: `EnsureWithinPlanLimits`

**Frontend**

- Upgrade prompts at limit; billing in settings

**Estimate:** 2–3 weeks

---

## 3.3 Template marketplace (optional)

- Community templates (curated submit → review → publish)
- Featured templates on dashboard
- Creator attribution

**Estimate:** 4+ weeks; after templates prove traction in 2.1

---

## 3.4 AI architecture review (premium)

- On-demand LLM review: “Review my blueprint for a B2B SaaS”
- Structured report: gaps, over-engineering, order fixes
- Gated to Pro+

**Estimate:** 1–2 weeks after health score rules exist (LLM augments rules)

---

### Tier 3 timeline

| Week | Focus |
|------|-------|
| 15–17 | Read-only share links + public graph view |
| 18–20 | Collaborator invites + RBAC |
| 21–23 | Stripe billing + plan limits |
| 24+ | Team features, marketplace, AI review |

**Tier 3 exit criteria:** Free user hits limit, upgrades, shares blueprint with cofounder, collaborator copies prompt from shared view.

---

# Cross-cutting work (all tiers)

These run in parallel with feature tiers:

| Track | Items |
|-------|-------|
| **Quality** | E2E: register → onboard → export → continue building |
| **Auth** | Password reset, email verification UI when `EMAIL_ENABLED=true` |
| **Persistence** | Session restore (httpOnly cookie or secure refresh) |
| **Graph** | Save node positions; optional manual layout tweaks (Tier 2+) |
| **Observability** | Error tracking, job failure alerts, AI cost metrics |
| **Docs** | User guide: “First blueprint in 10 minutes” |

---

# Explicitly out of scope (for now)

| Item | Reason |
|------|--------|
| Full structural graph editor | High cost; export + templates cover 80% |
| In-app AI chat | Conflicts with “architect, not another GPT” |
| Mobile-first graph | Desktop dev tool |
| 10+ stacks | Depth beats breadth |
| Real-time multiplayer cursors | Polling + share links sufficient for v1 |
| Architecture validation against code (full) | Start with heuristics (Tier 2.4) |

---

# Priority matrix

| Feature | User value | Effort | Tier | Priority |
|---------|------------|--------|------|----------|
| Export bundle | ⭐⭐⭐⭐⭐ | Medium | 1 | P0 |
| Continue building | ⭐⭐⭐⭐⭐ | Medium | 1 | P0 |
| Demo blueprint | ⭐⭐⭐⭐ | Low | 1 | P0 |
| Version diff | ⭐⭐⭐⭐ | Medium | 1 | P1 |
| Templates | ⭐⭐⭐⭐ | Medium | 2 | P1 |
| Health score | ⭐⭐⭐⭐ | Medium | 2 | P1 |
| Implementation paths | ⭐⭐⭐ | Low | 2 | P2 |
| GitHub linking | ⭐⭐⭐⭐ | High | 2 | P2 |
| IDE extension | ⭐⭐⭐⭐ | High | 2 | P2 |
| Share links | ⭐⭐⭐ | Medium | 3 | P3 |
| Billing | ⭐⭐⭐⭐ | Medium | 3 | P3 |
| Teams | ⭐⭐⭐ | High | 3 | P4 |

---

# Suggested next sprint (if starting tomorrow)

**Sprint goal:** Tier 1.1 + 1.2 foundation

1. `ExportProjectAction` + Markdown/ZIP download
2. `GetProjectBuildPlanAction` + overview “Continue building” CTA
3. Export + continue-building E2E test

**Definition of done:** User completes onboarding, downloads ZIP, clicks through to next system prompt without opening the graph.

---

# References

- Product vision: [`PROJECT.md`](PROJECT.md)
- Backend plan: [`apps/backend/PLAN.md`](apps/backend/PLAN.md)
- Frontend plan: [`apps/web/PLAN.md`](apps/web/PLAN.md)

---

*Last updated: July 2026*
