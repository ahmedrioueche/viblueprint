# Local ops (PostgreSQL + Redis)

The backend targets **PostgreSQL** for persistence and **Redis** for cache, sessions, and queues. Use Docker Compose for local infrastructure without installing Postgres/Redis on the host.

## Prerequisites

- PHP 8.3+ with extensions: `pdo_pgsql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`
- Composer
- Docker Desktop (or Docker Engine + Compose plugin)

Redis is accessed via **Predis** (pure PHP) — no `phpredis` PECL extension required.

## Start infrastructure

From `apps/backend`:

```bash
docker compose up -d
```

Services:

| Service   | Purpose              | Host port |
|-----------|----------------------|-----------|
| postgres  | Application database | 5432      |
| redis     | Cache, sessions, queue | 6379    |
| mailpit   | SMTP capture + web UI (email testing) | 1025 / 8025 |

Check health:

```bash
docker compose ps
```

## Application setup

```bash
cp .env.example .env
php artisan key:generate
php artisan migrate
```

Optional demo users:

```bash
# set DEMO_USERS_ENABLED=true in .env first
php artisan db:seed
```

## Run the API

Terminal 1 — HTTP server:

```bash
php artisan serve
```

Terminal 2 — queue worker (required for blueprint generation when `QUEUE_CONNECTION=redis`):

```bash
php artisan queue:work --tries=3 --timeout=180
```

Or use the combined dev script (server + queue + logs + Vite):

```bash
composer dev
```

## Email testing

With Mailpit running and `EMAIL_ENABLED=true`:

```env
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
```

Open [http://localhost:8025](http://localhost:8025) to read captured messages.

## SQLite-only dev (no Docker)

Comment out PostgreSQL vars and use:

```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database
```

Create the file and migrate:

```bash
touch database/database.sqlite
php artisan migrate
```

Blueprint jobs run inline only if `QUEUE_CONNECTION=sync`; with `database` you still need `php artisan queue:work`.

## Tests

PHPUnit forces SQLite in-memory, array cache, and sync queue — no Docker required:

```bash
php artisan test
```

## Composer shortcuts

```bash
composer ops:up      # docker compose up -d
composer ops:down    # docker compose down
composer ops:logs    # docker compose logs -f
```

## Troubleshooting

| Symptom | Fix |
|---------|-----|
| `could not find driver` (pgsql) | Enable `pdo_pgsql` in `php.ini` |
| `Connection refused` on 5432/6379 | Run `docker compose up -d` and wait for healthy status |
| Blueprint stays `pending` | Start `php artisan queue:work` |
| Redis connection error | Confirm `REDIS_CLIENT=predis` and `composer install` (predis package) |
