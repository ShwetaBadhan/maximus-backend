@extends('admin.layouts.master')

@section('title', 'Jobs')
@section('heading', 'Job Management')
@section('subheading', 'Create, publish and manage every vacancy on the portal')

@section('content')
    @php
        use App\Enums\JobStatus;
        use Illuminate\Support\Js;
        use Illuminate\Support\Str;

        $canEdit = auth()->user()?->can('jobs.edit');
        $canPublish = auth()->user()?->can('jobs.publish');
        $canClose = auth()->user()?->can('jobs.close');
        $canDelete = auth()->user()?->can('jobs.delete');

        $total = $jobs->total();
        $statusFilter = $filters['status'] ?? 'all';
        $deadlineFilter = $filters['deadline'] ?? 'all';
        $sort = $filters['sort'] ?? 'latest';

        $statusTabs = ['all' => 'All', 'draft' => 'Draft', 'scheduled' => 'Scheduled', 'published' => 'Published', 'closed' => 'Closed', 'archived' => 'Archived'];

        /* ---- Active filter chips (status lives in the tabs) ---- */
        $chips = [];
        $addChip = function (string $icon, string $label, array $keys) use (&$chips) {
            $chips[] = ['icon' => $icon, 'label' => $label, 'url' => request()->fullUrlWithoutQuery(array_merge($keys, ['page']))];
        };

        if (! empty($filters['keyword'])) {
            $addChip('bi-search', '“'.$filters['keyword'].'”', ['keyword']);
        }
        if (! empty($filters['company_id'])) {
            $addChip('bi-building', optional($companies->firstWhere('id', (int) $filters['company_id']))->name ?? 'Company', ['company_id']);
        }
        if (! empty($filters['job_category_id'])) {
            $addChip('bi-tags', optional($categories->firstWhere('id', (int) $filters['job_category_id']))->name ?? 'Category', ['job_category_id']);
        }
        if ($deadlineFilter !== 'all' && $deadlineFilter !== '') {
            $addChip('bi-calendar-event', ['upcoming' => 'Upcoming or today', 'overdue' => 'Overdue', 'none' => 'No deadline'][$deadlineFilter] ?? ucfirst($deadlineFilter), ['deadline']);
        }
        if (! empty($filters['deadline_from'])) {
            $addChip('bi-calendar-plus', 'From '.$filters['deadline_from'], ['deadline_from']);
        }
        if (! empty($filters['deadline_to'])) {
            $addChip('bi-calendar-minus', 'To '.$filters['deadline_to'], ['deadline_to']);
        }
        if (! empty($filters['work_mode'])) {
            $addChip('bi-geo-alt', ['onsite' => 'On-site', 'remote' => 'Remote', 'hybrid' => 'Hybrid'][$filters['work_mode']] ?? ucfirst($filters['work_mode']), ['work_mode']);
        }
        if (($filters['is_featured'] ?? '') !== '') {
            $addChip('bi-star', ($filters['is_featured'] ?? '') === '1' ? 'Featured' : 'Not featured', ['is_featured']);
        }

        $advancedActive = collect($chips)->contains(fn ($c) => in_array($c['icon'], ['bi-calendar-event', 'bi-calendar-plus', 'bi-calendar-minus', 'bi-geo-alt', 'bi-star'], true));
        $isFiltered = count($chips) > 0 || $statusFilter !== 'all' || $sort !== 'latest';
    @endphp

    <style>
        .jx {
            --j-blue: #1d4ed8;
            --j-blue-dark: #1e3a8a;
            --j-ink: #0f172a;
            --j-text: #334155;
            --j-muted: #64748b;
            --j-line: #e5e9f0;
            --j-soft: #f6f8fb;
            color: var(--j-text);
            font-variant-numeric: tabular-nums;
        }

        .jx a { text-decoration: none; }

        /* ---------- Toolbar & buttons ---------- */
        .jx .toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: 1rem; }
        .jx .count { font-size: .9rem; color: var(--j-muted); }
        .jx .count b { margin-right: .15rem; font-size: 1.05rem; font-weight: 800; color: var(--j-ink); }

        .jx .btn-primary-x,
        .jx .btn-ghost-x {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            height: 2.5rem;
            padding: 0 1.1rem;
            border-radius: .65rem;
            font-size: .88rem;
            font-weight: 700;
            transition: background-color .15s, border-color .15s, color .15s;
        }

        .jx .btn-primary-x { border: 0; background: var(--j-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .jx .btn-primary-x:hover { background: var(--j-blue-dark); color: #fff; }
        .jx .btn-ghost-x { border: 1px solid var(--j-line); background: #fff; color: var(--j-text); font-weight: 600; }
        .jx .btn-ghost-x:hover { background: var(--j-soft); border-color: #d3dbe6; color: var(--j-ink); }

        /* ---------- Panels ---------- */
        .jx .panel { background: #fff; border: 1px solid var(--j-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .jx .filters { padding: 1.1rem 1.25rem; margin-bottom: 1rem; }
        .jx .filters label { margin-bottom: .35rem; font-size: .78rem; font-weight: 600; color: var(--j-muted); }

        .jx .filters .form-control,
        .jx .filters .form-select {
            height: 2.5rem;
            border-radius: .65rem;
            border-color: var(--j-line);
            background-color: var(--j-soft);
            font-size: .88rem;
            transition: border-color .15s, box-shadow .15s, background-color .15s;
        }

        .jx .filters .form-control:focus,
        .jx .filters .form-select:focus { background-color: #fff; border-color: var(--j-blue); box-shadow: 0 0 0 .22rem rgba(29, 78, 216, .14); }

        .jx .search-field { position: relative; }
        .jx .search-field .bi { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
        .jx .search-field .form-control { padding-left: 2.4rem; }

        .jx details.more { margin-top: 1rem; }
        .jx details.more summary { display: inline-flex; align-items: center; gap: .4rem; padding: .25rem 0; font-size: .84rem; font-weight: 700; color: var(--j-blue); cursor: pointer; list-style: none; user-select: none; }
        .jx details.more summary::-webkit-details-marker { display: none; }
        .jx details.more summary .bi { font-size: .7rem; transition: transform .15s; }
        .jx details.more[open] summary .bi { transform: rotate(180deg); }
        .jx details.more .more-grid { padding-top: .85rem; }

        .jx .filter-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #eef1f6; }
        .jx .chips { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; min-height: 2rem; }
        .jx .chips-label { margin-right: .15rem; font-size: .78rem; color: var(--j-muted); }

        .jx .chip { display: inline-flex; align-items: center; gap: .4rem; padding: .22rem .35rem .22rem .65rem; border: 1px solid #c7d6fb; border-radius: 999px; background: #eff4ff; color: var(--j-blue-dark); font-size: .78rem; font-weight: 600; }
        .jx .chip a { display: grid; place-items: center; width: 1.15rem; height: 1.15rem; border-radius: 50%; color: var(--j-blue); font-size: .7rem; }
        .jx .chip a:hover { background: #d6e2ff; }

        /* ---------- Status tabs ---------- */
        .jx .tabs { display: flex; gap: .25rem; padding: .6rem 1rem 0; border-bottom: 1px solid var(--j-line); overflow-x: auto; scrollbar-width: none; }
        .jx .tabs::-webkit-scrollbar { display: none; }

        .jx .tab {
            position: relative;
            flex: none;
            padding: .6rem .9rem .8rem;
            font-size: .86rem;
            font-weight: 600;
            color: var(--j-muted);
            transition: color .15s;
        }

        .jx .tab:hover { color: var(--j-ink); }
        .jx .tab.active { color: var(--j-blue); }
        .jx .tab.active::after { content: ""; position: absolute; left: .6rem; right: .6rem; bottom: -1px; height: 2px; border-radius: 2px 2px 0 0; background: var(--j-blue); }

        /* ---------- Table ---------- */
        .jx .jtable { width: 100%; margin: 0; border-collapse: collapse; }
        .jx .jtable th { padding: .7rem 1.25rem; background: var(--j-soft); border-bottom: 1px solid var(--j-line); font-size: .76rem; font-weight: 600; color: var(--j-muted); white-space: nowrap; }
        .jx .jtable td { padding: .95rem 1.25rem; font-size: .86rem; vertical-align: middle; border-bottom: 1px solid #eef1f6; }
        .jx .jtable tbody tr:last-child td { border-bottom: 0; }
        .jx .jtable tbody tr { transition: background-color .12s; }
        .jx .jtable tbody tr:hover { background: #fafbfe; }

        .jx .job-title { display: inline; font-weight: 700; color: var(--j-ink); line-height: 1.3; }
        .jx a.job-title:hover { color: var(--j-blue); }
        .jx .sub { display: block; font-size: .76rem; line-height: 1.45; color: var(--j-muted); }
        .jx .job-cell { min-width: 17rem; }
        .jx .job-meta { display: flex; flex-wrap: wrap; align-items: center; gap: .3rem .5rem; margin-top: .3rem; }

        .jx .feat { display: inline-flex; align-items: center; gap: .25rem; margin-left: .5rem; padding: .08rem .5rem; border-radius: 999px; background: #fef3c7; color: #92400e; font-size: .7rem; font-weight: 700; vertical-align: middle; }
        .jx .feat .bi { font-size: .65rem; }

        .jx .overdue { display: inline-block; margin-top: .15rem; padding: .05rem .45rem; border-radius: 999px; background: #fee2e2; color: #b91c1c; font-size: .7rem; font-weight: 700; }
        .jx .strong { font-weight: 600; color: var(--j-ink); }

        .jx .activity { display: flex; gap: 1rem; white-space: nowrap; }
        .jx .activity span { display: inline-flex; align-items: center; gap: .35rem; font-weight: 600; color: var(--j-ink); }
        .jx .activity .bi { color: #94a3b8; font-size: .9rem; }

        .jx .actions { display: flex; align-items: center; justify-content: flex-end; gap: .4rem; }
        .jx .actions form { margin: 0; }

        .jx .act {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            height: 2.05rem;
            padding: 0 .8rem;
            border: 1px solid var(--j-line);
            border-radius: .55rem;
            background: #fff;
            font-size: .8rem;
            font-weight: 700;
            color: var(--j-text);
            white-space: nowrap;
            transition: background-color .15s, border-color .15s, color .15s;
        }

        .jx .act:hover { background: var(--j-soft); border-color: #d3dbe6; color: var(--j-ink); }
        .jx .act.publish { border-color: #d3eaa5; background: #f4fbe4; color: #3f6212; }
        .jx .act.publish:hover { background: #e9f7c9; border-color: #bfe07a; }

        .jx .kebab { width: 2.05rem; height: 2.05rem; display: inline-grid; place-items: center; padding: 0; border: 1px solid transparent; border-radius: .55rem; background: transparent; color: var(--j-muted); font-size: 1rem; transition: background-color .15s, color .15s, border-color .15s; }
        .jx .kebab:hover,
        .jx .kebab[aria-expanded="true"] { background: var(--j-soft); border-color: var(--j-line); color: var(--j-ink); }
        .jx .kebab::after { display: none; }

        .jx .dropdown-menu { min-width: 12.5rem; padding: .4rem; border: 1px solid var(--j-line); border-radius: .8rem; box-shadow: 0 18px 40px -16px rgba(15, 23, 42, .3); font-size: .85rem; }
        .jx .dropdown-menu form { margin: 0; }
        .jx .dropdown-item { display: flex; align-items: center; gap: .6rem; padding: .5rem .6rem; border-radius: .5rem; font-weight: 600; color: var(--j-text); }
        .jx .dropdown-item .bi { width: 1rem; color: #94a3b8; }
        .jx .dropdown-item:hover { background: var(--j-soft); }
        .jx .dropdown-item.danger,
        .jx .dropdown-item.danger .bi { color: #b91c1c; }
        .jx .dropdown-item.danger:hover { background: #fef2f2; }

        .jx .btn-primary-x:focus-visible,
        .jx .btn-ghost-x:focus-visible,
        .jx .act:focus-visible,
        .jx .kebab:focus-visible,
        .jx .tab:focus-visible,
        .jx .chip a:focus-visible,
        .jx a.job-title:focus-visible,
        .jx details.more summary:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        .jx .empty-wrap { padding: 2rem 1rem; }
        .jx .pager { margin-top: 1rem; }

        @media (prefers-reduced-motion: reduce) {
            .jx * { transition: none !important; }
        }
    </style>

    <div class="jx">
        {{-- ============ Toolbar ============ --}}
        <div class="toolbar">
            <div class="count"><b>{{ number_format($total) }}</b>{{ Str::plural('job', $total) }} in this view</div>

            @if (auth()->user()?->can('jobs.create'))
                <a class="btn-primary-x" href="{{ route('admin.jobs.create') }}"><i class="bi bi-plus-lg"></i> New job</a>
            @endif
        </div>

        {{-- ============ Filters ============ --}}
        <form class="panel filters" method="GET" action="{{ route('admin.jobs.index') }}" role="search">
            <input type="hidden" name="status" value="{{ $statusFilter }}">

            <div class="row g-3 align-items-end">
                <div class="col-lg-4">
                    <label for="filter-keyword">Keyword</label>
                    <div class="search-field">
                        <i class="bi bi-search"></i>
                        <input class="form-control" id="filter-keyword" name="keyword" type="search" placeholder="Job title or location" value="{{ $filters['keyword'] ?? '' }}">
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <label for="filter-company">Company</label>
                    <select class="form-select" id="filter-company" name="company_id" data-searchable>
                        <option value="">All companies</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected((int) ($filters['company_id'] ?? 0) === $company->id)>{{ $company->company_id }} | {{ $company->name }}</option>
                        @endforeach
                    </select>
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

                <div class="col-lg-2">
                    <label for="filter-sort">Sort by</label>
                    <select class="form-select" id="filter-sort" name="sort">
                        <option value="latest" @selected($sort === 'latest')>Newest</option>
                        <option value="title" @selected($sort === 'title')>Title</option>
                        <option value="published_at" @selected($sort === 'published_at')>Published</option>
                        <option value="deadline" @selected($sort === 'deadline')>Deadline</option>
                        <option value="status" @selected($sort === 'status')>Status</option>
                    </select>
                </div>
            </div>

            <details class="more" @if ($advancedActive) open @endif>
                <summary><i class="bi bi-chevron-down"></i> More filters</summary>
                <div class="more-grid row g-3 align-items-end">
                    <div class="col-sm-6 col-lg-3">
                        <label for="filter-deadline">Deadline</label>
                        <select class="form-select" id="filter-deadline" name="deadline">
                            <option value="all" @selected($deadlineFilter === 'all')>Any deadline</option>
                            <option value="upcoming" @selected($deadlineFilter === 'upcoming')>Upcoming or today</option>
                            <option value="overdue" @selected($deadlineFilter === 'overdue')>Overdue</option>
                            <option value="none" @selected($deadlineFilter === 'none')>No deadline</option>
                        </select>
                    </div>

                    <div class="col-sm-6 col-lg-2">
                        <label for="filter-deadline-from">Deadline from</label>
                        <input class="form-control" id="filter-deadline-from" name="deadline_from" type="date" value="{{ $filters['deadline_from'] ?? '' }}">
                    </div>

                    <div class="col-sm-6 col-lg-2">
                        <label for="filter-deadline-to">Deadline to</label>
                        <input class="form-control" id="filter-deadline-to" name="deadline_to" type="date" value="{{ $filters['deadline_to'] ?? '' }}">
                    </div>

                    <div class="col-sm-6 col-lg-3">
                        <label for="filter-work-mode">Work mode</label>
                        <select class="form-select" id="filter-work-mode" name="work_mode">
                            <option value="">Any mode</option>
                            <option value="onsite" @selected(($filters['work_mode'] ?? '') === 'onsite')>On-site</option>
                            <option value="remote" @selected(($filters['work_mode'] ?? '') === 'remote')>Remote</option>
                            <option value="hybrid" @selected(($filters['work_mode'] ?? '') === 'hybrid')>Hybrid</option>
                        </select>
                    </div>

                    <div class="col-sm-6 col-lg-2">
                        <label for="filter-featured">Featured</label>
                        <select class="form-select" id="filter-featured" name="is_featured">
                            <option value="">Any</option>
                            <option value="1" @selected(($filters['is_featured'] ?? '') === '1')>Featured</option>
                            <option value="0" @selected(($filters['is_featured'] ?? '') === '0')>Not featured</option>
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
                        <a class="btn-ghost-x" href="{{ route('admin.jobs.index') }}">Reset</a>
                    @endif
                    <button class="btn-primary-x" type="submit"><i class="bi bi-funnel"></i> Apply filters</button>
                </div>
            </div>
        </form>

        {{-- ============ Table ============ --}}
        <div class="panel">
            <nav class="tabs" aria-label="Filter jobs by status">
                @foreach ($statusTabs as $key => $label)
                    @php $tabUrl = $key === 'all' ? request()->fullUrlWithoutQuery(['status', 'page']) : request()->fullUrlWithQuery(['status' => $key, 'page' => null]); @endphp
                    <a class="tab {{ $statusFilter === $key ? 'active' : '' }}" href="{{ $tabUrl }}" @if ($statusFilter === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="table-responsive">
                <table class="jtable">
                    <thead>
                        <tr>
                            <th>Job</th>
                            <th class="d-none d-lg-table-cell">Company</th>
                            <th>Status</th>
                            <th class="d-none d-md-table-cell">Deadline</th>
                            <th class="d-none d-xl-table-cell">Activity</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($jobs as $job)
                            @php
                                $isPublished = $job->status === JobStatus::Published;
                                $isClosed = $job->status === JobStatus::Closed;
                                $isDraft = $job->status === JobStatus::Draft;
                                $showPublish = $canPublish && ! $isPublished && ! $isClosed;
                                $showUnpublish = $canPublish && $isPublished;
                                $showSchedule = $canPublish && $isDraft;
                                $showClose = $canClose && ! $isClosed;
                                $hasMenu = $canEdit || $showSchedule || $showClose || $canDelete;
                            @endphp
                            <tr>
                                <td class="job-cell">
                                    @if ($canEdit)
                                        <a class="job-title" href="{{ route('admin.jobs.edit', $job) }}">{{ $job->title }}</a>
                                    @else
                                        <span class="job-title">{{ $job->title }}</span>
                                    @endif
                                    @if ($job->is_featured)
                                        <span class="feat"><i class="bi bi-star-fill"></i> Featured</span>
                                    @endif
                                    <span class="sub">{{ $job->job_id }} · {{ $job->category?->name ?: 'No category' }}@if ($job->location) · {{ $job->location }}@endif</span>
                                    <div class="job-meta">
                                        <x-admin.badge :value="$job->work_mode?->label() ?? 'On-site'" tone="light" />
                                        @if ($job->company)
                                            <span class="sub d-lg-none">{{ $job->company->name }}</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="d-none d-lg-table-cell">
                                    @if ($job->company)
                                        <span class="strong d-block">{{ $job->company->name }}</span>
                                        <span class="sub">{{ $job->company->company_id }}</span>
                                    @else
                                        <span class="sub">Unassigned</span>
                                    @endif
                                </td>

                                <td><x-admin.badge :status="$job->status?->value" :value="$job->status?->label()" /></td>

                                <td class="d-none d-md-table-cell">
                                    @if ($job->application_deadline)
                                        <span class="strong d-block" style="white-space: nowrap">{{ $job->application_deadline->format('M j, Y') }}</span>
                                        @if ($job->application_deadline->isPast() && ! $isClosed)
                                            <span class="overdue">Overdue</span>
                                        @endif
                                    @else
                                        <span class="sub">No deadline</span>
                                    @endif
                                </td>

                                <td class="d-none d-xl-table-cell">
                                    <div class="activity">
                                        <span title="Views"><i class="bi bi-eye"></i>{{ number_format((int) $job->views_count) }}</span>
                                        <span title="Applications"><i class="bi bi-file-earmark-person"></i>{{ number_format((int) $job->applications_count) }}</span>
                                    </div>
                                </td>

                                <td>
                                    <div class="actions">
                                        @if ($showPublish)
                                            <form method="POST" action="{{ route('admin.jobs.publish', $job) }}">
                                                @csrf
                                                <button class="act publish" type="submit"><i class="bi bi-rocket-takeoff"></i> Publish</button>
                                            </form>
                                        @elseif ($showUnpublish)
                                            <form method="POST" action="{{ route('admin.jobs.unpublish', $job) }}">
                                                @csrf
                                                <button class="act" type="submit"><i class="bi bi-eye-slash"></i> Unpublish</button>
                                            </form>
                                        @endif

                                        @if ($hasMenu)
                                            <div class="dropdown">
                                                <button class="kebab" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More actions for {{ $job->title }}">
                                                    <i class="bi bi-three-dots-vertical"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    @if ($canEdit)
                                                        <li><a class="dropdown-item" href="{{ route('admin.jobs.edit', $job) }}"><i class="bi bi-pencil"></i> Edit job</a></li>
                                                    @endif

                                                    @if ($showSchedule)
                                                        <li>
                                                            <button class="dropdown-item" type="button"
                                                                    data-action="{{ route('admin.jobs.schedule', $job) }}"
                                                                    data-job-title="{{ $job->title }}"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#scheduleJobModal">
                                                                <i class="bi bi-clock"></i> Schedule publication
                                                            </button>
                                                        </li>
                                                    @endif

                                                    @if ($canEdit)
                                                        <li>
                                                            <form method="POST" action="{{ route('admin.jobs.feature', $job) }}">
                                                                @csrf
                                                                <input name="is_featured" type="hidden" value="{{ $job->is_featured ? 0 : 1 }}">
                                                                <button class="dropdown-item" type="submit">
                                                                    <i class="bi {{ $job->is_featured ? 'bi-star-fill' : 'bi-star' }}"></i> {{ $job->is_featured ? 'Remove featured' : 'Mark as featured' }}
                                                                </button>
                                                            </form>
                                                        </li>
                                                    @endif

                                                    @if ($showClose)
                                                        <li>
                                                            <form method="POST" action="{{ route('admin.jobs.close', $job) }}">
                                                                @csrf
                                                                <button class="dropdown-item" type="submit"><i class="bi bi-lock"></i> Close job</button>
                                                            </form>
                                                        </li>
                                                    @endif

                                                    @if ($canDelete)
                                                        <li><hr class="dropdown-divider my-1"></li>
                                                        <li>
                                                            <form method="POST" action="{{ route('admin.jobs.destroy', $job) }}" onsubmit="return confirm({{ Js::from('Delete '.$job->title.'?') }})">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button class="dropdown-item danger" type="submit"><i class="bi bi-trash"></i> Delete</button>
                                                            </form>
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
                                <td colspan="6">
                                    <div class="empty-wrap">
                                        <x-admin.empty message="No jobs match the current filters." icon="bi-briefcase" />
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pager">
            <x-admin.pagination :paginator="$jobs" />
        </div>
    </div>

    <x-admin.modal id="scheduleJobModal" title="Schedule job publication" size="md">
        <form id="scheduleJobForm" method="POST">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold" for="scheduled_at">Publish at</label>
                <input class="form-control" id="scheduled_at" name="scheduled_at" required type="datetime-local">
                <div class="form-text">Choose a future date and time. The job will be published automatically.</div>
            </div>
            <div class="small text-secondary" id="scheduleJobTitle"></div>
        </form>
        <x-slot:footer>
            <x-admin.button variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
            <x-admin.button type="submit" form="scheduleJobForm" icon="bi-clock">Schedule</x-admin.button>
        </x-slot:footer>
    </x-admin.modal>
@endsection

@push('scripts')
    <script>
        (() => {
            /* Schedule modal: fill form action and job title from the trigger button */
            const modal = document.getElementById('scheduleJobModal');
            if (modal) {
                modal.addEventListener('show.bs.modal', (event) => {
                    const button = event.relatedTarget;
                    const form = document.getElementById('scheduleJobForm');
                    const title = document.getElementById('scheduleJobTitle');
                    if (button && form && title) {
                        form.action = button.dataset.action || '';
                        title.textContent = button.dataset.jobTitle || '';
                    }
                });
            }

            /* Row menus: use fixed positioning so the scrollable table does not clip them */
            if (window.bootstrap) {
                document.querySelectorAll('.jx [data-bs-toggle="dropdown"]').forEach((el) => {
                    new bootstrap.Dropdown(el, {
                        popperConfig: (defaults) => ({ ...defaults, strategy: 'fixed' }),
                    });
                });
            }
        })();
    </script>
@endpush