@extends('admin.layouts.master')

@section('title', $mode === 'create' ? 'New Job' : 'Edit Job')
@section('heading', $mode === 'create' ? 'New Job' : 'Edit Job')
@section('subheading', $mode === 'create' ? 'Create a vacancy as a draft before publishing' : $job->job_id.' · '.$job->slug)

@section('content')
    @php
        $workMode = old('work_mode', $job->work_mode?->value ?? 'onsite');
        $salaryCurrency = old('salary_currency', $job->salary_currency ?? 'USD');
        $salaryPeriod = old('salary_period', $job->salary_period?->value ?? 'year');

        $contentFields = [
            'description' => ['Description', true],
            'responsibilities' => ['Responsibilities', true],
            'requirements' => ['Requirements', true],
            'benefits' => ['Benefits', false],
        ];
        $activeTab = collect(array_keys($contentFields))->first(fn ($f) => $errors->has($f)) ?? 'description';

        $backUrl = route('admin.jobs.index');
    @endphp

    <style>
        .jf {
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

        .jf a { text-decoration: none; }
        .jf .back { display: inline-flex; align-items: center; gap: .4rem; margin-bottom: 1rem; font-size: .85rem; font-weight: 600; color: var(--f-muted); }
        .jf .back:hover { color: var(--f-blue); }

        /* ---------- Panels ---------- */
        .jf .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .jf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .jf .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
        .jf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .jf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .jf .panel-body { padding: 1.35rem; }

        /* ---------- Fields ---------- */
        .jf .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); }
        .jf .req { margin-left: .15rem; color: var(--f-danger); }
        .jf .hint { margin-top: .4rem; font-size: .78rem; color: var(--f-muted); }
        .jf .err { margin-top: .4rem; font-size: .8rem; font-weight: 500; color: var(--f-danger); }

        .jf .form-control,
        .jf .form-select {
            min-height: 2.75rem;
            border-radius: .65rem;
            border-color: var(--f-line);
            background-color: var(--f-soft);
            font-size: .92rem;
            transition: border-color .15s, box-shadow .15s, background-color .15s;
        }

        .jf textarea.form-control { padding-top: .7rem; padding-bottom: .7rem; line-height: 1.6; }
        .jf .form-control::placeholder { color: #a8b3c4; }
        .jf .form-control:focus,
        .jf .form-select:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); }
        .jf .form-control.is-invalid,
        .jf .form-select.is-invalid { border-color: var(--f-danger); background-image: none; }
        .jf .form-select.is-invalid { background-image: var(--bs-form-select-bg-img); }

        .jf select[size] { padding: .35rem; background-image: none; }
        .jf select[size] option { padding: .5rem .65rem; border-radius: .45rem; font-size: .88rem; }

        .jf .addon { position: relative; }
        .jf .addon > .bi { position: absolute; left: .9rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
        .jf .addon .form-control { padding-left: 2.6rem; }
        .jf .search-mini .form-control { min-height: 2.4rem; font-size: .86rem; }

        /* ---------- Segmented ---------- */
        .jf .seg { display: grid; grid-template-columns: repeat(3, 1fr); gap: .25rem; padding: .25rem; border: 1px solid var(--f-line); border-radius: .75rem; background: var(--f-soft); }
        .jf .seg input { position: absolute; opacity: 0; pointer-events: none; }
        .jf .seg label { display: flex; align-items: center; justify-content: center; gap: .4rem; min-height: 2.25rem; margin: 0; border-radius: .55rem; font-size: .86rem; font-weight: 600; color: var(--f-muted); cursor: pointer; transition: background-color .15s, color .15s, box-shadow .15s; }
        .jf .seg input:checked + label { background: #fff; color: var(--f-ink); box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
        .jf .seg input:checked + label .bi { color: var(--f-blue); }
        .jf .seg input:focus-visible + label { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 1px; }

        /* ---------- Content tabs ---------- */
        .jf .tabs { display: flex; gap: .25rem; margin: -.35rem 0 1rem; border-bottom: 1px solid var(--f-line); overflow-x: auto; scrollbar-width: none; }
        .jf .tabs::-webkit-scrollbar { display: none; }

        .jf .tab { position: relative; flex: none; display: inline-flex; align-items: center; gap: .4rem; padding: .6rem .9rem .8rem; border: 0; background: transparent; font-size: .86rem; font-weight: 600; color: var(--f-muted); transition: color .15s; }
        .jf .tab:hover { color: var(--f-ink); }
        .jf .tab[aria-selected="true"] { color: var(--f-blue); }
        .jf .tab[aria-selected="true"]::after { content: ""; position: absolute; left: .5rem; right: .5rem; bottom: -1px; height: 2px; border-radius: 2px 2px 0 0; background: var(--f-blue); }
        .jf .tab .dot { width: .5rem; height: .5rem; border-radius: 50%; background: var(--f-danger); }
        .jf .tab .filled { font-size: .72rem; color: #65a30d; }

        /* ---------- Toggle rows ---------- */
        .jf .toggle-row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .85rem 1rem; border: 1px solid var(--f-line); border-radius: .75rem; background: var(--f-soft); }
        .jf .toggle-row .t { font-size: .88rem; font-weight: 700; color: var(--f-ink); }
        .jf .toggle-row .s { font-size: .76rem; color: var(--f-muted); }
        .jf .form-switch { margin: 0; padding: 0; min-height: 0; }
        .jf .form-switch .form-check-input { width: 2.5rem; height: 1.4rem; margin: 0; float: none; cursor: pointer; border-color: #cbd5e1; }
        .jf .form-switch .form-check-input:checked { background-color: var(--f-blue); border-color: var(--f-blue); }
        .jf .form-switch .form-check-input:focus { box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); border-color: var(--f-blue); }

        /* ---------- Search preview ---------- */
        .jf .serp { margin-top: 1rem; padding: .9rem 1rem; border: 1px dashed #cbd5e1; border-radius: .75rem; background: #fff; }
        .jf .serp .u { font-size: .74rem; color: #475569; word-break: break-all; }
        .jf .serp .ti { margin: .15rem 0; font-size: 1.02rem; font-weight: 600; line-height: 1.3; color: #1a0dab; }
        .jf .serp .de { font-size: .82rem; line-height: 1.5; color: #4b5563; }
        .jf .serp-label { margin-bottom: .4rem; font-size: .74rem; font-weight: 600; color: var(--f-muted); }
        .jf .count { font-size: .74rem; color: var(--f-muted); font-weight: 500; }
        .jf .count.over { color: var(--f-danger); font-weight: 700; }

        /* ---------- Timeline ---------- */
        .jf .timeline { list-style: none; margin: 0; padding: 0; }
        .jf .timeline li { position: relative; display: flex; gap: 1rem; padding-bottom: 1.25rem; }
        .jf .timeline li:last-child { padding-bottom: 0; }
        .jf .timeline li:not(:last-child)::before { content: ""; position: absolute; left: .42rem; top: 1.2rem; bottom: -.1rem; width: 2px; background: var(--f-line); }
        .jf .timeline .pin { flex: none; width: .9rem; height: .9rem; margin-top: .3rem; border: 3px solid #fff; border-radius: 50%; background: var(--f-blue); box-shadow: 0 0 0 1px #c7d6fb; position: relative; z-index: 1; }
        .jf .timeline .note { font-size: .86rem; font-weight: 600; color: var(--f-ink); }
        .jf .timeline .when { font-size: .76rem; color: var(--f-muted); }

        /* ---------- Action bar ---------- */
        .jf .action-bar {
            position: sticky;
            bottom: 0;
            z-index: 10;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            margin-top: .5rem;
            padding: .85rem 1.25rem;
            border: 1px solid var(--f-line);
            border-radius: .9rem;
            background: rgba(255, 255, 255, .92);
            -webkit-backdrop-filter: saturate(180%) blur(10px);
                    backdrop-filter: saturate(180%) blur(10px);
            box-shadow: 0 -8px 24px -14px rgba(15, 23, 42, .25);
        }

        .jf .ab-info { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem .75rem; font-size: .84rem; color: var(--f-muted); }
        .jf .id-chip { padding: .15rem .6rem; border: 1px solid var(--f-line); border-radius: 999px; background: var(--f-soft); font-size: .78rem; font-weight: 700; color: var(--f-text); }

        .jf .btn-primary-x,
        .jf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.3rem; border-radius: .65rem; font-size: .9rem; font-weight: 700; transition: background-color .15s, border-color .15s, opacity .15s; }
        .jf .btn-primary-x { border: 0; background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .jf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .jf .btn-primary-x:disabled { opacity: .6; cursor: not-allowed; }
        .jf .btn-ghost-x { border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .jf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }

        .jf .btn-primary-x:focus-visible,
        .jf .btn-ghost-x:focus-visible,
        .jf .back:focus-visible,
        .jf .tab:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        @media (prefers-reduced-motion: reduce) { .jf * { transition: none !important; } }
    </style>

    <div class="jf">
        <a class="back" href="{{ $backUrl }}"><i class="bi bi-arrow-left"></i> Back to jobs</a>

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

        <form method="POST" id="jobForm" action="{{ $mode === 'create' ? route('admin.jobs.store') : route('admin.jobs.update', $job) }}">
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif

            <div class="row g-3">
                {{-- =================== Main column =================== --}}
                <div class="col-xl-8">
                    {{-- Basics --}}
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-briefcase"></i></span>
                            <div>
                                <h2 class="panel-title">Basics</h2>
                                <p class="panel-sub">The core details candidates see first</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label" for="title">Job title<span class="req" aria-hidden="true">*</span></label>
                                    <input class="form-control @error('title') is-invalid @enderror" id="title" name="title" type="text" value="{{ old('title', $job->title) }}" placeholder="e.g. Senior Laravel Developer" required>
                                    @error('title')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="company_id">Hiring company<span class="req" aria-hidden="true">*</span></label>
                                    <div class="addon search-mini mb-2">
                                        <i class="bi bi-search"></i>
                                        <input class="form-control" id="companySearch" type="search" placeholder="Type a Company ID or company name to filter the list" autocomplete="off">
                                    </div>
                                    <select class="form-select @error('company_id') is-invalid @enderror" id="company_id" name="company_id" size="6" data-searchable data-placeholder="Select hiring company" required>
                                        <option value="">Select an active company</option>
                                        @foreach ($options['companies'] as $company)
                                            <option value="{{ $company->id }}" @selected((int) old('company_id', $job->company_id) === $company->id)>{{ $company->company_id }} | {{ $company->name }}</option>
                                        @endforeach
                                    </select>
                                    <div class="hint">Companies are listed as Company ID first, followed by Company Name.</div>
                                    <div class="err d-none" id="companyNoMatch">No companies match your search.</div>
                                    @error('company_id')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="job_category_id">Category<span class="req" aria-hidden="true">*</span></label>
                                    <select class="form-select @error('job_category_id') is-invalid @enderror" id="job_category_id" name="job_category_id" data-searchable required>
                                        <option value="">Select category</option>
                                        @foreach ($options['categories'] as $category)
                                            <option value="{{ $category->id }}" @selected((int) old('job_category_id', $job->job_category_id) === $category->id)>{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('job_category_id')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="industry_id">Industry</label>
                                    <select class="form-select @error('industry_id') is-invalid @enderror" id="industry_id" name="industry_id" data-searchable>
                                        <option value="">No industry</option>
                                        @foreach ($options['industries'] as $industry)
                                            <option value="{{ $industry->id }}" @selected((int) old('industry_id', $job->industry_id) === $industry->id)>{{ $industry->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('industry_id')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="employment_type_id">Employment type<span class="req" aria-hidden="true">*</span></label>
                                    <select class="form-select @error('employment_type_id') is-invalid @enderror" id="employment_type_id" name="employment_type_id" data-searchable required>
                                        <option value="">Select employment type</option>
                                        @foreach ($options['employmentTypes'] as $type)
                                            <option value="{{ $type->id }}" @selected((int) old('employment_type_id', $job->employment_type_id) === $type->id)>{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('employment_type_id')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="experience_level_id">Experience level</label>
                                    <select class="form-select @error('experience_level_id') is-invalid @enderror" id="experience_level_id" name="experience_level_id" data-searchable>
                                        <option value="">Any level</option>
                                        @foreach ($options['experienceLevels'] as $level)
                                            <option value="{{ $level->id }}" @selected((int) old('experience_level_id', $job->experience_level_id) === $level->id)>{{ $level->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('experience_level_id')<div class="err">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- Location --}}
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-geo-alt"></i></span>
                            <div>
                                <h2 class="panel-title">Location</h2>
                                <p class="panel-sub">Where the role is based and how it is performed</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label" for="location">Display location<span class="req" aria-hidden="true">*</span></label>
                                    <div class="addon">
                                        <i class="bi bi-geo-alt"></i>
                                        <input class="form-control @error('location') is-invalid @enderror" id="location" name="location" type="text" value="{{ old('location', $job->location) }}" placeholder="e.g. Dubai, UAE" required>
                                    </div>
                                    @error('location')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="city">City</label>
                                    <input class="form-control @error('city') is-invalid @enderror" id="city" name="city" type="text" value="{{ old('city', $job->city) }}">
                                    @error('city')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="country">Country</label>
                                    <input class="form-control @error('country') is-invalid @enderror" id="country" name="country" type="text" value="{{ old('country', $job->country) }}">
                                    @error('country')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <span class="form-label d-block" id="workModeLabel">Work mode</span>
                                    <div class="seg" role="radiogroup" aria-labelledby="workModeLabel">
                                        <input id="wm-onsite" name="work_mode" type="radio" value="onsite" @checked($workMode === 'onsite')>
                                        <label for="wm-onsite"><i class="bi bi-building"></i> On-site</label>
                                        <input id="wm-remote" name="work_mode" type="radio" value="remote" @checked($workMode === 'remote')>
                                        <label for="wm-remote"><i class="bi bi-house-door"></i> Remote</label>
                                        <input id="wm-hybrid" name="work_mode" type="radio" value="hybrid" @checked($workMode === 'hybrid')>
                                        <label for="wm-hybrid"><i class="bi bi-arrow-left-right"></i> Hybrid</label>
                                    </div>
                                    @error('work_mode')<div class="err">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- Content --}}
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-card-text"></i></span>
                            <div>
                                <h2 class="panel-title">Job content</h2>
                                <p class="panel-sub">Describe the role, expectations and benefits</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="tabs" role="tablist" aria-label="Job content sections">
                                @foreach ($contentFields as $field => [$label, $required])
                                    <button class="tab" type="button" role="tab" id="tab-{{ $field }}" data-pane="{{ $field }}" aria-controls="pane-{{ $field }}" aria-selected="{{ $activeTab === $field ? 'true' : 'false' }}" tabindex="{{ $activeTab === $field ? '0' : '-1' }}">
                                        {{ $label }}@if ($required)<span class="req" aria-hidden="true" style="margin-left:0">*</span>@endif
                                        @if ($errors->has($field))<span class="dot" title="This section has an error"></span>@endif
                                    </button>
                                @endforeach
                            </div>

                            @foreach ($contentFields as $field => [$label, $required])
                                <div id="pane-{{ $field }}" role="tabpanel" aria-labelledby="tab-{{ $field }}" @if ($activeTab !== $field) hidden @endif>
                                    <label class="visually-hidden" for="{{ $field }}">{{ $label }}</label>
                                    <textarea class="form-control @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}" rows="10">{{ old($field, $job->{$field}) }}</textarea>
                                    <div class="hint">Basic HTML is allowed and is sanitized before display.</div>
                                    @error($field)<div class="err">{{ $message }}</div>@enderror
                                </div>
                            @endforeach

                            <div class="mt-4">
                                <label class="form-label" for="required_skills">Required skills</label>
                                <div class="addon">
                                    <i class="bi bi-tags"></i>
                                    <input class="form-control @error('required_skills') is-invalid @enderror" id="required_skills" name="required_skills" type="text" value="{{ old('required_skills', $job->required_skills) }}" placeholder="PHP, Laravel, MySQL">
                                </div>
                                <div class="hint">Separate skills with commas.</div>
                                @error('required_skills')<div class="err">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </section>

                    {{-- Status history --}}
                    @if ($mode === 'edit' && $job->statusHistories->isNotEmpty())
                        <section class="panel">
                            <header class="panel-head">
                                <span class="panel-icon"><i class="bi bi-clock-history"></i></span>
                                <div>
                                    <h2 class="panel-title">Status activity</h2>
                                    <p class="panel-sub">Publication and lifecycle history</p>
                                </div>
                            </header>

                            <div class="panel-body">
                                <ul class="timeline">
                                    @foreach ($job->statusHistories as $history)
                                        <li>
                                            <span class="pin"></span>
                                            <div>
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                    <x-admin.badge :status="$history->to_status?->value" :value="$history->to_status?->label()" />
                                                    <span class="note">{{ $history->note ?: 'Status changed.' }}</span>
                                                </div>
                                                <div class="when">{{ $history->created_at?->format('M j, Y g:i A') }} · {{ $history->changedBy?->name ?: 'System' }}</div>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </section>
                    @endif
                </div>

                {{-- =================== Side column =================== --}}
                <div class="col-xl-4">
                    {{-- Compensation --}}
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-cash-coin"></i></span>
                            <div>
                                <h2 class="panel-title">Compensation</h2>
                                <p class="panel-sub">Optional salary details for candidates</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label" for="salary_min">Minimum</label>
                                    <input class="form-control @error('salary_min') is-invalid @enderror" id="salary_min" name="salary_min" type="number" step="0.01" min="0" value="{{ old('salary_min', $job->salary_min) }}">
                                    @error('salary_min')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-6">
                                    <label class="form-label" for="salary_max">Maximum</label>
                                    <input class="form-control @error('salary_max') is-invalid @enderror" id="salary_max" name="salary_max" type="number" step="0.01" min="0" value="{{ old('salary_max', $job->salary_max) }}">
                                    @error('salary_max')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-6">
                                    <label class="form-label" for="salary_currency">Currency</label>
                                    <select class="form-select @error('salary_currency') is-invalid @enderror" id="salary_currency" name="salary_currency">
                                        @foreach (['USD', 'EUR', 'GBP', 'AED', 'SAR'] as $currency)
                                            <option value="{{ $currency }}" @selected($salaryCurrency === $currency)>{{ $currency }}</option>
                                        @endforeach
                                    </select>
                                    @error('salary_currency')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-6">
                                    <label class="form-label" for="salary_period">Period</label>
                                    <select class="form-select @error('salary_period') is-invalid @enderror" id="salary_period" name="salary_period">
                                        <option value="year" @selected($salaryPeriod === 'year')>Per year</option>
                                        <option value="month" @selected($salaryPeriod === 'month')>Per month</option>
                                        <option value="hour" @selected($salaryPeriod === 'hour')>Per hour</option>
                                    </select>
                                    @error('salary_period')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <div class="toggle-row">
                                        <label for="salary_negotiable" class="mb-0" style="cursor:pointer">
                                            <div class="t">Salary is negotiable</div>
                                            <div class="s">Shown to candidates alongside the range</div>
                                        </label>
                                        <div class="form-check form-switch">
                                            <input name="salary_negotiable" type="hidden" value="0">
                                            <input class="form-check-input" id="salary_negotiable" name="salary_negotiable" type="checkbox" role="switch" value="1" @checked(old('salary_negotiable', $job->salary_negotiable))>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- Publication --}}
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-megaphone"></i></span>
                            <div>
                                <h2 class="panel-title">Publication details</h2>
                                <p class="panel-sub">Deadline, vacancies and featured placement</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="row g-3">
                                <div class="col-5">
                                    <label class="form-label" for="vacancies_count">Vacancies</label>
                                    <input class="form-control @error('vacancies_count') is-invalid @enderror" id="vacancies_count" name="vacancies_count" type="number" min="1" value="{{ old('vacancies_count', $job->vacancies_count ?? 1) }}">
                                    @error('vacancies_count')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-7">
                                    <label class="form-label" for="application_deadline">Application deadline</label>
                                    <input class="form-control @error('application_deadline') is-invalid @enderror" id="application_deadline" name="application_deadline" type="date" value="{{ old('application_deadline', $job->application_deadline?->toDateString()) }}">
                                    @error('application_deadline')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <div class="toggle-row">
                                        <label for="is_featured" class="mb-0" style="cursor:pointer">
                                            <div class="t">Feature this job</div>
                                            <div class="s">Highlight it in listings</div>
                                        </label>
                                        <div class="form-check form-switch">
                                            <input name="is_featured" type="hidden" value="0">
                                            <input class="form-check-input" id="is_featured" name="is_featured" type="checkbox" role="switch" value="1" @checked(old('is_featured', $job->is_featured))>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12" id="featuredUntilField">
                                    <label class="form-label" for="featured_until">Featured until <span class="count">(optional)</span></label>
                                    <input class="form-control @error('featured_until') is-invalid @enderror" id="featured_until" name="featured_until" type="date" value="{{ old('featured_until', $job->featured_until?->toDateString()) }}">
                                    @error('featured_until')<div class="err">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- Search metadata --}}
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-search"></i></span>
                            <div>
                                <h2 class="panel-title">Search metadata</h2>
                                <p class="panel-sub">How this job appears in search results</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-baseline">
                                    <label class="form-label" for="meta_title">Meta title</label>
                                    <span class="count" id="metaTitleCount">0 / 255</span>
                                </div>
                                <input class="form-control @error('meta_title') is-invalid @enderror" id="meta_title" name="meta_title" type="text" maxlength="255" value="{{ old('meta_title', $job->meta_title) }}">
                                @error('meta_title')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div>
                                <div class="d-flex justify-content-between align-items-baseline">
                                    <label class="form-label" for="meta_description">Meta description</label>
                                    <span class="count" id="metaDescCount">0 / 500</span>
                                </div>
                                <textarea class="form-control @error('meta_description') is-invalid @enderror" id="meta_description" name="meta_description" rows="3" maxlength="500">{{ old('meta_description', $job->meta_description) }}</textarea>
                                @error('meta_description')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="serp" aria-hidden="true">
                                <div class="serp-label">Search preview</div>
                                <div class="u">{{ parse_url(config('app.url'), PHP_URL_HOST) ?: config('app.name') }} › jobs</div>
                                <div class="ti" id="serpTitle"></div>
                                <div class="de" id="serpDesc"></div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>

            {{-- =================== Action bar =================== --}}
            <div class="action-bar">
                <div class="ab-info">
                    @if ($mode === 'edit')
                        <x-admin.badge :status="$job->status?->value" :value="$job->status?->label()" />
                        <span class="id-chip">{{ $job->job_id }}</span>
                    @else
                        <i class="bi bi-info-circle"></i>
                        <span>New jobs are saved as drafts until you publish them.</span>
                    @endif
                </div>

                <div class="d-flex gap-2">
                    <a class="btn-ghost-x" href="{{ $backUrl }}">Cancel</a>
                    <button class="btn-primary-x" id="saveJob" type="submit">
                        <i class="bi bi-check-lg"></i>
                        <span id="saveLabel">{{ $mode === 'create' ? 'Create draft' : 'Save changes' }}</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            /* ---- Featured-until visibility ---- */
            const featured = document.getElementById('is_featured');
            const featuredField = document.getElementById('featuredUntilField');
            if (featured && featuredField) {
                const toggle = () => { featuredField.style.display = featured.checked ? '' : 'none'; };
                featured.addEventListener('change', toggle);
                toggle();
            }

            /* ---- Company list filter ---- */
            const search = document.getElementById('companySearch');
            const companySelect = document.getElementById('company_id');
            const noMatch = document.getElementById('companyNoMatch');
            if (search && companySelect) {
                const options = Array.from(companySelect.options).filter((option) => option.value !== '');
                search.addEventListener('input', () => {
                    const term = search.value.trim().toLowerCase();
                    let matches = 0;
                    options.forEach((option) => {
                        const visible = option.textContent.toLowerCase().includes(term);
                        option.hidden = !visible;
                        option.style.display = visible ? '' : 'none';
                        if (visible) matches++;
                    });
                    if (noMatch) noMatch.classList.toggle('d-none', matches > 0);
                });
            }

            /* ---- Content tabs ---- */
            const tabs = Array.from(document.querySelectorAll('.jf [role="tab"]'));
            const select = (tab) => {
                tabs.forEach((t) => {
                    const on = t === tab;
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                    t.tabIndex = on ? 0 : -1;
                    document.getElementById('pane-' + t.dataset.pane).hidden = !on;
                });
            };
            tabs.forEach((tab, i) => {
                tab.addEventListener('click', () => select(tab));
                tab.addEventListener('keydown', (e) => {
                    if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
                    const next = tabs[(i + (e.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length];
                    select(next);
                    next.focus();
                });
            });

            /* ---- Meta counters + search preview ---- */
            const title = document.getElementById('title');
            const metaTitle = document.getElementById('meta_title');
            const metaDesc = document.getElementById('meta_description');
            const serpTitle = document.getElementById('serpTitle');
            const serpDesc = document.getElementById('serpDesc');
            const tCount = document.getElementById('metaTitleCount');
            const dCount = document.getElementById('metaDescCount');

            const refresh = () => {
                if (!metaTitle || !metaDesc) return;
                const t = metaTitle.value.trim() || (title ? title.value.trim() : '') || 'Job title';
                const d = metaDesc.value.trim();
                serpTitle.textContent = t.length > 60 ? t.slice(0, 57) + '…' : t;
                serpDesc.textContent = d ? (d.length > 160 ? d.slice(0, 157) + '…' : d) : 'No meta description set.';
                tCount.textContent = `${metaTitle.value.length} / 255`;
                dCount.textContent = `${metaDesc.value.length} / 500`;
            };
            [title, metaTitle, metaDesc].forEach((el) => el && el.addEventListener('input', refresh));
            refresh();

            /* ---- Prevent double submit ---- */
            const form = document.getElementById('jobForm');
            const submit = document.getElementById('saveJob');
            if (form && submit) {
                form.addEventListener('submit', () => {
                    setTimeout(() => {
                        submit.disabled = true;
                        document.getElementById('saveLabel').textContent = 'Saving…';
                    }, 0);
                });
            }
        })();
    </script>
@endpush