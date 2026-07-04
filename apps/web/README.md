# ViBlueprint Web

Vue 3 SPA for the ViBlueprint architecture planning platform.

## Requirements

- Node.js 20+
- Backend API running at `http://localhost:8000` (see [`apps/backend/README.md`](../backend/README.md))

## Setup

```bash
cd apps/web
cp .env.example .env.development
npm install
npm run dev
```

Open [http://localhost:5173](http://localhost:5173).

## Architecture

- **Feature-based** structure under `src/features/`
- **Modals** — centralized in `src/app/modals/` via `useModalStore` + `AppModalHost` (never scatter modal markup in pages)
- **UI** — reusable base/composite components in `src/shared/components/`
- **Server state** — TanStack Query; **auth** — Pinia `useAuthStore`

See [`PLAN.md`](PLAN.md) and [`RULES.md`](RULES.md).

## Modal usage

```ts
import { useModalStore } from '@/shared/stores/useModalStore'

const modalStore = useModalStore()

// Confirm dialog
const ok = await modalStore.confirm({
  title: 'Delete?',
  message: 'This cannot be undone.',
  variant: 'danger',
})

// Registered modal
modalStore.open('deleteProject', {
  projectName: 'My App',
  onConfirm: async () => { /* ... */ },
})
```

Add new modals to `src/app/modals/modalRegistry.ts` only.

## Scripts

| Command | Description |
|---------|-------------|
| `npm run dev` | Dev server |
| `npm run build` | Production build |
| `npm run typecheck` | TypeScript check |
| `npm test` | Vitest |

## Environment

```env
VITE_API_BASE_URL=http://localhost:8000/api/v1
VITE_APP_NAME=ViBlueprint
```
