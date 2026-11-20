# Maximus — Recruitment & Job Portal

Production-quality recruitment platform for a recruitment agency. Candidates discover
vacancies, build profiles, upload CVs and apply; the internal recruitment team manages jobs,
candidates, applications, interviews, communications and website content through a secure
admin panel.

**There is no employer portal.** Employers and their vacancies are managed internally by the
recruitment team.

---

## Project Status

| Phase | Description | Status |
|---|---|---|
| 1 | Project analysis & plan approval | Complete |
| 2 | Documentation (this folder) | Complete |
| 3 | Database & backend foundation | Pending approval |
| 4 | Frontend (public site, candidate, admin) | Pending |
| 5 | Functional modules | Pending |
| 6 | Testing & QA | Pending |
| 7 | Deployment | Pending |

---

## Locked Decisions

| Area | Decision |
|---|---|
| Backend | Laravel 12 (PHP 8.2+), Laravel Sanctum (SPA cookie auth) |
| Frontend | React (Vite) + Bootstrap 5, React Router |
| Database | MySQL 8 (XAMPP MariaDB compatible), InnoDB, `utf8mb4` |
| Roles | Super Admin, Recruitment Admin, Content Admin (`spatie/laravel-permission`) |
| Currency / locale | USD, English (schema keeps currency fields flexible) |
| Brand | Royal Blue (`#1D4ED8`) primary + Lime (`#84CC16`) accent |
| Admin URL | `/admin` on the main domain (same origin as the API) |
| Email verification | Required before applying for a job |
| Email | SMTP, queued via database queue, flushed by scheduler, every send logged |
| File storage | CVs on private disk, served only through authorized, streamed downloads |
| SEO | Blade shell with server-injected meta/OG/JSON-LD + React mount; Laravel sitemap/robots |
| Hosting | Shared-hosting compatible; assets built locally; cron-driven scheduler |
| Analytics | Google Analytics 4 + Google Tag Manager (IDs configurable) |

---

## Environment (verified during Phase 1)

| Tool | Version |
|---|---|
| PHP | 8.2.12 |
| Composer | 2.10.3 |
| Node.js | 24.22.1 |
| npm | 11.19.1 |
| Working directory | `C:\xampp\htdocs\job-portal` (greenfield) |

> XAMPP Apache (80) and MySQL (3306) must be started before local development.

---

## Documentation Index

| Document | Purpose |
|---|---|
| [SRS.md](SRS.md) | Software Requirements Specification — actors, functional/non-functional requirements, acceptance criteria |
| [erd.md](erd.md) | Entity Relationship Diagrams and relationship rationale |
| [database-schema.md](database-schema.md) | Complete data dictionary: tables, columns, types, keys, indexes, enums |
| [workflows.md](workflows.md) | Candidate/admin journeys, job lifecycle, application state machine, email triggers, scheduler |
| [modules.md](modules.md) | Module-wise development plan with dependency order and definition of done |
| [api.md](api.md) | REST API v1 specification: conventions, endpoints, payloads, errors |

---

## Repository Layout (target)

```
job-portal/
├─ backend/                  Laravel 12 application
│  ├─ app/
│  │  ├─ Models/             Eloquent models
│  │  ├─ Http/
│  │  │  ├─ Controllers/Api/V1/{Public,Candidate,Admin}
│  │  │  ├─ Requests/        FormRequest validation
│  │  │  ├─ Resources/       API resources
│  │  │  └─ Middleware/
│  │  ├─ Policies/           Authorization policies
│  │  ├─ Services/           Business logic (applications, jobs, CVs, notifications)
│  │  ├─ Mail/               Mailable classes
│  │  └─ Console/Commands/
│  ├─ database/{migrations,seeders,factories}
│  ├─ resources/views/       Blade SEO shells, emails
│  ├─ routes/{api.php,web.php,console.php}
│  └─ storage/app/private/cvs
├─ frontend/                 React SPA (Vite)
│  ├─ src/{api,components,context,hooks,layouts,pages,routes,styles,utils}
│  └─ vite.config.js         builds into backend/public/build
└─ docs/                     This documentation set
```

---

## Conventions

### Database
- Tables plural snake_case; pivot tables singular alphabetical (`candidate_skills`).
- Primary keys: `id` `BIGINT UNSIGNED AUTO_INCREMENT`.
- Foreign keys: `<singular>_id` with explicit `ON DELETE` behavior (see schema doc).
- Timestamps on all tables; `softDeletes()` on audit-sensitive tables.
- Status columns are `VARCHAR(32)` with values enforced by PHP enums and CHECK/validation.
- Money: `DECIMAL(12,2)`; dates: `DATE`; datetimes stored in UTC.

### API
- Prefix `/api/v1`; plural resource routes; JSON envelope documented in [api.md](api.md).
- Validation in FormRequests; business rules in Services; thin controllers.
- Policies for every candidate-owned resource.

### Frontend
- Three layout trees: `PublicLayout`, `CandidateLayout`, `AdminLayout`.
- Shared design tokens in `src/styles/_tokens.scss`; no hardcoded colors in components.
- Every list has loading, empty and error states.

### Git
- `main` = stable; feature branches per module.
- Conventional commits: `feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`.

---

## Next Step

Phase 3 — database and backend foundation, after approval of these documents.
