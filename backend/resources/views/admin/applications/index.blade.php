@extends('admin.layouts.master')

@section('title', 'Applications')
@section('heading', 'Application Management')
@section('subheading', 'Review applications, update statuses and manage bulk follow-ups')

@section('content')
    @php
        use Illuminate\Support\Str;

        $total = $applications->total();
        $statusFilter = $filters['status'] ?? '';
        $sort = $filters['sort'] ?? 'latest';
        $direction = $filters['direction'] ?? 'desc';
        $perPageValue = (int) ($filters['per_page'] ?? 15);

        $underReviewCount = \App\Models\Application::query()->where('status', 'under_review')->count();
        $deletedCount = \App\Models\Application::onlyTrashed()->count();

        $kpis = [
            ['Total applications', number_format($total), 'bi-file-earmark-text', 'primary', null],
            ['On this page', number_format($applications->count()), 'bi-list-check', 'info', null],
            ['Under review', number_format($underReviewCount), 'bi-eye', 'warning', route('admin.applications.index', ['status' => 'under_review'])],
            ['Deleted', number_format($deletedCount), 'bi-trash', 'neutral', route('admin.applications.index', ['trashed' => 'only'])],
        ];

        /* ---- Active filter chips (status lives in the tabs) ---- */
        $chips = [];
        $addChip = function (string $icon, string $label, array $keys, bool $advanced = false) use (&$chips) {
            $chips[] = ['icon' => $icon, 'label' => $label, 'adv' => $advanced, 'url' => request()->fullUrlWithoutQuery(array_merge($keys, ['page']))];
        };

        if (! empty($filters['search'])) {
            $addChip('bi-search', '“'.$filters['search'].'”', ['search']);
        }
        if (! empty($filters['job_id'])) {
            $j = $jobs->firstWhere('id', (int) $filters['job_id']);
            $addChip('bi-briefcase', $j ? $j->job_id.' · '.Str::limit($j->title, 28) : 'Job', ['job_id']);
        }
        if (! empty($filters['company_id'])) {
            $addChip('bi-building', optional($companies->firstWhere('id', (int) $filters['company_id']))->name ?? 'Company', ['company_id']);
        }
        if (! empty($filters['application_id'])) {
            $addChip('bi-hash', $filters['application_id'], ['application_id'], true);
        }
        if (! empty($filters['candidate_id'])) {
            $addChip('bi-person', 'Candidate #'.$filters['candidate_id'], ['candidate_id'], true);
        }
        if (! empty($filters['job_category_id'])) {
            $addChip('bi-tags', optional($categories->firstWhere('id', (int) $filters['job_category_id']))->name ?? 'Category', ['job_category_id'], true);
        }
        if (! empty($filters['location'])) {
            $addChip('bi-geo-alt', $filters['location'], ['location'], true);
        }
        if (! empty($filters['date_from'])) {
            $addChip('bi-calendar-plus', 'From '.$filters['date_from'], ['date_from'], true);
        }
        if (! empty($filters['date_to'])) {
            $addChip('bi-calendar-minus', 'To '.$filters['date_to'], ['date_to'], true);
        }
        if (($filters['trashed'] ?? '') === 'only') {
            $addChip('bi-trash', 'Deleted only', ['trashed'], true);
        }

        $advancedActive = collect($chips)->contains(fn ($c) => $c['adv']) || ! in_array($perPageValue, [0, 15], true);
        $isFiltered = count($chips) > 0 || $statusFilter !== '' || $sort !== 'latest' || $direction !== 'desc';

        $initials = fn (?string $name): string => $name
            ? Str::of($name)->squish()->explode(' ')->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('')
            : '?';
    @endphp

    <style>
        .ax {
            --a-blue: #1d4ed8;
            --a-blue-dark: #1e3a8a;
            --a-ink: #0f172a;
            --a-text: #334155;
            --a-muted: #64748b;
            --a-line: #e5e9f0;
            --a-soft: #f6f8fb;
            color: var(--a-text);
            font-variant-numeric: tabular-nums;
        }

        .ax a { text-decoration: none; }

        /* ---------- KPIs ---------- */
        .ax .kpi { display: flex; align-items: center; gap: .9rem; height: 100%; padding: 1rem 1.15rem; color: inherit; background: #fff; border: 1px solid var(--a-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); transition: border-color .15s, box-shadow .15s; }
        .ax a.kpi:hover { border-color: #bcd0fb; box-shadow: 0 8px 20px -12px rgba(29, 78, 216, .35); }
        .ax .kpi-icon { flex: none; width: 2.5rem; height: 2.5rem; display: grid; place-items: center; border-radius: .7rem; font-size: 1.1rem; }
        .ax .kpi-icon.primary { background: #e3ebff; color: var(--a-blue); }
        .ax .kpi-icon.info { background: #e0f2fe; color: #0369a1; }
        .ax .kpi-icon.warning { background: #fef3c7; color: #b45309; }
        .ax .kpi-icon.neutral { background: #eef2f7; color: #475569; }
        .ax .kpi-value { font-size: 1.45rem; font-weight: 800; letter-spacing: -.03em; line-height: 1.1; color: var(--a-ink); }
        .ax .kpi-label { font-size: .78rem; color: var(--a-muted); }

        /* ---------- Buttons ---------- */
        .ax .btn-primary-x,
        .ax .btn-ghost-x { display: inline-flex; align-items: center; gap: .5rem; height: 2.5rem; padding: 0 1.1rem; border-radius: .65rem; font-size: .88rem; font-weight: 700; white-space: nowrap; transition: background-color .15s, border-color .15s, color .15s, opacity .15s; }
        .ax .btn-primary-x { border: 0; background: var(--a-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .ax .btn-primary-x:hover { background: var(--a-blue-dark); color: #fff; }
        .ax .btn-ghost-x { border: 1px solid var(--a-line); background: #fff; color: var(--a-text); font-weight: 600; }
        .ax .btn-ghost-x:hover { background: var(--a-soft); border-color: #d3dbe6; color: var(--a-ink); }
        .ax .btn-sm-x { height: 2.15rem; padding: 0 .85rem; font-size: .82rem; }
        .ax button:disabled { opacity: .45; cursor: not-allowed; pointer-events: none; }

        /* ---------- Panels ---------- */
        .ax .panel { background: #fff; border: 1px solid var(--a-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .ax .filters { padding: 1.1rem 1.25rem; margin-bottom: 1rem; }
        .ax .filters label { margin-bottom: .35rem; font-size: .78rem; font-weight: 600; color: var(--a-muted); }

        .ax .filters .form-control,
        .ax .filters .form-select { height: 2.5rem; border-radius: .65rem; border-color: var(--a-line); background-color: var(--a-soft); font-size: .88rem; transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .ax .filters .form-control:focus,
        .ax .filters .form-select:focus { background-color: #fff; border-color: var(--a-blue); box-shadow: 0 0 0 .22rem rgba(29, 78, 216, .14); }

        .ax .search-field { position: relative; }
        .ax .search-field .bi { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
        .ax .search-field .form-control { padding-left: 2.4rem; }

        .ax details.more { margin-top: 1rem; }
        .ax details.more summary { display: inline-flex; align-items: center; gap: .4rem; padding: .25rem 0; font-size: .84rem; font-weight: 700; color: var(--a-blue); cursor: pointer; list-style: none; user-select: none; }
        .ax details.more summary::-webkit-details-marker { display: none; }
        .ax details.more summary .bi { font-size: .7rem; transition: transform .15s; }
        .ax details.more[open] summary .bi { transform: rotate(180deg); }
        .ax details.more .more-grid { padding-top: .85rem; }

        .ax .filter-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #eef1f6; }
        .ax .chips { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; min-height: 2rem; }
        .ax .chips-label { margin-right: .15rem; font-size: .78rem; color: var(--a-muted); }
        .ax .chip { display: inline-flex; align-items: center; gap: .4rem; padding: .22rem .35rem .22rem .65rem; border: 1px solid #c7d6fb; border-radius: 999px; background: #eff4ff; color: var(--a-blue-dark); font-size: .78rem; font-weight: 600; }
        .ax .chip a { display: grid; place-items: center; width: 1.15rem; height: 1.15rem; border-radius: 50%; color: var(--a-blue); font-size: .7rem; }
        .ax .chip a:hover { background: #d6e2ff; }

        /* ---------- Tabs ---------- */
        .ax .tabs { display: flex; gap: .25rem; padding: .6rem 1rem 0; border-bottom: 1px solid var(--a-line); overflow-x: auto; scrollbar-width: none; }
        .ax .tabs::-webkit-scrollbar { display: none; }
        .ax .tab { position: relative; flex: none; padding: .6rem .9rem .8rem; font-size: .86rem; font-weight: 600; color: var(--a-muted); transition: color .15s; }
        .ax .tab:hover { color: var(--a-ink); }
        .ax .tab.active { color: var(--a-blue); }
        .ax .tab.active::after { content: ""; position: absolute; left: .6rem; right: .6rem; bottom: -1px; height: 2px; border-radius: 2px 2px 0 0; background: var(--a-blue); }

        /* ---------- Bulk bar ---------- */
        .ax .bulkbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .75rem 1.25rem; border-bottom: 1px solid var(--a-line); background: var(--a-soft); transition: background-color .15s; }
        .ax .bulkbar.has-selection { background: #eff4ff; }
        .ax .bulk-text { font-size: .84rem; color: var(--a-muted); }
        .ax .bulk-text b { color: var(--a-ink); }
        .ax .bulk-actions { display: flex; flex-wrap: wrap; gap: .5rem; }
        .ax .clear-sel { border: 0; background: transparent; padding: 0 .25rem; font-size: .8rem; font-weight: 700; color: var(--a-blue); }
        .ax .clear-sel:hover { text-decoration: underline; }

        /* ---------- Table ---------- */
        .ax .atable { width: 100%; margin: 0; border-collapse: collapse; }
        .ax .atable th { padding: .7rem 1.25rem; background: #fff; border-bottom: 1px solid var(--a-line); font-size: .76rem; font-weight: 600; color: var(--a-muted); white-space: nowrap; }
        .ax .atable td { padding: .9rem 1.25rem; font-size: .86rem; vertical-align: middle; border-bottom: 1px solid #eef1f6; }
        .ax .atable tbody tr:last-child td { border-bottom: 0; }
        .ax .atable tbody tr { transition: background-color .12s; }
        .ax .atable tbody tr:hover { background: #fafbfe; }
        .ax .atable tbody tr.is-selected { background: #f3f7ff; }
        .ax .atable tbody tr.is-deleted .dim { opacity: .55; }
        .ax .atable .check { width: 2.5rem; padding-right: 0; }

        .ax .form-check-input { width: 1.05rem; height: 1.05rem; margin: 0; cursor: pointer; border-color: #b6c2d4; }
        .ax .form-check-input:checked,
        .ax .form-check-input:indeterminate { background-color: var(--a-blue); border-color: var(--a-blue); }
        .ax .form-check-input:focus { box-shadow: 0 0 0 .22rem rgba(29, 78, 216, .18); border-color: var(--a-blue); }

        .ax .app-id { display: block; font-weight: 700; color: var(--a-ink); }
        .ax a.app-id:hover { color: var(--a-blue); }
        .ax .sub { display: block; font-size: .76rem; line-height: 1.45; color: var(--a-muted); }
        .ax .strong { font-weight: 600; color: var(--a-ink); }
        a.strong:hover { color: var(--a-blue); }

        .ax .person { display: flex; align-items: center; gap: .7rem; min-width: 12rem; }
        .ax .avatar { flex: none; width: 2.2rem; height: 2.2rem; display: grid; place-items: center; border-radius: 50%; background: #e3ebff; color: var(--a-blue-dark); font-size: .74rem; font-weight: 700; }
        .ax .job-cell { min-width: 13rem; }

        .ax .pill { display: inline-flex; align-items: center; gap: .35rem; padding: .15rem .6rem; border-radius: 999px; background: #eef2f7; color: #475569; font-size: .78rem; font-weight: 700; }
        .ax .pill.has { background: #e3ebff; color: var(--a-blue-dark); }
        .ax .cv-tag { display: inline-flex; align-items: center; gap: .25rem; margin-top: .15rem; font-size: .74rem; color: var(--a-muted); }

        .ax .actions { display: flex; justify-content: flex-end; gap: .25rem; }
        .ax .icon-btn { width: 2.1rem; height: 2.1rem; display: inline-grid; place-items: center; padding: 0; border: 1px solid transparent; border-radius: .55rem; background: transparent; color: var(--a-muted); font-size: .95rem; transition: background-color .15s, color .15s, border-color .15s; }
        .ax .icon-btn:hover { background: #eff4ff; color: var(--a-blue); border-color: #d6e2ff; }

        .ax .btn-primary-x:focus-visible,
        .ax .btn-ghost-x:focus-visible,
        .ax .icon-btn:focus-visible,
        .ax .tab:focus-visible,
        .ax .chip a:focus-visible,
        .ax .clear-sel:focus-visible,
        .ax a.kpi:focus-visible,
        .ax a.app-id:focus-visible,
        .ax details.more summary:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        .ax .empty-wrap { padding: 2rem 1rem; }
        .ax .pager { padding: 1rem 1.25rem; border-top: 1px solid var(--a-line); }

        /* ---------- Modals ---------- */
        .ax-modal-note { display: flex; align-items: flex-start; gap: .6rem; margin-bottom: 1rem; padding: .75rem .9rem; border-radius: .7rem; background: #eff4ff; color: #1e3a8a; font-size: .84rem; line-height: 1.5; }
        .ax-modal-note .bi { margin-top: .15rem; }
        .ax-modal-section { margin: 1.25rem 0 .75rem; padding-bottom: .4rem; border-bottom: 1px solid #eef1f6; font-size: .8rem; font-weight: 700; color: #475569; }
        .ax-modal-section:first-of-type { margin-top: 0; }

        @media (prefers-reduced-motion: reduce) { .ax * { transition: none !important; } }
    </style>

    <div class="ax">
        {{-- ============ KPIs ============ --}}
        <div class="row g-3 mb-3">
            @foreach ($kpis as [$label, $value, $icon, $tone, $href])
                @php $tag = $href ? 'a' : 'div'; @endphp
                <div class="col-6 col-xl-3">
                    <{{ $tag }} class="kpi" @if ($href) href="{{ $href }}" @endif>
                        <span class="kpi-icon {{ $tone }}"><i class="bi {{ $icon }}"></i></span>
                        <span>
                            <span class="kpi-value d-block">{{ $value }}</span>
                            <span class="kpi-label d-block">{{ $label }}</span>
                        </span>
                    </{{ $tag }}>
                </div>
            @endforeach
        </div>

        {{-- ============ Top actions ============ --}}
        <div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
            <a class="btn-ghost-x" href="{{ route('admin.applications.export', $filters) }}"><i class="bi bi-download"></i> Export all</a>
            @canany(['applications.create', 'applications.manage'])
                <a class="btn-primary-x" href="{{ route('admin.applications.create') }}"><i class="bi bi-file-earmark-plus"></i> New application</a>
            @endcanany
        </div>

        {{-- ============ Filters ============ --}}
        <form class="panel filters" method="GET" action="{{ route('admin.applications.index') }}" role="search">
            <input type="hidden" name="status" value="{{ $statusFilter }}">

            <div class="row g-3 align-items-end">
                <div class="col-lg-4">
                    <label for="filter-search">Search</label>
                    <div class="search-field">
                        <i class="bi bi-search"></i>
                        <input class="form-control" id="filter-search" name="search" type="search" placeholder="Candidate, job or CV" value="{{ $filters['search'] ?? '' }}">
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <label for="filter-job">Job</label>
                    <select class="form-select" id="filter-job" name="job_id" data-searchable>
                        <option value="">All jobs</option>
                        @foreach ($jobs as $job)
                            <option value="{{ $job->id }}" @selected((int) ($filters['job_id'] ?? 0) === $job->id)>{{ $job->job_id }} - {{ $job->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <label for="filter-company">Company</label>
                    <select class="form-select" id="filter-company" name="company_id" data-searchable>
                        <option value="">All companies</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected((int) ($filters['company_id'] ?? 0) === $company->id)>{{ $company->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2">
                    <label for="filter-sort">Sort by</label>
                    <select class="form-select" id="filter-sort" name="sort">
                        <option value="latest" @selected($sort === 'latest')>Newest</option>
                        <option value="status" @selected($sort === 'status')>Status</option>
                        <option value="candidate" @selected($sort === 'candidate')>Candidate</option>
                        <option value="application" @selected($sort === 'application')>Application ID</option>
                    </select>
                </div>
            </div>

            <details class="more" @if ($advancedActive) open @endif>
                <summary><i class="bi bi-chevron-down"></i> More filters</summary>
                <div class="more-grid row g-3 align-items-end">
                    <div class="col-sm-6 col-lg-3">
                        <label for="filter-application-id">Application ID</label>
                        <input class="form-control" id="filter-application-id" name="application_id" placeholder="APP-..." value="{{ $filters['application_id'] ?? '' }}">
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label for="filter-candidate">Candidate ID</label>
                        <input class="form-control" id="filter-candidate" name="candidate_id" type="number" min="1" value="{{ $filters['candidate_id'] ?? '' }}">
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label for="filter-category">Category</label>
                        <select class="form-select" id="filter-category" name="job_category_id" data-searchable>
                            <option value="">All categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((int) ($filters['job_category_id'] ?? 0) === $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label for="filter-location">Location</label>
                        <input class="form-control" id="filter-location" name="location" placeholder="City or country" value="{{ $filters['location'] ?? '' }}">
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label for="filter-from">Applied from</label>
                        <input class="form-control" id="filter-from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}">
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label for="filter-to">Applied to</label>
                        <input class="form-control" id="filter-to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}">
                    </div>
                    <div class="col-sm-4 col-lg-2">
                        <label for="filter-trashed">Records</label>
                        <select class="form-select" id="filter-trashed" name="trashed">
                            <option value="">Active only</option>
                            <option value="only" @selected(($filters['trashed'] ?? '') === 'only')>Deleted only</option>
                        </select>
                    </div>
                    <div class="col-sm-4 col-lg-2">
                        <label for="filter-direction">Direction</label>
                        <select class="form-select" id="filter-direction" name="direction">
                            <option value="desc" @selected($direction === 'desc')>Descending</option>
                            <option value="asc" @selected($direction === 'asc')>Ascending</option>
                        </select>
                    </div>
                    <div class="col-sm-4 col-lg-2">
                        <label for="filter-per-page">Per page</label>
                        <select class="form-select" id="filter-per-page" name="per_page">
                            @foreach ([15, 25, 50, 100] as $perPage)
                                <option value="{{ $perPage }}" @selected($perPageValue === $perPage)>{{ $perPage }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </details>

            <div class="filter-foot">
                <div class="chips" aria-live="polite">
                    @if (count($chips))
                        <span class="chips-label">Filtered by</span>
                        @foreach ($chips as $chip)
                            <span class="chip">
                                <i class="bi {{ $chip['icon'] }}"></i>{{ $chip['label'] }}
                                <a href="{{ $chip['url'] }}" aria-label="Remove filter {{ $chip['label'] }}"><i class="bi bi-x-lg"></i></a>
                            </span>
                        @endforeach
                    @endif
                </div>

                <div class="d-flex gap-2">
                    @if ($isFiltered)
                        <a class="btn-ghost-x" href="{{ route('admin.applications.index') }}">Reset</a>
                    @endif
                    <button class="btn-primary-x" type="submit"><i class="bi bi-funnel"></i> Apply filters</button>
                </div>
            </div>
        </form>

        {{-- ============ Directory + bulk actions ============ --}}
        <form id="application-actions-form" method="POST" action="{{ route('admin.applications.bulk-reminders') }}">
            @csrf
            @foreach ($filters as $key => $value)
                @if (is_scalar($value) && ! in_array($key, ['ids'], true))
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach

            <div class="panel">
                <nav class="tabs" aria-label="Filter applications by status">
                    <a class="tab {{ $statusFilter === '' ? 'active' : '' }}" href="{{ request()->fullUrlWithoutQuery(['status', 'page']) }}" @if ($statusFilter === '') aria-current="page" @endif>All</a>
                    @foreach ($statuses as $status)
                        <a class="tab {{ $statusFilter === $status->value ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['status' => $status->value, 'page' => null]) }}" @if ($statusFilter === $status->value) aria-current="page" @endif>{{ $status->label() }}</a>
                    @endforeach
                </nav>

                <div class="bulkbar" id="bulkBar">
                    <div class="bulk-text" id="bulkText" aria-live="polite">Select rows to export or run bulk reminders and interview scheduling.</div>
                    <div class="bulk-actions">
                        <button class="clear-sel d-none" type="button" id="clearSelection">Clear</button>
                        <button class="btn-ghost-x btn-sm-x" type="submit" formmethod="GET" formaction="{{ route('admin.applications.export') }}" data-needs-selection disabled><i class="bi bi-download"></i> Export selected</button>
                        <button class="btn-ghost-x btn-sm-x" type="button" data-bs-toggle="modal" data-bs-target="#bulk-reminder-modal" data-needs-selection disabled><i class="bi bi-envelope"></i> Bulk reminders</button>
                        <button class="btn-ghost-x btn-sm-x" type="button" data-bs-toggle="modal" data-bs-target="#bulk-interview-modal" data-needs-selection disabled><i class="bi bi-calendar-plus"></i> Bulk interviews</button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="atable">
                        <thead>
                            <tr>
                                <th class="check"><input class="form-check-input" type="checkbox" id="selectAll" aria-label="Select all applications on this page"></th>
                                <th>Application</th>
                                <th>Candidate</th>
                                <th class="d-none d-lg-table-cell">Job</th>
                                <th>Status</th>
                                <th class="d-none d-xl-table-cell">Interviews</th>
                                <th class="d-none d-md-table-cell">Applied</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($applications as $application)
                                @php
                                    $candidateName = $application->candidate?->user?->name;
                                    $interviews = (int) $application->interviews_count;
                                @endphp
                                <tr class="{{ $application->trashed() ? 'is-deleted' : '' }}">
                                    <td class="check">
                                        <input class="form-check-input row-check" type="checkbox" name="ids[]" value="{{ $application->id }}" aria-label="Select application {{ $application->application_id }}">
                                    </td>

                                    <td>
                                        <a class="app-id" href="{{ route('admin.applications.show', $application) }}">{{ $application->application_id }}</a>
                                        @if ($application->trashed())
                                            <x-admin.badge status="archived" value="Deleted" />
                                        @endif
                                        @if ($application->cv_snapshot_path)
                                            <span class="cv-tag"><i class="bi bi-paperclip"></i> CV attached</span>
                                        @endif
                                    </td>

                                    <td>
                                        @if ($application->candidate)
                                            <div class="person dim">
                                                <span class="avatar" aria-hidden="true">{{ $initials($candidateName) }}</span>
                                                <div>
                                                    <a class="strong d-block" href="{{ route('admin.candidates.show', $application->candidate) }}">{{ $candidateName ?? 'Unknown candidate' }}</a>
                                                    <span class="sub">{{ $application->candidate->user?->email }}</span>
                                                </div>
                                            </div>
                                        @else
                                            <span class="sub">Candidate removed</span>
                                        @endif
                                    </td>

                                    <td class="d-none d-lg-table-cell job-cell dim">
                                        <span class="strong d-block">{{ $application->job?->title ?? 'Job removed' }}</span>
                                        <span class="sub">
                                            {{ $application->job?->company?->name ?: 'Company unavailable' }}
                                            @if ($application->job?->job_id) &middot; {{ $application->job->job_id }} @endif
                                        </span>
                                    </td>

                                    <td><x-admin.badge :status="$application->status?->value" :value="$application->status?->label()" /></td>

                                    <td class="d-none d-xl-table-cell">
                                        <span class="pill {{ $interviews > 0 ? 'has' : '' }}"><i class="bi bi-calendar-event"></i>{{ number_format($interviews) }}</span>
                                    </td>

                                    <td class="d-none d-md-table-cell dim" style="white-space: nowrap">
                                        <span class="strong d-block">{{ $application->created_at?->format('M j, Y') }}</span>
                                        <span class="sub">{{ $application->created_at?->format('g:i A') }}</span>
                                    </td>

                                    <td>
                                        <div class="actions">
                                            <a class="icon-btn" href="{{ route('admin.applications.show', $application) }}" title="View" aria-label="View {{ $application->application_id }}"><i class="bi bi-eye"></i></a>
                                            @canany(['applications.edit', 'applications.manage'])
                                                <a class="icon-btn" href="{{ route('admin.applications.edit', $application) }}" title="Edit" aria-label="Edit {{ $application->application_id }}"><i class="bi bi-pencil"></i></a>
                                            @endcanany
                                            @if ($application->cv_snapshot_path)
                                                <a class="icon-btn" href="{{ route('admin.applications.cv', $application) }}" title="Download CV" aria-label="Download CV for {{ $application->application_id }}"><i class="bi bi-file-earmark-arrow-down"></i></a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8">
                                        <div class="empty-wrap">
                                            <x-admin.empty message="No applications found." icon="bi-file-earmark-text" />
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="pager">
                    <x-admin.pagination :paginator="$applications" />
                </div>
            </div>

            {{-- ============ Bulk reminders modal ============ --}}
            <x-admin.modal id="bulk-reminder-modal" title="Send bulk reminders">
                <div class="ax-modal-note">
                    <i class="bi bi-info-circle"></i>
                    <span>This reminder will be sent for the <strong class="js-selected-count">0</strong> selected applications.</span>
                </div>
                <x-admin.field label="Subject" name="subject" :value="old('subject')" placeholder="Application reminder" required />
                <x-admin.field label="Message" name="message" type="textarea" :rows="8" :value="old('message')" required />

                <x-slot:footer>
                    <x-admin.button variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
                    <x-admin.button type="submit" icon="bi-envelope">Send reminders</x-admin.button>
                </x-slot:footer>
            </x-admin.modal>

            {{-- ============ Bulk interviews modal ============ --}}
            <x-admin.modal id="bulk-interview-modal" title="Schedule bulk interviews" size="lg">
                <div class="ax-modal-note">
                    <i class="bi bi-info-circle"></i>
                    <span>Interviews will be scheduled for the <strong class="js-selected-count">0</strong> selected applications.</span>
                </div>

                <div class="ax-modal-section">When</div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <x-admin.field label="Date" name="interview_date" type="date" :value="old('interview_date', date('Y-m-d'))" required />
                    </div>
                    <div class="col-md-4">
                        <x-admin.field label="Time" name="interview_time" type="time" :value="old('interview_time', '09:00')" required />
                    </div>
                    <div class="col-md-4">
                        <x-admin.field label="Duration (minutes)" name="duration_minutes" type="number" min="5" max="600" :value="old('duration_minutes', 30)" />
                    </div>
                </div>

                <div class="ax-modal-section">Interviewers</div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <x-admin.field label="Interview type" name="type" type="select" :options="$interviewTypes" :value="old('type')" />
                    </div>
                    <div class="col-md-6">
                        <x-admin.field label="Registered interviewer" name="interviewer_user_id" type="select" searchable :options="$interviewers->pluck('name', 'id')->all()" :value="old('interviewer_user_id')" placeholder="Select interviewer" />
                    </div>
                    <div class="col-12">
                        <x-admin.field label="Additional interviewers" name="interviewer_ids[]" type="select" multiple searchable :options="$interviewers->pluck('email', 'id')->all()" :value="old('interviewer_ids', [])" />
                    </div>
                    <div class="col-md-6">
                        <x-admin.field label="Interviewer name" name="interviewer_name" :value="old('interviewer_name')" />
                    </div>
                    <div class="col-md-6">
                        <x-admin.field label="Interviewer email" name="interviewer_email" type="email" :value="old('interviewer_email')" />
                    </div>
                </div>

                <div class="ax-modal-section">Where</div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <x-admin.field label="Meeting link" name="meeting_link" type="url" :value="old('meeting_link')" />
                    </div>
                    <div class="col-md-6">
                        <x-admin.field label="Location" name="location" :value="old('location')" />
                    </div>
                </div>

                <div class="ax-modal-section">Notes for the candidate</div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <x-admin.field label="Notes" name="notes" type="textarea" :rows="3" :value="old('notes')" />
                    </div>
                    <div class="col-md-6">
                        <x-admin.field label="Instructions" name="instructions" type="textarea" :rows="3" :value="old('instructions')" />
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="notify" value="0">
                        <x-admin.field label="Notify candidates" name="notify" type="checkbox" :value="old('notify', true)" placeholder="Send interview notifications" />
                    </div>
                </div>

                <x-slot:footer>
                    <x-admin.button variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
                    <x-admin.button type="submit" formaction="{{ route('admin.applications.bulk-interviews') }}" icon="bi-calendar-plus">Schedule interviews</x-admin.button>
                </x-slot:footer>
            </x-admin.modal>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.getElementById('application-actions-form');
            if (!form) return;

            const selectAll = document.getElementById('selectAll');
            const bar = document.getElementById('bulkBar');
            const text = document.getElementById('bulkText');
            const clear = document.getElementById('clearSelection');
            const idleText = text.textContent;
            const rows = () => Array.from(form.querySelectorAll('.row-check'));

            const refresh = () => {
                const list = rows();
                const n = list.filter((b) => b.checked).length;

                list.forEach((b) => {
                    const tr = b.closest('tr');
                    if (tr) tr.classList.toggle('is-selected', b.checked);
                });

                if (selectAll) {
                    selectAll.checked = list.length > 0 && n === list.length;
                    selectAll.indeterminate = n > 0 && n < list.length;
                    selectAll.disabled = list.length === 0;
                }

                form.querySelectorAll('[data-needs-selection]').forEach((btn) => { btn.disabled = n === 0; });
                document.querySelectorAll('.js-selected-count').forEach((el) => { el.textContent = n; });

                bar.classList.toggle('has-selection', n > 0);
                clear.classList.toggle('d-none', n === 0);
                text.innerHTML = n === 0 ? idleText : `<b>${n}</b> ${n === 1 ? 'application' : 'applications'} selected`;
            };

            if (selectAll) {
                selectAll.addEventListener('change', () => {
                    rows().forEach((b) => { b.checked = selectAll.checked; });
                    refresh();
                });
            }

            form.addEventListener('change', (e) => {
                if (e.target.classList && e.target.classList.contains('row-check')) refresh();
            });

            clear.addEventListener('click', () => {
                rows().forEach((b) => { b.checked = false; });
                refresh();
            });

            refresh();
        })();
    </script>
@endpush