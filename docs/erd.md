# Entity Relationship Diagrams â€” Maximus

Three diagrams cover the domain: (1) identity, candidate profile and engagement, (2) recruitment
pipeline, (3) content, settings and access control. Attribute lists show key columns only; the
complete data dictionary is in [database-schema.md](database-schema.md).

> All tables use `BIGINT UNSIGNED` surrogate keys, `utf8mb4`, InnoDB and `created_at/updated_at`.
> `UK` = unique key, `FK` = foreign key, `PK` = primary key.

---

## 1. Identity, Candidate Profile & Engagement

```mermaid
erDiagram
    USERS ||--o| CANDIDATES : "candidate account"
    JOB_CATEGORIES ||--o{ CANDIDATES : "professional category"

    CANDIDATES ||--o{ CANDIDATE_EDUCATIONS : "has"
    CANDIDATES ||--o{ CANDIDATE_EXPERIENCES : "has"
    CANDIDATES ||--o{ CANDIDATE_CERTIFICATIONS : "has"
    CANDIDATES ||--o{ CANDIDATE_LANGUAGES : "has"
    CANDIDATES ||--o{ CANDIDATE_SKILLS : "has"
    SKILLS ||--o{ CANDIDATE_SKILLS : "used in"
    CANDIDATES ||--o| CANDIDATE_JOB_PREFERENCES : "preferences"
    CANDIDATES ||--o| CANDIDATE_NOTIFICATION_SETTINGS : "preferences"
    CANDIDATES ||--o{ SAVED_JOBS : "saves"
    JOBS ||--o{ SAVED_JOBS : "saved in"
    CANDIDATES ||--o{ JOB_ALERTS : "creates"
    CANDIDATES ||--o{ CANDIDATE_NOTES : "about"
    USERS ||--o{ CANDIDATE_NOTES : "written by admin"

    USERS {
        bigint id PK
        string name
        string email UK
        string phone
        string password
        string account_status "active|suspended"
        timestamp email_verified_at
        timestamp last_login_at
        timestamp deleted_at
    }
    CANDIDATES {
        bigint id PK
        bigint user_id FK "unique"
        bigint professional_category_id FK
        string headline
        text summary
        string location
        string city
        string region
        string country
        date date_of_birth
        decimal expected_salary
        string salary_currency
        string availability
        string cv_path
        string cv_original_name
        string cv_mime
        int cv_size
        timestamp cv_uploaded_at
        decimal profile_completion
        timestamp archived_at
        bigint archived_by FK
    }
    CANDIDATE_EDUCATIONS {
        bigint id PK
        bigint candidate_id FK
        string institution
        string qualification
        string field_of_study
        date start_date
        date end_date
        boolean is_current
        string grade
        text description
    }
    CANDIDATE_EXPERIENCES {
        bigint id PK
        bigint candidate_id FK
        bigint employment_type_id FK
        string company_name
        string job_title
        string location
        date start_date
        date end_date
        boolean is_current
        text description
    }
    SKILLS {
        bigint id PK
        string name UK
        string slug UK
        boolean is_active
    }
    CANDIDATE_SKILLS {
        bigint id PK
        bigint candidate_id FK
        bigint skill_id FK
        string proficiency "beginner|intermediate|advanced|expert"
        int years_experience
    }
    CANDIDATE_CERTIFICATIONS {
        bigint id PK
        bigint candidate_id FK
        string name
        string issuing_organization
        date issue_date
        date expiry_date
        string credential_id
        string credential_url
    }
    CANDIDATE_LANGUAGES {
        bigint id PK
        bigint candidate_id FK
        string language
        string proficiency
    }
    CANDIDATE_JOB_PREFERENCES {
        bigint id PK
        bigint candidate_id FK "unique"
        bigint job_category_id FK
        bigint employment_type_id FK
        string preferred_location
        decimal minimum_salary
        string salary_currency
        boolean is_open_to_relocate
        string availability
    }
    CANDIDATE_NOTIFICATION_SETTINGS {
        bigint id PK
        bigint candidate_id FK "unique"
        boolean application_updates
        boolean interview_updates
        boolean job_alerts
        boolean marketing
    }
    SAVED_JOBS {
        bigint id PK
        bigint candidate_id FK
        bigint job_id FK
        timestamp created_at
    }
    JOB_ALERTS {
        bigint id PK
        bigint candidate_id FK
        string keyword
        string location
        bigint job_category_id FK
        bigint employment_type_id FK
        string frequency "daily|weekly"
        boolean is_active
        timestamp last_notified_at
    }
    CANDIDATE_NOTES {
        bigint id PK
        bigint candidate_id FK
        bigint admin_id FK
        text note
        timestamp created_at
    }
```

---

## 2. Recruitment Pipeline

```mermaid
erDiagram
    INDUSTRIES ||--o{ JOB_CATEGORIES : "groups"
    INDUSTRIES ||--o{ JOBS : "classifies"
    JOB_CATEGORIES ||--o{ JOBS : "classifies"
    EXPERIENCE_LEVELS ||--o{ JOBS : "requires"
    EMPLOYMENT_TYPES ||--o{ JOBS : "type"

    USERS ||--o{ JOBS : "created/updated by"
    JOBS ||--o{ JOB_STATUS_HISTORIES : "history"
    USERS ||--o{ JOB_STATUS_HISTORIES : "changed by"
    JOBS ||--o{ APPLICATIONS : "receives"
    CANDIDATES ||--o{ APPLICATIONS : "submits"

    APPLICATIONS ||--o{ APPLICATION_STATUS_HISTORIES : "history"
    APPLICATIONS ||--o{ INTERVIEWS : "schedules"
    USERS ||--o{ APPLICATIONS : "reviewed by"
    USERS ||--o{ APPLICATION_STATUS_HISTORIES : "changed by"
    USERS ||--o{ INTERVIEWS : "created by"

    INDUSTRIES {
        bigint id PK
        string name
        string slug UK
        boolean is_active
        int sort_order
    }
    JOB_CATEGORIES {
        bigint id PK
        bigint industry_id FK
        string name
        string slug UK
        boolean is_active
        int sort_order
    }
    EXPERIENCE_LEVELS {
        bigint id PK
        string name
        string slug UK
        int min_years
        int max_years
        int sort_order
    }
    EMPLOYMENT_TYPES {
        bigint id PK
        string name
        string slug UK
        boolean is_active
        int sort_order
    }
    JOBS {
        bigint id PK
        string title
        string slug UK
        bigint industry_id FK
        bigint job_category_id FK
        bigint experience_level_id FK
        bigint employment_type_id FK
        string location
        string city
        string country
        longtext description
        longtext responsibilities
        longtext requirements
        longtext benefits
        decimal salary_min
        decimal salary_max
        string salary_currency
        string salary_period "year|month|hour"
        boolean salary_negotiable
        int vacancies_count
        date application_deadline
        string status "draft|scheduled|published|closed|archived"
        boolean is_featured
        timestamp published_at
        timestamp scheduled_at
        timestamp closed_at
        int views_count
        bigint created_by FK
        bigint updated_by FK
        timestamp deleted_at
    }
    JOB_STATUS_HISTORIES {
        bigint id PK
        bigint job_id FK
        string from_status "draft|scheduled|published|closed|archived"
        string to_status "draft|scheduled|published|closed|archived"
        string note
        bigint changed_by FK
        timestamp created_at
    }
    APPLICATIONS {
        bigint id PK
        bigint job_id FK
        bigint candidate_id FK
        string cv_snapshot_path
        string cv_original_name
        text cover_letter
        text additional_information
        string status "applied|under_review|shortlisted|interview|selected|rejected|withdrawn"
        timestamp status_updated_at
        bigint reviewed_by FK
        timestamp deleted_at
    }
    APPLICATION_STATUS_HISTORIES {
        bigint id PK
        bigint application_id FK
        string from_status
        string to_status
        text note
        bigint changed_by FK
        timestamp created_at
    }
    INTERVIEWS {
        bigint id PK
        bigint application_id FK
        date interview_date
        time interview_time
        int duration_minutes
        string type "phone|video|in_person|technical"
        string interviewer_name
        bigint interviewer_user_id FK
        string meeting_link
        string location
        text notes
        string status "scheduled|completed|cancelled|rescheduled|no_show"
        timestamp reminder_sent_at
        bigint created_by FK
    }
```

**Pipeline rules of note**
- `applications` has a stored generated column `active_key` (`NULL` when `withdrawn`, else `1`)
  and `UNIQUE (job_id, candidate_id, active_key)`; re-application is only possible after an
  admin marks the previous application `withdrawn`.
- A candidate may have at most one `candidate_job_preferences` row and one
  `candidate_notification_settings` row (`user_id`/`candidate_id` unique).
- Deleting a job is a soft delete; applications retain the job reference for history.

---

## 3. Content, Settings, Access Control & System

```mermaid
erDiagram
    USERS ||--o{ BLOG_POSTS : "authors"
    USERS ||--o{ WEBSITE_PAGES : "updates"
    USERS ||--o{ HOMEPAGE_SECTIONS : "updates"
    USERS }o--o{ ROLES : "assigned"
    ROLES }o--o{ PERMISSIONS : "grants"
    USERS ||--o{ EMAIL_LOGS : "receives"
    USERS ||--o{ CONTACT_ENQUIRIES : "handles"

    BLOG_POSTS {
        bigint id PK
        bigint author_id FK
        string title
        string slug UK
        string excerpt
        longtext body
        string featured_image
        string status "draft|published|archived"
        timestamp published_at
        string meta_title
        text meta_description
        int views_count
        timestamp deleted_at
    }
    WEBSITE_PAGES {
        bigint id PK
        string slug UK
        string title
        longtext content
        string meta_title
        text meta_description
        string og_image
        boolean is_published
        timestamp published_at
        bigint updated_by FK
    }
    HOMEPAGE_SECTIONS {
        bigint id PK
        string section_key UK
        string title
        string subtitle
        json content
        string image
        string cta_label
        string cta_url
        int sort_order
        boolean is_active
        bigint updated_by FK
    }
    FAQS {
        bigint id PK
        string question
        text answer
        string group_name
        int sort_order
        boolean is_active
    }
    TESTIMONIALS {
        bigint id PK
        string author_name
        string author_role
        string company
        text quote
        string photo
        tinyint rating
        int sort_order
        boolean is_active
    }
    TEAM_MEMBERS {
        bigint id PK
        string name
        string designation
        text bio
        string photo
        string linkedin_url
        int sort_order
        boolean is_active
    }
    SITE_SETTINGS {
        bigint id PK
        string setting_key UK
        text value
        string group_name
        string type "string|text|boolean|json|image"
    }
    CONTACT_ENQUIRIES {
        bigint id PK
        string name
        string email
        string phone
        string subject
        text message
        string status "new|read|responded|archived"
        bigint handled_by FK
        timestamp responded_at
        string ip_hash
        timestamp created_at
    }
    EMAIL_LOGS {
        bigint id PK
        bigint user_id FK
        string to_email
        string subject
        string template_key
        string status "queued|sent|failed"
        text error_message
        string related_type
        bigint related_id
        timestamp sent_at
    }
    ROLES {
        bigint id PK
        string name UK
        string guard_name
    }
    PERMISSIONS {
        bigint id PK
        string name UK
        string guard_name
    }
```

**Framework-managed tables** (not diagrammed): `password_reset_tokens`, `sessions`, `cache`,
`cache_locks`, `queue_jobs` (queue), `queue_job_batches`, `failed_jobs`, `personal_access_tokens`,
`model_has_roles`, `role_has_permissions`, `model_has_permissions`, `notifications`.

> `notifications` is polymorphic (`notifiable_type`/`notifiable_id`) and targets `USERS`.

---

## 4. Referential Actions

| Child table | Parent | On delete |
|---|---|---|
| `candidates` | `users` | CASCADE |
| `candidate_educations/experiences/skills/certifications/languages` | `candidates` | CASCADE |
| `candidate_job_preferences`, `candidate_notification_settings` | `candidates` | CASCADE |
| `saved_jobs` | `candidates`, `jobs` | CASCADE |
| `job_alerts` | `candidates` | CASCADE |
| `candidate_notes` | `candidates` (admin FK `users`) | CASCADE / RESTRICT on admin |
| `applications` | `jobs` (soft delete), `candidates` | CASCADE on candidate hard delete; job soft delete retains rows |
| `application_status_histories` | `applications` | CASCADE |
| `job_status_histories` | `jobs` | CASCADE |
| `interviews` | `applications` | CASCADE |
| `jobs` | `industries`, `job_categories`, `experience_levels`, `employment_types` | RESTRICT |
| `job_categories` | `industries` | SET NULL |
| `blog_posts` | `users` (author) | RESTRICT |
| `website_pages`, `homepage_sections` | `users` (updated_by) | SET NULL |
| `contact_enquiries` | `users` (handled_by) | SET NULL |
| `email_logs` | `users` | SET NULL |

`jobs.created_by/updated_by`, `applications.reviewed_by`, `interviews.created_by`,
`application_status_histories.changed_by` use `RESTRICT` to preserve audit references (admin
accounts are deactivated, not deleted).
