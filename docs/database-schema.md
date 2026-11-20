# Database Schema — Maximus

Authoritative data dictionary for the MySQL 8 schema. Migrations, models, factories and seeders
in Phase 3 must match this document. Types shown are MySQL types as produced by Laravel
migration methods.

---

## 0. Conventions

| Convention | Rule |
|---|---|
| Engine / charset | InnoDB, `utf8mb4`, `utf8mb4_unicode_ci` |
| Primary keys | `id` BIGINT UNSIGNED AUTO_INCREMENT |
| Foreign keys | `<singular>_id` BIGINT UNSIGNED, explicit action |
| Timestamps | `created_at`, `updated_at` (TIMESTAMP NULL) |
| Soft deletes | `deleted_at` TIMESTAMP NULL on `users`, `jobs`, `applications`, `blog_posts` |
| Money | `DECIMAL(12,2)` + ISO-4217 `CHAR(3)` currency + `salary_period` |
| Booleans | `TINYINT(1)` via `boolean()` |
| Status values | `VARCHAR(20–32)`, enforced by PHP backed enums and validation |
| Dates/datetimes | Store UTC; display in app timezone (`UTC` default) |
| Emails | `VARCHAR(191)` for index safety |

---

## 1. Authentication & Accounts

### 1.1 `users`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| name | VARCHAR(150) | no | — | |
| email | VARCHAR(191) | no | — | UNIQUE |
| phone | VARCHAR(30) | yes | NULL | Required for candidates at registration |
| password | VARCHAR(255) | no | — | Hashed (bcrypt/argon2id) |
| user_type | VARCHAR(20) | no | `candidate` | `candidate` \| `admin` |
| account_status | VARCHAR(20) | no | `active` | `active` \| `suspended` |
| email_verified_at | TIMESTAMP | yes | NULL | Verification gate source |
| last_login_at | TIMESTAMP | yes | NULL | |
| remember_token | VARCHAR(100) | yes | NULL | |
| created_at / updated_at | TIMESTAMP | yes | NULL | |
| deleted_at | TIMESTAMP | yes | NULL | Soft delete |

Indexes: `UNIQUE(email)`, `INDEX(user_type, account_status)`.

### 1.2 `candidates`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| user_id | BIGINT UNSIGNED | no | — | UNIQUE, FK → `users.id` CASCADE |
| professional_category_id | BIGINT UNSIGNED | yes | NULL | FK → `job_categories.id` SET NULL |
| headline | VARCHAR(160) | yes | NULL | e.g. "Senior Laravel Developer" |
| summary | TEXT | yes | NULL | Professional summary |
| location | VARCHAR(150) | yes | NULL | Free-text registration location |
| date_of_birth | DATE | yes | NULL | |
| gender | VARCHAR(20) | yes | NULL | Optional, self-declared |
| address_line | VARCHAR(255) | yes | NULL | |
| city | VARCHAR(100) | yes | NULL | |
| region | VARCHAR(100) | yes | NULL | State/emirate/province |
| country | VARCHAR(100) | yes | NULL | |
| expected_salary | DECIMAL(12,2) | yes | NULL | |
| salary_currency | CHAR(3) | no | `USD` | |
| salary_period | VARCHAR(10) | no | `year` | `year`\|`month`\|`hour` |
| availability | VARCHAR(30) | yes | NULL | `immediately`\|`2_weeks`\|`1_month`\|`2_months`\|`3_months`\|`flexible` |
| cv_path | VARCHAR(255) | yes | NULL | Private disk relative path |
| cv_original_name | VARCHAR(255) | yes | NULL | Sanitized original filename |
| cv_mime | VARCHAR(100) | yes | NULL | Detected MIME |
| cv_size | INT UNSIGNED | yes | NULL | Bytes |
| cv_uploaded_at | TIMESTAMP | yes | NULL | |
| profile_completion | DECIMAL(5,2) | no | 0 | Cached percentage 0–100 |
| archived_at | TIMESTAMP | yes | NULL | |
| archived_by | BIGINT UNSIGNED | yes | NULL | FK → `users.id` SET NULL |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

Indexes: `UNIQUE(user_id)`, `INDEX(professional_category_id)`, `INDEX(city)`, `INDEX(archived_at)`.

### 1.3 `candidate_notification_settings`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| candidate_id | BIGINT UNSIGNED | no | — | UNIQUE, FK → `candidates.id` CASCADE |
| application_updates | BOOLEAN | no | 1 | Status change emails |
| interview_updates | BOOLEAN | no | 1 | Interview invitation/reminder |
| job_alerts | BOOLEAN | no | 1 | Digest emails |
| marketing | BOOLEAN | no | 0 | Optional content |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

---

## 2. Candidate Profile

### 2.1 `candidate_educations`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| candidate_id | BIGINT UNSIGNED | no | — | FK → `candidates.id` CASCADE |
| institution | VARCHAR(150) | no | — | |
| qualification | VARCHAR(120) | no | — | e.g. Bachelor's Degree |
| field_of_study | VARCHAR(120) | yes | NULL | |
| start_date | DATE | yes | NULL | |
| end_date | DATE | yes | NULL | Required when `is_current = 0` |
| is_current | BOOLEAN | no | 0 | |
| grade | VARCHAR(50) | yes | NULL | |
| description | TEXT | yes | NULL | |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

Index: `INDEX(candidate_id, start_date)`.

### 2.2 `candidate_experiences`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| candidate_id | BIGINT UNSIGNED | no | — | FK CASCADE |
| company_name | VARCHAR(150) | no | — | |
| job_title | VARCHAR(150) | no | — | |
| employment_type_id | BIGINT UNSIGNED | yes | NULL | FK → `employment_types.id` SET NULL |
| location | VARCHAR(150) | yes | NULL | |
| start_date | DATE | no | — | |
| end_date | DATE | yes | NULL | |
| is_current | BOOLEAN | no | 0 | |
| description | TEXT | yes | NULL | |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

Index: `INDEX(candidate_id, start_date)`.

### 2.3 `skills`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| name | VARCHAR(80) | no | — | UNIQUE |
| slug | VARCHAR(90) | no | — | UNIQUE |
| is_active | BOOLEAN | no | 1 | |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

### 2.4 `candidate_skills`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| candidate_id | BIGINT UNSIGNED | no | — | FK CASCADE |
| skill_id | BIGINT UNSIGNED | no | — | FK → `skills.id` CASCADE |
| proficiency | VARCHAR(20) | no | `intermediate` | `beginner`\|`intermediate`\|`advanced`\|`expert` |
| years_experience | TINYINT UNSIGNED | yes | NULL | |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

Index: `UNIQUE(candidate_id, skill_id)`.

### 2.5 `candidate_certifications`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| candidate_id | BIGINT UNSIGNED | no | — | FK CASCADE |
| name | VARCHAR(150) | no | — | |
| issuing_organization | VARCHAR(150) | yes | NULL | |
| issue_date | DATE | yes | NULL | |
| expiry_date | DATE | yes | NULL | |
| credential_id | VARCHAR(120) | yes | NULL | |
| credential_url | VARCHAR(255) | yes | NULL | |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

Index: `INDEX(candidate_id)`.

### 2.6 `candidate_languages`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| candidate_id | BIGINT UNSIGNED | no | — | FK CASCADE |
| language | VARCHAR(60) | no | — | |
| proficiency | VARCHAR(20) | no | `professional` | `basic`\|`conversational`\|`professional`\|`fluent`\|`native` |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

Index: `UNIQUE(candidate_id, language)`.

### 2.7 `candidate_job_preferences`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| candidate_id | BIGINT UNSIGNED | no | — | UNIQUE, FK CASCADE |
| job_category_id | BIGINT UNSIGNED | yes | NULL | FK → `job_categories.id` SET NULL |
| employment_type_id | BIGINT UNSIGNED | yes | NULL | FK → `employment_types.id` SET NULL |
| preferred_location | VARCHAR(150) | yes | NULL | |
| minimum_salary | DECIMAL(12,2) | yes | NULL | |
| salary_currency | CHAR(3) | no | `USD` | |
| salary_period | VARCHAR(10) | no | `year` | |
| is_open_to_relocate | BOOLEAN | no | 0 | |
| availability | VARCHAR(30) | yes | NULL | Same enum as candidates |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

---

## 3. Reference / Lookup Tables

### 3.1 `industries`

| Column | Type | Null | Default |
|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto |
| name | VARCHAR(100) | no | — (UNIQUE) |
| slug | VARCHAR(120) | no | — (UNIQUE) |
| is_active | BOOLEAN | no | 1 |
| sort_order | SMALLINT UNSIGNED | no | 0 |
| created_at / updated_at | TIMESTAMP | yes | NULL |

### 3.2 `job_categories`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | |
| industry_id | BIGINT UNSIGNED | yes | NULL | FK → `industries.id` SET NULL |
| name | VARCHAR(100) | no | — | |
| slug | VARCHAR(120) | no | — | UNIQUE |
| is_active | BOOLEAN | no | 1 | |
| sort_order | SMALLINT UNSIGNED | no | 0 | |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

Index: `INDEX(industry_id, sort_order)`.

### 3.3 `employment_types`

| Column | Type | Null | Default |
|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto |
| name | VARCHAR(80) | no | — (UNIQUE) |
| slug | VARCHAR(100) | no | — (UNIQUE) |
| is_active | BOOLEAN | no | 1 |
| sort_order | SMALLINT UNSIGNED | no | 0 |
| created_at / updated_at | TIMESTAMP | yes | NULL |

Seed: Full-time, Part-time, Contract, Temporary, Internship, Freelance.

### 3.4 `experience_levels`

| Column | Type | Null | Default |
|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto |
| name | VARCHAR(80) | no | — (UNIQUE) |
| slug | VARCHAR(100) | no | — (UNIQUE) |
| min_years | TINYINT UNSIGNED | no | 0 |
| max_years | TINYINT UNSIGNED | yes | NULL |
| sort_order | SMALLINT UNSIGNED | no | 0 |
| created_at / updated_at | TIMESTAMP | yes | NULL |

Seed: Entry (0–1), Junior (1–3), Mid (3–5), Senior (5–8), Lead (8+).

---

## 4. Recruitment

### 4.1 `jobs`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| title | VARCHAR(200) | no | — | |
| slug | VARCHAR(220) | no | — | UNIQUE |
| industry_id | BIGINT UNSIGNED | yes | NULL | FK SET NULL |
| job_category_id | BIGINT UNSIGNED | yes | NULL | FK SET NULL |
| experience_level_id | BIGINT UNSIGNED | yes | NULL | FK SET NULL |
| employment_type_id | BIGINT UNSIGNED | yes | NULL | FK SET NULL |
| location | VARCHAR(150) | no | — | Display location |
| city | VARCHAR(100) | yes | NULL | |
| country | VARCHAR(100) | yes | NULL | |
| description | LONGTEXT | no | — | |
| responsibilities | LONGTEXT | no | — | |
| requirements | LONGTEXT | no | — | |
| benefits | LONGTEXT | yes | NULL | |
| salary_min | DECIMAL(12,2) | yes | NULL | |
| salary_max | DECIMAL(12,2) | yes | NULL | ≥ `salary_min` |
| salary_currency | CHAR(3) | no | `USD` | |
| salary_period | VARCHAR(10) | no | `year` | `year`\|`month`\|`hour` |
| salary_negotiable | BOOLEAN | no | 0 | |
| vacancies_count | SMALLINT UNSIGNED | no | 1 | |
| application_deadline | DATE | yes | NULL | |
| status | VARCHAR(20) | no | `draft` | `draft`\|`scheduled`\|`published`\|`closed`\|`archived` |
| is_featured | BOOLEAN | no | 0 | |
| featured_until | DATE | yes | NULL | |
| published_at | TIMESTAMP | yes | NULL | |
| scheduled_at | TIMESTAMP | yes | NULL | |
| closed_at | TIMESTAMP | yes | NULL | |
| views_count | INT UNSIGNED | no | 0 | |
| meta_title | VARCHAR(255) | yes | NULL | |
| meta_description | TEXT | yes | NULL | |
| created_by | BIGINT UNSIGNED | no | — | FK → `users.id` RESTRICT |
| updated_by | BIGINT UNSIGNED | yes | NULL | FK → `users.id` SET NULL |
| created_at / updated_at | TIMESTAMP | yes | NULL | |
| deleted_at | TIMESTAMP | yes | NULL | Soft delete |

Indexes: `UNIQUE(slug)`, `INDEX(status, published_at)`, `INDEX(is_featured, status)`,
`INDEX(industry_id)`, `INDEX(job_category_id)`, `INDEX(employment_type_id)`,
`INDEX(experience_level_id)`, `INDEX(application_deadline)`,
`FULLTEXT(title, description, requirements)`.

### 4.2 `applications`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| job_id | BIGINT UNSIGNED | no | — | FK → `jobs.id` RESTRICT |
| candidate_id | BIGINT UNSIGNED | no | — | FK → `candidates.id` CASCADE |
| cv_snapshot_path | VARCHAR(255) | no | — | Private path captured at apply time |
| cv_original_name | VARCHAR(255) | no | — | |
| cover_letter | TEXT | yes | NULL | |
| additional_information | TEXT | yes | NULL | |
| status | VARCHAR(20) | no | `applied` | `applied`\|`under_review`\|`shortlisted`\|`interview`\|`selected`\|`rejected`\|`withdrawn` |
| status_updated_at | TIMESTAMP | yes | NULL | |
| reviewed_by | BIGINT UNSIGNED | yes | NULL | FK → `users.id` SET NULL |
| active_key | TINYINT UNSIGNED | yes | generated | `GENERATED ALWAYS AS (CASE WHEN status = 'withdrawn' THEN NULL ELSE 1 END) STORED` |
| created_at / updated_at | TIMESTAMP | yes | NULL | |
| deleted_at | TIMESTAMP | yes | NULL | Soft delete |

Indexes: `UNIQUE(job_id, candidate_id, active_key)` (allows one active application per
candidate/job while permitting unlimited withdrawn history), `INDEX(candidate_id, status)`,
`INDEX(job_id, status)`, `INDEX(status)`, `INDEX(created_at)`.

> Do not use `UNIQUE(job_id, candidate_id, deleted_at)` — MySQL treats NULLs as distinct, which
> would fail to block duplicate active applications.

### 4.3 `application_status_histories`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| application_id | BIGINT UNSIGNED | no | — | FK CASCADE |
| from_status | VARCHAR(20) | yes | NULL | NULL for initial `applied` row |
| to_status | VARCHAR(20) | no | — | |
| note | TEXT | yes | NULL | Admin reason/notes |
| changed_by | BIGINT UNSIGNED | yes | NULL | FK → `users.id` SET NULL; NULL = system |
| created_at | TIMESTAMP | yes | NULL | Immutable; no `updated_at` |

Index: `INDEX(application_id, created_at)`.

### 4.4 `interviews`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| application_id | BIGINT UNSIGNED | no | — | FK CASCADE |
| interview_date | DATE | no | — | |
| interview_time | TIME | no | — | |
| duration_minutes | SMALLINT UNSIGNED | no | 30 | |
| type | VARCHAR(20) | no | `video` | `phone`\|`video`\|`in_person`\|`technical` |
| interviewer_name | VARCHAR(150) | yes | NULL | Free-text |
| interviewer_user_id | BIGINT UNSIGNED | yes | NULL | FK → `users.id` SET NULL |
| meeting_link | VARCHAR(500) | yes | NULL | Required for `video` |
| location | VARCHAR(255) | yes | NULL | Required for `in_person` |
| notes | TEXT | yes | NULL | Internal notes |
| status | VARCHAR(20) | no | `scheduled` | `scheduled`\|`completed`\|`cancelled`\|`rescheduled`\|`no_show` |
| reminder_sent_at | TIMESTAMP | yes | NULL | |
| created_by | BIGINT UNSIGNED | yes | NULL | FK SET NULL |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

Indexes: `INDEX(application_id)`, `INDEX(interview_date, interview_time)`, `INDEX(status)`.

### 4.5 `job_status_histories`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| job_id | BIGINT UNSIGNED | no | — | FK → `jobs.id` CASCADE |
| from_status | VARCHAR(20) | yes | NULL | NULL for the initial draft row |
| to_status | VARCHAR(20) | no | — | `draft`\|`scheduled`\|`published`\|`closed`\|`archived` |
| note | VARCHAR(255) | yes | NULL | Human-readable reason/context |
| changed_by | BIGINT UNSIGNED | yes | NULL | FK → `users.id` SET NULL; NULL = system/scheduler |
| created_at | TIMESTAMP | yes | NULL | Immutable; no `updated_at` |

Index: `INDEX(job_id, created_at)`.

---

## 5. Engagement

### 5.1 `saved_jobs`

| Column | Type | Null | Default |
|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto |
| candidate_id | BIGINT UNSIGNED | no | — (FK CASCADE) |
| job_id | BIGINT UNSIGNED | no | — (FK CASCADE) |
| created_at | TIMESTAMP | yes | NULL |

Indexes: `UNIQUE(candidate_id, job_id)`, `INDEX(job_id)`.

### 5.2 `job_alerts`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| candidate_id | BIGINT UNSIGNED | no | — | FK CASCADE |
| keyword | VARCHAR(120) | yes | NULL | |
| location | VARCHAR(150) | yes | NULL | |
| job_category_id | BIGINT UNSIGNED | yes | NULL | FK SET NULL |
| employment_type_id | BIGINT UNSIGNED | yes | NULL | FK SET NULL |
| frequency | VARCHAR(10) | no | `weekly` | `daily`\|`weekly` |
| is_active | BOOLEAN | no | 1 | |
| last_notified_at | TIMESTAMP | yes | NULL | |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

Index: `INDEX(candidate_id, is_active)`.

### 5.3 `candidate_notes`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| candidate_id | BIGINT UNSIGNED | no | — | FK CASCADE |
| admin_id | BIGINT UNSIGNED | no | — | FK → `users.id` RESTRICT |
| note | TEXT | no | — | Internal only |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

Index: `INDEX(candidate_id, created_at)`.

### 5.4 `notifications` (framework)

| Column | Type | Null | Notes |
|---|---|---|---|
| id | CHAR(36) | no | UUID PK |
| type | VARCHAR(255) | no | Notification class |
| notifiable_type | VARCHAR(255) | no | `App\Models\User` |
| notifiable_id | BIGINT UNSIGNED | no | |
| data | JSON/TEXT | no | Payload |
| read_at | TIMESTAMP | yes | |
| created_at / updated_at | TIMESTAMP | yes | |

Index: `INDEX(notifiable_type, notifiable_id)`.

---

## 6. Communication

### 6.1 `email_logs`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| user_id | BIGINT UNSIGNED | yes | NULL | FK SET NULL |
| to_email | VARCHAR(191) | no | — | Recipient |
| subject | VARCHAR(255) | no | — | |
| template_key | VARCHAR(60) | no | — | e.g. `application_received` |
| status | VARCHAR(20) | no | `queued` | `queued`\|`sent`\|`failed` |
| error_message | TEXT | yes | NULL | |
| related_type | VARCHAR(100) | yes | NULL | Morph type |
| related_id | BIGINT UNSIGNED | yes | NULL | Morph id |
| sent_at | TIMESTAMP | yes | NULL | |
| created_at | TIMESTAMP | yes | NULL | |

Indexes: `INDEX(to_email)`, `INDEX(status)`, `INDEX(related_type, related_id)`.

---

## 7. Content Management

### 7.1 `website_pages`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| slug | VARCHAR(150) | no | — | UNIQUE |
| title | VARCHAR(200) | no | — | |
| content | LONGTEXT | no | — | Sanitized HTML |
| meta_title | VARCHAR(255) | yes | NULL | |
| meta_description | TEXT | yes | NULL | |
| og_image | VARCHAR(255) | yes | NULL | |
| is_published | BOOLEAN | no | 1 | |
| published_at | TIMESTAMP | yes | NULL | |
| updated_by | BIGINT UNSIGNED | yes | NULL | FK SET NULL |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

Seed slugs: `about-us`, `services`, `privacy-policy`, `cookie-policy`, `terms-and-conditions`.

### 7.2 `homepage_sections`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| section_key | VARCHAR(60) | no | — | UNIQUE: `hero`, `services_intro`, `why_choose_us`, `benefits`, `career_cta`, `contact_cta`, `footer` |
| title | VARCHAR(200) | yes | NULL | |
| subtitle | VARCHAR(500) | yes | NULL | |
| content | JSON | yes | NULL | Structured blocks (lists, items, media) |
| image | VARCHAR(255) | yes | NULL | |
| cta_label | VARCHAR(80) | yes | NULL | |
| cta_url | VARCHAR(255) | yes | NULL | |
| sort_order | SMALLINT UNSIGNED | no | 0 | |
| is_active | BOOLEAN | no | 1 | |
| updated_by | BIGINT UNSIGNED | yes | NULL | FK SET NULL |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

### 7.3 `blog_posts`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| author_id | BIGINT UNSIGNED | no | — | FK → `users.id` RESTRICT |
| title | VARCHAR(200) | no | — | |
| slug | VARCHAR(220) | no | — | UNIQUE |
| excerpt | VARCHAR(500) | yes | NULL | |
| body | LONGTEXT | no | — | Sanitized HTML |
| featured_image | VARCHAR(255) | yes | NULL | |
| status | VARCHAR(20) | no | `draft` | `draft`\|`published`\|`archived` |
| published_at | TIMESTAMP | yes | NULL | |
| meta_title | VARCHAR(255) | yes | NULL | |
| meta_description | TEXT | yes | NULL | |
| views_count | INT UNSIGNED | no | 0 | |
| created_at / updated_at | TIMESTAMP | yes | NULL | |
| deleted_at | TIMESTAMP | yes | NULL | |

Index: `INDEX(status, published_at)`, `INDEX(author_id)`.

### 7.4 `faqs`

| Column | Type | Null | Default |
|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto |
| question | VARCHAR(500) | no | — |
| answer | TEXT | no | — |
| group_name | VARCHAR(80) | yes | NULL |
| sort_order | SMALLINT UNSIGNED | no | 0 |
| is_active | BOOLEAN | no | 1 |
| created_at / updated_at | TIMESTAMP | yes | NULL |

Index: `INDEX(group_name, sort_order)`.

### 7.5 `testimonials`

| Column | Type | Null | Default |
|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto |
| author_name | VARCHAR(120) | no | — |
| author_role | VARCHAR(120) | yes | NULL |
| company | VARCHAR(120) | yes | NULL |
| quote | TEXT | no | — |
| photo | VARCHAR(255) | yes | NULL |
| rating | TINYINT UNSIGNED | yes | NULL (1–5) |
| sort_order | SMALLINT UNSIGNED | no | 0 |
| is_active | BOOLEAN | no | 1 |
| created_at / updated_at | TIMESTAMP | yes | NULL |

### 7.6 `team_members`

| Column | Type | Null | Default |
|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto |
| name | VARCHAR(120) | no | — |
| designation | VARCHAR(120) | no | — |
| bio | TEXT | yes | NULL |
| photo | VARCHAR(255) | yes | NULL |
| linkedin_url | VARCHAR(255) | yes | NULL |
| sort_order | SMALLINT UNSIGNED | no | 0 |
| is_active | BOOLEAN | no | 1 |
| created_at / updated_at | TIMESTAMP | yes | NULL |

### 7.7 `site_settings`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| setting_key | VARCHAR(100) | no | — | UNIQUE |
| value | LONGTEXT | yes | NULL | Cast by `type` |
| group_name | VARCHAR(50) | no | `general` | `general`\|`contact`\|`social`\|`analytics`\|`seo` |
| type | VARCHAR(20) | no | `string` | `string`\|`text`\|`boolean`\|`json`\|`image` |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

Seed keys: `site_name`, `site_tagline`, `logo`, `favicon`, `contact_email`, `contact_phone`,
`contact_address`, `map_embed`, `social_facebook`, `social_linkedin`, `social_instagram`,
`social_x`, `footer_text`, `ga4_measurement_id`, `gtm_container_id`, `cookie_consent_enabled`,
`cv_max_size_mb`, `job_alert_digest_enabled`.

### 7.8 `contact_enquiries`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK |
| name | VARCHAR(150) | no | — | |
| email | VARCHAR(191) | no | — | |
| phone | VARCHAR(30) | yes | NULL | |
| subject | VARCHAR(200) | yes | NULL | |
| message | TEXT | no | — | |
| status | VARCHAR(20) | no | `new` | `new`\|`read`\|`responded`\|`archived` |
| handled_by | BIGINT UNSIGNED | yes | NULL | FK SET NULL |
| responded_at | TIMESTAMP | yes | NULL | |
| ip_hash | CHAR(64) | yes | NULL | SHA-256, privacy-safe |
| user_agent | VARCHAR(255) | yes | NULL | |
| created_at / updated_at | TIMESTAMP | yes | NULL | |

Index: `INDEX(status, created_at)`.

---

## 8. Access Control (`spatie/laravel-permission`)

| Table | Key columns |
|---|---|
| `roles` | id, name UNIQUE per guard, guard_name |
| `permissions` | id, name UNIQUE per guard, guard_name |
| `model_has_roles` | role_id, model_type, model_id; PK composite |
| `role_has_permissions` | permission_id, role_id; PK composite |
| `model_has_permissions` | permission_id, model_type, model_id; PK composite |

### 8.1 Permission catalogue

| Permission | Super | Recruitment | Content |
|---|---|---|---|
| `dashboard.view` | yes | yes | yes (restricted metrics) |
| `jobs.view` | yes | yes | yes |
| `jobs.manage` | yes | yes | no |
| `candidates.view` | yes | yes | no |
| `candidates.manage` | yes | yes | no |
| `candidates.notes` | yes | yes | no |
| `applications.view` | yes | yes | no |
| `applications.manage` | yes | yes | no |
| `interviews.manage` | yes | yes | no |
| `communications.send` | yes | yes | no |
| `cms.view` | yes | yes | yes |
| `cms.manage` | yes | no | yes |
| `enquiries.manage` | yes | yes | yes |
| `settings.manage` | yes | no | yes |
| `admins.manage` | yes | no | no |
| `email_logs.view` | yes | yes | no |

Super Admin bypasses all checks via `Gate::before`. Additional per-user permissions may be
granted without changing roles.

---

## 9. Framework-Managed Tables

| Table | Purpose |
|---|---|
| `password_reset_tokens` | Password reset (email, token, created_at) |
| `sessions` | Database session driver |
| `cache`, `cache_locks` | Database cache driver |
| `queue_jobs`, `queue_job_batches`, `failed_jobs` | Database queue driver (`jobs` is reserved for recruitment listings) |
| `personal_access_tokens` | Sanctum (retained but SPA cookie auth is primary) |

---

## 10. Enum Reference

| Field | Values |
|---|---|
| `users.user_type` | candidate, admin |
| `users.account_status` | active, suspended |
| `jobs.status` | draft, scheduled, published, closed, archived |
| `jobs.salary_period` | year, month, hour |
| `applications.status` | applied, under_review, shortlisted, interview, selected, rejected, withdrawn |
| `interviews.type` | phone, video, in_person, technical |
| `interviews.status` | scheduled, completed, cancelled, rescheduled, no_show |
| `job_alerts.frequency` | daily, weekly |
| `blog_posts.status` | draft, published, archived |
| `contact_enquiries.status` | new, read, responded, archived |
| `candidates.availability` | immediately, 2_weeks, 1_month, 2_months, 3_months, flexible |
| `candidate_skills.proficiency` | beginner, intermediate, advanced, expert |
| `candidate_languages.proficiency` | basic, conversational, professional, fluent, native |

## 11. Index & Integrity Rules

- Every FK is indexed automatically; composite indexes cover the documented filter paths.
- `UNIQUE(job_id, candidate_id, active_key)` on `applications` is the hard guard against
  duplicate active applications (withdrawn rows have `active_key = NULL`, so history is kept).
- `UNIQUE(candidate_id, job_id)` on `saved_jobs` prevents duplicate saves.
- `UNIQUE(candidate_id, skill_id)` / `(candidate_id, language)` prevent profile duplicates.
- FULLTEXT on `jobs(title, description, requirements)` powers keyword search; LIKE fallback for
  short terms.
- Soft-deleted rows are excluded by default scopes; admin archive filters opt in explicitly.
- Application and interview foreign keys use `RESTRICT` where audit history must survive;
  candidate-owned child rows cascade on hard delete.
