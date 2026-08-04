# Bug Report App

A modern, **dependency-free** Object-Oriented PHP bug tracking and report management application built with **Test-Driven Development (TDD)** using **PHPUnit**.

> **Owner & Maintainer:** [iXludaTech](https://github.com/iXludaTech)

---

## Table of Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Running the Application](#running-the-application)
- [Configuration](#configuration)
- [Usage](#usage)
- [JSON REST API](#json-rest-api)
- [Health Check](#health-check)
- [Testing](#testing)
- [Project Structure](#project-structure)
- [Architecture & Design](#architecture--design)
- [Security](#security)
- [License](#license)

---

## Features

**Dashboard & management**
- Create, view, update and delete bug reports (full CRUD).
- Search across emails and messages, filter by **status** and **priority**.
- Sortable table columns (`id`, type, email, status, priority, created/updated at) in ASC/DESC order.
- Pagination with preserved query strings (5–50 results per page).
- Bulk actions: set a new **status** or **delete** a selection of reports at once.
- Export filtered results to **CSV** or **JSON** with one click.

**Insights & activity**
- Dashboard stat cards: total, new, open, resolved, high/critical priority, and reports created **today**.
- Average days a report stays open and the oldest open report (insights sidebar).
- **Recent activity feed** — an audited history of every created / updated / deleted / bulk action.

**Modern UI**
- Bootstrap 5.3.3 responsive layout, Bootstrap Icons, Google Fonts.
- **Dark / light mode** toggle (persisted in `localStorage`).
- Inline edit and delete modals, selected-count feedback, empty-state messaging.

**Anti-abuse & robustness**
- CSRF token protection on every form.
- **Honeypot** spam trap (hidden `company_homepage` field).
- Per-session **rate limiting** on form submissions (configurable window / limit).
- Post/Redirect/Get (PRG) pattern to prevent duplicate submissions.
- JSON **REST API** with optional bearer-token authentication.
- Structured file logging (PSR-3 style levels) and a `/health.php` endpoint.

**Engineering**
- 100% object-oriented PHP, **no runtime dependencies** (Composer is used only for PHPUnit).
- **Test-driven**: 113 tests covering unit and functional behavior.
- Dual database drivers — the query builder supports **PDO** and **MySQLi**.
- PSR-4 autoloading (`App\` → `Src/`, `Tests\` → `Tests/`).

---

## Requirements

| Requirement    | Minimum / Recommended                        |
| -------------- | -------------------------------------------- |
| PHP            | 8.1+ (developed against 8.2)                 |
| Extensions     | `pdo_mysql` or `mysqli`, `curl`, `json`      |
| Database       | MySQL / MariaDB (5.7+ / 10.3+)               |
| Composer       | 2.x (only to install PHPUnit + run scripts)  |
| Web server     | PHP built-in server, Apache or Nginx         |

---

## Installation

Clone the repository and install the dev tooling:

```bash
git clone https://github.com/iXludaTech/php-oop-tdd.git
cd php-oop-tdd
composer install
```

### One-command setup

The installer wires up everything for you — it creates your `.env` file from `.env.example`, creates the application and test databases, imports the schema + seed data, and applies schema updates on upgrades:

```bash
composer run setup          # or: php bin/install.php
```

What `bin/install.php` does:

1. Creates `.env` from `.env.example` when missing (edit DB credentials there if needed).
2. Connects to MySQL using the values in `.env`.
3. Creates the `bug_app` and `bug_app_testing` databases when missing.
4. Imports `store.sql` (schema + 14 seed reports) on a fresh install.
5. Adds the `activities` audit table on existing databases.

### Manual setup (alternative)

If you prefer to do it by hand:

```sql
CREATE DATABASE bug_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE bug_app_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
cp .env.example .env         # then edit DB_HOST / DB_NAME / DB_USERNAME / DB_PASSWORD
mysql -u root -p bug_app < store.sql
mysql -u root -p bug_app_testing < store.sql
```

> **Note:** `.env` contains machine-specific secrets — it is git-ignored and must never be committed.

---

## Running the Application

Use the PHP built-in server (requires PHP on your `PATH`):

```bash
composer run serve           # serves http://127.0.0.1:8000
```

Or directly:

```bash
php -S 127.0.0.1:8000
```

Open **http://127.0.0.1:8000/** in your browser. For production, point Apache/Nginx's document root at the project directory and ensure the PHP files are served by the PHP-FPM/mod_php handler.

---

## Configuration

All runtime configuration lives in **`.env`** (a copy of `.env.example`).

| Variable              | Default              | Description                                                      |
| --------------------- | -------------------- | ---------------------------------------------------------------- |
| `APP_NAME`            | `Bug Tracker`        | Application name shown in the UI.                                |
| `APP_OWNER`           | `iXludaTech`         | Owner name shown in the footer.                                  |
| `APP_OWNER_URL`       | `https://github.com/iXludaTech` | Link target for the owner name.                      |
| `APP_ENV`             | `local`              | Application environment (used for log file naming).              |
| `APP_DEBUG`           | `true`               | When `false`, suppresses detailed error output.                  |
| `APP_TIMEZONE`        | `UTC`                | Timezone used by the application.                                |
| `APP_VERSION`         | `3.0.0`              | Version string surfaced by `health.php`.                         |
| `APP_PER_PAGE`        | `10`                 | Default results per page (clamped 5–50).                         |
| `APP_LOG_PATH`        | `storage/logs`       | Where log files are written.                                     |
| `APP_API_TOKEN`       | *(empty)*            | Bearer token required by the JSON API. Empty = open local access.|
| `APP_SUBMIT_LIMIT`    | `10`                 | Max form submissions per session within the window.              |
| `APP_SUBMIT_WINDOW`   | `60`                 | Rate-limit window in seconds.                                    |
| `APP_RECENT_ACTIVITIES` | `8`                | How many recent activity entries to show.                        |
| `DB_DRIVER`           | `pdo`                | Query-builder driver: `pdo` or `mysqli`.                         |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` | Database server.                                                 |
| `DB_NAME`             | `bug_app`            | Application database.                                            |
| `DB_TEST_NAME`        | `bug_app_testing`    | Isolated database used by the repository tests.                  |
| `DB_USERNAME` / `DB_PASSWORD` | `root` / *(empty)*  | Database credentials.                        |
| `TEST_BASE_URL`       | `http://127.0.0.1:8000` | Base URL of the running server for functional tests.         |

---

## Usage

### Manage bug reports

- **Create** — use the "Add Report" button/form; type, priority, email, link, status and message (min 10 chars) are validated.
- **Edit / Delete** — every table row has actions that open inline Bootstrap modals.
- **Filter** — use the toolbar: search box, status dropdown, priority dropdown, and per-page selector.
- **Sort** — click any sortable column header to toggle ASC/DESC.
- **Bulk actions** — tick the select-all checkbox (or individual rows), pick **Delete selected** or a target status in the **Set status** dropdown, then confirm.
- **Export** — click **CSV** or **JSON** to download the *currently filtered* results as `bug-reports-<timestamp>.csv/.json`.

### Insights

The sidebar shows a **Recent Activity** feed (from the `activities` audit table) and quick stats such as average time-to-resolution and the oldest open report.

---

## JSON REST API

A lightweight JSON API is served from `api/reports.php`. Set `APP_API_TOKEN` in `.env` to require a bearer token; when the token is empty the API is open (local use).

### Authentication

Send the token via the `X-Api-Token` header (or a `token` query parameter):

```http
X-Api-Token: your-token-here
```

### Endpoints

#### `GET /api/reports.php` — list reports

Optional query filters: `search`, `status`, `priority`. Sorted by `created_at DESC`.

```bash
curl http://127.0.0.1:8000/api/reports.php
curl "http://127.0.0.1:8000/api/reports.php?status=open&priority=high&search=player"
```

#### `GET /api/reports.php?id=123` — single report

```bash
curl http://127.0.0.1:8000/api/reports.php?id=1
```

#### `POST /api/reports.php` — create a report

Send a JSON body with `Content-Type: application/json`:

```bash
curl -X POST http://127.0.0.1:8000/api/reports.php \
  -H "Content-Type: application/json" \
  -d '{
    "report_type": "video",
    "email": "qa@example.com",
    "message": "The player freezes on Safari after ~2 minutes.",
    "link": "https://example.com/watch/404",
    "status": "new",
    "priority": "high"
  }'
```

**Response codes**

| Code | Meaning                                              |
| ---- | ---------------------------------------------------- |
| 200  | List or single report returned.                      |
| 201  | Report created (`report` payload returned).          |
| 401  | Missing / invalid API token.                         |
| 404  | Report not found.                                    |
| 405  | Method not allowed.                                  |
| 422  | Validation failed (`errors` map returned).           |
| 503  | Database unavailable.                                |

---

## Health Check

`health.php` returns a JSON status payload used by monitoring and by the functional tests:

```bash
curl http://127.0.0.1:8000/health.php
```

```json
{"status":"ok","app":"3.0.0","environment":"local","time":"2026-08-04T19:10:49+00:00","database":"ok"}
```

---

## Testing

The suite is split into **unit** (no server, uses the `bug_app_testing` database) and **functional** (hits a running web server).

First, start the server (functional tests skip automatically if it is down):

```bash
composer run serve
```

Then run the tests:

```bash
composer test                 # full suite (unit + functional)
composer test:unit            # unit tests only
composer test:functional      # functional tests only
```

Or directly:

```bash
vendor/bin/phpunit --testsuite Unit
vendor/bin/phpunit            # everything
```

With coverage (requires `xdebug` or `pcov`):

```bash
vendor/bin/phpunit --coverage-text
```

> PHPUnit is configured with `failOnWarning` and `failOnRisky`, so the suite stays strict.

---

## Project Structure

```
.
├── api/
│   └── reports.php            # JSON REST API
├── bin/
│   └── install.php            # one-command setup / upgrade
├── Resources/
│   ├── css/styles.css         # theme + dark-mode styles
│   ├── js/scripts.js          # theme toggle, bulk selection UI
│   └── views/                 # index.php, error.php templates
├── Src/
│   ├── Configs/               # app.php, database.php (env-driven)
│   ├── Database/              # PDO/MySQLi connections + query builders
│   ├── Entity/                # BugReport, Activity
│   ├── Exception/             # exception handler + database exception
│   ├── Helpers/               # Env, Config, DbQueryBuilderFactory, HttpClient
│   ├── Http/                  # Request, Response, Validator, Session, Flash,
│   │   │                      # RateLimiter, Paginator, Controllers/
│   ├── Logger/                # PSR-3 style Logger
│   ├── Repository/            # BugReportRepository, ActivityRepository
│   ├── Security/              # Honeypot
│   ├── Support/               # Exporter (CSV/JSON)
│   └── helpers.php            # env() helper (Composer files autoload)
├── Tests/
│   ├── Functional/            # Crud, Homepage, Api, Export, BulkActions
│   └── Unit/                  # entities, repositories, http, helpers, security
├── .env.example               # template for .env
├── composer.json              # PSR-4 autoload + scripts
├── health.php                 # health-check endpoint
├── index.php                  # front controller / bootstrap
├── phpunit.xml
└── store.sql                  # schema + seed data
```

---

## Architecture & Design

- **No runtime dependencies** — everything is hand-rolled OOP: request handling, session, flash messaging, validation, pagination, logging, export, and a query builder with **PDO** and **MySQLi** adapters.
- **Single-responsibility controller** — `BugReportController` owns the dashboard flows; the REST API lives separately in `api/reports.php`.
- **Repository pattern** — data access is isolated behind `BugReportRepository` and `ActivityRepository`.
- **Front controller** — `index.php` handles CSRF, honeypot, rate limiting, then dispatches to the controller and follows the PRG pattern.
- **Dependency injection** — services (logger, session, flash, repositories) are injected into the controller for testability.
- **TDD** — the test suite drives and documents behavior; the repository tests run against an isolated database inside transactions.

---

## Security

- CSRF tokens protect every state-changing form.
- A hidden **honeypot** field traps naive bots silently.
- **Rate limiting** throttles per-session form submissions.
- Prepared statements everywhere via the query builder — no raw SQL injection surface.
- Output is HTML-escaped in the templates.
- API tokens are compared with `hash_equals` to avoid timing attacks.
- `.env` and logs are git-ignored; never expose `APP_API_TOKEN` or DB credentials.

---

## License

This project is open-sourced under the **MIT License** — see [LICENSE.md](LICENSE.md) for details.

© 2026 [iXludaTech](https://github.com/iXludaTech). Built with Object-Oriented PHP, TDD and PHPUnit.
