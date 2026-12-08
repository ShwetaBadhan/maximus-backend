@extends('admin.layouts.master')

@section('title', 'Candidates')
@section('heading', 'Candidate Management')
@section('subheading', 'Review candidate profiles, applications and CVs')

@section('content')
    @php
        use Illuminate\Support\Js;
        use Illuminate\Support\Str;

        $total = $candidates->total();
        $archivedFilter = $filters['archived'] ?? 'active';
        $sort = $filters['sort'] ?? 'latest';
        $direction = $filters['direction'] ?? 'desc';

        $withCvCount = \App\Models\Candidate::query()->whereNotNull('cv_path')->count();
        $archivedCount = \App\Models\Candidate::query()->whereNotNull('archived_at')->count();

        $kpis = [
            ['Total candidates', number_format($total), 'bi-people', 'primary', null],
            ['On this page', number_format($candidates->count()), 'bi-list-check', 'info', null],
            ['With CV', number_format($withCvCount), 'bi-file-earmark-text', 'success', route('admin.candidates.index', ['profile_status' => 'cv'])],
            ['Archived', number_format($archivedCount), 'bi-archive', 'warning', route('admin.candidates.index', ['archived' => 'archived'])],
        ];

        $profileLabels = ['complete' => 'Complete profile', 'incomplete' => 'Incomplete profile', 'cv' => 'With CV', 'no_cv' => 'Without CV'];
        $recordTabs = ['active' => 'Active', 'archived' => 'Archived', 'all' => 'All'];

        /* ---- Active filter chips (records filter lives in the tabs) ---- */
        $chips = [];
        $addChip = function (string $icon, string $label, array $keys, bool $advanced = false) use (&$chips) {
            $chips[] = ['icon' => $icon, 'label' => $label, 'adv' => $advanced, 'url' => request()->fullUrlWithoutQuery(array_merge($keys, ['page']))];
        };

        if (! empty($filters['search'])) {
            $addChip('bi-search', '“'.$filters['search'].'”', ['search']);
        }
        if (! empty($filters['category_id'])) {
            $addChip('bi-tags', optional($categories->firstWhere('id', (int) $filters['category_id']))->name ?? 'Category', ['category_id']);
        }
        if (! empty($filters['location'])) {
            $addChip('bi-geo-alt', $filters['location'], ['location']);
        }
        if (! empty($filters['availability'])) {
            $addChip('bi-calendar-check', $options['availability'][$filters['availability']] ?? ucfirst($filters['availability']), ['availability'], true);
        }
        if (! empty($filters['profile_status'])) {
            $addChip('bi-person-check', $profileLabels[$filters['profile_status']] ?? ucfirst($filters['profile_status']), ['profile_status'], true);
        }

        $advancedActive = collect($chips)->contains(fn ($c) => $c['adv']) || $direction !== 'desc';
        $isFiltered = count($chips) > 0 || $archivedFilter !== 'active' || $sort !== 'latest' || $direction !== 'desc';

        $canArchive = auth()->user()?->canAny(['candidates.edit', 'candidates.manage']);
        $canDelete = auth()->user()?->canAny(['candidates.delete', 'candidates.manage']);

        $initials = fn (?string $name): string => $name
            ? Str::of($name)->squish()->explode(' ')->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('')
            : '?';
    @endphp

    <style>
        .cx2 {
            --c-blue: #1d4ed8;
            --c-blue-dark: #1e3a8a;
            --c-ink: #0f172a;
            --c-text: #334155;
            --c-muted: #64748b;
            --c-line: #e5e9f0;
            --c-soft: #f6f8fb;
            color: var(--c-text);
            font-variant-numeric: tabular-nums;
        }

        .cx2 a { text-decoration: none; }

        /* ---------- KPIs ---------- */
        .cx2 .kpi { display: flex; align-items: center; gap: .9rem; height: 100%; padding: 1rem 1.15rem; color: inherit; background: #fff; border: 1px solid var(--c-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); transition: border-color .15s, box-shadow .15s; }
        .cx2 a.kpi:hover { border-color: #bcd0fb; box-shadow: 0 8px 20px -12px rgba(29, 78, 216, .35); }
        .cx2 .kpi-icon { flex: none; width: 2.5rem; height: 2.5rem; display: grid; place-items: center; border-radius: .7rem; font-size: 1.1rem; }
        .cx2 .kpi-icon.primary { background: #e3ebff; color: var(--c-blue); }
        .cx2 .kpi-icon.info { background: #e0f2fe; color: #0369a1; }
        .cx2 .kpi-icon.success { background: #ecfccb; color: #4d7c0f; }
        .cx2 .kpi-icon.warning { background: #fef3c7; color: #b45309; }
        .cx2 .kpi-value { font-size: 1.45rem; font-weight: 800; letter-spacing: -.03em; line-height: 1.1; color: var(--c-ink); }
        .cx2 .kpi-label { font-size: .78rem; color: var(--c-muted); }

        /* ---------- Buttons ---------- */
        .cx2 .btn-primary-x,
        .cx2 .btn-ghost-x { display: inline-flex; align-items: center; gap: .5rem; height: 2.5rem; padding: 0 1.1rem; border-radius: .65rem; font-size: .88rem; font-weight: 700; white-space: nowrap; transition: background-color .15s, border-color .15s, color .15s, opacity .15s; }
        .cx2 .btn-primary-x { border: 0; background: var(--c-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .cx2 .btn-primary-x:hover { background: var(--c-blue-dark); color: #fff; }
        .cx2 .btn-ghost-x { border: 1px solid var(--c-line); background: #fff; color: var(--c-text); font-weight: 600; }
        .cx2 .btn-ghost-x:hover { background: var(--c-soft); border-color: #d3dbe6; color: var(--c-ink); }
        .cx2 .btn-sm-x { height: 2.15rem; padding: 0 .85rem; font-size: .82rem; }
        .cx2 button:disabled { opacity: .45; cursor: not-allowed; pointer-events: none; }

        /* ---------- Panels & filters ---------- */
        .cx2 .panel { background: #fff; border: 1px solid var(--c-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .cx2 .filters { padding: 1.1rem 1.25rem; margin-bottom: 1rem; }
        .cx2 .filters label { margin-bottom: .35rem; font-size: .78rem; font-weight: 600; color: var(--c-muted); }

        .cx2 .filters .form-control,
        .cx2 .filters .form-select { height: 2.5rem; border-radius: .65rem; border-color: var(--c-line); background-color: var(--c-soft); font-size: .88rem; transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .cx2 .filters .form-control:focus,
        .cx2 .filters .form-select:focus { background-color: #fff; border-color: var(--c-blue); box-shadow: 0 0 0 .22rem rgba(29, 78, 216, .14); }

        .cx2 .search-field { position: relative; }
        .cx2 .search-field .bi { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
        .cx2 .search-field .form-control { padding-left: 2.4rem; }

        .cx2 details.more { margin-top: 1rem; }
        .cx2 details.more summary { display: inline-flex; align-items: center; gap: .4rem; padding: .25rem 0; font-size: .84rem; font-weight: 700; color: var(--c-blue); cursor: pointer; list-style: none; user-select: none; }
        .cx2 details.more summary::-webkit-details-marker { display: none; }
        .cx2 details.more summary .bi { font-size: .7rem; transition: transform .15s; }
        .cx2 details.more[open] summary .bi { transform: rotate(180deg); }
        .cx2 details.more .more-grid { padding-top: .85rem; }

        .cx2 .filter-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #eef1f6; }
        .cx2 .chips { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; min-height: 2rem; }
        .cx2 .chips-label { margin-right: .15rem; font-size: .78rem; color: var(--c-muted); }
        .cx2 .chip { display: inline-flex; align-items: center; gap: .4rem; padding: .22rem .35rem .22rem .65rem; border: 1px solid #c7d6fb; border-radius: 999px; background: #eff4ff; color: var(--c-blue-dark); font-size: .78rem; font-weight: 600; }
        .cx2 .chip a { display: grid; place-items: center; width: 1.15rem; height: 1.15rem; border-radius: 50%; color: var(--c-blue); font-size: .7rem; }
        .cx2 .chip a:hover { background: #d6e2ff; }

        /* ---------- Tabs & bulk bar ---------- */
        .cx2 .tabs { display: flex; gap: .25rem; padding: .6rem 1rem 0; border-bottom: 1px solid var(--c-line); overflow-x: auto; scrollbar-width: none; }
        .cx2 .tabs::-webkit-scrollbar { display: none; }
        .cx2 .tab { position: relative; flex: none; padding: .6rem .9rem .8rem; font-size: .86rem; font-weight: 600; color: var(--c-muted); transition: color .15s; }
        .cx2 .tab:hover { color: var(--c-ink); }
        .cx2 .tab.active { color: var(--c-blue); }
        .cx2 .tab.active::after { content: ""; position: absolute; left: .6rem; right: .6rem; bottom: -1px; height: 2px; border-radius: 2px 2px 0 0; background: var(--c-blue); }

        .cx2 .bulkbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .75rem 1.25rem; border-bottom: 1px solid var(--c-line); background: var(--c-soft); transition: background-color .15s; }
        .cx2 .bulkbar.has-selection { background: #eff4ff; }
        .cx2 .bulk-text { font-size: .84rem; color: var(--c-muted); }
        .cx2 .bulk-text b { color: var(--c-ink); }
        .cx2 .bulk-actions { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
        .cx2 .clear-sel { border: 0; background: transparent; padding: 0 .25rem; font-size: .8rem; font-weight: 700; color: var(--c-blue); }
        .cx2 .clear-sel:hover { text-decoration: underline; }

        /* ---------- Table ---------- */
        .cx2 .ctable { width: 100%; margin: 0; border-collapse: collapse; }
        .cx2 .ctable th { padding: .7rem 1.25rem; background: #fff; border-bottom: 1px solid var(--c-line); font-size: .76rem; font-weight: 600; color: var(--c-muted); white-space: nowrap; }
        .cx2 .ctable td { padding: .9rem 1.25rem; font-size: .86rem; vertical-align: middle; border-bottom: 1px solid #eef1f6; }
        .cx2 .ctable tbody tr:last-child td { border-bottom: 0; }
        .cx2 .ctable tbody tr { transition: background-color .12s; }
        .cx2 .ctable tbody tr:hover { background: #fafbfe; }
        .cx2 .ctable tbody tr.is-selected { background: #f3f7ff; }
        .cx2 .ctable tbody tr.is-archived .dim { opacity: .6; }
        .cx2 .ctable .check { width: 2.5rem; padding-right: 0; }

        .cx2 .form-check-input { width: 1.05rem; height: 1.05rem; margin: 0; cursor: pointer; border-color: #b6c2d4; }
        .cx2 .form-check-input:checked,
        .cx2 .form-check-input:indeterminate { background-color: var(--c-blue); border-color: var(--c-blue); }
        .cx2 .form-check-input:focus { box-shadow: 0 0 0 .22rem rgba(29, 78, 216, .18); border-color: var(--c-blue); }

        .cx2 .person { display: flex; align-items: center; gap: .8rem; min-width: 15rem; }
        .cx2 .avatar { flex: none; width: 2.5rem; height: 2.5rem; border-radius: 50%; object-fit: cover; border: 1px solid var(--c-line); }
        .cx2 .avatar.fallback { display: grid; place-items: center; border: 0; background: linear-gradient(135deg, #e3ebff, #c9d9fb); color: var(--c-blue-dark); font-size: .78rem; font-weight: 800; }
        .cx2 .name { display: block; font-weight: 700; color: var(--c-ink); line-height: 1.25; }
        .cx2 a.name:hover { color: var(--c-blue); }
        .cx2 .sub { display: block; font-size: .76rem; line-height: 1.45; color: var(--c-muted); }
        .cx2 .muted { color: #94a3b8; }

        .cx2 .meter-wrap { display: flex; align-items: center; gap: .6rem; min-width: 7.5rem; }
        .cx2 .meter { flex: 1; height: 6px; border-radius: 999px; background: #e3e8f0; overflow: hidden; }
        .cx2 .meter span { display: block; height: 100%; border-radius: 999px; background: var(--c-blue); }
        .cx2 .meter span.low { background: #f59e0b; }
        .cx2 .meter span.high { background: #65a30d; }
        .cx2 .pct { width: 2.4rem; text-align: right; font-size: .78rem; font-weight: 700; color: var(--c-muted); }

        .cx2 .pill { display: inline-flex; align-items: center; gap: .35rem; padding: .15rem .6rem; border-radius: 999px; background: #eef2f7; color: #475569; font-size: .78rem; font-weight: 700; }
        .cx2 .pill.has { background: #e3ebff; color: var(--c-blue-dark); }

        .cx2 .actions { display: flex; align-items: center; justify-content: flex-end; gap: .2rem; }
        .cx2 .actions form { margin: 0; }
        .cx2 .icon-btn { width: 2.1rem; height: 2.1rem; display: inline-grid; place-items: center; padding: 0; border: 1px solid transparent; border-radius: .55rem; background: transparent; color: var(--c-muted); font-size: .95rem; transition: background-color .15s, color .15s, border-color .15s; }
        .cx2 .icon-btn:hover,
        .cx2 .icon-btn[aria-expanded="true"] { background: #eff4ff; color: var(--c-blue); border-color: #d6e2ff; }
        .cx2 .icon-btn::after { display: none; }

        .cx2 .dropdown-menu { min-width: 11.5rem; padding: .4rem; border: 1px solid var(--c-line); border-radius: .8rem; box-shadow: 0 18px 40px -16px rgba(15, 23, 42, .3); font-size: .85rem; }
        .cx2 .dropdown-item { display: flex; align-items: center; gap: .6rem; padding: .5rem .6rem; border-radius: .5rem; font-weight: 600; color: var(--c-text); }
        .cx2 .dropdown-item .bi { width: 1rem; color: #94a3b8; }
        .cx2 .dropdown-item:hover { background: var(--c-soft); }
        .cx2 .dropdown-item.danger,
        .cx2 .dropdown-item.danger .bi { color: #b91c1c; }
        .cx2 .dropdown-item.danger:hover { background: #fef2f2; }

        .cx2 .btn-primary-x:focus-visible,
        .cx2 .btn-ghost-x:focus-visible,
        .cx2 .icon-btn:focus-visible,
        .cx2 .tab:focus-visible,
        .cx2 .chip a:focus-visible,
        .cx2 .clear-sel:focus-visible,
        .cx2 a.kpi:focus-visible,
        .cx2 a.name:focus-visible,
        .cx2 details.more summary:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        .cx2 .empty-wrap { padding: 2rem 1rem; }
        .cx2 .pager { margin-top: 1rem; }

        @media (prefers-reduced-motion: reduce) { .cx2 * { transition: none !important; } }
    </style>

    <div class="cx2">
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
            <a class="btn-ghost-x" href="{{ route('admin.candidates.export') }}"><i class="bi bi-download"></i> Export all</a>
            <a class="btn-ghost-x" href="{{ route('admin.candidates.import') }}"><i class="bi bi-file-earmark-arrow-up"></i> Import CSV</a>
            <a class="btn-primary-x" href="{{ route('admin.candidates.create') }}"><i class="bi bi-person-plus"></i> Create candidate</a>
        </div>

        {{-- ============ Filters ============ --}}
        <form class="panel filters" method="GET" action="{{ route('admin.candidates.index') }}" role="search">
            <input type="hidden" name="archived" value="{{ $archivedFilter }}">

            <div class="row g-3 align-items-end">
                <div class="col-lg-4">
                    <label for="filter-search">Search</label>
                    <div class="search-field">
                        <i class="bi bi-search"></i>
                        <input class="form-control" id="filter-search" name="search" type="search" placeholder="Name, email or phone" value="{{ $filters['search'] ?? '' }}">
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <label for="filter-category">Category</label>
                    <select class="form-select" id="filter-category" name="category_id" data-searchable>
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) ($filters['category_id'] ?? 0) === $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <label for="filter-location">Location</label>
                    <input class="form-control" id="filter-location" name="location" placeholder="City or country" value="{{ $filters['location'] ?? '' }}">
                </div>

                <div class="col-lg-2">
                    <label for="filter-sort">Sort by</label>
                    <select class="form-select" id="filter-sort" name="sort">
                        <option value="latest" @selected($sort === 'latest')>Newest</option>
                        <option value="name" @selected($sort === 'name')>Name</option>
                        <option value="completion" @selected($sort === 'completion')>Completion</option>
                        <option value="experience" @selected($sort === 'experience')>Experience</option>
                    </select>
                </div>
            </div>

            <details class="more" @if ($advancedActive) open @endif>
                <summary><i class="bi bi-chevron-down"></i> More filters</summary>
                <div class="more-grid row g-3 align-items-end">
                    <div class="col-sm-6 col-lg-4">
                        <label for="filter-availability">Availability</label>
                        <select class="form-select" id="filter-availability" name="availability">
                            <option value="">Any availability</option>
                            @foreach ($options['availability'] as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['availability'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-sm-6 col-lg-4">
                        <label for="filter-profile">Profile</label>
                        <select class="form-select" id="filter-profile" name="profile_status">
                            <option value="">All profiles</option>
                            <option value="complete" @selected(($filters['profile_status'] ?? '') === 'complete')>Complete</option>
                            <option value="incomplete" @selected(($filters['profile_status'] ?? '') === 'incomplete')>Incomplete</option>
                            <option value="cv" @selected(($filters['profile_status'] ?? '') === 'cv')>With CV</option>
                            <option value="no_cv" @selected(($filters['profile_status'] ?? '') === 'no_cv')>Without CV</option>
                        </select>
                    </div>

                    <div class="col-sm-6 col-lg-4">
                        <label for="filter-direction">Direction</label>
                        <select class="form-select" id="filter-direction" name="direction">
                            <option value="desc" @selected($direction === 'desc')>Descending</option>
                            <option value="asc" @selected($direction === 'asc')>Ascending</option>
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
                        <a class="btn-ghost-x" href="{{ route('admin.candidates.index') }}">Reset</a>
                    @endif
                    <button class="btn-primary-x" type="submit"><i class="bi bi-funnel"></i> Apply filters</button>
                </div>
            </div>
        </form>

        {{-- ============ Directory ============ --}}
        <div class="panel">
            <nav class="tabs" aria-label="Filter candidates by record state">
                @foreach ($recordTabs as $key => $label)
                    @php $tabUrl = $key === 'active' ? request()->fullUrlWithoutQuery(['archived', 'page']) : request()->fullUrlWithQuery(['archived' => $key, 'page' => null]); @endphp
                    <a class="tab {{ $archivedFilter === $key ? 'active' : '' }}" href="{{ $tabUrl }}" @if ($archivedFilter === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            <form id="candidate-export-form" method="GET" action="{{ route('admin.candidates.export') }}">
                <div class="bulkbar" id="bulkBar">
                    <div class="bulk-text" id="bulkText" aria-live="polite">Select rows using the checkboxes to export a subset.</div>
                    <div class="bulk-actions">
                        <button class="clear-sel d-none" type="button" id="clearSelection">Clear</button>
                        <button class="btn-ghost-x btn-sm-x" type="submit" id="exportSelected" disabled><i class="bi bi-download"></i> Export selected</button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="ctable">
                        <thead>
                            <tr>
                                <th class="check"><input class="form-check-input" type="checkbox" id="selectAll" aria-label="Select all candidates on this page"></th>
                                <th>Candidate</th>
                                <th class="d-none d-lg-table-cell">Category</th>
                                <th class="d-none d-xl-table-cell">Location</th>
                                <th class="d-none d-md-table-cell">Completion</th>
                                <th class="d-none d-xl-table-cell">CV</th>
                                <th class="d-none d-xl-table-cell">Applications</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($candidates as $candidate)
                                @php
                                    $name = $candidate->user?->name;
                                    $completion = max(0, min(100, (float) $candidate->profile_completion));
                                    $meterClass = $completion < 50 ? 'low' : ($completion >= 80 ? 'high' : '');
                                    $apps = (int) $candidate->applications_count;
                                    $hasMenu = $canArchive || $canDelete;
                                @endphp
                                <tr class="{{ $candidate->archived_at ? 'is-archived' : '' }}">
                                    <td class="check">
                                        <input class="form-check-input row-check" type="checkbox" name="ids[]" value="{{ $candidate->id }}" id="candidate-{{ $candidate->id }}" form="candidate-export-form" aria-label="Select {{ $name ?? 'candidate' }}">
                                    </td>

                                    <td>
                                        <div class="person dim">
                                            @if ($candidate->avatarUrl())
                                                <img alt="" class="avatar" src="{{ $candidate->avatarUrl() }}" width="40" height="40" loading="lazy">
                                            @else
                                                <span class="avatar fallback" aria-hidden="true">{{ $initials($name) }}</span>
                                            @endif
                                            <div style="min-width:0">
                                                <a class="name" href="{{ route('admin.candidates.show', $candidate) }}">{{ $name ?? 'Unknown candidate' }}</a>
                                                <span class="sub">{{ $candidate->user?->email }}</span>
                                                <span class="sub">{{ $candidate->candidate_id }}</span>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="d-none d-lg-table-cell dim">{!! $candidate->professionalCategory?->name ? e($candidate->professionalCategory->name) : '<span class="muted">Not set</span>' !!}</td>
                                    <td class="d-none d-xl-table-cell dim">{!! $candidate->location ? e($candidate->location) : '<span class="muted">Not set</span>' !!}</td>

                                    <td class="d-none d-md-table-cell">
                                        <div class="meter-wrap" title="{{ number_format($completion, 0) }}% complete">
                                            <div class="meter"><span class="{{ $meterClass }}" style="width: {{ $completion }}%"></span></div>
                                            <span class="pct">{{ number_format($completion, 0) }}%</span>
                                        </div>
                                    </td>

                                    <td class="d-none d-xl-table-cell">
                                        @if ($candidate->hasCv())
                                            <x-admin.badge value="Uploaded" tone="success" />
                                        @else
                                            <x-admin.badge value="None" tone="secondary" />
                                        @endif
                                    </td>

                                    <td class="d-none d-xl-table-cell"><span class="pill {{ $apps > 0 ? 'has' : '' }}"><i class="bi bi-file-earmark-text"></i>{{ number_format($apps) }}</span></td>

                                    <td>
                                        @if ($candidate->archived_at)
                                            <x-admin.badge status="archived" />
                                        @elseif ($candidate->user?->isSuspended())
                                            <x-admin.badge value="Suspended" tone="danger" />
                                        @else
                                            <x-admin.badge status="active" />
                                        @endif
                                    </td>

                                    <td>
                                        <div class="actions">
                                            <a class="icon-btn" href="{{ route('admin.candidates.show', $candidate) }}" title="View" aria-label="View {{ $name }}"><i class="bi bi-eye"></i></a>

                                            @can('candidates.edit')
                                                <a class="icon-btn" href="{{ route('admin.candidates.edit', $candidate) }}" title="Edit" aria-label="Edit {{ $name }}"><i class="bi bi-pencil"></i></a>
                                            @endcan

                                            @if ($candidate->hasCv())
                                                <a class="icon-btn" href="{{ route('admin.candidates.cv', $candidate) }}" title="Download CV" aria-label="Download CV for {{ $name }}"><i class="bi bi-file-earmark-arrow-down"></i></a>
                                            @endif

                                            @if ($hasMenu)
                                                <div class="dropdown">
                                                    <button class="icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More actions for {{ $name }}"><i class="bi bi-three-dots-vertical"></i></button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        @if ($canArchive)
                                                            <li>
                                                                @if ($candidate->archived_at)
                                                                    <button class="dropdown-item" type="submit" form="candidate-restore-{{ $candidate->id }}"><i class="bi bi-arrow-counterclockwise"></i> Restore</button>
                                                                @else
                                                                    <button class="dropdown-item" type="submit" form="candidate-archive-{{ $candidate->id }}"><i class="bi bi-archive"></i> Archive</button>
                                                                @endif
                                                            </li>
                                                        @endif

                                                        @if ($canDelete)
                                                            @if ($canArchive)<li><hr class="dropdown-divider my-1"></li>@endif
                                                            <li>
                                                                <button class="dropdown-item danger" type="submit" form="candidate-delete-{{ $candidate->id }}" onclick="return confirm({{ Js::from('Delete this candidate permanently?') }})"><i class="bi bi-trash"></i> Delete</button>
                                                            </li>
                                                        @endif
                                                    </ul>
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9">
                                        <div class="empty-wrap"><x-admin.empty message="No candidates matched the selected filters." icon="bi-people" /></div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>

            @if ($canArchive)
                @foreach ($candidates as $candidate)
                    <form class="d-none" id="candidate-archive-{{ $candidate->id }}" method="POST" action="{{ route('admin.candidates.archive', $candidate) }}">
                        @csrf
                    </form>
                    <form class="d-none" id="candidate-restore-{{ $candidate->id }}" method="POST" action="{{ route('admin.candidates.restore', $candidate) }}">
                        @csrf
                    </form>
                @endforeach
            @endif

            @if ($canDelete)
                @foreach ($candidates as $candidate)
                    <form class="d-none" id="candidate-delete-{{ $candidate->id }}" method="POST" action="{{ route('admin.candidates.destroy', $candidate) }}">
                        @csrf
                        @method('DELETE')
                    </form>
                @endforeach
            @endif
        </div>

        <div class="pager"><x-admin.pagination :paginator="$candidates" /></div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.getElementById('candidate-export-form');
            if (!form) return;

            const selectAll = document.getElementById('selectAll');
            const bar = document.getElementById('bulkBar');
            const text = document.getElementById('bulkText');
            const clear = document.getElementById('clearSelection');
            const exportBtn = document.getElementById('exportSelected');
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

                exportBtn.disabled = n === 0;
                bar.classList.toggle('has-selection', n > 0);
                clear.classList.toggle('d-none', n === 0);
                text.innerHTML = n === 0 ? idleText : `<b>${n}</b> ${n === 1 ? 'candidate' : 'candidates'} selected`;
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

            /* Row menus: fixed positioning so the scrollable table does not clip them */
            if (window.bootstrap) {
                document.querySelectorAll('.cx2 [data-bs-toggle="dropdown"]').forEach((el) => {
                    new bootstrap.Dropdown(el, {
                        popperConfig: (defaults) => ({ ...defaults, strategy: 'fixed' }),
                    });
                });
            }
        })();
    </script>
@endpush