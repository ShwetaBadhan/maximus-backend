# Application Workflows — Maximus

Operational flows, state machines and automation rules. Requirement references point to
[SRS.md](SRS.md); endpoints to [api.md](api.md).

---

## 1. Candidate Journey

```mermaid
flowchart TD
    A[Visit public website] --> B[Search or browse jobs]
    B --> C[Open job details]
    C --> D{Registered and verified?}
    D -- No --> E[Register: name, email, mobile, password, location, category]
    E --> F[Verification email sent]
    F --> G[Click signed verification link]
    G --> H[Log in]
    D -- Registered, unverified --> F
    D -- Yes --> H
    H --> I[Complete profile: education, experience, skills, certifications, languages, preferences]
    I --> J[Upload CV]
    J --> K{Apply}
    K -- Blocked until verified and CV present --> G
    K --> L[Select CV, add cover letter and additional information]
    L --> M[Submit application transactionally]
    M --> N[Confirmation screen + confirmation email]
    N --> O[Track application status and history]
    O --> P[Receive interview invitation]
    P --> Q[Receive outcome: selected or rejected]
    B --> R[Save jobs]
    R --> O
    I --> S[Create job alerts]
    S --> T[Receive matching job digests]
```

**Rules**
- Verification is required only for applying; browsing, profile editing and saving jobs remain open.
- A CV is required before the apply form becomes actionable.
- Duplicate applications are blocked at the database level (see section 8).

---

## 2. Admin Journey

```mermaid
flowchart TD
    A[Admin logs in at /admin] --> B[Role-based dashboard with KPIs and charts]
    B --> C[Create job with full details]
    C --> D{Publish now or schedule?}
    D -- Now --> E[Job published]
    D -- Schedule --> F[Scheduler publishes at scheduled time]
    E --> G[Applications arrive]
    F --> G
    G --> H[Review application: profile, CV, cover letter]
    H --> I{Decision}
    I -- Shortlist --> J[Status: Shortlisted + email]
    I -- Reject --> K[Status: Rejected + email]
    J --> L[Schedule interview: date, time, type, interviewer, link, notes]
    L --> M[Status: Interview + invitation email]
    M --> N{Outcome}
    N -- Pass --> O[Status: Selected + email]
    N -- Fail --> K
    O --> P[Close or let vacancy auto-close]
```

`Content Admin` follows a parallel content flow: login → CMS → edit home/pages/blog/FAQs/
testimonials/team/settings → publish → public site updates.

---

## 3. Application Status Machine

```mermaid
stateDiagram-v2
    [*] --> applied
    applied --> under_review: Admin opens review
    applied --> rejected: Not suitable
    under_review --> shortlisted: Shortlist
    under_review --> rejected: Reject with reason
    shortlisted --> interview: Interview scheduled
    shortlisted --> rejected: Reject after shortlist
    interview --> selected: Interview passed
    interview --> rejected: Interview failed
    selected --> [*]
    rejected --> [*]
    applied --> withdrawn: Candidate withdraws
    under_review --> withdrawn: Candidate withdraws
    shortlisted --> withdrawn: Candidate withdraws
    withdrawn --> applied: Admin permits re-application
```

**Transition rules**
- Every transition writes an `application_status_histories` row (`from_status`, `to_status`,
  `note`, `changed_by`).
- `selected` and `rejected` are terminal; only `withdrawn` can be re-opened by explicit admin action.
- Scheduling an interview requires a date/time in the future and valid type-specific fields.
- Status emails are sent per the communication matrix, subject to candidate preferences
  (transactional exceptions: none for status mail — preferences may opt out, except interview
  invitations which remain transactional).
- Bulk transitions are allowed only for non-terminal → non-terminal moves and produce one history
  row per application.

---

## 4. Job Lifecycle

```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> published: Publish now (valid)
    draft --> scheduled: Schedule for future datetime
    scheduled --> published: Scheduler reaches scheduled_at
    scheduled --> draft: Cancel schedule / unpublish
    published --> closed: Close vacancy or deadline reached
    published --> draft: Unpublish
    closed --> draft: Reopen as draft
    published --> archived: Archive
    closed --> archived: Archive
    archived --> [*]
```

**Rules**
- Publishing validates mandatory fields (title, description, responsibilities, requirements,
  location, category, employment type, deadline in future).
- `is_featured` is independent of status; featured jobs appear first while `published` and
  `featured_until` is null or in the future.
- Public visibility requires `status = published` and (`application_deadline` is null or ≥ today).
- Scheduled publish and auto-close run from the scheduler (section 7).
- Deletion is a soft delete; jobs with applications cannot be hard-deleted.

---

## 5. Interview Scheduling (Sequence)

```mermaid
sequenceDiagram
    participant Admin
    participant API as Laravel API
    participant DB as MySQL
    participant Queue as Database Queue
    participant Mail as SMTP
    participant Cand as Candidate

    Admin->>API: POST /interviews or /interviews/bulk (date, time, type, interviewer, link, notes)
    API->>API: Authorize (interviews.create/bulk/manage) + validate
    API->>API: Check duplicates and interviewer overlaps
    API->>DB: Transaction: create interview + status history + set application=interview
    API->>Queue: Queue interview_invitation email
    API-->>Admin: 201 with interview resource + email result
    Queue->>Mail: Scheduler flushes queue
    Mail-->>Cand: Invitation email
    Mail->>DB: Write email_logs (sent/failed)
    Cand->>API: View notification / interview details
```

**Rules**
- Duplicate scheduling is rejected for the same application/date/time while a `scheduled` interview
  exists. Multiple interviews for one application are allowed at different times.
- Interviewer conflicts are rejected when a `scheduled` interview overlaps and matches by user ID,
  case-insensitive interviewer email, or case-insensitive interviewer name. The same checks apply
  across CSV rows before commit.
- The interview is created even if the invitation email fails; show the email failure to the admin
  and allow resend.
- Rescheduling updates the existing row, re-runs conflict checks, and sends `interview_updated` when
  the invitation succeeds.
- `video` requires `meeting_link`; `in_person` requires `location`.
- Scheduler can dispatch a reminder once (`reminder_sent_at` guard) if enabled.

### 5.1 CSV Interview Import

```mermaid
flowchart TD
    A[Download template] --> B[Upload CSV up to 5,000 rows / 10 MB]
    B --> C[Preview: resolve candidate, job and application]
    C --> D{Row issues?}
    D -- Yes --> E[Edit or remove invalid rows]
    E --> F[Revalidate token]
    F --> D
    D -- No --> G[Confirm and optionally notify candidates]
    G --> H[Commit in DB transactions]
    H --> I[Report scheduled, failed, skipped and email results]
    I --> J[Download failures or resend failed invitations]
```

- Accepted headers match the template; headers and BOM are normalised and `;`/tab delimiters are
  detected.
- Candidate IDs accept `CAN-######` or numbers; job IDs accept `JOB-######` or numbers. The CSV
  candidate email must match the candidate user email case-insensitively.
- Preview statuses are `valid`, `invalid`, `duplicate` and `conflict`. Previews are cached for about
  30 minutes and scoped to the uploading admin.
- Commit revalidates against the database, schedules valid rows transactionally, and records
  failures for download. Failed invitation emails do not roll back scheduled interviews.

---

## 6. Email Communication Matrix

| Event | Template key | Trigger | Recipient | Respects preferences |
|---|---|---|---|---|
| Registration verification | `verify_email` | Registration or resend | Candidate | No (transactional) |
| Password reset | `reset_password` | Reset request | User | No (transactional) |
| Application received | `application_received` | Application created | Candidate | No (transactional) |
| Shortlisted | `application_shortlisted` | status → shortlisted | Candidate | Yes (`application_updates`) |
| Interview invitation | `interview_invitation` | Interview created | Candidate | Yes (`interview_updates`) |
| Interview rescheduled/cancelled | `interview_updated` | Interview updated | Candidate | Yes (`interview_updates`) |
| Interview reminder | `interview_reminder` | Scheduler (T-24h) | Candidate | Yes (`interview_updates`) |
| Selected | `application_selected` | status → selected | Candidate | Yes (`application_updates`) |
| Rejected | `application_rejected` | status → rejected | Candidate | Yes (`application_updates`) |
| Job alert digest | `job_alert_digest` | Scheduler daily/weekly | Candidate | Yes (`job_alerts`) |
| Custom admin email | `custom_message` | Admin action | Candidate(s) | Yes unless `transactional` flag |
| Enquiry acknowledgement (optional) | `enquiry_received` | Contact form | Visitor | No |

All sends are queued, logged in `email_logs` with status/error, and retried on failure
(max attempts 3, backoff).

---

## 7. Scheduled Automation

| Command | Frequency | Behavior |
|---|---|---|
| `jobs:publish-scheduled` | Every minute | `scheduled` jobs with `scheduled_at <= now` → `published` |
| `jobs:close-expired` | Hourly | Published jobs past `application_deadline` → `closed` |
| `alerts:dispatch` | Daily (configurable) | Build and send job alert digests to matching candidates |
| `interviews:send-reminders` | Hourly | Interviews in next 24h without `reminder_sent_at` |
| `queue:work --stop-when-empty` | Every minute | Flush database queue on shared hosting |
| `sanctum:prune-expired` | Daily | Housekeeping |

Registration in `routes/console.php` with `withoutOverlapping()`. Shared hosting cron:
`* * * * * cd /path-to-app && php artisan schedule:run >> /dev/null 2>&1`.

---

## 8. Duplicate Application Prevention

1. UI hides/updates the apply button if an active application exists.
2. API checks `applications` for the candidate/job pair (excluding `withdrawn`) before insert.
3. DB-level guard uses a **generated column** so active duplicates are impossible while withdrawn
   history is retained:
   - `active_key TINYINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN status = 'withdrawn' THEN NULL ELSE 1 END) STORED`
   - `UNIQUE(job_id, candidate_id, active_key)`
   - Active rows have `active_key = 1` (unique → only one); withdrawn rows have `NULL`
     (MySQL treats NULLs as distinct → any number of withdrawn rows allowed).
4. Apply flow inside a transaction:
   - Begin transaction.
   - Re-check for an active row; if present return 409 `APPLICATION_EXISTS`.
   - Create application + initial history row + dispatch confirmation email.
   - Commit.
5. Admin "Allow re-application": sets the previous application to `withdrawn`, writes history,
   which frees the unique slot; the candidate may then submit a fresh application.

> This avoids soft-deleting applications (audit history stays intact) and avoids the classic
> NULL-in-unique-index pitfall of `UNIQUE(job_id, candidate_id, deleted_at)`.

---

## 9. Profile Completion Calculation

| Section | Weight |
|---|---|
| Basic personal info (name, phone, location, category) | 15% |
| Summary/headline | 10% |
| At least one education entry | 15% |
| At least one experience entry | 15% |
| At least three skills | 10% |
| CV uploaded | 20% |
| Job preferences | 15% |
**Total: 100%.** Stored as `candidates.profile_completion`, recomputed on profile/CV changes and
exposed on the dashboard. Recommendations show a "complete your profile" prompt below 80%.

---

## 10. Job Alert Digest Flow

```mermaid
flowchart LR
    A[Scheduler: alerts:dispatch] --> B[Load active alerts with preferences]
    B --> C[Match jobs published since last_notified_at]
    C --> D{Matches found?}
    D -- No --> E[Update last_notified_at, no email]
    D -- Yes --> F[Group matches per candidate]
    F --> G[Queue job_alert_digest emails]
    G --> H[Scheduler flushes queue]
    H --> I[Log email_logs]
    I --> J[Candidate clicks through to jobs]
```

Matching uses keyword (FULLTEXT), location, category and employment type; frequency gates
daily vs weekly cadence.

---

## 11. Email Verification Flow

```mermaid
sequenceDiagram
    participant Cand as Candidate
    participant Web as React App
    participant API as Laravel
    participant Mail as SMTP

    Cand->>Web: Register
    Web->>API: POST /auth/register
    API->>API: Create user (unverified) + candidate profile stub
    API->>Mail: Send signed verification link (queued)
    API-->>Web: 201 (logged in, unverified)
    Cand->>API: GET /email/verify/{id}/{hash}?expires&signature (signed URL)
    API->>API: Validate signature + expiry, set email_verified_at
    API-->>Cand: Redirect to /dashboard/verified
    Note over Cand,API: Apply endpoint returns 403 EMAIL_UNVERIFIED until verified
```

Resend endpoint: `POST /email/verification-notification` (throttled 6/min). Changing email clears
`email_verified_at` and triggers re-verification.

---

## 12. Account Suspension / Archive Rules

| Action | Effect |
|---|---|
| Suspend candidate | Login blocked; existing sessions invalidated; applications retained |
| Archive candidate | Hidden from default admin lists; still searchable via archive filter; no login impact |
| Delete candidate (request) | Soft delete + anonymize PII after retention window; CV file removed |
| Delete job | Soft delete; public listing removed; applications/history retained |
| Deactivate admin | Login blocked; audit references preserved (never hard-delete admins) |
