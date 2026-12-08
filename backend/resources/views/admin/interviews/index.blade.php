@extends('admin.layouts.master')

@section('title', 'Interviews')
@section('heading', 'Interview Management')
@section('subheading', 'Schedule, track, reschedule and review interview activity')

@section('content')
    @php
        use Illuminate\Support\Str;

        $total = $interviews->total();
        $statusFilter = $filters['status'] ?? '';
        $direction = $filters['direction'] ?? 'asc';

        /* ---- Active filter chips (status lives in the tabs) ---- */
        $chips = [];
        $addChip = function (string $icon, string $label, array $keys, bool $advanced = false) use (&$chips) {
            $chips[] = ['icon' => $icon, 'label' => $label, 'adv' => $advanced, 'url' => request()->fullUrlWithoutQuery(array_merge($keys, ['page']))];
        };

        if (! empty($filters['search'])) {
            $addChip('bi-search', '“'.$filters['search'].'”', ['search']);
        }
        if (! empty($filters['type'])) {
            $typeLabel = collect($types)->first(fn ($t) => $t->value === $filters['type'])?->label() ?? ucfirst($filters['type']);
            $addChip('bi-camera-video', $typeLabel, ['type']);
        }
        if (($filters['upcoming'] ?? '') === '1') {
            $addChip('bi-clock', 'Upcoming', ['upcoming']);
        }
        if (! empty($filters['interviewer_user_id'])) {
            $addChip('bi-person-workspace', optional($users->firstWhere('id', (int) $filters['interviewer_user_id']))->name ?? 'Interviewer', ['interviewer_user_id'], true);
        }
        if (! empty($filters['application_id'])) {
            $addChip('bi-file-earmark-text', optional($applications->firstWhere('id', (int) $filters['application_id']))->application_id ?? 'Application', ['application_id'], true);
        }
        if (! empty($filters['batch_id'])) {
            $addChip('bi-collection', 'Batch '.$filters['batch_id'], ['batch_id'], true);
        }
        if (! empty($filters['date_from'])) {
            $addChip('bi-calendar-plus', 'From '.$filters['date_from'], ['date_from'], true);
        }
        if (! empty($filters['date_to'])) {
            $addChip('bi-calendar-minus', 'To '.$filters['date_to'], ['date_to'], true);
        }

        $advancedActive = collect($chips)->contains(fn ($c) => $c['adv']) || $direction !== 'asc';
        $isFiltered = count($chips) > 0 || $statusFilter !== '' || $direction !== 'asc';
    @endphp

    <style>
        .ix {
            --i-blue: #1d4ed8;
            --i-blue-dark: #1e3a8a;
            --i-ink: #0f172a;
            --i-text: #334155;
            --i-muted: #64748b;
            --i-line: #e5e9f0;
            --i-soft: #f6f8fb;
            color: var(--i-text);
            font-variant-numeric: tabular-nums;
        }

        .ix a { text-decoration: none; }

        /* ---------- Toolbar & buttons ---------- */
        .ix .toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: 1rem; }
        .ix .count { font-size: .9rem; color: var(--i-muted); }
        .ix .count b { margin-right: .15rem; font-size: 1.05rem; font-weight: 800; color: var(--i-ink); }
        .ix .toolbar-actions { display: flex; flex-wrap: wrap; gap: .5rem; }

        .ix .btn-primary-x,
        .ix .btn-ghost-x { display: inline-flex; align-items: center; gap: .5rem; height: 2.5rem; padding: 0 1.05rem; border-radius: .65rem; font-size: .88rem; font-weight: 700; white-space: nowrap; transition: background-color .15s, border-color .15s, color .15s; }
        .ix .btn-primary-x { border: 0; background: var(--i-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .ix .btn-primary-x:hover { background: var(--i-blue-dark); color: #fff; }
        .ix .btn-ghost-x { border: 1px solid var(--i-line); background: #fff; color: var(--i-text); font-weight: 600; }
        .ix .btn-ghost-x:hover { background: var(--i-soft); border-color: #d3dbe6; color: var(--i-ink); }

        /* ---------- Panels ---------- */
        .ix .panel { background: #fff; border: 1px solid var(--i-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .ix .filters { padding: 1.1rem 1.25rem; margin-bottom: 1rem; }
        .ix .filters label { margin-bottom: .35rem; font-size: .78rem; font-weight: 600; color: var(--i-muted); }

        .ix .filters .form-control,
        .ix .filters .form-select { height: 2.5rem; border-radius: .65rem; border-color: var(--i-line); background-color: var(--i-soft); font-size: .88rem; transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .ix .filters .form-control:focus,
        .ix .filters .form-select:focus { background-color: #fff; border-color: var(--i-blue); box-shadow: 0 0 0 .22rem rgba(29, 78, 216, .14); }

        .ix .search-field { position: relative; }
        .ix .search-field .bi { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
        .ix .search-field .form-control { padding-left: 2.4rem; }

        .ix details.more { margin-top: 1rem; }
        .ix details.more summary { display: inline-flex; align-items: center; gap: .4rem; padding: .25rem 0; font-size: .84rem; font-weight: 700; color: var(--i-blue); cursor: pointer; list-style: none; user-select: none; }
        .ix details.more summary::-webkit-details-marker { display: none; }
        .ix details.more summary .bi { font-size: .7rem; transition: transform .15s; }
        .ix details.more[open] summary .bi { transform: rotate(180deg); }
        .ix details.more .more-grid { padding-top: .85rem; }

        .ix .filter-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #eef1f6; }
        .ix .chips { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; min-height: 2rem; }
        .ix .chips-label { margin-right: .15rem; font-size: .78rem; color: var(--i-muted); }
        .ix .chip { display: inline-flex; align-items: center; gap: .4rem; padding: .22rem .35rem .22rem .65rem; border: 1px solid #c7d6fb; border-radius: 999px; background: #eff4ff; color: var(--i-blue-dark); font-size: .78rem; font-weight: 600; }
        .ix .chip a { display: grid; place-items: center; width: 1.15rem; height: 1.15rem; border-radius: 50%; color: var(--i-blue); font-size: .7rem; }
        .ix .chip a:hover { background: #d6e2ff; }

        /* ---------- Tabs ---------- */
        .ix .tabs { display: flex; gap: .25rem; padding: .6rem 1rem 0; border-bottom: 1px solid var(--i-line); overflow-x: auto; scrollbar-width: none; }
        .ix .tabs::-webkit-scrollbar { display: none; }
        .ix .tab { position: relative; flex: none; padding: .6rem .9rem .8rem; font-size: .86rem; font-weight: 600; color: var(--i-muted); transition: color .15s; }
        .ix .tab:hover { color: var(--i-ink); }
        .ix .tab.active { color: var(--i-blue); }
        .ix .tab.active::after { content: ""; position: absolute; left: .6rem; right: .6rem; bottom: -1px; height: 2px; border-radius: 2px 2px 0 0; background: var(--i-blue); }

        /* ---------- Bulk result ---------- */
        .ix .result-head { display: flex; align-items: center; gap: .85rem; padding: 1.05rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .ix .result-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #ecfccb; color: #4d7c0f; font-size: 1.05rem; }
        .ix .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--i-ink); }
        .ix .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--i-muted); }
        .ix .result-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); }
        .ix .result-cell { padding: 1rem 1.35rem; }
        .ix .result-cell + .result-cell { border-left: 1px solid #eef1f6; }
        .ix .result-num { font-size: 1.5rem; font-weight: 800; letter-spacing: -.03em; line-height: 1.1; color: var(--i-ink); }
        .ix .result-num.ok { color: #4d7c0f; }
        .ix .result-num.warn { color: #b45309; }
        .ix .result-num.bad { color: #b91c1c; }
        .ix .result-label { font-size: .76rem; color: var(--i-muted); }
        .ix .result-detail { padding: 1rem 1.35rem 1.2rem; border-top: 1px solid #eef1f6; font-size: .84rem; }
        .ix .result-detail h3 { margin: 0 0 .4rem; font-size: .84rem; font-weight: 700; color: var(--i-ink); }
        .ix .result-detail ul { margin: 0 0 .75rem; padding-left: 1.1rem; color: var(--i-text); }
        .ix .result-detail ul:last-child { margin-bottom: 0; }

        @media (max-width: 991.98px) {
            .ix .result-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .ix .result-cell:nth-child(4) { border-left: 0; }
            .ix .result-cell:nth-child(n+4) { border-top: 1px solid #eef1f6; }
        }

        @media (max-width: 575.98px) {
            .ix .result-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .ix .result-cell:nth-child(odd) { border-left: 0; }
            .ix .result-cell:nth-child(even) { border-left: 1px solid #eef1f6; }
            .ix .result-cell:nth-child(n+3) { border-top: 1px solid #eef1f6; }
        }

        /* ---------- Table ---------- */
        .ix .itable { width: 100%; margin: 0; border-collapse: collapse; }
        .ix .itable th { padding: .7rem 1.25rem; background: var(--i-soft); border-bottom: 1px solid var(--i-line); font-size: .76rem; font-weight: 600; color: var(--i-muted); white-space: nowrap; }
        .ix .itable th:first-child { border-top-left-radius: .9rem; }
        .ix .itable th:last-child { border-top-right-radius: .9rem; }
        .ix .itable td { padding: .9rem 1.25rem; font-size: .86rem; vertical-align: middle; border-bottom: 1px solid #eef1f6; }
        .ix .itable tbody tr:last-child td { border-bottom: 0; }
        .ix .itable tbody tr { transition: background-color .12s; }
        .ix .itable tbody tr:hover { background: #fafbfe; }

        .ix .iv-id { display: block; font-weight: 700; color: var(--i-ink); }
        .ix a.iv-id:hover { color: var(--i-blue); }
        .ix .sub { display: block; font-size: .76rem; line-height: 1.45; color: var(--i-muted); }
        .ix .strong { font-weight: 600; color: var(--i-ink); }
        .ix .batch { display: inline-flex; align-items: center; gap: .3rem; margin-top: .25rem; padding: .05rem .5rem; border-radius: 999px; background: #eef2f7; color: #475569; font-size: .7rem; font-weight: 700; }

        .ix .when { display: flex; align-items: center; gap: .75rem; min-width: 11rem; }
        .ix .date-block { flex: none; width: 2.9rem; padding: .3rem 0; text-align: center; border: 1px solid var(--i-line); border-radius: .6rem; background: var(--i-soft); line-height: 1.1; }
        .ix .date-block .m { font-size: .68rem; font-weight: 600; color: var(--i-muted); }
        .ix .date-block .d { font-size: 1.1rem; font-weight: 800; color: var(--i-ink); }
        .ix .date-block.today { border-color: #bcd0fb; background: #eff4ff; }
        .ix .date-block.today .m,
        .ix .date-block.today .d { color: var(--i-blue); }
        .ix .today-tag { display: inline-block; margin-left: .4rem; padding: .02rem .45rem; border-radius: 999px; background: var(--i-blue); color: #fff; font-size: .68rem; font-weight: 700; vertical-align: middle; }

        .ix .cell-min { min-width: 13rem; }

        .ix .actions { display: flex; justify-content: flex-end; gap: .2rem; }
        .ix .icon-btn { width: 2.1rem; height: 2.1rem; display: inline-grid; place-items: center; padding: 0; border: 1px solid transparent; border-radius: .55rem; background: transparent; color: var(--i-muted); font-size: .95rem; transition: background-color .15s, color .15s, border-color .15s; }
        .ix .icon-btn:hover { background: #eff4ff; color: var(--i-blue); border-color: #d6e2ff; }

        .ix .btn-primary-x:focus-visible,
        .ix .btn-ghost-x:focus-visible,
        .ix .icon-btn:focus-visible,
        .ix .tab:focus-visible,
        .ix .chip a:focus-visible,
        .ix a.iv-id:focus-visible,
        .ix details.more summary:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        .ix .empty-wrap { padding: 2rem 1rem; }
        .ix .pager { padding: 1rem 1.25rem; border-top: 1px solid var(--i-line); }

        /* ---------- Bulk modal ---------- */
        .ix .bulk-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: .6rem; }
        .ix .bulk-head .form-label { margin: 0; font-size: .86rem; font-weight: 700; color: var(--i-ink); }
        .ix .bulk-tools { display: flex; flex-wrap: wrap; align-items: center; gap: .9rem; }
        .ix .bulk-count { font-size: .8rem; color: var(--i-muted); }
        .ix .bulk-count b { color: var(--i-blue); }
        .ix .bulk-list { max-height: 15rem; overflow-y: auto; border: 1px solid var(--i-line); border-radius: .75rem; background: var(--i-soft); }
        .ix .bulk-app-row { display: flex; align-items: flex-start; gap: .65rem; margin: 0; padding: .6rem .9rem; border-top: 1px solid #eef1f6; font-size: .84rem; }
        .ix .bulk-app-row:first-child { border-top: 0; }
        .ix .bulk-app-row:hover { background: #fff; }
        .ix .bulk-app-row label { flex: 1; margin: 0; cursor: pointer; line-height: 1.45; }
        .ix .bulk-app-row .meta { color: var(--i-muted); }
        .ix .form-check-input { width: 1.05rem; height: 1.05rem; margin-top: .15rem; cursor: pointer; border-color: #b6c2d4; }
        .ix .form-check-input:checked { background-color: var(--i-blue); border-color: var(--i-blue); }
        .ix .form-check-input:focus { box-shadow: 0 0 0 .22rem rgba(29, 78, 216, .18); border-color: var(--i-blue); }
        .ix .modal-section { margin: 1.25rem 0 .75rem; padding-bottom: .4rem; border-bottom: 1px solid #eef1f6; font-size: .8rem; font-weight: 700; color: #475569; }

        @media (prefers-reduced-motion: reduce) { .ix * { transition: none !important; } }
    </style>

    <div class="ix">
        {{-- ============ Toolbar ============ --}}
        <div class="toolbar">
            <div class="count"><b>{{ number_format($total) }}</b>{{ Str::plural('interview', $total) }} in this view</div>

            <div class="toolbar-actions">
                <a class="btn-ghost-x" href="{{ route('admin.interviews.calendar') }}"><i class="bi bi-calendar3"></i> Calendar</a>
                <button class="btn-ghost-x" type="button" data-bs-toggle="modal" data-bs-target="#bulkInterviewModal"><i class="bi bi-collection"></i> Bulk schedule</button>
                <a class="btn-ghost-x" href="{{ route('admin.interviews.import') }}"><i class="bi bi-upload"></i> Import CSV</a>
                <a class="btn-primary-x" href="{{ route('admin.interviews.create') }}"><i class="bi bi-plus-lg"></i> Schedule interview</a>
            </div>
        </div>

        {{-- ============ Filters ============ --}}
        <form class="panel filters" method="GET" action="{{ route('admin.interviews.index') }}" role="search">
            <input type="hidden" name="status" value="{{ $statusFilter }}">

            <div class="row g-3 align-items-end">
                <div class="col-lg-6">
                    <label for="iv-search">Search</label>
                    <div class="search-field">
                        <i class="bi bi-search"></i>
                        <input class="form-control" id="iv-search" name="search" type="search" placeholder="Search ID, candidate, job, interviewer" value="{{ $filters['search'] ?? '' }}">
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <label for="iv-type">Type</label>
                    <select class="form-select" id="iv-type" name="type">
                        <option value="">All types</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <label for="iv-upcoming">Dates</label>
                    <select class="form-select" id="iv-upcoming" name="upcoming">
                        <option value="">All dates</option>
                        <option value="1" @selected(($filters['upcoming'] ?? '') === '1')>Upcoming</option>
                    </select>
                </div>
            </div>

            <details class="more" @if ($advancedActive) open @endif>
                <summary><i class="bi bi-chevron-down"></i> More filters</summary>
                <div class="more-grid row g-3 align-items-end">
                    <div class="col-sm-6 col-lg-4">
                        <label for="iv-interviewer">Interviewer</label>
                        <select class="form-select" id="iv-interviewer" name="interviewer_user_id" data-searchable>
                            <option value="">All interviewers</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected((int) ($filters['interviewer_user_id'] ?? 0) === $user->id)>{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-sm-6 col-lg-5">
                        <label for="iv-application">Application</label>
                        <select class="form-select" id="iv-application" name="application_id" data-searchable>
                            <option value="">All applications</option>
                            @foreach ($applications as $application)
                                <option value="{{ $application->id }}" @selected((int) ($filters['application_id'] ?? 0) === $application->id)>
                                    {{ $application->application_id }} — {{ $application->candidate?->user?->name }} ({{ $application->job?->title }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-sm-6 col-lg-3">
                        <label for="iv-batch">Batch ID</label>
                        <input class="form-control" id="iv-batch" name="batch_id" placeholder="Batch ID" value="{{ $filters['batch_id'] ?? '' }}">
                    </div>

                    <div class="col-sm-6 col-lg-3">
                        <label for="iv-from">Date from</label>
                        <input class="form-control" id="iv-from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
                    </div>

                    <div class="col-sm-6 col-lg-3">
                        <label for="iv-to">Date to</label>
                        <input class="form-control" id="iv-to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
                    </div>

                    <div class="col-sm-6 col-lg-3">
                        <label for="iv-direction">Sort order</label>
                        <select class="form-select" id="iv-direction" name="direction">
                            <option value="asc" @selected($direction === 'asc')>Oldest first</option>
                            <option value="desc" @selected($direction === 'desc')>Newest first</option>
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
                        <a class="btn-ghost-x" href="{{ route('admin.interviews.index') }}">Reset</a>
                    @endif
                    <button class="btn-primary-x" type="submit"><i class="bi bi-funnel"></i> Apply filters</button>
                </div>
            </div>
        </form>

        {{-- ============ Bulk scheduling result ============ --}}
        @if (session('bulk_result'))
            @php $bulk = session('bulk_result'); @endphp
            <section class="panel mb-3">
                <header class="result-head">
                    <span class="result-icon"><i class="bi bi-check2-circle"></i></span>
                    <div>
                        <h2 class="panel-title">Bulk scheduling result</h2>
                        <p class="panel-sub">Batch {{ $bulk['batch_id'] ?? '' }}</p>
                    </div>
                </header>

                <div class="result-grid">
                    <div class="result-cell"><div class="result-num">{{ $bulk['total'] ?? 0 }}</div><div class="result-label">Total</div></div>
                    <div class="result-cell"><div class="result-num ok">{{ $bulk['created'] ?? 0 }}</div><div class="result-label">Created</div></div>
                    <div class="result-cell"><div class="result-num warn">{{ $bulk['skipped'] ?? 0 }}</div><div class="result-label">Skipped</div></div>
                    <div class="result-cell"><div class="result-num bad">{{ $bulk['failed'] ?? 0 }}</div><div class="result-label">Failed</div></div>
                    <div class="result-cell"><div class="result-num">{{ $bulk['emails_sent'] ?? 0 }}</div><div class="result-label">Emails sent</div></div>
                    <div class="result-cell"><div class="result-num bad">{{ $bulk['emails_failed'] ?? 0 }}</div><div class="result-label">Emails failed</div></div>
                </div>

                @if (! empty($bulk['skipped_applications']) || ! empty($bulk['errors']))
                    <div class="result-detail">
                        @if (! empty($bulk['skipped_applications']))
                            <h3>Skipped applications</h3>
                            <ul>
                                @foreach ($bulk['skipped_applications'] as $skip)
                                    <li>{{ $skip['application_id_label'] ?? $skip['application_id'] }}: {{ $skip['message'] ?? '' }}</li>
                                @endforeach
                            </ul>
                        @endif

                        @if (! empty($bulk['errors']))
                            <h3>Errors</h3>
                            <ul>
                                @foreach ($bulk['errors'] as $error)
                                    <li>Application #{{ $error['application_id'] ?? '' }}: {{ $error['message'] ?? '' }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif
            </section>
        @endif

        {{-- ============ Table ============ --}}
        <div class="panel">
            <nav class="tabs" aria-label="Filter interviews by status">
                <a class="tab {{ $statusFilter === '' ? 'active' : '' }}" href="{{ request()->fullUrlWithoutQuery(['status', 'page']) }}" @if ($statusFilter === '') aria-current="page" @endif>All</a>
                @foreach ($statuses as $status)
                    <a class="tab {{ $statusFilter === $status->value ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['status' => $status->value, 'page' => null]) }}" @if ($statusFilter === $status->value) aria-current="page" @endif>{{ $status->label() }}</a>
                @endforeach
            </nav>

            <div class="table-responsive">
                <table class="itable">
                    <thead>
                        <tr>
                            <th>Interview</th>
                            <th>Candidate and job</th>
                            <th>When</th>
                            <th class="d-none d-lg-table-cell">Interviewer</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($interviews as $interview)
                            @php
                                $app = $interview->application;
                                $candidate = $app?->candidate;
                                $job = $app?->job;
                                $isToday = (bool) $interview->interview_date?->isToday();
                            @endphp
                            <tr>
                                <td>
                                    <a class="iv-id" href="{{ route('admin.interviews.show', $interview) }}">{{ $interview->interview_id }}</a>
                                    @if ($interview->batch_id)
                                        <span class="batch"><i class="bi bi-collection"></i>{{ $interview->batch_id }}</span>
                                    @endif
                                </td>

                                <td class="cell-min">
                                    @if ($candidate)
                                        <span class="strong d-block">{{ $candidate->user?->name }}</span>
                                    @else
                                        <span class="sub">Candidate unavailable</span>
                                    @endif
                                    <span class="sub">{{ $job?->title ?? 'Job unavailable' }}@if ($job?->company) &middot; {{ $job->company->name }}@endif</span>
                                    @if ($app)<span class="sub">{{ $app->application_id }}</span>@endif
                                </td>

                                <td>
                                    <div class="when">
                                        <div class="date-block {{ $isToday ? 'today' : '' }}">
                                            <div class="m">{{ $interview->interview_date?->format('M') }}</div>
                                            <div class="d">{{ $interview->interview_date?->format('j') }}</div>
                                        </div>
                                        <div>
                                            <span class="strong d-block" style="white-space: nowrap">{{ $interview->interview_date?->format('M j, Y') }}@if ($isToday)<span class="today-tag">Today</span>@endif</span>
                                            <span class="sub">{{ $interview->interview_time }} &middot; {{ $interview->duration_minutes }} min</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="d-none d-lg-table-cell">
                                    <span class="strong d-block">{{ $interview->interviewer_name ?: ($interview->interviewer?->name ?? '—') }}</span>
                                    <span class="sub">{{ $interview->interviewer_email ?: ($interview->interviewer?->email ?? '') }}</span>
                                </td>

                                <td>
                                    <x-admin.badge :status="$interview->status?->value" :value="$interview->status?->label()" />
                                    <span class="sub mt-1">{{ $interview->type?->label() }}</span>
                                </td>

                                <td>
                                    <div class="actions">
                                        <a class="icon-btn" href="{{ route('admin.interviews.show', $interview) }}" title="View" aria-label="View {{ $interview->interview_id }}"><i class="bi bi-eye"></i></a>
                                        <a class="icon-btn" href="{{ route('admin.interviews.edit', $interview) }}" title="Edit" aria-label="Edit {{ $interview->interview_id }}"><i class="bi bi-pencil"></i></a>
                                        <a class="icon-btn" href="{{ route('admin.interviews.reschedule', $interview) }}" title="Reschedule" aria-label="Reschedule {{ $interview->interview_id }}"><i class="bi bi-calendar2-week"></i></a>
                                        <a class="icon-btn" href="{{ route('admin.interviews.history', $interview) }}" title="History" aria-label="History for {{ $interview->interview_id }}"><i class="bi bi-clock-history"></i></a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="empty-wrap"><x-admin.empty message="No interviews found." icon="bi-calendar-x" /></div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pager"><x-admin.pagination :paginator="$interviews" /></div>
        </div>

        {{-- ============ Bulk schedule modal ============ --}}
        <x-admin.modal id="bulkInterviewModal" title="Bulk schedule interviews" size="xl">
            <form method="POST" action="{{ route('admin.interviews.bulk') }}" id="bulkInterviewForm">
                @csrf

                <div class="bulk-head">
                    <label class="form-label" for="bulk-app-search">Applications</label>
                    <div class="bulk-tools">
                        <span class="bulk-count"><b id="bulk-selected-count">0</b> selected</span>
                        <div class="form-check mb-0 d-flex align-items-center gap-2 ps-0">
                            <input class="form-check-input m-0" type="checkbox" id="bulk-select-shown">
                            <label class="form-check-label small mb-0" for="bulk-select-shown" style="cursor:pointer">Select all shown</label>
                        </div>
                        <input class="form-control form-control-sm" type="search" id="bulk-app-search" placeholder="Search applications" style="width: 14rem">
                    </div>
                </div>

                <div class="bulk-list">
                    @foreach ($applications as $application)
                        <div class="bulk-app-row">
                            <input class="form-check-input" type="checkbox" name="application_ids[]" value="{{ $application->id }}" id="bulk-app-{{ $application->id }}">
                            <label for="bulk-app-{{ $application->id }}">
                                <span class="strong">{{ $application->application_id }}</span> — {{ $application->candidate?->user?->name }}
                                <span class="meta">— {{ $application->job?->title }} ({{ $application->job?->company?->name }})</span>
                            </label>
                        </div>
                    @endforeach
                </div>
                <div class="form-text mt-2">Everything selected here gets the same date, time and details below.</div>

                <div class="modal-section">When</div>
                <div class="row g-3">
                    <div class="col-md-4"><x-admin.field label="Interview date" name="interview_date" type="date" required="1" /></div>
                    <div class="col-md-4"><x-admin.field label="Interview time" name="interview_time" type="time" required="1" /></div>
                    <div class="col-md-4"><x-admin.field label="Duration (minutes)" name="duration_minutes" type="number" value="30" min="5" max="600" /></div>
                </div>

                <div class="modal-section">Interviewer</div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <x-admin.field label="Type" name="type" type="select" :options="collect($types)->mapWithKeys(fn($t) => [$t->value => $t->label()])->all()" />
                    </div>
                    <div class="col-md-4">
                        <x-admin.field label="Interviewer (user)" name="interviewer_user_id" type="select" searchable :options="$users->mapWithKeys(fn($u) => [$u->id => $u->name.' ('.$u->email.')'])->all()" placeholder="Select interviewer" />
                    </div>
                    <div class="col-md-4"><x-admin.field label="Interviewer name" name="interviewer_name" /></div>
                    <div class="col-md-6"><x-admin.field label="Interviewer email" name="interviewer_email" type="email" /></div>
                </div>

                <div class="modal-section">Where</div>
                <div class="row g-3">
                    <div class="col-md-6"><x-admin.field label="Meeting link" name="meeting_link" type="url" /></div>
                    <div class="col-md-6"><x-admin.field label="Location" name="location" /></div>
                </div>

                <div class="modal-section">Notes for the candidate</div>
                <div class="row g-3">
                    <div class="col-md-6"><x-admin.field label="Instructions" name="instructions" type="textarea" rows="3" /></div>
                    <div class="col-md-6"><x-admin.field label="Notes" name="notes" type="textarea" rows="3" /></div>
                    <div class="col-12"><x-admin.field label="Notify candidates" name="notify" type="checkbox" value="1" placeholder="Send interview invitations" /></div>
                </div>
            </form>

            <x-slot name="footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="bulkInterviewForm" class="btn btn-primary">Schedule selected</button>
            </x-slot>
        </x-admin.modal>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var search = document.getElementById('bulk-app-search');
            var selectShown = document.getElementById('bulk-select-shown');
            var counter = document.getElementById('bulk-selected-count');
            var rows = Array.prototype.slice.call(document.querySelectorAll('.bulk-app-row'));
            if (!search || !rows.length) return;

            function boxes() { return rows.map(function (r) { return r.querySelector('input'); }); }
            function updateCount() { counter.textContent = boxes().filter(function (b) { return b.checked; }).length; }

            search.addEventListener('input', function () {
                var q = search.value.trim().toLowerCase();
                rows.forEach(function (row) {
                    row.style.display = row.textContent.toLowerCase().indexOf(q) === -1 ? 'none' : '';
                });
                selectShown.checked = false;
            });

            selectShown.addEventListener('change', function () {
                rows.forEach(function (row) {
                    if (row.style.display !== 'none') row.querySelector('input').checked = selectShown.checked;
                });
                updateCount();
            });

            boxes().forEach(function (b) { b.addEventListener('change', updateCount); });
            updateCount();
        })();
    </script>
@endpush