# ViBlueprint Backend Architecture

## Domain ownership

| Domain | Responsibility |
|--------|----------------|
| `User` | Registration, login, email verification |
| `Onboarding` | First-run wizard, draft project, stack catalog |
| `Project` | Project CRUD, stack selection |
| `Blueprint` | Architecture generation, systems graph |
| `Progress` | Per-system implementation tracking |
| `Prompt` | AI implementation prompt generation |

## Key flows

### Onboarding (first project)

1. `GET /api/v1/auth/me` includes `onboardingStatus`
2. `GET /api/v1/stacks` returns MVP stack/options for the wizard
3. `PATCH /api/v1/onboarding` saves steps (`basics`, `stacks`, `features`) to a draft project
4. `POST /api/v1/onboarding/complete` activates the project and dispatches `GenerateBlueprintJob`
5. Client polls `GET /api/v1/blueprints/{id}/status`

Draft projects are excluded from `GET /api/v1/projects`. Additional projects use `POST /api/v1/projects` directly.

### Blueprint generation

1. `POST /api/v1/projects/{id}/blueprints` → `RequestBlueprintGenerationAction`
2. `GenerateBlueprintJob` (queue, sync in tests) → `BlueprintGeneratorService`
3. Gemini response parsed by `AiBlueprintResponseParser`
4. `PersistBlueprintSystemsAction` + `SystemGraphBuilder`
5. `BlueprintGenerated` event dispatched
6. Client polls `GET /api/v1/blueprints/{id}/status`

### System progress

1. `GET /api/v1/systems/{id}` returns learning content
2. `PATCH /api/v1/systems/{id}/progress` updates `system_progress`

### Prompt generation

1. `POST /api/v1/systems/{id}/prompts` → `PromptGeneratorService`
2. Context includes project stacks + system learning fields
3. `GET /api/v1/systems/{id}/prompts` returns history

## API contract

- Versioned under `/api/v1`
- Envelope: `{ data, meta, links }`
- Errors: `{ message, errors, code }`
- camelCase JSON fields

## Configuration flags

- `EMAIL_ENABLED` — email verification flow
- `DEMO_USERS_ENABLED` — seed demo accounts
- `AI_*` — Gemini provider settings
