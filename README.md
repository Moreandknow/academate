<div align="center">

<p>
  <strong>English</strong> · <a href="README.id.md">Bahasa Indonesia</a>
</p>

<img src="docs/images/hero-banner.svg" alt="Academate — Academic Workspace & Collaboration Platform" width="100%" />

<br />

[![Laravel 13](https://img.shields.io/badge/Laravel-13.x-4579F5?style=flat-square&logo=laravel&logoColor=white&labelColor=1A1D23)](https://laravel.com)
[![Nuxt 3](https://img.shields.io/badge/Nuxt-3.21-00FFAA?style=flat-square&logo=nuxt&logoColor=00FFAA&labelColor=1A1D23)](https://nuxt.com)
[![Vue 3](https://img.shields.io/badge/Vue-3.5-4579F5?style=flat-square&logo=vuedotjs&logoColor=white&labelColor=1A1D23)](https://vuejs.org)
[![TypeScript](https://img.shields.io/badge/TypeScript-5.8-00BBFF?style=flat-square&logo=typescript&logoColor=white&labelColor=1A1D23)](https://www.typescriptlang.org)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-DecimalChain_UI-9C42F5?style=flat-square&logo=tailwindcss&logoColor=white&labelColor=1A1D23)](https://tailwindcss.com)
[![MySQL 8.0](https://img.shields.io/badge/MySQL-8.0-F59842?style=flat-square&logo=mysql&logoColor=white&labelColor=1A1D23)](https://www.mysql.com)
[![Telegram Bot](https://img.shields.io/badge/Telegram-Bot_Reminders-00BBFF?style=flat-square&logo=telegram&logoColor=white&labelColor=1A1D23)](https://core.telegram.org/bots/api)

<p>
  <a href="#key-features"><strong>Features</strong></a> ·
  <a href="#weighted-kanban-workflow"><strong>Kanban Workflow</strong></a> ·
  <a href="#tech-stack"><strong>Tech Stack</strong></a> ·
  <a href="#system-architecture"><strong>Architecture</strong></a> ·
  <a href="#getting-started"><strong>Getting Started</strong></a>
</p>

</div>

---

**Academate** is an all-in-one academic workspace and student collaboration platform built to unify course classrooms, recurring semester schedules, personal and group assignments, rich Markdown study notes, and automated Telegram reminders—paired with transparent, point-weighted Kanban contribution tracking for group projects.

<p align="center">
  <img src="docs/images/dashboard-preview.png" alt="Academate Dashboard Preview" width="100%" />
</p>

## Key Features

- **Unified Academic Dashboard** — Real-time overview of today's classes, upcoming assignment deadlines, active group progress, recent lecture materials, and instant global search across courses, tasks, files, and notes.
- **Classrooms & Recurring Semester Schedules** — Join courses via invite codes, organize PPT/PDF/link materials, and auto-generate 1–32 weekly recurring meetings with per-session delivery modes (`Offline`, `Online`, `TBD`) and replacement session (`pengganti`) support.
- **Weighted Group Kanban & Contribution Tracking** — Dedicated private workspaces for student teams featuring a 3-stage Kanban board (`To Do`, `In Progress`, `Done`) where completed task weights automatically compute each member's exact contribution percentage.
- **Personal & Group Assignment Tracker** — Track every course assignment and assigned team task in one view with 3-state progress controls, personal work notes, file/link attachments, and deadline filters.
- **TipTap Markdown Notes & Study Checklists** — Distraction-free Markdown editor powered by TipTap with private or classroom-shared visibility, file attachments, and interactive learning target checklists.
- **Automated Telegram Bot Reminders** — One-time `/link ACA-XXXXXX` account pairing for timezone-aware (`WIB`, `WITA`, `WIT`) class alerts and `H-24h` / `H-3h` deadline notifications that automatically stop once a task is marked done.

### Module Gallery

| Classrooms & Delivery Modes | Monthly Calendar & Daily Agenda |
| :--- | :--- |
| ![Classrooms & Recurring Schedules](docs/images/classroom-schedules.png) | ![Calendar & Daily Agenda](docs/images/calendar-agenda.png) |
| Generate semester-long recurring sessions, switch individual meetings between `Offline`, `Online`, and `TBD`, and share course materials. | Filter lectures, lab sessions, replacement classes, and deadlines on an interactive monthly calendar and daily agenda. |

| Unified Assignments Tracker | TipTap Notes & Study Checklists |
| :--- | :--- |
| ![Assignments Tracker](docs/images/assignments-tracker.png) | ![TipTap Markdown Notes](docs/images/notes-tiptap.png) |
| Manage personal course deadlines alongside group tasks with status filters, personal notes, and submission links. | Write structured lecture notes in rich Markdown, attach slides/PDFs, share with classmates, and check off study targets. |

| Instant Global Search | Timezone & Telegram Integration |
| :--- | :--- |
| ![Global Quick Search](docs/images/quick-search.png) | ![Telegram Reminder Settings](docs/images/telegram-reminders.png) |
| Search across enrolled classrooms, uploaded materials, assignments, and shared notes from anywhere in the app. | Configure local timezone (`UTC+7` / `UTC+8` / `UTC+9`) and pair Telegram via short-lived token codes for automated alerts. |

## Weighted Kanban Workflow(.gif)

Group projects often suffer from unclear task ownership and uneven workloads. In **Academate**, every Kanban card carries a point weight (`1–100 pts`). Moving tasks across columns dynamically recalculates completed team points and updates each member's contribution share in real time:

<p align="center">
  <img src="docs/images/kanban-workflow.gif" alt="Weighted Kanban & Real-Time Contribution Calculation" width="100%" />
</p>

## Tech Stack

| Layer | Technologies |
| :--- | :--- |
| **Frontend (`frontend/`)** | Nuxt 3 (SPA mode), Vue 3.5, TypeScript 5.8, Pinia, Tailwind CSS (**DecimalChain UI** dark design system), TipTap 3 Markdown Editor, Lucide Icons |
| **Backend (`backend/`)** | PHP 8.3+, Laravel 13 REST API (`/api/v1`), Laravel Sanctum (token & session auth), Policy-based authorization, Scheduled Artisan workers |
| **Database** | MySQL 8.0 (relational schema, views, triggers, stored procedures) · SQLite supported for zero-config local evaluation & automated test suites |
| **Integrations** | Telegram Bot HTTP API (webhook & local long-polling pairing via `academate:telegram-poll`, automated reminder dispatcher via `academate:send-reminders`) |

## System Architecture

```mermaid
%%{init: {'theme': 'base', 'themeVariables': {'primaryColor': '#1A1D23', 'primaryTextColor': '#FFFFFF', 'primaryBorderColor': '#4579F5', 'lineColor': '#9EA3B5', 'secondaryColor': '#212429', 'tertiaryColor': '#14161A', 'clusterBkg': '#14161A', 'clusterBorder': '#2E323D', 'edgeLabelBackground': '#1A1D23'}}}%%
flowchart LR
    subgraph Client["Client Layer"]
        FE["Nuxt 3 SPA (Vue 3, Pinia, TipTap, Tailwind)"]
    end

    subgraph API["Application Layer (Laravel 13)"]
        REST["REST API (/api/v1 + Sanctum Auth)"]
        SCHED["Scheduler & Artisan Reminder Workers"]
    end

    subgraph Data["Persistence & Storage"]
        DB[("MySQL 8.0 Database")]
        FS["Local / Public File Storage (PPT, PDF)"]
    end

    subgraph External["External Messaging"]
        TG["Telegram Bot API"]
    end

    FE <-->|"JSON over HTTP"| REST
    REST <--> DB
    REST <--> FS
    SCHED <--> DB
    REST <-->|"Webhook / Pairing"| TG
    SCHED -->|"Dispatch Due Alerts"| TG
```

### Monorepo Structure

```text
academate/
├── backend/       # Laravel 13 REST API, Sanctum auth, policies, migrations, seeders & tests
├── frontend/      # Nuxt 3 web client, Pinia stores, TipTap editor & DecimalChain UI components
└── docs/images/   # Brand SVG banners, UI screenshots & workflow animations
```

## Getting Started

### Prerequisites

- **PHP 8.3+** & **Composer**
- **Node.js 20+** & **npm 10+**
- **MySQL 8.0+** *(or SQLite for quick local runs)*

### 1. Backend Setup (`backend/`)

```bash
git clone https://github.com/Moreandknow/academate.git
cd academate/backend

composer install
cp .env.example .env
php artisan key:generate
```

Configure your MySQL credentials in `backend/.env` (`DB_DATABASE=academate`), then run migrations with the demo dataset and start the API server:

```bash
php artisan migrate --seed
php artisan serve
```

> [!TIP]
> To evaluate Academate locally without running a MySQL server, set `DB_CONNECTION=sqlite` (and comment out `DB_DATABASE`) in `backend/.env`, create an empty `backend/database/database.sqlite` file, and run `php artisan migrate --seed`.

### 2. Frontend Setup (`frontend/`)

Open a second terminal and launch the Nuxt 3 development server:

```bash
cd academate/frontend

npm install
cp .env.example .env
npm run dev
```

Open **`http://localhost:3000`** in your browser (`backend` serves the API at `http://localhost:8000/api/v1`).

<details>
<summary><strong>Seeded Demo Accounts (<code>DatabaseSeeder</code>)</strong></summary>

<br />

Running `php artisan migrate --seed` populates realistic courses, recurring schedules, materials, group Kanban tasks, and shared notes. Sign in with any of the accounts below using password `password`:

| Name | Email | Student ID (NIM) | Role in Demo Data |
| :--- | :--- | :--- | :--- |
| **Jennifer Laurent** | `jennifer.laurent@student.ac.id` | `50423612` | Class Owner (`BD-3KA04`) & Group Workspace Leader |
| **Rizky Pratama** | `rizky.pratama@student.ac.id` | `50423819` | Class Owner (`PSD-3KA08`) & Group Member |
| **Aulia Nisa** | `aulia.nisa@student.ac.id` | `50423705` | Student Member |
| **Dimas Wahyu** | `dimas.wahyu@student.ac.id` | `50423911` | Student Member |

</details>

<details>
<summary><strong>Key Environment Variables & Local Telegram Bot Polling</strong></summary>

<br />

| File | Variable | Default / Description |
| :--- | :--- | :--- |
| `backend/.env` | `APP_URL` | `http://localhost:8000` — Laravel API base URL |
| `backend/.env` | `FRONTEND_URL` | `http://localhost:3000` — Nuxt client origin |
| `backend/.env` | `CORS_ALLOWED_ORIGINS` | Comma-separated allowed frontend origins for Sanctum/CORS |
| `backend/.env` | `DB_CONNECTION` | `mysql` (`academate` schema) or `sqlite` |
| `backend/.env` | `TELEGRAM_BOT_TOKEN` | Bot token from `@BotFather` (optional for local UI usage) |
| `backend/.env` | `TELEGRAM_BOT_USERNAME` | Bot handle without `@` (e.g. `AcademateBot`) |
| `frontend/.env` | `NUXT_PUBLIC_API_BASE_URL` | `http://localhost:8000/api/v1` — Target backend API endpoint |

When testing Telegram pairing locally without a public HTTPS webhook URL, run the built-in long-polling and scheduler commands in `backend/`:

```bash
php artisan academate:telegram-poll
php artisan schedule:work
```

</details>

### Verification & Testing

```bash
# Run backend feature & integration tests (backend/)
cd backend && php artisan test

# Run frontend TypeScript type-checking (frontend/)
cd frontend && npm run typecheck
```
