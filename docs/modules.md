# Module-Wise Development Plan — Maximus

Build order, dependencies and definition of done per module. Each module references requirements
in [SRS.md](SRS.md), tables in [database-schema.md](database-schema.md) and endpoints in
[api.md](api.md).

---

## 1. Principles

- Vertical slices: schema → API → React UI → tests, per module.
- No module is "done" until its API validation, authorization, UI states (loading/empty/error) and
  at least the critical-path tests exist.
- Public site is built on read APIs early (seeded content) so the CMS admin can land later without
  blocking layout work.
- RBAC and audit hooks are added with the first admin-facing module and reused everywhere.

---

## 2. Dependency Graph

```mermaid
flowchart LR
    M0[M0 Scaffold] --> M1[M1 Schema & Seeders]
    M1 --> M2[M2 Auth & RBAC]
    M2 --> M3[M3 Lookups & Jobs]
    M2 --> M12[M12 Email & Notifications]
    M3 --> M4[M4 Public Website]
    M3 --> M6[M6 Job Search & Details]
    M2 --> M5[M5 Candidate Profile & CV]
    M4 --> M6
    M5 --> M7[M7 Applications & Tracking]
    M6 --> M7
    M12 --> M7
    M7 --> M8[M8 Saved Jobs & Alerts]
    M7 --> M9[M9 Admin Dashboard]
    M5 --> M10[M10 Candidate Management]
    M7 --> M11[M11 Applications, Interviews & Comms]
    M7 --> M10
    M1 --> M13[M13 CMS]
    M2 --> M13
    M3 --> M13
    M13 --> M14[M14 Settings, Enquiries & Admin Users]
    M9 --> M14
    M10 --> M11
    M11 --> M9
    M8 --> M15[M15 SEO, Analytics & Hardening]
    M9 --> M15
    M14 --> M15
    M15 --> M16[M16 Testing & QA]
    M16 --> M17[M17 Deployment]
```

---

## 3. Iteration Plan

| Iteration | Modules | Milestone |
|---|---|---|
| 1 | M0, M1, M2 | App boots, schema migrated/seeded, auth + roles working |
| 2 | M3, M12 | Jobs CRUD + email foundation (queued + logged) |
| 3 | M4, M6 | Public site + job search/detail with SEO shells |
| 4 | M5 | Candidate registration-to-profile-to-CV complete |
| 5 | M7 | Apply → confirm → track end-to-end |
| 6 | M8, M9 | Engagement + admin dashboard metrics |
| 7 | M10, M11 | Admin candidate/application/interview operations |
| 8 | M13, M14 | CMS + settings/enquiries/admin user management |
| 9 | M15, M16 | SEO/analytics, security hardening, full QA |
| 10 | M17 | Shared-hosting deployment package |

Each iteration ends with a gate: all listed DoD items checked, no open P1/P2 defects, docs updated.

---

## 4. Module Breakdown

### M0 — Project Scaffolding & Infrastructure
**Phase 3 · Effort S · Depends on nothing**

- Backend: `composer create-project laravel/laravel backend`, install Sanctum,
  spatie/laravel-permission, mews/purifier; configure `.env.example` (DB, mail, filesystems,
  queue=database, cache=database, session=database); storage disks (`cvs` private, `public-assets`);
  base API route file; exception handler JSON contract; rate limiter definitions; security headers
  middleware.
- Frontend: Vite + React scaffold, Bootstrap 5 + SCSS token file (Royal Blue `#1D4ED8`,
  Lime `#84CC16`), axios instance with CSRF, React Router skeleton with three layouts, build
  output into `backend/public/build`.
- DoD: `php artisan serve` + Vite dev proxy work; `/api/v1/health` returns 200; design tokens
  render; `.env.example` documented.

### M1 — Database Schema & Seeders
**Phase 3 · Effort L · Depends on M0**

- Migrations in dependency order for all tables in the data dictionary (including the
  `applications.active_key` generated column and FULLTEXT index).
- Eloquent models with relationships, casts (PHP enums for statuses), scopes (published, active,
  verified) and soft deletes where specified.
- Factories for every domain model; seeders: roles/permissions, super admin, lookups (industries,
  categories, employment types, experience levels, skills), site settings, website pages,
  homepage sections, sample jobs/candidates/applications (dev only).
- DoD: `migrate:fresh --seed` succeeds on MySQL 8/MariaDB; `php artisan db:show` tables match the
  dictionary; model relationship tests pass.

### M2 — Authentication & RBAC
**Phase 3 · Effort M · Depends on M1**

- Sanctum SPA cookie auth (`/sanctum/csrf-cookie`), register/login/logout/session endpoints,
  email verification (signed URLs, resend throttle), password reset, change password,
  suspension enforcement, login throttling, session regeneration.
- Spatie roles/permissions seeded; `Gate::before` super-admin bypass; policies for candidate-owned
  resources; admin role middleware; permission list endpoint for UI guards.
- Frontend: auth context, login/register/verify/forgot/reset pages, protected route wrappers,
  admin role guards, verification banner and apply-gate UX.
- DoD: full auth lifecycle tested; unverified candidate blocked from applying (403
  `EMAIL_UNVERIFIED`); suspended user blocked; admin routes 403 on missing permission.

### M3 — Reference Data & Job Management API
**Phase 3 · Effort L · Depends on M2**

- Lookup CRUD endpoints (industries, categories, employment types, experience levels, skills) with
  admin authorization.
- Job model services: create/update/delete, slug generation, publish/unpublish/feature/schedule/
  close, validation, status transitions, public listing/detail queries, view counter.
- Admin job endpoints + filters; public job endpoints (published-only).
- Frontend (admin): job list with filters, create/edit form (rich text for long fields),
  publish/schedule/feature actions, status badges.
- DoD: lifecycle transitions enforced with history in logs; scheduled publish via scheduler
  command; public endpoints never leak drafts; validation errors field-accurate.

### M4 — Public Website
**Phase 4 · Effort L · Depends on M3**

- Blade SEO shell: route-based meta (title/description/canonical/OG/Twitter), Organization JSON-LD,
  sitemap.xml, robots.txt, GA4/GTM injection (consent-aware), cookie banner.
- React public pages: Home (all scoped sections), About, Services, Job listing shell, Job details,
  Blog list/detail, FAQs, Contact, Privacy, Cookie, Terms, 404/500 states.
- Read APIs: settings/public subset, pages/{slug}, home sections, faqs, testimonials, team, blog.
- DoD: all 13 public routes render responsive; CMS-driven content; meta/OG/JSON-LD validated
  (Rich Results test); sitemap includes published jobs/posts; contact form stores enquiry.

### M5 — Candidate Profile & CV
**Phase 4 · Effort L · Depends on M2**

- APIs: profile read/update, educations/experiences/skills/certifications/languages CRUD, job
  preferences, notification settings, profile completion service, CV upload/replace/delete/download
  (private disk, streamed, authorized), email change re-verification.
- Frontend: candidate dashboard shell + sidebar nav, profile forms with validation, repeatable
  entry editors, CV upload with progress/error states, completion meter.
- DoD: completion percentage matches section weights; CV validation rejects bad type/size/name;
  cross-candidate access returns 403; replacement cleans old file.

### M6 — Job Search & Details
**Phase 4 · Effort M · Depends on M3, M4**

- APIs: filterable/sortable/paginated job listing (keyword FULLTEXT, location, industry, category,
  experience, employment type, salary range, date posted), facets for filter UI, similar jobs.
- Frontend: search bar, filter panel with URL sync, sorting, pagination/infinite states, job cards,
  job detail with apply CTA and structured data.
- DoD: filters combine correctly and are shareable via URL; counts/facets accurate; empty state
  helpful; performance budget met with 10k jobs seeded.

### M7 — Applications & Tracking
**Phase 4 · Effort L · Depends on M5, M6, M12**

- APIs: apply (transactional, verified-only, CV required, deadline/status checks, duplicate guard,
  CV snapshot, history row), candidate application list/detail, withdraw, confirmation payload.
- Frontend: apply modal/page (CV select, cover letter, extra info), confirmation screen,
  My Applications list with status timeline and filters.
- DoD: duplicate apply returns 409; unverified returns 403; deadline/unpublished blocked;
  confirmation email queued + logged; history visible to candidate; no cross-candidate access.

### M8 — Saved Jobs & Job Alerts
**Phase 4 · Effort M · Depends on M7**

- APIs: saved jobs toggle/list, job alerts CRUD, alert matching + digest command, in-app
  notifications list/mark-read, unread count.
- Frontend: save buttons across cards/details, Saved Jobs page, alerts manager, notifications
  center with unread badge.
- DoD: unique save enforced; digest only includes new matches; preferences respected; mark-read
  behavior correct.

### M9 — Admin Dashboard
**Phase 4 · Effort M · Depends on M7, M11 (partial)**

- APIs: KPI aggregates (total/new candidates, active jobs, applications, shortlisted, scheduled
  interviews, selected), time-series charts, status breakdown, recent activity feed; role-aware
  payloads.
- Frontend: admin shell + sidebar, KPI cards, Chart.js charts, activity feed, date-range selector.
- DoD: metrics match seeded fixtures; charts render responsively; Content Admin sees restricted
  metrics; no N+1 on aggregates.

### M10 — Admin Candidate Management
**Phase 5 · Effort M · Depends on M5, M7**

- APIs: candidate list with search/filters/pagination, profile detail (profile + applications +
  notes + CV meta), update candidate, notes CRUD, archive/unarchive, suspend/activate, CV download
  with audit log.
- Frontend: candidate table, filters, detail drawer/page with tabs, notes composer, status actions.
- DoD: search/filter accuracy; archive behavior; notes invisible to candidates; CV download
  audited; permission gate enforced.

### M11 — Admin Applications, Interviews & Communication
**Phase 5 · Effort L · Depends on M7, M12, M10**

- APIs: application list/detail/filter, status transitions with history, allow re-application,
  interview CRUD, custom email send (single/bulk), communication templates listing, email log
  viewer, bulk transitions.
- Frontend: applications inbox, application detail with timeline + actions, interview scheduler
  form, bulk action bar, custom email composer, email log table.
- DoD: every transition writes history and triggers the correct email; interview validations;
  custom email respects preferences/transactional flag; failures visible in logs; permission
  gates enforced.

### M12 — Email & Notification Foundation
**Phase 3–5 · Effort M · Depends on M2**

- Mailables for all templates (Blade email views, branded), queue dispatch, retry policy,
  `email_logs` listener, preference gating, notification classes for in-app events, scheduler
  queue flush command, test mail command.
- DoD: every template renders; logs capture queued/sent/failed; retries recorded; preferences
  honored; SMTP override via env.

### M13 — CMS
**Phase 5 · Effort L · Depends on M1, M2, M3**

- APIs: homepage sections, website pages, blog posts (CRUD + publish), FAQs, testimonials, team
  members, media uploads (images, optimized), HTML sanitization pipeline, public read endpoints.
- Frontend (admin): CMS section editors, rich-text editor, image uploads, reorderable lists,
  publish controls; public pages consume CMS data (M4 integration).
- DoD: sanitized HTML only (XSS probe passes); SEO fields editable; publish states reflected on
  public site; media stored/validated safely.

### M14 — Settings, Enquiries & Admin Users
**Phase 5 · Effort M · Depends on M9, M13**

- APIs: site settings groups (general/contact/social/analytics/seo), enquiry list/status/respond,
  admin user CRUD + role assignment (Super Admin only), audit trail viewer.
- Frontend: settings pages with grouped forms, enquiries inbox, admin user management, role editor.
- DoD: settings changes propagate to public site and analytics; enquiries workflow complete;
  only Super Admin manages admins; role changes audited.

### M15 — SEO, Analytics & Hardening
**Phase 5–6 · Effort M · Depends on M8, M9, M14**

- Finalize sitemap/robots/canonical/OG/JSON-LD coverage; GA4/GTM consent mode end-to-end;
  security headers/CSP tuning; rate-limit tuning; upload limits; audit coverage review; performance
  pass (eager loading, caching, index verification).
- DoD: Lighthouse SEO ≥ 90 on public templates; structured data valid; consent gates analytics;
  security checklist signed off.

### M16 — Testing & QA
**Phase 6 · Effort L · Depends on all**

- Backend feature tests: auth/verification, RBAC matrix, job lifecycle, apply/duplicate/deadline,
  CV upload/download authorization, status transitions, interviews, CMS sanitization, contact spam.
- Frontend manual test matrix: all forms, CRUDs, roles, workflows, uploads, responsive breakpoints,
  cross-browser.
- Email tests against real SMTP (provided credentials).
- DoD: test matrix executed with evidence; P1/P2 defects resolved; regression pass.

### M17 — Deployment
**Phase 7 · Effort M · Depends on M16**

- Build assets locally; package `backend/public` build; `.env` production template; migration and
  seeding runbook; cron setup; storage permissions/symlink notes; HTTPS/HSTS; production security
  checklist; backup/restore instructions; smoke test checklist.
- DoD: clean deploy on shared hosting passes smoke tests (public pages, auth, apply, admin CRUD,
  emails, sitemap).

---

## 5. Definition of Done (global)

A module is complete only when:

1. Migrations/models/relationships match the data dictionary.
2. API endpoints implemented with FormRequest validation, policies, resources and documented
   responses.
3. React UI implemented with loading, empty and error states; responsive; accessible labels/focus.
4. Authorization verified for every role (positive and negative cases).
5. Critical-path automated tests (backend) and manual checklist (frontend) pass.
6. Emails/notifications/logging wired where applicable.
7. No hardcoded records in UI; data comes from APIs.
8. Docs updated if behavior deviates from spec (with an explicit decision note).

## 6. Out-of-Scope Guardrails

- No employer accounts, employer dashboard, employer job posting or employer messaging.
- No online payments, subscriptions or invoicing.
- No candidate-to-candidate or candidate-to-employer messaging.
- No mobile native apps; responsive web only.
