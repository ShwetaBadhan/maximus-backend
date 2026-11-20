# API Specification v1 — Maximus

REST JSON API consumed by the React SPA (public site, candidate dashboard, admin panel).
Base URL: `/api/v1`. All responses `application/json; charset=utf-8`.

---

## 1. Conventions

| Topic | Rule |
|---|---|
| Auth | Laravel Sanctum SPA cookies (same origin). `GET /sanctum/csrf-cookie` before first mutating request |
| CSRF | Send `X-XSRF-TOKEN` header (Axios does automatically) |
| Accept | `Accept: application/json` required |
| Versioning | URL prefix `/api/v1` |
| Naming | snake_case JSON keys; plural resource paths |
| Dates | ISO-8601 UTC (`2026-11-11T09:30:00Z`); display formatting is frontend concern |
| IDs | Integers (BIGINT) |
| Pagination | `?page=&per_page=` (default 15, max 100) with `meta` block |
| Sorting | `?sort=field` / `?sort=-field` (allowlist per endpoint) |
| Filtering | Defined per endpoint; unknown filters ignored |

### Success envelope

```json
{
  "success": true,
  "message": "OK",
  "data": {},
  "meta": {}
}
```

### Error envelope

```json
{
  "success": false,
  "message": "The given data was invalid.",
  "code": "VALIDATION_ERROR",
  "errors": {
    "email": ["The email has already been taken."]
  }
}
```

### Error codes

| HTTP | `code` | Meaning |
|---|---|---|
| 401 | `UNAUTHENTICATED` | Missing/expired session |
| 403 | `FORBIDDEN` | Role/permission denied |
| 403 | `EMAIL_UNVERIFIED` | Verification required for this action |
| 404 | `NOT_FOUND` | Resource missing or not visible |
| 409 | `APPLICATION_EXISTS` | Duplicate active application |
| 422 | `VALIDATION_ERROR` | Field validation failed |
| 422 | `JOB_NOT_OPEN` | Job closed/unpublished/past deadline |
| 422 | `CV_REQUIRED` | No CV available to attach |
| 429 | `RATE_LIMITED` | Throttled; `Retry-After` header set |
| 500 | `SERVER_ERROR` | Unexpected error (no internals leaked) |

---

## 2. Rate Limits

| Scope | Limit |
|---|---|
| Public read | 120 req/min/IP |
| Authenticated API | 240 req/min/user |
| `POST /auth/login` | 5/min per email+IP |
| `POST /auth/register` | 5/hour/IP |
| `POST /auth/forgot-password` | 3/hour/IP |
| `POST /email/verification-notification` | 6/min/user |
| `POST /jobs/{slug}/apply` | 10/hour/user |
| `POST /contact-enquiries` | 3/hour/IP |
| Admin custom email | 30/hour/admin |
| CV upload | 10/hour/user |

---

## 3. Public Endpoints (no auth)

| Method | Path | Description |
|---|---|---|
| GET | `/health` | Liveness check |
| GET | `/settings/public` | Public settings (branding, contact, socials, analytics IDs) |
| GET | `/home` | Homepage payload: sections, featured jobs, latest jobs, testimonials |
| GET | `/pages/{slug}` | Published CMS page (about-us, services, privacy-policy, cookie-policy, terms-and-conditions) |
| GET | `/jobs` | Published job listing with filters |
| GET | `/jobs/facets` | Filter options + counts |
| GET | `/jobs/{slug}` | Job detail (+ increments views) |
| GET | `/jobs/{slug}/similar` | Related jobs (category/industry) |
| GET | `/blog-posts` | Published posts (paginated) |
| GET | `/blog-posts/{slug}` | Post detail |
| GET | `/faqs` | Active FAQs grouped |
| GET | `/testimonials` | Active testimonials |
| GET | `/team-members` | Active team members |
| GET | `/industries` | Active industries |
| GET | `/job-categories` | Active categories (`?industry_id=`) |
| GET | `/employment-types` | Active employment types |
| GET | `/experience-levels` | Active experience levels |
| POST | `/contact-enquiries` | Contact form submission |

**Job listing filters**

`keyword, location, industry_id, job_category_id, experience_level_id, employment_type_id,
salary_min, salary_max, date_posted (24h|7d|30d|all), is_featured, sort (latest|salary_high|
salary_low|deadline), page, per_page`

```json
{
  "success": true,
  "message": "OK",
  "data": [
    {
      "id": 42,
      "title": "Senior Laravel Developer",
      "slug": "senior-laravel-developer",
      "location": "Dubai, UAE",
      "industry": { "id": 3, "name": "Technology" },
      "job_category": { "id": 11, "name": "Software Engineering" },
      "employment_type": { "id": 1, "name": "Full-time" },
      "experience_level": { "id": 4, "name": "Senior" },
      "salary_min": 8000,
      "salary_max": 12000,
      "salary_currency": "USD",
      "salary_period": "month",
      "salary_negotiable": false,
      "is_featured": true,
      "application_deadline": "2026-12-15",
      "published_at": "2026-11-01T08:00:00Z"
    }
  ],
  "meta": { "current_page": 1, "per_page": 15, "total": 128, "last_page": 9 }
}
```

**Job detail** additionally returns description, responsibilities, requirements, benefits, meta and
`application` block for the current candidate when authenticated:

```json
{
  "data": {
    "id": 42,
    "title": "Senior Laravel Developer",
    "description_html": "<p>...</p>",
    "responsibilities_html": "<p>...</p>",
    "requirements_html": "<p>...</p>",
    "benefits_html": "<p>...</p>",
    "meta_title": null,
    "meta_description": "Build and scale our client platforms.",
    "apply_state": {
      "can_apply": true,
      "reason": null,
      "existing_application_id": null
    }
  }
}
```

**Contact submission**

```json
POST /api/v1/contact-enquiries
{
  "name": "Jane Doe",
  "email": "jane@example.com",
  "phone": "+971500000000",
  "subject": "Recruitment enquiry",
  "message": "I would like to discuss hiring support.",
  "website": ""              // honeypot, must be empty
}
```

---

## 4. Authentication Endpoints

| Method | Path | Auth | Description |
|---|---|---|---|
| GET | `/sanctum/csrf-cookie` | — | Bootstrap CSRF cookie |
| POST | `/auth/register` | — | Candidate registration |
| POST | `/auth/login` | — | Session login |
| POST | `/auth/logout` | yes | Session logout |
| GET | `/auth/user` | yes | Current user + roles/permissions + profile summary |
| POST | `/auth/forgot-password` | — | Send reset link |
| POST | `/auth/reset-password` | — | Reset with token |
| POST | `/auth/change-password` | yes | Change password |
| GET | `/email/verify/{id}/{hash}` | signed (web) | Verify email; redirects to SPA |
| POST | `/email/verification-notification` | yes | Resend verification |

**Register**

```json
POST /api/v1/auth/register
{
  "name": "Jane Doe",
  "email": "jane@example.com",
  "mobile": "+971500000000",
  "password": "S3cure!Pass",
  "password_confirmation": "S3cure!Pass",
  "location": "Dubai, UAE",
  "professional_category_id": 11
}
```

Response `201`: user payload + `email_verified: false`; verification email queued.

**Login**

```json
POST /api/v1/auth/login
{ "email": "jane@example.com", "password": "S3cure!Pass", "remember": true }
```

**User payload**

```json
{
  "data": {
    "id": 17,
    "name": "Jane Doe",
    "email": "jane@example.com",
    "email_verified": true,
    "user_type": "candidate",
    "account_status": "active",
    "roles": [],
    "permissions": [],
    "candidate": { "id": 9, "profile_completion": 65, "has_cv": true }
  }
}
```

Admin login uses the same endpoint; `roles` and `permissions` populate for `/admin` guards.

---

## 5. Candidate Endpoints (`auth` + `candidate` + verified where noted)

### Profile & preferences

| Method | Path | Description |
|---|---|---|
| GET | `/candidate/profile` | Full profile incl. all child collections |
| PUT | `/candidate/profile` | Update personal info (+ email change triggers re-verification) |
| GET/PUT | `/candidate/job-preferences` | Read/update preferences |
| GET/PUT | `/candidate/notification-settings` | Read/update preferences |
| GET | `/candidate/dashboard` | Completion, stats, recent applications, notifications |
| GET | `/candidate/recommended-jobs` | Matched jobs (excludes applied) |

### Profile collections

| Method | Path | Description |
|---|---|---|
| GET/POST | `/candidate/educations` | List/create |
| PUT/DELETE | `/candidate/educations/{id}` | Update/delete |
| GET/POST | `/candidate/experiences` | List/create |
| PUT/DELETE | `/candidate/experiences/{id}` | Update/delete |
| GET/POST | `/candidate/certifications` | List/create |
| PUT/DELETE | `/candidate/certifications/{id}` | Update/delete |
| GET/POST | `/candidate/languages` | List/create |
| PUT/DELETE | `/candidate/languages/{id}` | Update/delete |
| GET/PUT | `/candidate/skills` | List / bulk sync (`skills: [{skill_id, proficiency}]`) |

### CV management

| Method | Path | Description |
|---|---|---|
| POST | `/candidate/cv` | Upload/replace (multipart `cv`), max 5 MB, PDF/DOC/DOCX |
| DELETE | `/candidate/cv` | Delete stored CV |
| GET | `/candidate/cv/download` | Download own CV (streamed, private) |

```json
POST /api/v1/candidate/cv
Content-Type: multipart/form-data
cv: <file>
```

Validation: `mimes:pdf,doc,docx`, `max:5120`, magic-byte check, filename sanitized.

### Applications & jobs

| Method | Path | Description |
|---|---|---|
| POST | `/jobs/{slug}/apply` | Apply (verified + CV required) |
| GET | `/candidate/applications` | List with status filters + pagination |
| GET | `/candidate/applications/{id}` | Detail + status history |
| POST | `/candidate/applications/{id}/withdraw` | Withdraw (pre-terminal) |
| GET/POST | `/candidate/saved-jobs` | List / save (`job_id`) |
| DELETE | `/candidate/saved-jobs/{job}` | Unsave |
| GET/POST | `/candidate/job-alerts` | List/create |
| PUT/DELETE | `/candidate/job-alerts/{id}` | Update/delete |
| GET | `/candidate/notifications` | List (+ `unread_count` in meta) |
| POST | `/candidate/notifications/{id}/read` | Mark read |
| POST | `/candidate/notifications/read-all` | Mark all read |
| DELETE | `/candidate/account` | Request account deletion (confirm password) |

**Apply**

```json
POST /api/v1/jobs/senior-laravel-developer/apply
{
  "cover_letter": "I have 7 years of experience...",
  "additional_information": "Available immediately.",
  "use_profile_cv": true
}
```

`201` returns application payload. Errors: `EMAIL_UNVERIFIED`, `CV_REQUIRED`,
`APPLICATION_EXISTS`, `JOB_NOT_OPEN`.

**Application detail**

```json
{
  "data": {
    "id": 501,
    "job": { "id": 42, "title": "Senior Laravel Developer", "slug": "senior-laravel-developer" },
    "status": "shortlisted",
    "status_updated_at": "2026-11-09T10:15:00Z",
    "created_at": "2026-11-02T12:00:00Z",
    "history": [
      { "from_status": null, "to_status": "applied", "note": null, "created_at": "2026-11-02T12:00:00Z" },
      { "from_status": "applied", "to_status": "under_review", "note": null, "created_at": "2026-11-04T09:00:00Z" },
      { "from_status": "under_review", "to_status": "shortlisted", "note": "Strong profile", "created_at": "2026-11-09T10:15:00Z" }
    ]
  }
}
```

---

## 6. Admin Endpoints

All admin endpoints require `auth` + `user_type=admin` + the listed permission. Super Admin bypasses.

### Dashboard

| Method | Path | Permission | Description |
|---|---|---|---|
| GET | `/admin/dashboard` | `dashboard.view` | KPIs + recent activity (role-aware) |
| GET | `/admin/dashboard/charts` | `dashboard.view` | `?range=7d|30d|90d` time series + breakdowns |

```json
{
  "data": {
    "kpis": {
      "total_candidates": 1284,
      "new_candidates": 46,
      "active_jobs": 37,
      "total_applications": 3820,
      "shortlisted": 214,
      "scheduled_interviews": 18,
      "selected": 63
    },
    "recent_activity": [
      { "type": "application_created", "message": "Jane Doe applied for Senior Laravel Developer", "at": "2026-11-11T08:14:00Z" }
    ]
  }
}
```

### Jobs

| Method | Path | Permission | Description |
|---|---|---|---|
| GET | `/admin/jobs` | `jobs.view` | List (`status, keyword, category, featured, deadline_from/to`) |
| POST | `/admin/jobs` | `jobs.manage` | Create (draft by default) |
| GET | `/admin/jobs/{id}` | `jobs.view` | Detail |
| PUT | `/admin/jobs/{id}` | `jobs.manage` | Update |
| DELETE | `/admin/jobs/{id}` | `jobs.manage` | Soft delete |
| POST | `/admin/jobs/{id}/publish` | `jobs.manage` | Publish now |
| POST | `/admin/jobs/{id}/unpublish` | `jobs.manage` | Back to draft |
| POST | `/admin/jobs/{id}/schedule` | `jobs.manage` | `{ "scheduled_at": "..." }` |
| POST | `/admin/jobs/{id}/feature` | `jobs.manage` | `{ "is_featured": true, "featured_until": "..." }` |
| POST | `/admin/jobs/{id}/close` | `jobs.manage` | Close vacancy |

**Create job**

```json
POST /api/v1/admin/jobs
{
  "title": "Senior Laravel Developer",
  "industry_id": 3,
  "job_category_id": 11,
  "experience_level_id": 4,
  "employment_type_id": 1,
  "location": "Dubai, UAE",
  "city": "Dubai",
  "country": "United Arab Emirates",
  "description": "<p>...</p>",
  "responsibilities": "<p>...</p>",
  "requirements": "<p>...</p>",
  "benefits": "<p>...</p>",
  "salary_min": 8000,
  "salary_max": 12000,
  "salary_currency": "USD",
  "salary_period": "month",
  "salary_negotiable": false,
  "vacancies_count": 2,
  "application_deadline": "2026-12-15",
  "is_featured": true,
  "meta_title": null,
  "meta_description": "Build and scale our client platforms."
}
```

HTML fields are sanitized server-side; response returns the sanitized HTML.

### Companies

| Method | Path | Permission | Description |
|---|---|---|---|
| GET | `/admin/companies` | `companies.view` or `jobs.view` | Filters `search, status, industry_id`; returns industries and job counts |
| GET | `/admin/companies/options` | `companies.view`, `jobs.view`, `jobs.create` or `jobs.edit` | Searchable options labelled `MARKETING-ID \| Name` |
| POST | `/admin/companies` | `companies.create` or `companies.view` | Create company |
| GET | `/admin/companies/{id}` | `companies.view` or `jobs.view` | Detail + industries + associated jobs |
| PUT | `/admin/companies/{id}` | `companies.edit` or `companies.view` | Update company |
| POST | `/admin/companies/{id}/update` | `companies.edit` or `companies.view` | Multipart update (same payload as PUT) |
| DELETE | `/admin/companies/{id}` | `companies.delete` | Soft-delete company |

```json
POST /api/v1/admin/companies
{
  "name": "Acme Holdings",
  "industry_ids": [1, 4],
  "short_introduction": "A trusted regional employer with 250 words maximum.",
  "status": "active"
}
```

`industry_ids[]` replaces the full industry set. Send `industry_ids_present=1` with an empty set to
clear all industries (required for multipart updates). `short_introduction` is limited to 250 words
and is shown on public job cards/details.

### Candidates

| Method | Path | Permission | Description |
|---|---|---|---|
| GET | `/admin/candidates` | `candidates.view` | Search `q`, filter `category_id, city, verified, has_cv, archived, status`, sort |
| GET | `/admin/candidates/{id}` | `candidates.view` | Profile + applications + notes + CV metadata |
| PUT | `/admin/candidates/{id}` | `candidates.manage` | Update candidate info |
| POST | `/admin/candidates/{id}/archive` | `candidates.manage` | Archive |
| POST | `/admin/candidates/{id}/unarchive` | `candidates.manage` | Unarchive |
| POST | `/admin/candidates/{id}/suspend` | `candidates.manage` | Suspend account |
| POST | `/admin/candidates/{id}/activate` | `candidates.manage` | Reactivate |
| GET | `/admin/candidates/{id}/cv/download` | `candidates.view` | Streamed CV download (audited) |
| GET | `/admin/candidates/{id}/notes` | `candidates.notes` | List notes |
| POST | `/admin/candidates/{id}/notes` | `candidates.notes` | Add note |
| DELETE | `/admin/candidates/{id}/notes/{note}` | `candidates.notes` | Delete note |

### Applications

| Method | Path | Permission | Description |
|---|---|---|---|
| GET | `/admin/applications` | `applications.view` | Filters `job_id, status, q, date_from, date_to, category_id` |
| GET | `/admin/applications/{id}` | `applications.view` | Detail + history + CV meta |
| GET | `/admin/applications/{id}/cv/download` | `applications.view` | Snapshot CV download (audited) |
| POST | `/admin/applications/{id}/status` | `applications.manage` | Transition |
| POST | `/admin/applications/{id}/allow-reapplication` | `applications.manage` | Mark withdrawn → allow new apply |
| POST | `/admin/applications/bulk-status` | `applications.manage` | `{ "ids": [...], "status": "under_review", "note": "..." }` |

**Status transition**

```json
POST /api/v1/admin/applications/501/status
{ "status": "shortlisted", "note": "Strong relevant experience." }
```

Valid transitions are enforced server-side (see [workflows.md](workflows.md)). Response returns
updated application + new history row.

### Interviews

| Method | Path | Permission | Description |
|---|---|---|---|
| GET | `/admin/interviews` | `interviews.view` or `interviews.manage` | Filters `search, status, type, interviewer_user_id, from, to` |
| POST | `/admin/interviews` | `interviews.create` or `interviews.manage` | Schedule a single interview |
| POST | `/admin/interviews/bulk` | `interviews.bulk`, `interviews.create` or `interviews.manage` | Schedule multiple applications at one slot |
| GET | `/admin/interviews/{id}` | `interviews.view` or `interviews.manage` | Detail |
| PUT | `/admin/interviews/{id}` | `interviews.edit` or `interviews.manage` | Update/reschedule |
| POST | `/admin/interviews/{id}/status` | `interviews.edit` or `interviews.manage` | Change status |
| POST | `/admin/interviews/{id}/resend-invitation` | `interviews.edit` or `interviews.manage` | Resend invitation |
| DELETE | `/admin/interviews/{id}` | `interviews.delete` or `interviews.manage` | Delete/cancel |

```json
POST /api/v1/admin/interviews
{
  "application_id": 501,
  "interview_date": "2026-11-18",
  "interview_time": "14:00",
  "duration_minutes": 45,
  "type": "video",
  "interviewer_name": "Sara Ahmed",
  "interviewer_email": "sara@example.com",
  "meeting_link": "https://meet.example.com/abc-defg",
  "notes": "Technical + culture fit.",
  "notify": true
}
```

Interviews receive a unique business ID (`INTV-######`). Scheduling rejects duplicate
application/date/time combinations and overlapping interviewer slots matched by user ID,
case-insensitive email or case-insensitive name. Rescheduling re-runs the same conflict checks and
sends an update email when the invitation email succeeds.

**CSV bulk import**

| Method | Path | Permission | Description |
|---|---|---|---|
| GET | `/admin/interviews/import/template` | `interviews.import`, `interviews.bulk`, `interviews.create` or `interviews.manage` | Download CSV template |
| POST | `/admin/interviews/import/preview` | same as above | Upload up to 5,000 rows / 10 MB; returns token, rows and summary |
| POST | `/admin/interviews/import/validate` | same as above | Revalidate edited rows and removed row numbers |
| POST | `/admin/interviews/import/commit` | same as above | Revalidate and schedule valid rows |
| GET | `/admin/interviews/import/{token}/failures` | same as above | Download failed/skipped rows |
| POST | `/admin/interviews/import/{token}/resend` | same as above | Resend failed invitation emails |

CSV headers:

```text
Candidate ID,Candidate Email,Job ID,Interview Date,Interview Time,Interview Type (Online / Offline),Interviewer Name,Interviewer Email,Meeting Link,Interview Location,Interview Notes
```

Required values: candidate ID, candidate email, job ID, date, time, type and interviewer name.
Candidate IDs accept `CAN-######` or numeric values; job IDs accept `JOB-######` or numeric values.
The candidate email must match the candidate on record. `Online` maps to `video` and requires a
meeting link; `Offline` maps to `in_person` and requires a location.

Preview rows have status `valid|invalid|duplicate|conflict`; summary counts include `total`,
`valid`, `invalid`, `duplicates`, `conflicts` and `ready_to_schedule`. Commit returns `scheduled`,
`failed`, `skipped`, `emails_sent`, `emails_failed`, `emails_skipped`, `batch_id`, `failures` and
`failed_email_interview_ids`. Interviews remain scheduled if the invitation email fails; resend via
the import token endpoint or the single-interview endpoint.

### Communication

| Method | Path | Permission | Description |
|---|---|---|---|
| GET | `/admin/communications/templates` | `communications.send` | Available template keys + variables |
| POST | `/admin/communications/email` | `communications.send` | Custom email (single/bulk) |
| GET | `/admin/email-logs` | `email_logs.view` | Filter by status/recipient/date/template |
| POST | `/admin/email-logs/{id}/resend` | `email_logs.view` | Retry failed send |

```json
POST /api/v1/admin/communications/email
{
  "candidate_ids": [9, 12],
  "subject": "Interview preparation tips",
  "body": "<p>Hello...</p>",
  "transactional": false
}
```

### CMS

| Method | Path | Permission | Description |
|---|---|---|---|
| GET/PUT | `/admin/homepage-sections` | `cms.manage` | Bulk read/update ordered sections |
| GET/POST | `/admin/pages` | `cms.manage` | List/create page |
| GET/PUT/DELETE | `/admin/pages/{id}` | `cms.manage` | Manage page |
| GET/POST | `/admin/blog-posts` | `cms.manage` | List/create post |
| GET/PUT/DELETE | `/admin/blog-posts/{id}` | `cms.manage` | Manage post |
| POST | `/admin/blog-posts/{id}/publish` | `cms.manage` | Publish |
| GET/POST | `/admin/faqs` | `cms.manage` | List/create |
| PUT/DELETE | `/admin/faqs/{id}` | `cms.manage` | Manage |
| GET/POST | `/admin/testimonials` | `cms.manage` | List/create |
| PUT/DELETE | `/admin/testimonials/{id}` | `cms.manage` | Manage |
| GET/POST | `/admin/team-members` | `cms.manage` | List/create |
| PUT/DELETE | `/admin/team-members/{id}` | `cms.manage` | Manage |
| POST | `/admin/media` | `cms.manage` | Image upload (jpeg/png/webp, max 2 MB) |

`GET` variants are also available to Content Admin role via `cms.view`.

### Settings, Enquiries, Admin Users & Audit

| Method | Path | Permission | Description |
|---|---|---|---|
| GET | `/admin/settings` | `settings.manage` | All groups |
| PUT | `/admin/settings/{group}` | `settings.manage` | Update group (`general|contact|social|analytics|seo|jobs`) |
| GET | `/admin/enquiries` | `enquiries.manage` | List/filter by status |
| GET | `/admin/enquiries/{id}` | `enquiries.manage` | Detail |
| PUT | `/admin/enquiries/{id}` | `enquiries.manage` | Update status/handled |
| GET | `/admin/users` | `admins.manage` | Admin users |
| POST | `/admin/users` | `admins.manage` | Create admin |
| PUT | `/admin/users/{id}` | `admins.manage` | Update admin |
| POST | `/admin/users/{id}/roles` | `admins.manage` | Assign roles |
| POST | `/admin/users/{id}/deactivate` | `admins.manage` | Deactivate |
| GET | `/admin/roles` | `admins.manage` | Roles + permissions |
| GET | `/admin/audit-logs` | `admins.manage` | Sensitive action trail |

---

## 7. Validation Summary (key rules)

| Field | Rule |
|---|---|
| `email` | required, email, max 191, unique `users` |
| `password` | required, min 8, confirmed, uncompromised (optional) |
| `mobile` | required, string, max 30, phone pattern |
| `professional_category_id` | required, exists `job_categories` |
| Profile dates | `end_date` after `start_date` unless `is_current` |
| CV | file, mimes pdf/doc/docx, max `cv_max_size_mb` |
| `cover_letter` | nullable, string, max 5000 |
| Job `salary_max` | nullable, `gte:salary_min` |
| `interview_date` | after_or_equal today; time required; link required for video; location for in_person |
| `status` transitions | must be in allowed transition map |
| CMS HTML | sanitized allowlist (no scripts/event handlers) |
| Settings `ga4_measurement_id` / `gtm_container_id` | format `G-...` / `GTM-...` |

---

## 8. Frontend Integration Notes

- Axios base URL `/api/v1`; `withCredentials: true`; `X-Requested-With: XMLHttpRequest`.
- On `401`, clear auth context and redirect to login (preserve intended path).
- On `403 EMAIL_UNVERIFIED`, show verification prompt with resend action.
- On `422`, map `errors` to form fields; toast the top-level message.
- On `429`, honor `Retry-After` and disable submit temporarily.
- Public pages that require SEO metadata also receive it from the Blade shell; the SPA must not
  duplicate `<title>` updates on server-rendered routes (React updates only during client-side
  navigation).
