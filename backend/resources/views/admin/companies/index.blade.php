@extends('admin.layouts.master')

@section('title', 'Companies')
@section('heading', 'Company Management')
@section('subheading', 'Create and maintain the companies hiring through the portal')

@section('content')
    @php
        $total = $companies->total();
        $sort = $filters['sort'] ?? 'latest';
        $direction = $filters['direction'] ?? 'desc';

        /* Active filters shown as removable chips */
        $chips = [];
        if (!empty($filters['search'])) {
            $chips[] = ['icon' => 'bi-search', 'label' => '“' . $filters['search'] . '”', 'url' => request()->fullUrlWithoutQuery(['search', 'page'])];
        }
        if (!empty($filters['status'])) {
            $chips[] = ['icon' => 'bi-toggle-on', 'label' => ucfirst($filters['status']), 'url' => request()->fullUrlWithoutQuery(['status', 'page'])];
        }
        if (!empty($filters['industry_id'])) {
            $industryName = optional($industries->firstWhere('id', (int) $filters['industry_id']))->name ?? 'Industry';
            $chips[] = ['icon' => 'bi-diagram-3', 'label' => $industryName, 'url' => request()->fullUrlWithoutQuery(['industry_id', 'page'])];
        }
        $isFiltered = count($chips) > 0 || $sort !== 'latest' || $direction !== 'desc';
    @endphp

    <style>
        .cx {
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

        .cx a {
            text-decoration: none;
        }

        /* ---------- Toolbar ---------- */
        .cx .toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            margin-bottom: 1rem;
        }

        .cx .count {
            font-size: .9rem;
            color: var(--c-muted);
        }

        .cx .count b {
            color: var(--c-ink);
            font-weight: 800;
            font-size: 1.05rem;
            margin-right: .15rem;
        }

        .cx .btn-primary-x {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            height: 2.5rem;
            padding: 0 1.1rem;
            border: 0;
            border-radius: .65rem;
            background: var(--c-blue);
            color: #fff;
            font-size: .88rem;
            font-weight: 700;
            box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75);
            transition: background-color .15s;
        }

        .cx .btn-primary-x:hover {
            background: var(--c-blue-dark);
            color: #fff;
        }

        .cx .btn-ghost-x {
            display: inline-flex;
            align-items: center;
            height: 2.5rem;
            padding: 0 1rem;
            border: 1px solid var(--c-line);
            border-radius: .65rem;
            background: #fff;
            color: var(--c-text);
            font-size: .88rem;
            font-weight: 600;
            transition: background-color .15s, border-color .15s;
        }

        .cx .btn-ghost-x:hover {
            background: var(--c-soft);
            border-color: #d3dbe6;
            color: var(--c-ink);
        }

        /* ---------- Panels ---------- */
        .cx .panel {
            background: #fff;
            border: 1px solid var(--c-line);
            border-radius: .9rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
        }

        .cx .filters {
            padding: 1.1rem 1.25rem;
            margin-bottom: 1rem;
        }

        .cx .filters label {
            margin-bottom: .35rem;
            font-size: .78rem;
            font-weight: 600;
            color: var(--c-muted);
        }

        .cx .filters .form-control,
        .cx .filters .form-select {
            height: 2.5rem;
            border-radius: .65rem;
            border-color: var(--c-line);
            background-color: var(--c-soft);
            font-size: .88rem;
            transition: border-color .15s, box-shadow .15s, background-color .15s;
        }

        .cx .filters .form-control:focus,
        .cx .filters .form-select:focus {
            background-color: #fff;
            border-color: var(--c-blue);
            box-shadow: 0 0 0 .22rem rgba(29, 78, 216, .14);
        }

        .cx .search-field {
            position: relative;
        }

        .cx .search-field .bi {
            position: absolute;
            left: .85rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            pointer-events: none;
        }

        .cx .search-field .form-control {
            padding-left: 2.4rem;
        }

        .cx .filter-foot {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            margin-top: 1rem;
        }

        .cx .chips {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .4rem;
            min-height: 2rem;
        }

        .cx .chips-label {
            font-size: .78rem;
            color: var(--c-muted);
            margin-right: .15rem;
        }

        .cx .chip {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .22rem .35rem .22rem .65rem;
            border: 1px solid #c7d6fb;
            border-radius: 999px;
            background: #eff4ff;
            color: var(--c-blue-dark);
            font-size: .78rem;
            font-weight: 600;
        }

        .cx .chip a {
            display: grid;
            place-items: center;
            width: 1.15rem;
            height: 1.15rem;
            border-radius: 50%;
            color: var(--c-blue);
            font-size: .7rem;
        }

        .cx .chip a:hover {
            background: #d6e2ff;
        }

        /* ---------- Table ---------- */
        .cx .ctable {
            width: 100%;
            margin: 0;
            border-collapse: collapse;
        }

        .cx .ctable th {
            padding: .7rem 1.25rem;
            background: var(--c-soft);
            border-bottom: 1px solid var(--c-line);
            font-size: .76rem;
            font-weight: 600;
            color: var(--c-muted);
            white-space: nowrap;
        }

        .cx .ctable th:first-child {
            border-top-left-radius: .9rem;
        }

        .cx .ctable th:last-child {
            border-top-right-radius: .9rem;
        }

        .cx .ctable td {
            padding: .9rem 1.25rem;
            font-size: .86rem;
            vertical-align: middle;
            border-bottom: 1px solid #eef1f6;
        }

        .cx .ctable tbody tr:last-child td {
            border-bottom: 0;
        }

        .cx .ctable tbody tr {
            transition: background-color .12s;
        }

        .cx .ctable tbody tr:hover {
            background: #fafbfe;
        }

        .cx .company {
            display: flex;
            align-items: center;
            gap: .85rem;
            min-width: 15rem;
        }

        .cx .logo,
        .cx .logo-fallback {
            flex: none;
            width: 2.6rem;
            height: 2.6rem;
            border-radius: .7rem;
        }

        .cx .logo {
            object-fit: contain;
            background: #fff;
            border: 1px solid var(--c-line);
            padding: .2rem;
        }

        .cx .logo-fallback {
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #e3ebff, #d1dffc);
            color: var(--c-blue-dark);
            font-size: .82rem;
            font-weight: 800;
        }

        .cx .company-name {
            display: block;
            font-weight: 700;
            color: var(--c-ink);
            line-height: 1.25;
        }

        .cx a.company-name:hover {
            color: var(--c-blue);
        }

        .cx .sub {
            display: block;
            font-size: .76rem;
            color: var(--c-muted);
            line-height: 1.35;
        }

        .cx .tags {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .3rem;
            max-width: 15rem;
        }

        .cx .more {
            padding: .1rem .45rem;
            border-radius: 999px;
            background: #eef2f7;
            color: #475569;
            font-size: .72rem;
            font-weight: 700;
        }

        .cx .jobs-count {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            font-weight: 700;
            color: var(--c-ink);
        }

        .cx .jobs-count .bi {
            color: #94a3b8;
            font-size: .9rem;
        }

        .cx .actions {
            display: flex;
            justify-content: flex-end;
            gap: .3rem;
        }

        .cx .actions form {
            margin: 0;
        }

        .cx .icon-btn {
            width: 2.1rem;
            height: 2.1rem;
            display: inline-grid;
            place-items: center;
            padding: 0;
            border: 1px solid transparent;
            border-radius: .55rem;
            background: transparent;
            color: var(--c-muted);
            font-size: .95rem;
            transition: background-color .15s, color .15s, border-color .15s;
        }

        .cx .icon-btn:hover {
            background: #eff4ff;
            color: var(--c-blue);
            border-color: #d6e2ff;
        }

        .cx .icon-btn.danger:hover {
            background: #fef2f2;
            color: #b91c1c;
            border-color: #fcd5d5;
        }

        .cx .btn-primary-x:focus-visible,
        .cx .btn-ghost-x:focus-visible,
        .cx .icon-btn:focus-visible,
        .cx .chip a:focus-visible,
        .cx a.company-name:focus-visible {
            outline: 3px solid rgba(29, 78, 216, .35);
            outline-offset: 2px;
        }

        .cx .empty-wrap {
            padding: 2rem 1rem;
        }

        .cx .pager {
            margin-top: 1rem;
        }

        @media (prefers-reduced-motion: reduce) {
            .cx * {
                transition: none !important;
            }
        }
    </style>

    <div class="cx">
        {{-- ============ Toolbar ============ --}}
        <div class="toolbar">
            <div class="count">
                <b>{{ number_format($total) }}</b>{{ \Illuminate\Support\Str::plural('company', $total) }} in this view
            </div>

            @if (auth()->user()?->can('companies.create'))
                <a class="btn-primary-x" href="{{ route('admin.companies.create') }}">
                    <i class="bi bi-plus-lg"></i> New company
                </a>
            @endif
        </div>

        {{-- ============ Filters ============ --}}
        <form class="panel filters" method="GET" action="{{ route('admin.companies.index') }}" role="search">
            <div class="row g-3 align-items-end">
                <div class="col-lg-4">
                    <label for="filter-search">Search</label>
                    <div class="search-field">
                        <i class="bi bi-search"></i>
                        <input class="form-control" id="filter-search" name="search" type="search"
                            placeholder="Name, email or company ID" value="{{ $filters['search'] ?? '' }}">
                    </div>
                </div>

                <div class="col-sm-6 col-lg-2">
                    <label for="filter-status">Status</label>
                    <select class="form-select" id="filter-status" name="status">
                        <option value="">All statuses</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
                    </select>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <label for="filter-industry">Industry</label>
                    <select class="form-select" id="filter-industry" name="industry_id" data-searchable>
                        <option value="">All industries</option>
                        @foreach ($industries as $industry)
                            <option value="{{ $industry->id }}" @selected((int) ($filters['industry_id'] ?? 0) === $industry->id)>
                                {{ $industry->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-3">
                    <label for="filter-sort">Sort by</label>
                    <div class="d-flex gap-2">
                        <select class="form-select" id="filter-sort" name="sort">
                            <option value="latest" @selected($sort === 'latest')>Newest</option>
                            <option value="name" @selected($sort === 'name')>Name</option>
                            <option value="jobs" @selected($sort === 'jobs')>Jobs</option>
                        </select>
                        <select class="form-select" name="direction" aria-label="Sort direction" style="max-width: 7.5rem">
                            <option value="desc" @selected($direction === 'desc')>Descending</option>
                            <option value="asc" @selected($direction === 'asc')>Ascending</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="filter-foot">
                <div class="chips" aria-live="polite">
                    @if (count($chips))
                        <span class="chips-label">Filtered by</span>
                        @foreach ($chips as $chip)
                            <span class="chip">
                                <i class="bi {{ $chip['icon'] }}"></i>{{ $chip['label'] }}
                                <a href="{{ $chip['url'] }}" aria-label="Remove filter {{ $chip['label'] }}"><i
                                        class="bi bi-x-lg"></i></a>
                            </span>
                        @endforeach
                    @endif
                </div>

                <div class="d-flex gap-2">
                    @if ($isFiltered)
                        <a class="btn-ghost-x" href="{{ route('admin.companies.index') }}">Reset</a>
                    @endif
                    <button class="btn-primary-x" type="submit"><i class="bi bi-funnel"></i> Apply filters</button>
                </div>
            </div>
        </form>

        {{-- ============ Table ============ --}}
        <div class="panel">
            <div class="table-responsive">
                <table class="ctable">
                    <thead>
                        <tr>
                            <th>Company</th>
                            <th>Industries</th>
                            <th class="d-none d-lg-table-cell">Contact</th>
                            <th>Jobs</th>
                            <th>Status</th>
                            <th class="d-none d-xl-table-cell">Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($companies as $company)
                            <tr>
                                <td>
                                    <div class="company">
                                        @if ($company->logoUrl())
                                            <img alt="{{ $company->name }} logo" class="logo" src="{{ $company->logoUrl() }}"
                                                width="42" height="42" loading="lazy">
                                        @else
                                            <span class="logo-fallback"
                                                aria-hidden="true">{{ mb_strtoupper(mb_substr($company->name, 0, 2)) }}</span>
                                        @endif
                                        <div>
                                            <a class="company-name"
                                                href="{{ route('admin.companies.show', $company) }}">{{ $company->name }}</a>
                                            <span class="sub">{{ $company->company_id }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    @if ($company->industries->isNotEmpty())
                                        <div class="tags">
                                            @foreach ($company->industries->take(2) as $industry)
                                                <x-admin.badge :value="$industry->name" tone="light" />
                                            @endforeach
                                            @if ($company->industries->count() > 2)
                                                <span class="more"
                                                    title="{{ $company->industries->skip(2)->pluck('name')->implode(', ') }}">+{{ $company->industries->count() - 2 }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="sub">Not set</span>
                                    @endif
                                </td>

                                <td class="d-none d-lg-table-cell">
                                    <span class="d-block">{{ $company->email ?: 'No email' }}</span>
                                    <span class="sub">{{ $company->contact_number ?: 'No phone' }}</span>
                                </td>

                                <td><span class="jobs-count"><i
                                            class="bi bi-briefcase"></i>{{ number_format((int) $company->jobs_count) }}</span>
                                </td>

                                <td><x-admin.badge :status="$company->status?->value" :value="$company->status?->label()" />
                                </td>

                                <td class="d-none d-xl-table-cell sub" style="white-space: nowrap">
                                    {{ $company->created_at?->format('M j, Y') }}</td>

                                <td>
                                    <div class="actions">
                                        <a class="icon-btn" href="{{ route('admin.companies.show', $company) }}" title="View"
                                            aria-label="View {{ $company->name }}"><i class="bi bi-eye"></i></a>

                                        @if (auth()->user()?->can('companies.edit'))
                                            <a class="icon-btn" href="{{ route('admin.companies.edit', $company) }}" title="Edit"
                                                aria-label="Edit {{ $company->name }}"><i class="bi bi-pencil"></i></a>
                                        @endif

                                        @if (auth()->user()?->can('companies.delete'))
                                            <form method="POST" action="{{ route('admin.companies.destroy', $company) }}"
                                                onsubmit="return confirm({{ \Illuminate\Support\Js::from('Delete ' . $company->name . '? Companies with jobs cannot be deleted.') }})">
                                                @csrf
                                                @method('DELETE')
                                                <button class="icon-btn danger" type="submit" title="Delete"
                                                    aria-label="Delete {{ $company->name }}"><i class="bi bi-trash"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="empty-wrap">
                                        <x-admin.empty message="No companies match the current filters." icon="bi-building" />
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pager">
            <x-admin.pagination :paginator="$companies" />
        </div>
    </div>
@endsection