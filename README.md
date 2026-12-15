# QueryPilot AI

An advanced portfolio MVP for natural-language analytics over a MySQL database.

## What is included

- Laravel REST API (Laravel 12-compatible source; create the host app with `laravel new backend`)
- React + TypeScript + Vite frontend
- Sanctum token authentication
- Workspace and database-connection management
- Schema introspection
- AI-assisted natural-language-to-SQL generation through an OpenAI-compatible chat-completions endpoint
- Strict read-only SQL guardrails, dedicated read-only target credentials, row limits and query timeouts
- Query history and execution records
- Dashboard and chart-widget persistence
- Docker Compose for MySQL + Redis
- GitHub Actions CI workflow

> This is a runnable MVP foundation, not a certified database security product. Run it against a disposable/demo database first. Never expose production databases directly to an LLM or the public internet. Use a dedicated least-privilege read-only account, network allowlists, backups, query limits and human review.

## Architecture

React browser -> Laravel API -> MySQL (application metadata)
                           -> Redis queue/cache
                           -> AI provider (SQL proposal only)
                           -> configured read-only analytics database

The LLM never receives database credentials and never executes SQL. Laravel validates the proposed statement and executes it through a separate read-only connection.

## Prerequisites

- PHP 8.2+
- Composer
- Node.js 20+
- MySQL 8+
- Redis (optional for local synchronous mode; recommended)
- An OpenAI-compatible chat-completions endpoint and API key (or leave AI settings blank and use the SQL editor manually)

## 1. Create Laravel host application

```bash
composer create-project laravel/laravel backend
cd backend
php artisan install:api
composer require laravel/sanctum
```

Copy the contents of `backend/` from this repository into the Laravel app, merging directories. Then:

```bash
cp .env.example .env
php artisan key:generate
```

Set `DB_*` to your QueryPilot metadata database. Configure `ANALYTICS_DB_*` separately using a dedicated read-only database account. Do not reuse your app's database credentials.

Run:

```bash
php artisan migrate
php artisan serve
```

## 2. Start infrastructure

From repository root:

```bash
docker compose up -d
```

This starts a local MySQL instance and Redis. Configure backend `.env` accordingly. For a real project, create a second database/schema and a separate read-only account for analytics.

## 3. Start React frontend

```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```

Open the Vite URL (normally http://localhost:5173). Laravel API defaults to http://127.0.0.1:8000/api.

## 4. Configure AI

Set in backend `.env`:

```env
AI_BASE_URL=https://api.openai.com/v1
AI_API_KEY=your_key
AI_MODEL=your_available_model
```

The implementation uses `/chat/completions`. Choose a model available to your provider. Do not commit API keys.

## 5. Configure the analytics database

The initial implementation uses one server-configured analytics connection, not arbitrary user-supplied host credentials. This is intentional for safety and a simpler portfolio MVP.

Set `ANALYTICS_DB_*` in backend `.env`. The target database user should have `SELECT` only on approved views/tables. Prefer creating curated reporting views and exposing only those.

## Demo workflow

1. Register a user.
2. Create a workspace.
3. Configure the server-side analytics database.
4. Refresh schema metadata.
5. Ask: "Show total orders by month".
6. Inspect generated SQL and execute it.
7. Save the result to a dashboard.

## API overview

- `POST /api/register`
- `POST /api/login`
- `POST /api/logout`
- `GET /api/me`
- `GET/POST /api/workspaces`
- `GET /api/workspaces/{workspace}/schema`
- `POST /api/workspaces/{workspace}/schema/refresh`
- `POST /api/workspaces/{workspace}/ask`
- `POST /api/workspaces/{workspace}/queries/{query}/execute`
- `GET /api/workspaces/{workspace}/queries`
- `GET/POST /api/workspaces/{workspace}/dashboards`
- `POST /api/workspaces/{workspace}/dashboards/{dashboard}/widgets`

## Production hardening checklist

- Replace single configured analytics DB with isolated per-tenant connections and a secrets manager.
- Enforce tenant scoping in every query and add policies.
- Add SQL AST parsing (e.g. a maintained MySQL parser) instead of relying only on lexical checks.
- Add database-side statement timeouts, resource groups and per-user quotas.
- Restrict tables/columns through curated views and metadata allowlists.
- Add prompt-injection tests using hostile schema names and data.
- Add audit retention, PII masking, encryption-at-rest and key rotation.
- Add rate limiting, MFA, email verification and password reset.
- Add comprehensive tests and a staging environment.
