# Software Requirements Specification (SRS) — Maximus

| Field | Value |
|---|---|
| Product | Maximus — Recruitment & Job Portal |
| Version | 1.0 (Phase 2) |
| Date | 2026-11-11 |
| Status | Approved for implementation planning |
| Related docs | [erd.md](erd.md), [database-schema.md](database-schema.md), [workflows.md](workflows.md), [api.md](api.md) |

---

## 1. Introduction

### 1.1 Purpose
This document specifies the functional and non-functional requirements for Maximus, a
conversion-focused recruitment platform operated by a recruitment agency. It is the primary
reference for implementation, testing and acceptance.

### 1.2 Scope
Maximus consists of:

1. A premium public marketing website (home, about, services, jobs, blog, FAQs, contact, legal).
2. A public job board with advanced search and job detail pages.
3. Candidate accounts: registration, email verification, profile, CV management, job
   applications, tracking, saved jobs, alerts, notifications.
4. An internal admin panel for the recruitment team: dashboards, job management, candidate
   management, application management, interviews, communication, CMS and admin roles.

**Out of scope by design:** employer portal/dashboard, employer self-service, payroll, job
scraping, mobile native apps, multi-language content.

### 1.3 Definitions

| Term | Meaning |
|---|---|
| Candidate | Job seeker with an account and profile |
| Admin | Internal recruitment team member (Super / Recruitment / Content Admin) |
| Vacancy / Job | A position published internally on behalf of an employer |
| Application | A candidate's submission against a specific job |
| CV | Uploaded resume file (PDF, DOC, DOCX) |
| Shortlist | Admin decision to advance a candidate past review |
| Interview | Scheduled event linked to an application |
| CMS | Content management for website pages, blog, FAQs, testimonials, team, settings |

### 1.4 Actors

| Actor | Description | Authentication |
|---|---|---|
| Visitor | Anonymous user browsing public pages/jobs | None |
| Candidate | Registered, email-verified user | Email + password (session) |
| Super Admin | Full access to all modules and admin management | Email + password (session) |
| Recruitment Admin | Jobs, candidates, applications, interviews, communication | Email + password (session) |
| Content Admin | CMS, pages, blog, FAQs, testimonials, team, contact/settings | Email + password (session) |

---

## 2. Overall Description

### 2.1 Product Perspective
Single deployment on shared hosting: Laravel 12 backend serving `/api/v1` JSON plus Blade SEO
shells; React SPA (Vite + Bootstrap 5) mounted into public pages and running the candidate and
admin experiences. MySQL 8 database. SMTP email. GA4 + GTM analytics.

### 2.2 User Classes and Characteristics
- Candidates: career-oriented professionals; mobile-heavy; expect fast search and simple apply flow.
- Recruitment Admins: high-volume operational users; need filtering, bulk visibility and status control.
- Content Admins: non-technical; need safe WYSIWYG editing and publishing workflows.
- Super Admin: configures admins, roles, settings and oversees everything.

### 2.3 Operating Environment
- Browser: latest two versions of Chrome, Edge, Firefox, Safari; responsive from 320px to 4K.
- Server: PHP 8.2+, MySQL 8 / MariaDB 10.6+, Apache or LiteSpeed on shared hosting.
- Network: HTTPS mandatory in production; SMTP outbound required.
- Local: XAMPP (Windows), Vite dev server with proxy to `php artisan serve`.

### 2.4 Design Constraints
- Shared hosting: no Node.js, Redis, long-running queue workers or shell access guaranteed.
- SPA SEO: public pages must expose server-rendered metadata and structured data.
- Private CVs: files must never be publicly addressable.
- Bootstrap 5 is the design system base; premium brand styling layered via SCSS tokens.
- No employer portal.

### 2.5 Assumptions and Dependencies
- SMTP credentials supplied before Phase 6 email testing.
- Production domain and SSL are available at deployment.
- Employer/vacancy data is entered by the recruitment team (no employer API).
- Content (blog, team, testimonials) authored by the agency.
- MySQL supports FULLTEXT indexes on InnoDB (MySQL 5.7+/MariaDB 10.0.5+).

---

## 3. Functional Requirements

Requirement IDs: `FR-<AREA>-<n>`. Every requirement is testable; acceptance criteria are
grouped in Section 5.

### 3.1 Authentication & Accounts (`FR-AUTH`)

| ID | Requirement |
|---|---|
| FR-AUTH-01 | Candidates register with Full Name, Email, Mobile Number, Password, Location, Professional Category. |
| FR-AUTH-02 | Passwords are hashed (bcrypt/argon2id); strength validated (min 8 chars, mixed classes recommended). |
| FR-AUTH-03 | Registration triggers a signed email verification link. |
| FR-AUTH-04 | **Candidates must verify their email before applying for a job.** Unverified candidates can browse, complete profiles and save jobs. |
| FR-AUTH-05 | Verification link is time-limited and single-purpose; resend is rate-limited. |
| FR-AUTH-06 | Login is email + password with remember-me; failed attempts are rate-limited (5/minute/IP+email). |
| FR-AUTH-07 | Logout invalidates the session and regenerates the CSRF token. |
| FR-AUTH-08 | Password reset via emailed, signed, time-limited token; reset invalidates other sessions. |
| FR-AUTH-09 | Password change requires the current password. |
| FR-AUTH-10 | Admins authenticate on `/admin` against the same secure session stack; admin accounts are created only by Super Admin. |
| FR-AUTH-11 | Sessions are secure, HTTP-only, SameSite=Lax, rotated on privilege change. |
| FR-AUTH-12 | Inactive/suspended accounts cannot log in; suspension invalidates sessions. |

### 3.2 Public Website (`FR-PUB`)

| ID | Requirement |
|---|---|
| FR-PUB-01 | Home page renders hero, job search, featured jobs, recruitment services, why choose us, benefits, testimonials, latest jobs, career CTA, enquiry section and footer — all CMS-driven. |
| FR-PUB-02 | Job search from the hero accepts keyword + location + category and deep-links into the job listing with filters applied. |
| FR-PUB-03 | Job listing supports keyword, location, industry, job category, experience, employment type, salary range and date posted filters, sorting and pagination; filters are reflected in the URL. |
| FR-PUB-04 | Job detail shows title, description, responsibilities, requirements, benefits, salary range, location, employment type, experience, category, application deadline and apply CTA; closed jobs show as closed and hide apply. |
| FR-PUB-05 | About, Services, Privacy Policy, Cookie Policy and Terms are editable CMS pages with SEO metadata. |
| FR-PUB-06 | Blog listing and post detail support pagination and SEO metadata. |
| FR-PUB-07 | FAQs render grouped/accordion questions from CMS. |
| FR-PUB-08 | Contact form validates input, applies spam protection and stores an enquiry; success/error feedback is shown. |
| FR-PUB-09 | Cookie consent banner appears until consent is recorded and integrates with GA4 Consent Mode. |
| FR-PUB-10 | Only published jobs/content are publicly visible; drafts and scheduled items never leak. |
| FR-PUB-11 | Structured data: Organization on all pages, JobPosting on job details, BreadcrumbList where applicable. |
| FR-PUB-12 | Dynamic titles, meta descriptions, canonical URLs and Open Graph/Twitter tags per page. |

### 3.3 Candidate Profile (`FR-CAND`)

| ID | Requirement |
|---|---|
| FR-CAND-01 | Profile sections: personal information, education, work experience, skills, certifications, languages, job preferences, expected salary, availability. |
| FR-CAND-02 | Education/experience/certification/language entries support full CRUD with date ranges and "current" flags. |
| FR-CAND-03 | Skills are selected from a master list with proficiency levels. |
| FR-CAND-04 | Profile completion percentage is calculated from defined weights and shown on the dashboard. |
| FR-CAND-05 | Job preferences include preferred category/locations, employment type, minimum salary/currency and availability. |
| FR-CAND-06 | Candidates can update name, email (re-verification if changed), mobile and location. |
| FR-CAND-07 | Validation messages are field-level and human-readable on both client and server. |

### 3.4 CV Management (`FR-CV`)

| ID | Requirement |
|---|---|
| FR-CV-01 | Upload CV (single active CV) in PDF, DOC or DOCX. |
| FR-CV-02 | File size limit is configurable (default 5 MB) and enforced server-side. |
| FR-CV-03 | File type is validated by extension + MIME + magic bytes, not extension alone. |
| FR-CV-04 | CVs are stored on a private disk with randomized filenames; original filename and size are recorded. |
| FR-CV-05 | Candidates may replace and delete their CV; replacement deletes the old file after the new one is stored. |
| FR-CV-06 | Candidates may download their own CV; admins may download CVs of candidates they are authorized to view. |
| FR-CV-07 | Download requests are authorized per-file and never expose a public URL. |
| FR-CV-08 | Applications store a snapshot reference of the CV submitted so later profile CV changes do not alter submitted applications. |

### 3.5 Applications (`FR-APP`)

| ID | Requirement |
|---|---|
| FR-APP-01 | Verified candidates apply using their profile, selecting a CV (current by default), cover letter and optional additional information. |
| FR-APP-02 | **Duplicate applications for the same vacancy are prevented** by a database unique constraint and application-level check. |
| FR-APP-03 | An admin can explicitly permit re-application for a specific candidate/vacancy (previous application is marked withdrawn). |
| FR-APP-04 | Applying is blocked when the job is unpublished/closed or past its deadline. |
| FR-APP-05 | An application confirmation email is sent and recorded in `email_logs`. |
| FR-APP-06 | The candidate sees a confirmation screen with application reference and status. |
| FR-APP-07 | Status lifecycle: Applied → Under Review → Shortlisted → Interview → Selected, with Rejected possible from any non-terminal stage. |
| FR-APP-08 | Every status change writes an `application_status_histories` row (from, to, note, actor, timestamp). |
| FR-APP-09 | Candidates can view their application history and status changes with dates. |
| FR-APP-10 | Candidates can withdraw an application before a terminal state (optional internal status `Withdrawn`). |

### 3.6 Candidate Dashboard (`FR-DASH`)

| ID | Requirement |
|---|---|
| FR-DASH-01 | Dashboard shows profile completion %, recommended jobs, recent applications, application statistics and recent notifications. |
| FR-DASH-02 | Recommended jobs are matched by candidate category/preferences/skills, excluding already-applied jobs, capped and cached briefly. |
| FR-DASH-03 | Application statistics include counts per status. |
| FR-DASH-04 | Sidebar navigation: Dashboard, My Profile, My Applications, Saved Jobs, Notifications, Account Settings. |
| FR-DASH-05 | All dashboard widgets have loading, empty and error states. |

### 3.7 Saved Jobs, Alerts & Notifications (`FR-ENGAGE`)

| ID | Requirement |
|---|---|
| FR-ENGAGE-01 | Candidates can save/unsave jobs; duplicates prevented by unique constraint. |
| FR-ENGAGE-02 | Saved jobs are listed with job status awareness (closed jobs marked). |
| FR-ENGAGE-03 | Candidates can create job alerts from preferences or ad hoc (keyword, location, category, employment type, frequency). |
| FR-ENGAGE-04 | Job alerts are dispatched on a schedule (daily/weekly) to matching, newly published jobs; each alert records `last_notified_at`. |
| FR-ENGAGE-05 | In-app notifications are created for application status changes, interviews and alert digests. |
| FR-ENGAGE-06 | Candidates can list notifications, mark one/all as read; unread count is shown in navigation. |
| FR-ENGAGE-07 | Notification preferences (application updates, interviews, job alerts, marketing) are configurable per candidate. |
| FR-ENGAGE-08 | Email notifications respect candidate preferences except transactional requirements (e.g., verification, password reset). |

### 3.8 Candidate Account Settings (`FR-SET`)

| ID | Requirement |
|---|---|
| FR-SET-01 | Update personal/account fields with re-verification on email change. |
| FR-SET-02 | Change password (current password required) and download nothing else. |
| FR-SET-03 | Manage notification preferences. |
| FR-SET-04 | Deactivate/delete account request (soft-delete/anonymize policy) with confirmation. |

### 3.9 Admin Dashboard (`FR-ADASH`)

| ID | Requirement |
|---|---|
| FR-ADASH-01 | KPI cards: Total Candidates, New Candidates (period), Active Jobs, Total Applications, Shortlisted Candidates, Scheduled Interviews, Selected Candidates. |
| FR-ADASH-02 | Charts: applications over time, applications by status, jobs by status/category (configurable range). |
| FR-ADASH-03 | Recent activity feed: latest applications, status changes, interviews, enquiries. |
| FR-ADASH-04 | Dashboard respects role permissions (Content Admin sees content-only metrics or a restricted view). |

### 3.10 Job Management (`FR-JOB`)

| ID | Requirement |
|---|---|
| FR-JOB-01 | Managers can create, edit, view, soft-delete and restore jobs. |
| FR-JOB-02 | Job fields: title, slug (auto, unique), description, responsibilities, requirements, location, industry, category, experience required, employment type, salary range (min/max/currency/period/negotiable), benefits, application deadline, vacancies count, status. |
| FR-JOB-03 | Actions: publish, unpublish (back to draft), feature/unfeature, schedule publishing at a datetime, close vacancy. |
| FR-JOB-04 | Scheduled jobs auto-publish at the scheduled time; jobs past deadline auto-close (scheduler). |
| FR-JOB-05 | Publishing requires all mandatory fields valid. |
| FR-JOB-06 | Only Recruitment Admin/Super Admin manage jobs; Content Admin has read-only or no access. |
| FR-JOB-07 | Slug uniqueness enforced; SEO metadata overrideable per job. |
| FR-JOB-08 | Company profiles have a unique marketing company ID, one or more industries, contact/address details, status and a short introduction limited to 250 words; job forms select companies by `COMPANY-ID \| Name`. |
| FR-JOB-09 | Public job cards/details show the company logo, marketing ID, name, industries and short introduction without exposing internal contact data. |

### 3.11 Candidate Management (Admin) (`FR-CM`)

| ID | Requirement |
|---|---|
| FR-CM-01 | List all candidates with search (name/email/phone) and filters (category, location, verification, status, archived, CV presence). |
| FR-CM-02 | View full candidate profile, applications, notes and CV metadata. |
| FR-CM-03 | Download CVs with authorization and audit logging. |
| FR-CM-04 | Add internal notes (not visible to candidates). |
| FR-CM-05 | Update candidate information; changes are audited. |
| FR-CM-06 | Archive/unarchive candidates; archived candidates are excluded from default lists but retained. |
| FR-CM-07 | Suspend/activate candidate accounts (blocks login). |
| FR-CM-08 | Candidates never see internal notes or other candidates' data. |

### 3.12 Application Management (Admin) (`FR-AM`)

| ID | Requirement |
|---|---|
| FR-AM-01 | List applications with filters: job, status, date range, category, keyword; sorting and pagination. |
| FR-AM-02 | View application detail with candidate snapshot, CV (download), cover letter, extra info and history timeline. |
| FR-AM-03 | Shortlist, reject (with optional reason), move to interview, select; each writes history and triggers the configured email. |
| FR-AM-04 | Schedule an interview from an application (creates interview + status change + email). |
| FR-AM-05 | Allow re-application for a specific application after explicit confirmation. |
| FR-AM-06 | Bulk status transitions are supported where safe, with per-item history rows. |

### 3.13 Interview Management (`FR-INT`)

| ID | Requirement |
|---|---|
| FR-INT-01 | Interview fields: date, time, duration, type (phone/video/in-person/technical), interviewer(s), meeting link/location, notes, status. |
| FR-INT-02 | Interview statuses: Scheduled, Completed, Cancelled, Rescheduled, No-show. |
| FR-INT-03 | Creating/updating an interview triggers invitation/update emails (per preferences). |
| FR-INT-04 | Interviews are listed globally and per application; upcoming interviews surface on the admin dashboard. |
| FR-INT-05 | Optional reminder can be sent by scheduler (configurable). |
| FR-INT-06 | Interviews have a unique business ID (`INTV-######`) and optional interviewer email; manual, bulk and CSV scheduling share duplicate and interviewer-overlap checks. |
| FR-INT-07 | Admins can upload a CSV (up to 5,000 rows / 10 MB) to preview, edit, revalidate and commit bulk interviews; rows are classified as valid, invalid, duplicate or conflict. |
| FR-INT-08 | CSV imports report scheduled/failed/skipped rows and email outcomes; admins can download failures and resend failed invitations. Scheduling succeeds even if an invitation email fails. |

### 3.14 Candidate Communication (`FR-COMM`)

| ID | Requirement |
|---|---|
| FR-COMM-01 | Automated emails: application confirmation, shortlisting, interview invitation, selection, rejection. |
| FR-COMM-02 | Admins can send custom emails to one or many candidates with template variables and attachments disabled by default. |
| FR-COMM-03 | Every email is logged (recipient, subject, template, status, error, related record). |
| FR-COMM-04 | Sending is queued; failures are retried and visible in admin (email logs). |
| FR-COMM-05 | Candidates can opt out of non-transactional emails via preferences. |

### 3.15 Content Management (`FR-CMS`)

| ID | Requirement |
|---|---|
| FR-CMS-01 | Manage homepage sections (title, subtitle, content, media, CTA, order, active). |
| FR-CMS-02 | Manage static pages (About, Services, Privacy, Cookie, Terms) with slug, title, SEO fields and publish state. |
| FR-CMS-03 | Manage blog posts (title, slug, excerpt, rich body, featured image, status, publish date, SEO). |
| FR-CMS-04 | Manage FAQs (question, answer, group, order, active). |
| FR-CMS-05 | Manage testimonials (name, role/company, quote, photo, rating, order, active). |
| FR-CMS-06 | Manage team members (name, designation, bio, photo, socials, order, active). |
| FR-CMS-07 | Manage site settings (contact email/phone/address/map, social links, logo, footer, GA/GTM IDs). |
| FR-CMS-08 | Rich text content is sanitized server-side before storage/render to prevent XSS. |
| FR-CMS-09 | Content Admin manages CMS; Recruitment Admin has no CMS write access unless granted. |

### 3.16 Enquiries (`FR-ENQ`)

| ID | Requirement |
|---|---|
| FR-ENQ-01 | Contact submissions stored with name, email, phone, subject, message, source, IP hash and status (new/read/responded). |
| FR-ENQ-02 | Admins list, filter and update enquiry status; optional reply opens email composer. |
| FR-ENQ-03 | Rate limiting and honeypot/timestamp spam protection applied. |

### 3.17 Admin Roles & Permissions (`FR-RBAC`)

| ID | Requirement |
|---|---|
| FR-RBAC-01 | Predefined roles: Super Admin, Recruitment Admin, Content Admin. |
| FR-RBAC-02 | Granular permissions per module/action (e.g., `jobs.manage`, `candidates.manage`, `applications.manage`, `interviews.manage`, `cms.manage`, `admins.manage`, `settings.manage`, `enquiries.manage`). |
| FR-RBAC-03 | Middleware + policies + UI route guards enforce permissions on API and navigation. |
| FR-RBAC-04 | Super Admin bypasses checks and manages admin users, roles and assignments. |
| FR-RBAC-05 | Unauthorized requests return 403 with a consistent JSON error. |
| FR-RBAC-06 | Role changes are audited. |

### 3.18 SEO, Analytics & System (`FR-SYS`)

| ID | Requirement |
|---|---|
| FR-SYS-01 | XML sitemap includes published pages, jobs and blog posts; excludes drafts/closed where appropriate. |
| FR-SYS-02 | `robots.txt` disallows admin and private areas, declares sitemap. |
| FR-SYS-03 | Canonical URLs and SEO-friendly slugs for jobs, blog and pages. |
| FR-SYS-04 | GA4 and GTM injected only when configured and consent granted. |
| FR-SYS-05 | Scheduler runs: auto-publish, auto-close, job alerts, interview reminders, queue flush. |
| FR-SYS-06 | Central exception handling returns safe JSON errors without stack traces in production. |
| FR-SYS-07 | Audit trail for sensitive admin actions (status changes, role changes, CV downloads). |
| FR-SYS-08 | Database backups/export instructions documented for shared hosting. |

---

## 4. Non-Functional Requirements

### 4.1 Performance
- Public pages render within 2.0 s on a 4G mobile connection (warm).
- API p95 response < 300 ms for listing endpoints at 10k jobs / 50k applications.
- Listings paginated (default 15–20); no unbounded queries; eager loading everywhere.
- Homepage/featured queries cached (short TTL) and invalidated on content change.

### 4.2 Security
- OWASP Top 10 mitigations: parameterized queries (Eloquent), output escaping, CSRF, authn/authz, SSRF avoidance.
- Password hashing with bcrypt/argon2id; no plaintext secrets.
- Rate limiting: login, register, password reset, contact, apply, email resend, custom emails.
- File uploads: allowlist, size cap, private storage, streamed authorized downloads.
- Security headers: CSP (adapted for GTM), X-Frame-Options, X-Content-Type-Options, Referrer-Policy.
- Least-privilege RBAC; every candidate-owned resource policy-checked.
- CVs and private data never exposed cross-candidate.
- HTTPS enforced in production; HSTS where possible.

### 4.3 Reliability & Availability
- Graceful degradation if SMTP fails (queued, logged, retryable).
- Failed scheduled jobs logged and visible.
- Database transactions around multi-step writes (apply, replace CV, status+interview).
- Target uptime consistent with shared hosting (99.5%).

### 4.4 Usability & Accessibility
- Responsive 320px–4K; touch-friendly controls.
- WCAG 2.1 AA-oriented: contrast, labels, focus states, keyboard navigation, alt text.
- Clear validation, success and error feedback; loading and empty states everywhere.
- Consistent typography/color/spacing via design tokens.

### 4.5 Maintainability
- Laravel conventions; services for business rules; typed models/relationships.
- Reusable React components; centralized API client; no hardcoded records in UI.
- Feature tests for critical flows; documentation kept current.

### 4.6 Compatibility
- PHP 8.2+; MySQL 8/MariaDB 10.6+; modern browsers; shared hosting (Apache/LiteSpeed).
- No Redis/Node/queue worker requirement at runtime.

### 4.7 Privacy & Legal
- Privacy Policy, Cookie Policy, Terms editable via CMS.
- Cookie consent recorded; analytics consent-aware.
- Data minimization; candidate data used only for recruitment purposes.
- Account deletion/anonymization supported per policy.

---

## 5. Acceptance Criteria (Summary)

| Area | Acceptance |
|---|---|
| Auth | Registration, verification gate on apply, login/logout, reset, rate limits, suspension all verified |
| Public site | All pages render CMS data; filters combine correctly; closed jobs hide apply; meta/JSON-LD present |
| Profile | Full CRUD for all sections; completion % accurate; validation messages shown |
| CV | Upload/replace/delete/download works; invalid types/sizes rejected; private access enforced |
| Apply | Verified-only; duplicate blocked; deadline/status enforced; confirmation email + screen; history written |
| Tracking | Status transitions reflected for candidate; full history with dates |
| Dashboard | Widgets accurate; recommendations exclude applied jobs; stats correct |
| Saved/Alerts | Unique saves; alerts dispatch on schedule; notifications and unread counts work |
| Admin RBAC | Each role sees/executes only allowed modules/actions; 403 otherwise |
| Admin modules | Jobs CRUD/publish/schedule/feature/close; candidate search/notes/archive; application filters/transitions; interviews lifecycle |
| Communication | All six email types send, log and respect preferences; custom emails deliver |
| CMS | All content types manageable; sanitized HTML; changes appear on public site |
| SEO/Analytics | Sitemap, robots, canonical, OG, JobPosting/Organization valid; GA/GTM consent-aware |
| Security | Protected CV downloads, CSRF, rate limits, XSS-safe CMS, policy checks verified |
| Deployment | Shared-hosting package installs, migrates, seeds, schedules and serves over HTTPS |

---

## 6. Constraints, Assumptions & Risks

| Type | Item | Impact |
|---|---|---|
| Constraint | Shared hosting without workers/Redis/Node | Queue/scheduler design uses DB + cron; assets prebuilt |
| Constraint | No employer portal | Employer data modeled as internal job fields |
| Assumption | SMTP credentials available before testing | Email tests deferred until provided |
| Risk | Low PHP upload limits on host | Enforce app limits, document host settings |
| Risk | Email deliverability | SPF/DKIM/DMARC setup guidance, logging, retries |
| Risk | SPA SEO | Blade shells with server-injected metadata |

---

## 7. Traceability

Requirements map to modules in [modules.md](modules.md), database entities in
[database-schema.md](database-schema.md), flows in [workflows.md](workflows.md) and endpoints
in [api.md](api.md). Each Phase 6 test case references the requirement IDs above.
