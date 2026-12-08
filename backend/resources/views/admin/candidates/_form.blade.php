@php
    $isEdit = ($mode ?? 'create') === 'edit';
    $toDate = fn ($value) => $value instanceof \Carbon\CarbonInterface ? $value->toDateString() : $value;
    $toArray = fn ($value, array $fallback = []) => is_array($value) && $value !== [] ? $value : $fallback;

    $educations = old('educations', []);
    if ($educations === [] && $isEdit) {
        $educations = $candidate->educations->map(fn ($item) => [
            'institution' => $item->institution,
            'qualification' => $item->qualification,
            'field_of_study' => $item->field_of_study,
            'start_date' => $toDate($item->start_date),
            'end_date' => $toDate($item->end_date),
            'is_current' => $item->is_current,
            'grade' => $item->grade,
            'description' => $item->description,
        ])->all();
    }
    $educations = $toArray($educations, [0 => []]);

    $experiences = old('experiences', []);
    if ($experiences === [] && $isEdit) {
        $experiences = $candidate->experiences->map(fn ($item) => [
            'company_name' => $item->company_name,
            'job_title' => $item->job_title,
            'employment_type_id' => $item->employment_type_id,
            'location' => $item->location,
            'start_date' => $toDate($item->start_date),
            'end_date' => $toDate($item->end_date),
            'is_current' => $item->is_current,
            'description' => $item->description,
        ])->all();
    }
    $experiences = $toArray($experiences, [0 => []]);

    $skills = old('skills', []);
    if ($skills === [] && $isEdit) {
        $skills = $candidate->skills->map(fn ($item) => [
            'id' => $item->id,
            'name' => $item->name,
            'proficiency' => $item->pivot?->proficiency,
            'years_experience' => $item->pivot?->years_experience,
        ])->all();
    }
    $skills = $toArray($skills, [0 => []]);

    $certifications = old('certifications', []);
    if ($certifications === [] && $isEdit) {
        $certifications = $candidate->certifications->map(fn ($item) => [
            'name' => $item->name,
            'issuing_organization' => $item->issuing_organization,
            'issue_date' => $toDate($item->issue_date),
            'expiry_date' => $toDate($item->expiry_date),
            'credential_id' => $item->credential_id,
            'credential_url' => $item->credential_url,
        ])->all();
    }
    $certifications = $toArray($certifications, [0 => []]);

    $languages = old('languages', []);
    if ($languages === [] && $isEdit) {
        $languages = $candidate->languages->map(fn ($item) => [
            'language' => $item->language,
            'proficiency' => $item->proficiency?->value ?? $item->proficiency,
        ])->all();
    }
    $languages = $toArray($languages, [0 => []]);

    $preferenceModel = $isEdit ? $candidate->jobPreferences : null;
    $preferences = old('preferences', []);
    if ($preferences === [] && $preferenceModel) {
        $preferences = [
            'job_category_id' => $preferenceModel->job_category_id,
            'employment_type_id' => $preferenceModel->employment_type_id,
            'preferred_location' => $preferenceModel->preferred_location,
            'preferred_locations' => $preferenceModel->preferred_locations ?? [],
            'preferred_job_category_ids' => $preferenceModel->preferred_job_category_ids ?? [],
            'preferred_employment_type_ids' => $preferenceModel->preferred_employment_type_ids ?? [],
            'minimum_salary' => $preferenceModel->minimum_salary,
            'salary_currency' => $preferenceModel->salary_currency,
            'salary_period' => $preferenceModel->salary_period?->value ?? 'year',
            'is_open_to_relocate' => $preferenceModel->is_open_to_relocate,
            'availability' => $preferenceModel->availability?->value,
        ];
    }

    $notificationModel = $isEdit ? $candidate->notificationSetting : null;
    $notifications = old('notifications', []);
    if ($notifications === [] && $notificationModel) {
        $notifications = [
            'application_updates' => $notificationModel->application_updates,
            'interview_updates' => $notificationModel->interview_updates,
            'job_alerts' => $notificationModel->job_alerts,
            'marketing' => $notificationModel->marketing,
        ];
    }

    $categoryOptions = $options['categories']->pluck('name', 'id')->all();
    $skillOptions = $options['skills']->pluck('name', 'id')->all();
    $employmentOptions = $options['employmentTypes']->pluck('name', 'id')->all();
    $locationOptions = array_combine($options['locations'], $options['locations']) ?: [];

    /* ---- Presentation helpers ---- */
    $T = '__INDEX__';
    $skillRows = $skills + [$T => []];
    $experienceRows = $experiences + [$T => []];
    $educationRows = $educations + [$T => []];
    $certificationRows = $certifications + [$T => []];
    $languageRows = $languages + [$T => []];

    $inv = fn (string $key): string => $errors->has($key) ? 'is-invalid' : '';
    $picked = fn (string $key, $default): array => array_map('strval', (array) old($key, $default));

    $availabilityValue = old('availability', $candidate->availability?->value ?? $candidate->availability);
    $salaryPeriodValue = old('salary_period', $candidate->salary_period?->value ?? $candidate->salary_period ?? 'year');
    $salaryCurrencyValue = old('salary_currency', $candidate->salary_currency ?: 'USD');
    $cancelUrl = $isEdit ? route('admin.candidates.show', $candidate) : route('admin.candidates.index');

    $sections = [
        'account' => 'Account',
        'personal' => 'Personal',
        'profile' => 'Profile',
        'skills' => 'Skills',
        'experience' => 'Experience',
        'education' => 'Education',
        'certifications' => 'Certifications',
        'languages' => 'Languages',
        'preferences' => 'Preferences',
    ];
@endphp

<style>
    .cdf {
        --f-blue: #1d4ed8;
        --f-blue-dark: #1e3a8a;
        --f-ink: #0f172a;
        --f-text: #334155;
        --f-muted: #64748b;
        --f-line: #e5e9f0;
        --f-soft: #f6f8fb;
        --f-danger: #dc2626;
        color: var(--f-text);
    }

    .cdf a { text-decoration: none; }

    /* ---------- Jump nav ---------- */
    .cdf .jump { position: sticky; top: 4rem; z-index: 15; display: flex; gap: .35rem; margin: 0 0 1rem; padding: .55rem .6rem; border: 1px solid var(--f-line); border-radius: .9rem; background: rgba(255, 255, 255, .92); -webkit-backdrop-filter: saturate(180%) blur(10px); backdrop-filter: saturate(180%) blur(10px); overflow-x: auto; scrollbar-width: none; }
    .cdf .jump::-webkit-scrollbar { display: none; }
    .cdf .jump a { flex: none; padding: .38rem .8rem; border-radius: 999px; font-size: .82rem; font-weight: 600; color: var(--f-muted); transition: background-color .15s, color .15s; }
    .cdf .jump a:hover { background: var(--f-soft); color: var(--f-ink); }
    .cdf .jump a.is-active { background: #eff4ff; color: var(--f-blue); }
    .cdf section[id^="sec-"] { scroll-margin-top: 8.5rem; }

    /* ---------- Panels ---------- */
    .cdf .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
    .cdf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
    .cdf .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
    .cdf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
    .cdf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
    .cdf .panel-body { padding: 1.35rem; }

    /* ---------- Fields ---------- */
    .cdf .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); }
    .cdf .req { margin-left: .15rem; color: var(--f-danger); }
    .cdf .hint { margin-top: .4rem; font-size: .78rem; color: var(--f-muted); }
    .cdf .err { margin-top: .4rem; font-size: .8rem; font-weight: 500; color: var(--f-danger); }

    .cdf .form-control,
    .cdf .form-select { min-height: 2.75rem; border-radius: .65rem; border-color: var(--f-line); background-color: var(--f-soft); font-size: .92rem; transition: border-color .15s, box-shadow .15s, background-color .15s; }
    .cdf textarea.form-control { padding-top: .7rem; padding-bottom: .7rem; line-height: 1.6; }
    .cdf select[multiple] { padding: .4rem; }
    .cdf .form-control::placeholder { color: #a8b3c4; }
    .cdf .form-control:focus,
    .cdf .form-select:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); }
    .cdf .form-control.is-invalid,
    .cdf .form-select.is-invalid { border-color: var(--f-danger); background-image: none; }
    .cdf .form-select.is-invalid:not([multiple]) { background-image: var(--bs-form-select-bg-img); }

    .cdf .addon { position: relative; }
    .cdf .addon > .bi { position: absolute; left: .9rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
    .cdf .addon .form-control { padding-left: 2.6rem; }
    .cdf .addon.has-toggle .form-control { padding-right: 3rem; }

    .cdf .toggle-pass { position: absolute; right: .35rem; top: 50%; transform: translateY(-50%); width: 2.3rem; height: 2.3rem; display: inline-grid; place-items: center; border: 0; border-radius: .55rem; background: transparent; color: var(--f-muted); }
    .cdf .toggle-pass:hover { background: #eef2f7; color: var(--f-ink); }

    .cdf .id-note { display: flex; align-items: center; gap: .6rem; padding: .8rem 1rem; border: 1px dashed #cbd5e1; border-radius: .75rem; background: var(--f-soft); font-size: .84rem; }
    .cdf .id-note code { padding: .1rem .5rem; border-radius: .4rem; background: #e3ebff; color: var(--f-blue-dark); font-weight: 700; }

    /* ---------- Toggle rows ---------- */
    .cdf .toggle-row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .8rem 1rem; border: 1px solid var(--f-line); border-radius: .75rem; background: var(--f-soft); }
    .cdf .toggle-row + .toggle-row { margin-top: .6rem; }
    .cdf .toggle-row .t { font-size: .88rem; font-weight: 700; color: var(--f-ink); }
    .cdf .toggle-row .s { font-size: .76rem; color: var(--f-muted); }
    .cdf .form-switch { margin: 0; padding: 0; min-height: 0; }
    .cdf .form-switch .form-check-input { width: 2.5rem; height: 1.4rem; margin: 0; float: none; cursor: pointer; border-color: #cbd5e1; }
    .cdf .form-switch .form-check-input:checked { background-color: var(--f-blue); border-color: var(--f-blue); }
    .cdf .form-switch .form-check-input:focus { box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); border-color: var(--f-blue); }

    /* ---------- Repeaters ---------- */
    .cdf .repeater-rows { counter-reset: rrow; }

    .cdf .repeater-row { counter-increment: rrow; margin-bottom: .85rem; padding: 1rem 1.1rem 1.1rem; border: 1px solid var(--f-line); border-radius: .8rem; background: #fcfdfe; }
    .cdf .rrow-head { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: .85rem; }
    .cdf .rrow-title { display: inline-flex; align-items: center; gap: .55rem; font-size: .8rem; font-weight: 700; color: var(--f-muted); }
    .cdf .rrow-title::before { content: counter(rrow); display: inline-grid; place-items: center; width: 1.5rem; height: 1.5rem; border-radius: 50%; background: #e3ebff; color: var(--f-blue-dark); font-size: .74rem; font-weight: 800; }

    .cdf .rrow-remove { display: inline-flex; align-items: center; gap: .35rem; height: 2rem; padding: 0 .65rem; border: 1px solid transparent; border-radius: .55rem; background: transparent; font-size: .78rem; font-weight: 700; color: #94a3b8; transition: background-color .15s, color .15s, border-color .15s; }
    .cdf .rrow-remove:hover { background: #fef2f2; border-color: #fcd5d5; color: #b91c1c; }

    .cdf .rrow-compact { display: flex; align-items: center; gap: .6rem; }
    .cdf .rrow-compact .grow { flex: 1; min-width: 0; }

    .cdf .check-inline { display: flex; align-items: center; gap: .55rem; min-height: 2.75rem; margin: 0; font-size: .86rem; font-weight: 600; color: var(--f-text); cursor: pointer; }
    .cdf .check-inline .form-check-input { width: 1.1rem; height: 1.1rem; margin: 0; cursor: pointer; border-color: #b6c2d4; }
    .cdf .check-inline .form-check-input:checked { background-color: var(--f-blue); border-color: var(--f-blue); }

    .cdf .add-row { display: flex; align-items: center; justify-content: center; gap: .5rem; width: 100%; height: 2.7rem; border: 1.5px dashed #bcc9de; border-radius: .75rem; background: transparent; font-size: .86rem; font-weight: 700; color: var(--f-blue); transition: background-color .15s, border-color .15s; }
    .cdf .add-row:hover { border-color: var(--f-blue); background: #eff4ff; }

    /* ---------- Action bar ---------- */
    .cdf .action-bar { position: sticky; bottom: 0; z-index: 10; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-top: .5rem; padding: .85rem 1.25rem; border: 1px solid var(--f-line); border-radius: .9rem; background: rgba(255, 255, 255, .92); -webkit-backdrop-filter: saturate(180%) blur(10px); backdrop-filter: saturate(180%) blur(10px); box-shadow: 0 -8px 24px -14px rgba(15, 23, 42, .25); }
    .cdf .ab-info { display: flex; align-items: center; gap: .5rem; font-size: .84rem; color: var(--f-muted); }

    .cdf .btn-primary-x,
    .cdf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.3rem; border-radius: .65rem; font-size: .9rem; font-weight: 700; transition: background-color .15s, border-color .15s, color .15s, opacity .15s; }
    .cdf .btn-primary-x { border: 0; background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
    .cdf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
    .cdf .btn-primary-x:disabled { opacity: .6; cursor: not-allowed; }
    .cdf .btn-ghost-x { border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
    .cdf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }

    .cdf .btn-primary-x:focus-visible,
    .cdf .btn-ghost-x:focus-visible,
    .cdf .add-row:focus-visible,
    .cdf .rrow-remove:focus-visible,
    .cdf .jump a:focus-visible,
    .cdf .toggle-pass:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; }

    @media (prefers-reduced-motion: reduce) { .cdf * { transition: none !important; } }
</style>

<div class="cdf">
    @if ($errors->any())
        <x-admin.alert type="danger" :dismissible="false" class="mb-3">
            <div class="fw-semibold mb-1">Please correct the highlighted fields.</div>
            <ul class="mb-0 small ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-admin.alert>
    @endif

    <nav class="jump" id="jumpNav" aria-label="Form sections">
        @foreach ($sections as $anchor => $label)
            <a href="#sec-{{ $anchor }}" data-spy="sec-{{ $anchor }}">{{ $label }}</a>
        @endforeach
    </nav>

    <form method="POST" id="candidateForm" action="{{ $isEdit ? route('admin.candidates.update', $candidate) : route('admin.candidates.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="row g-3">
            {{-- =================== Main column =================== --}}
            <div class="col-xl-8">
                {{-- Account --}}
                <section class="panel" id="sec-account">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-person-lock"></i></span>
                        <div>
                            <h2 class="panel-title">Account</h2>
                            <p class="panel-sub">Login details for this candidate</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="name">Full name<span class="req" aria-hidden="true">*</span></label>
                                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" value="{{ old('name', $candidate->user?->name) }}" required>
                                @error('name')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="email">Email<span class="req" aria-hidden="true">*</span></label>
                                <div class="addon">
                                    <i class="bi bi-envelope"></i>
                                    <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $candidate->user?->email) }}" autocomplete="off" required>
                                </div>
                                @error('email')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="phone">Phone</label>
                                <div class="addon">
                                    <i class="bi bi-telephone"></i>
                                    <input class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" type="text" value="{{ old('phone', $candidate->user?->phone) }}">
                                </div>
                                @error('phone')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="password">Password</label>
                                <div class="addon has-toggle">
                                    <i class="bi bi-key"></i>
                                    <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="new-password">
                                    <button class="toggle-pass" type="button" id="togglePass" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye" id="togglePassIcon"></i></button>
                                </div>
                                <div class="hint">{{ $isEdit ? 'Leave blank to keep the current password.' : 'Optional; a random password is generated when blank.' }}</div>
                                @error('password')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="account_status">Account status</label>
                                <select class="form-select @error('account_status') is-invalid @enderror" id="account_status" name="account_status">
                                    @foreach ($options['accountStatuses'] as $value => $label)
                                        <option value="{{ $value }}" @selected((string) old('account_status', $candidate->user?->account_status ?? 'active') === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('account_status')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            @if ($isEdit)
                                <div class="col-md-6 d-flex align-items-end">
                                    <div class="id-note w-100"><i class="bi bi-hash"></i><span>Business ID <code>{{ $candidate->candidate_id }}</code></span></div>
                                </div>
                            @endif
                        </div>
                    </div>
                </section>

                {{-- Personal --}}
                <section class="panel" id="sec-personal">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-person-vcard"></i></span>
                        <div>
                            <h2 class="panel-title">Personal details</h2>
                            <p class="panel-sub">Identity and contact information</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="date_of_birth">Date of birth</label>
                                <input class="form-control @error('date_of_birth') is-invalid @enderror" id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth', $toDate($candidate->date_of_birth)) }}">
                                @error('date_of_birth')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="gender">Gender</label>
                                <select class="form-select @error('gender') is-invalid @enderror" id="gender" name="gender">
                                    <option value="">Not specified</option>
                                    @foreach ($options['genders'] as $value => $label)
                                        <option value="{{ $value }}" @selected((string) old('gender', $candidate->gender) === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('gender')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="location">Location</label>
                                <div class="addon">
                                    <i class="bi bi-geo-alt"></i>
                                    <input class="form-control @error('location') is-invalid @enderror" id="location" name="location" type="text" placeholder="Dubai, UAE" value="{{ old('location', $candidate->location) }}">
                                </div>
                                @error('location')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="address_line">Address</label>
                                <input class="form-control @error('address_line') is-invalid @enderror" id="address_line" name="address_line" type="text" value="{{ old('address_line', $candidate->address_line) }}">
                                @error('address_line')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="city">City</label>
                                <input class="form-control @error('city') is-invalid @enderror" id="city" name="city" type="text" value="{{ old('city', $candidate->city) }}">
                                @error('city')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="region">Region / state</label>
                                <input class="form-control @error('region') is-invalid @enderror" id="region" name="region" type="text" value="{{ old('region', $candidate->region) }}">
                                @error('region')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="country">Country</label>
                                <input class="form-control @error('country') is-invalid @enderror" id="country" name="country" type="text" value="{{ old('country', $candidate->country) }}">
                                @error('country')<div class="err">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Professional profile --}}
                <section class="panel" id="sec-profile">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-briefcase"></i></span>
                        <div>
                            <h2 class="panel-title">Professional profile</h2>
                            <p class="panel-sub">Headline, summary and compensation expectations</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="professional_category_id">Professional category</label>
                                <select class="form-select @error('professional_category_id') is-invalid @enderror" id="professional_category_id" name="professional_category_id" data-searchable data-placeholder="Select category">
                                    <option value="">Not specified</option>
                                    @foreach ($categoryOptions as $id => $name)
                                        <option value="{{ $id }}" @selected((string) old('professional_category_id', $candidate->professional_category_id) === (string) $id)>{{ $name }}</option>
                                    @endforeach
                                </select>
                                @error('professional_category_id')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="availability">Availability</label>
                                <select class="form-select @error('availability') is-invalid @enderror" id="availability" name="availability">
                                    <option value="">Not specified</option>
                                    @foreach ($options['availability'] as $value => $label)
                                        <option value="{{ $value }}" @selected((string) $availabilityValue === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('availability')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="headline">Headline</label>
                                <input class="form-control @error('headline') is-invalid @enderror" id="headline" name="headline" type="text" value="{{ old('headline', $candidate->headline) }}">
                                @error('headline')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="summary">Professional summary</label>
                                <textarea class="form-control @error('summary') is-invalid @enderror" id="summary" name="summary" rows="5">{{ old('summary', $candidate->summary) }}</textarea>
                                @error('summary')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="expected_salary">Expected salary</label>
                                <input class="form-control @error('expected_salary') is-invalid @enderror" id="expected_salary" name="expected_salary" type="number" step="0.01" min="0" value="{{ old('expected_salary', $candidate->expected_salary) }}">
                                @error('expected_salary')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="salary_currency">Currency</label>
                                <select class="form-select @error('salary_currency') is-invalid @enderror" id="salary_currency" name="salary_currency">
                                    @foreach ($options['currencies'] as $value => $label)
                                        <option value="{{ $value }}" @selected((string) $salaryCurrencyValue === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('salary_currency')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="salary_period">Salary period</label>
                                <select class="form-select @error('salary_period') is-invalid @enderror" id="salary_period" name="salary_period">
                                    @foreach ($options['salaryPeriods'] as $value => $label)
                                        <option value="{{ $value }}" @selected((string) $salaryPeriodValue === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('salary_period')<div class="err">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Skills --}}
                <section class="panel" id="sec-skills">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-lightning-charge"></i></span>
                        <div>
                            <h2 class="panel-title">Skills</h2>
                            <p class="panel-sub">Add a known skill or type a new one</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        <div class="repeater" data-repeater="skills">
                            <div class="repeater-rows">
                                @foreach ($skillRows as $index => $skill)
                                    @php $isTpl = $index === $T; @endphp
                                    @if ($isTpl)<template data-repeater-template>@endif
                                    <div class="repeater-row" data-index="{{ $index }}">
                                        <div class="rrow-head">
                                            <span class="rrow-title">Skill</span>
                                            <button class="rrow-remove" type="button" data-repeater-remove aria-label="Remove skill"><i class="bi bi-trash"></i> Remove</button>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-5">
                                                <label class="form-label">Skill</label>
                                                <select class="form-select {{ $inv('skills.'.$index.'.id') }}" name="skills[{{ $index }}][id]" data-searchable data-placeholder="Select skill">
                                                    <option value="">New skill</option>
                                                    @foreach ($skillOptions as $id => $name)
                                                        <option value="{{ $id }}" @selected((int) ($skill['id'] ?? 0) === (int) $id)>{{ $name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-7">
                                                <label class="form-label">Name <span class="text-secondary fw-normal">(for a new skill)</span></label>
                                                <input class="form-control {{ $inv('skills.'.$index.'.name') }}" name="skills[{{ $index }}][name]" value="{{ old('skills.'.$index.'.name', $skill['name'] ?? '') }}">
                                            </div>
                                            <div class="col-md-8">
                                                <label class="form-label">Proficiency</label>
                                                <select class="form-select {{ $inv('skills.'.$index.'.proficiency') }}" name="skills[{{ $index }}][proficiency]">
                                                    @foreach ($options['skillProficiency'] as $value => $label)
                                                        <option value="{{ $value }}" @selected(($skill['proficiency'] ?? 'intermediate') === $value)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Years</label>
                                                <input class="form-control {{ $inv('skills.'.$index.'.years_experience') }}" name="skills[{{ $index }}][years_experience]" type="number" min="0" max="60" value="{{ old('skills.'.$index.'.years_experience', $skill['years_experience'] ?? '') }}">
                                            </div>
                                        </div>
                                    </div>
                                    @if ($isTpl)</template>@endif
                                @endforeach
                            </div>
                            <button class="add-row" type="button" data-repeater-add><i class="bi bi-plus-lg"></i> Add skill</button>
                        </div>
                    </div>
                </section>

                {{-- Experience --}}
                <section class="panel" id="sec-experience">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-building"></i></span>
                        <div>
                            <h2 class="panel-title">Work experience</h2>
                            <p class="panel-sub">Employment history</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        <div class="repeater" data-repeater="experiences">
                            <div class="repeater-rows">
                                @foreach ($experienceRows as $index => $experience)
                                    @php $isTpl = $index === $T; @endphp
                                    @if ($isTpl)<template data-repeater-template>@endif
                                    <div class="repeater-row" data-index="{{ $index }}">
                                        <div class="rrow-head">
                                            <span class="rrow-title">Experience</span>
                                            <button class="rrow-remove" type="button" data-repeater-remove aria-label="Remove experience"><i class="bi bi-trash"></i> Remove</button>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Company</label>
                                                <input class="form-control {{ $inv('experiences.'.$index.'.company_name') }}" name="experiences[{{ $index }}][company_name]" value="{{ old('experiences.'.$index.'.company_name', $experience['company_name'] ?? '') }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Job title</label>
                                                <input class="form-control {{ $inv('experiences.'.$index.'.job_title') }}" name="experiences[{{ $index }}][job_title]" value="{{ old('experiences.'.$index.'.job_title', $experience['job_title'] ?? '') }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Employment type</label>
                                                <select class="form-select {{ $inv('experiences.'.$index.'.employment_type_id') }}" name="experiences[{{ $index }}][employment_type_id]">
                                                    <option value="">Not specified</option>
                                                    @foreach ($employmentOptions as $id => $name)
                                                        <option value="{{ $id }}" @selected((int) ($experience['employment_type_id'] ?? 0) === (int) $id)>{{ $name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Location</label>
                                                <input class="form-control {{ $inv('experiences.'.$index.'.location') }}" name="experiences[{{ $index }}][location]" value="{{ old('experiences.'.$index.'.location', $experience['location'] ?? '') }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Start date</label>
                                                <input class="form-control {{ $inv('experiences.'.$index.'.start_date') }}" name="experiences[{{ $index }}][start_date]" type="date" value="{{ old('experiences.'.$index.'.start_date', $toDate($experience['start_date'] ?? null)) }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">End date</label>
                                                <input class="form-control {{ $inv('experiences.'.$index.'.end_date') }}" name="experiences[{{ $index }}][end_date]" type="date" value="{{ old('experiences.'.$index.'.end_date', $toDate($experience['end_date'] ?? null)) }}">
                                            </div>
                                            <div class="col-md-4 d-flex align-items-end">
                                                <label class="check-inline">
                                                    <input type="hidden" name="experiences[{{ $index }}][is_current]" value="0">
                                                    <input class="form-check-input" type="checkbox" name="experiences[{{ $index }}][is_current]" value="1" @checked(! empty($experience['is_current']))>
                                                    I currently work here
                                                </label>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Description</label>
                                                <textarea class="form-control {{ $inv('experiences.'.$index.'.description') }}" name="experiences[{{ $index }}][description]" rows="3">{{ old('experiences.'.$index.'.description', $experience['description'] ?? '') }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                    @if ($isTpl)</template>@endif
                                @endforeach
                            </div>
                            <button class="add-row" type="button" data-repeater-add><i class="bi bi-plus-lg"></i> Add experience</button>
                        </div>
                    </div>
                </section>

                {{-- Education --}}
                <section class="panel" id="sec-education">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-mortarboard"></i></span>
                        <div>
                            <h2 class="panel-title">Education</h2>
                            <p class="panel-sub">Academic qualifications</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        <div class="repeater" data-repeater="educations">
                            <div class="repeater-rows">
                                @foreach ($educationRows as $index => $education)
                                    @php $isTpl = $index === $T; @endphp
                                    @if ($isTpl)<template data-repeater-template>@endif
                                    <div class="repeater-row" data-index="{{ $index }}">
                                        <div class="rrow-head">
                                            <span class="rrow-title">Education</span>
                                            <button class="rrow-remove" type="button" data-repeater-remove aria-label="Remove education"><i class="bi bi-trash"></i> Remove</button>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Institution</label>
                                                <input class="form-control {{ $inv('educations.'.$index.'.institution') }}" name="educations[{{ $index }}][institution]" value="{{ old('educations.'.$index.'.institution', $education['institution'] ?? '') }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Qualification</label>
                                                <input class="form-control {{ $inv('educations.'.$index.'.qualification') }}" name="educations[{{ $index }}][qualification]" value="{{ old('educations.'.$index.'.qualification', $education['qualification'] ?? '') }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Field of study</label>
                                                <input class="form-control {{ $inv('educations.'.$index.'.field_of_study') }}" name="educations[{{ $index }}][field_of_study]" value="{{ old('educations.'.$index.'.field_of_study', $education['field_of_study'] ?? '') }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Grade</label>
                                                <input class="form-control {{ $inv('educations.'.$index.'.grade') }}" name="educations[{{ $index }}][grade]" value="{{ old('educations.'.$index.'.grade', $education['grade'] ?? '') }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Start date</label>
                                                <input class="form-control {{ $inv('educations.'.$index.'.start_date') }}" name="educations[{{ $index }}][start_date]" type="date" value="{{ old('educations.'.$index.'.start_date', $toDate($education['start_date'] ?? null)) }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">End date</label>
                                                <input class="form-control {{ $inv('educations.'.$index.'.end_date') }}" name="educations[{{ $index }}][end_date]" type="date" value="{{ old('educations.'.$index.'.end_date', $toDate($education['end_date'] ?? null)) }}">
                                            </div>
                                            <div class="col-md-4 d-flex align-items-end">
                                                <label class="check-inline">
                                                    <input type="hidden" name="educations[{{ $index }}][is_current]" value="0">
                                                    <input class="form-check-input" type="checkbox" name="educations[{{ $index }}][is_current]" value="1" @checked(! empty($education['is_current']))>
                                                    Currently studying
                                                </label>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Description</label>
                                                <textarea class="form-control {{ $inv('educations.'.$index.'.description') }}" name="educations[{{ $index }}][description]" rows="2">{{ old('educations.'.$index.'.description', $education['description'] ?? '') }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                    @if ($isTpl)</template>@endif
                                @endforeach
                            </div>
                            <button class="add-row" type="button" data-repeater-add><i class="bi bi-plus-lg"></i> Add education</button>
                        </div>
                    </div>
                </section>

                {{-- Certifications --}}
                <section class="panel" id="sec-certifications">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-patch-check"></i></span>
                        <div>
                            <h2 class="panel-title">Certifications</h2>
                            <p class="panel-sub">Licences and professional certifications</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        <div class="repeater" data-repeater="certifications">
                            <div class="repeater-rows">
                                @foreach ($certificationRows as $index => $certification)
                                    @php $isTpl = $index === $T; @endphp
                                    @if ($isTpl)<template data-repeater-template>@endif
                                    <div class="repeater-row" data-index="{{ $index }}">
                                        <div class="rrow-head">
                                            <span class="rrow-title">Certification</span>
                                            <button class="rrow-remove" type="button" data-repeater-remove aria-label="Remove certification"><i class="bi bi-trash"></i> Remove</button>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Name</label>
                                                <input class="form-control {{ $inv('certifications.'.$index.'.name') }}" name="certifications[{{ $index }}][name]" value="{{ old('certifications.'.$index.'.name', $certification['name'] ?? '') }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Issuing organisation</label>
                                                <input class="form-control {{ $inv('certifications.'.$index.'.issuing_organization') }}" name="certifications[{{ $index }}][issuing_organization]" value="{{ old('certifications.'.$index.'.issuing_organization', $certification['issuing_organization'] ?? '') }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Issue date</label>
                                                <input class="form-control {{ $inv('certifications.'.$index.'.issue_date') }}" name="certifications[{{ $index }}][issue_date]" type="date" value="{{ old('certifications.'.$index.'.issue_date', $toDate($certification['issue_date'] ?? null)) }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Expiry date</label>
                                                <input class="form-control {{ $inv('certifications.'.$index.'.expiry_date') }}" name="certifications[{{ $index }}][expiry_date]" type="date" value="{{ old('certifications.'.$index.'.expiry_date', $toDate($certification['expiry_date'] ?? null)) }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Credential ID</label>
                                                <input class="form-control {{ $inv('certifications.'.$index.'.credential_id') }}" name="certifications[{{ $index }}][credential_id]" value="{{ old('certifications.'.$index.'.credential_id', $certification['credential_id'] ?? '') }}">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Credential URL</label>
                                                <input class="form-control {{ $inv('certifications.'.$index.'.credential_url') }}" name="certifications[{{ $index }}][credential_url]" value="{{ old('certifications.'.$index.'.credential_url', $certification['credential_url'] ?? '') }}">
                                            </div>
                                        </div>
                                    </div>
                                    @if ($isTpl)</template>@endif
                                @endforeach
                            </div>
                            <button class="add-row" type="button" data-repeater-add><i class="bi bi-plus-lg"></i> Add certification</button>
                        </div>
                    </div>
                </section>

                {{-- Languages --}}
                <section class="panel" id="sec-languages">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-translate"></i></span>
                        <div>
                            <h2 class="panel-title">Languages</h2>
                            <p class="panel-sub">Spoken and written languages</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        <div class="repeater" data-repeater="languages">
                            <div class="repeater-rows">
                                @foreach ($languageRows as $index => $language)
                                    @php $isTpl = $index === $T; @endphp
                                    @if ($isTpl)<template data-repeater-template>@endif
                                    <div class="repeater-row" data-index="{{ $index }}">
                                        <div class="rrow-compact">
                                            <div class="grow">
                                                <input class="form-control {{ $inv('languages.'.$index.'.language') }}" name="languages[{{ $index }}][language]" placeholder="Language" aria-label="Language" value="{{ old('languages.'.$index.'.language', $language['language'] ?? '') }}">
                                            </div>
                                            <div class="grow">
                                                <select class="form-select {{ $inv('languages.'.$index.'.proficiency') }}" name="languages[{{ $index }}][proficiency]" aria-label="Proficiency">
                                                    @foreach ($options['languageProficiency'] as $value => $label)
                                                        <option value="{{ $value }}" @selected(($language['proficiency'] ?? 'professional') === $value)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <button class="rrow-remove" type="button" data-repeater-remove aria-label="Remove language"><i class="bi bi-trash"></i></button>
                                        </div>
                                    </div>
                                    @if ($isTpl)</template>@endif
                                @endforeach
                            </div>
                            <button class="add-row" type="button" data-repeater-add><i class="bi bi-plus-lg"></i> Add language</button>
                        </div>
                    </div>
                </section>
            </div>

            {{-- =================== Side column =================== --}}
            <div class="col-xl-4">
                {{-- Preferences --}}
                <section class="panel" id="sec-preferences">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-sliders"></i></span>
                        <div>
                            <h2 class="panel-title">Job preferences</h2>
                            <p class="panel-sub">Preferred roles, locations and compensation</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="pref_category">Preferred category</label>
                                <select class="form-select" id="pref_category" name="preferences[job_category_id]" data-searchable data-placeholder="Select category">
                                    <option value="">Not specified</option>
                                    @foreach ($categoryOptions as $id => $name)
                                        <option value="{{ $id }}" @selected((string) old('preferences.job_category_id', $preferences['job_category_id'] ?? null) === (string) $id)>{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="pref_employment">Preferred employment type</label>
                                <select class="form-select" id="pref_employment" name="preferences[employment_type_id]" data-searchable data-placeholder="Select type">
                                    <option value="">Not specified</option>
                                    @foreach ($employmentOptions as $id => $name)
                                        <option value="{{ $id }}" @selected((string) old('preferences.employment_type_id', $preferences['employment_type_id'] ?? null) === (string) $id)>{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="pref_location">Preferred location</label>
                                <input class="form-control" id="pref_location" name="preferences[preferred_location]" type="text" value="{{ old('preferences.preferred_location', $preferences['preferred_location'] ?? null) }}">
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="pref_locations">Preferred locations</label>
                                @php $pickedLocations = $picked('preferences.preferred_locations', $preferences['preferred_locations'] ?? []); @endphp
                                <select class="form-select" id="pref_locations" name="preferences[preferred_locations][]" multiple data-searchable data-placeholder="Select locations">
                                    @foreach ($locationOptions as $value => $label)
                                        <option value="{{ $value }}" @selected(in_array((string) $value, $pickedLocations, true))>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <div class="hint">Search and select multiple locations.</div>
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="pref_categories">Preferred categories</label>
                                @php $pickedCategories = $picked('preferences.preferred_job_category_ids', $preferences['preferred_job_category_ids'] ?? []); @endphp
                                <select class="form-select" id="pref_categories" name="preferences[preferred_job_category_ids][]" multiple data-searchable data-placeholder="Select categories">
                                    @foreach ($categoryOptions as $id => $name)
                                        <option value="{{ $id }}" @selected(in_array((string) $id, $pickedCategories, true))>{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="pref_types">Preferred employment types</label>
                                @php $pickedTypes = $picked('preferences.preferred_employment_type_ids', $preferences['preferred_employment_type_ids'] ?? []); @endphp
                                <select class="form-select" id="pref_types" name="preferences[preferred_employment_type_ids][]" multiple data-searchable data-placeholder="Select employment types">
                                    @foreach ($employmentOptions as $id => $name)
                                        <option value="{{ $id }}" @selected(in_array((string) $id, $pickedTypes, true))>{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="pref_salary">Minimum salary</label>
                                <input class="form-control" id="pref_salary" name="preferences[minimum_salary]" type="number" step="0.01" min="0" value="{{ old('preferences.minimum_salary', $preferences['minimum_salary'] ?? null) }}">
                            </div>

                            <div class="col-6">
                                <label class="form-label" for="pref_currency">Currency</label>
                                <select class="form-select" id="pref_currency" name="preferences[salary_currency]">
                                    @foreach ($options['currencies'] as $value => $label)
                                        <option value="{{ $value }}" @selected((string) old('preferences.salary_currency', $preferences['salary_currency'] ?? 'USD') === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-6">
                                <label class="form-label" for="pref_period">Period</label>
                                <select class="form-select" id="pref_period" name="preferences[salary_period]">
                                    @foreach ($options['salaryPeriods'] as $value => $label)
                                        <option value="{{ $value }}" @selected((string) old('preferences.salary_period', $preferences['salary_period'] ?? 'year') === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="pref_availability">Availability</label>
                                <select class="form-select" id="pref_availability" name="preferences[availability]">
                                    <option value="">Not specified</option>
                                    @foreach ($options['availability'] as $value => $label)
                                        <option value="{{ $value }}" @selected((string) old('preferences.availability', $preferences['availability'] ?? null) === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12">
                                <div class="toggle-row">
                                    <label for="pref_relocate" class="mb-0" style="cursor:pointer">
                                        <div class="t">Open to relocation</div>
                                        <div class="s">Willing to move for the right role</div>
                                    </label>
                                    <div class="form-check form-switch">
                                        <input type="hidden" name="preferences[is_open_to_relocate]" value="0">
                                        <input class="form-check-input" id="pref_relocate" name="preferences[is_open_to_relocate]" type="checkbox" role="switch" value="1" @checked(old('preferences.is_open_to_relocate', $preferences['is_open_to_relocate'] ?? false))>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Notifications --}}
                <section class="panel" id="sec-notifications">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-bell"></i></span>
                        <div>
                            <h2 class="panel-title">Notifications</h2>
                            <p class="panel-sub">Candidate notification preferences</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        @foreach ([
                            'application_updates' => ['Application updates', 'Status changes on their applications', true],
                            'interview_updates' => ['Interview updates', 'Invitations, changes and reminders', true],
                            'job_alerts' => ['Job alerts', 'New roles that match their profile', true],
                            'marketing' => ['Marketing messages', 'News, tips and promotions', false],
                        ] as $key => [$title, $desc, $default])
                            <div class="toggle-row">
                                <label for="notif_{{ $key }}" class="mb-0" style="cursor:pointer">
                                    <div class="t">{{ $title }}</div>
                                    <div class="s">{{ $desc }}</div>
                                </label>
                                <div class="form-check form-switch">
                                    <input type="hidden" name="notifications[{{ $key }}]" value="0">
                                    <input class="form-check-input" id="notif_{{ $key }}" name="notifications[{{ $key }}]" type="checkbox" role="switch" value="1" @checked(old('notifications.'.$key, $notifications[$key] ?? $default))>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>
        </div>

        {{-- =================== Action bar =================== --}}
        <div class="action-bar">
            <div class="ab-info">
                <i class="bi bi-info-circle"></i>
                <span>{{ $isEdit ? 'Changes apply to the candidate’s profile once saved.' : 'A random password is generated if you leave it blank.' }}</span>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a class="btn-ghost-x" href="{{ $cancelUrl }}">Cancel</a>
                <button class="btn-primary-x" id="saveCandidate" type="submit">
                    <i class="bi bi-check-lg"></i>
                    <span id="saveLabel">{{ $isEdit ? 'Save changes' : 'Create candidate' }}</span>
                </button>
            </div>
        </div>
    </form>
</div>

@push('scripts')
    <script>
        /* ---- Repeaters (same contract as before: data-repeater, __INDEX__ template, data-index) ---- */
        document.querySelectorAll('[data-repeater]').forEach(function (root) {
            const rows = root.querySelector('.repeater-rows');
            const template = root.querySelector('[data-repeater-template]');
            const add = root.querySelector('[data-repeater-add]');

            if (!rows || !template || !add) return;

            add.addEventListener('click', function () {
                const indexes = Array.from(rows.querySelectorAll('.repeater-row'))
                    .map(function (row) { return Number(row.dataset.index || 0); });
                const next = indexes.length ? Math.max.apply(null, indexes) + 1 : 0;
                const wrapper = document.createElement('div');
                wrapper.innerHTML = template.innerHTML.replaceAll('__INDEX__', String(next));
                const row = wrapper.firstElementChild;
                if (row) {
                    row.dataset.index = String(next);
                    rows.appendChild(row);
                    const first = row.querySelector('input:not([type="hidden"]), select, textarea');
                    if (first) first.focus({ preventScroll: false });
                }
            });

            rows.addEventListener('click', function (event) {
                const button = event.target.closest('[data-repeater-remove]');
                if (button) {
                    const row = button.closest('.repeater-row');
                    if (row) row.remove();
                }
            });
        });

        (function () {
            /* ---- Password visibility ---- */
            var pass = document.getElementById('password');
            var toggle = document.getElementById('togglePass');
            var icon = document.getElementById('togglePassIcon');
            if (pass && toggle) {
                toggle.addEventListener('click', function () {
                    var show = pass.type === 'password';
                    pass.type = show ? 'text' : 'password';
                    icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
                    toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                    toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                });
            }

            /* ---- Jump nav highlight ---- */
            var links = Array.prototype.slice.call(document.querySelectorAll('#jumpNav a'));
            if ('IntersectionObserver' in window && links.length) {
                var map = {};
                links.forEach(function (a) { map[a.dataset.spy] = a; });
                var observer = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting && map[entry.target.id]) {
                            links.forEach(function (a) { a.classList.remove('is-active'); });
                            map[entry.target.id].classList.add('is-active');
                        }
                    });
                }, { rootMargin: '-20% 0px -65% 0px' });
                Object.keys(map).forEach(function (id) {
                    var el = document.getElementById(id);
                    if (el) observer.observe(el);
                });
            }

            /* ---- Prevent double submit ---- */
            var form = document.getElementById('candidateForm');
            var save = document.getElementById('saveCandidate');
            if (form && save) {
                form.addEventListener('submit', function () {
                    setTimeout(function () {
                        save.disabled = true;
                        document.getElementById('saveLabel').textContent = 'Saving…';
                    }, 0);
                });
            }
        })();
    </script>
@endpush