@extends('admin.layouts.master')

@section('title', 'Permissions')
@section('heading', 'Permissions')
@section('subheading', 'Permission registry and the catalog used to build roles')

@section('content')
    @php
        use Illuminate\Support\Js;
        use Illuminate\Support\Str;

        $moduleOptions = collect($catalog['groups'])->pluck('label', 'module')->all();
        $total = count($permissions);
        $typeFilter = $filters['type'] ?? 'all';
        $canEdit = auth()->user()?->can('permissions.edit');
        $canDelete = auth()->user()?->can('permissions.delete');

        $tabs = [
            'all' => ['All permissions', request()->fullUrlWithoutQuery(['type', 'page'])],
            'standard' => ['Standard', request()->fullUrlWithQuery(['type' => 'standard', 'page' => null])],
            'legacy' => ['Legacy', request()->fullUrlWithQuery(['type' => 'legacy', 'page' => null])],
        ];

        /* ---- Active filter chips ---- */
        $chips = [];
        if (! empty($filters['search'])) {
            $chips[] = ['icon' => 'bi-search', 'label' => '“'.$filters['search'].'”', 'url' => request()->fullUrlWithoutQuery(['search', 'page'])];
        }
        if (! empty($filters['module'])) {
            $chips[] = ['icon' => 'bi-grid', 'label' => $moduleOptions[$filters['module']] ?? $filters['module'], 'url' => request()->fullUrlWithoutQuery(['module', 'page'])];
        }
        $isFiltered = count($chips) > 0 || $typeFilter !== 'all';
    @endphp

    <style>
        .px {
            --p-blue: #1d4ed8;
            --p-blue-dark: #1e3a8a;
            --p-ink: #0f172a;
            --p-text: #334155;
            --p-muted: #64748b;
            --p-line: #e5e9f0;
            --p-soft: #f6f8fb;
            color: var(--p-text);
            font-variant-numeric: tabular-nums;
        }

        .px a { text-decoration: none; }

        .px .toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: 1rem; }
        .px .count { font-size: .9rem; color: var(--p-muted); }
        .px .count b { margin-right: .15rem; font-size: 1.05rem; font-weight: 800; color: var(--p-ink); }

        .px .btn-primary-x,
        .px .btn-ghost-x { display: inline-flex; align-items: center; gap: .5rem; height: 2.5rem; padding: 0 1.1rem; border-radius: .65rem; font-size: .88rem; font-weight: 700; white-space: nowrap; transition: background-color .15s, border-color .15s, color .15s; }
        .px .btn-primary-x { border: 0; background: var(--p-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .px .btn-primary-x:hover { background: var(--p-blue-dark); color: #fff; }
        .px .btn-ghost-x { border: 1px solid var(--p-line); background: #fff; color: var(--p-text); font-weight: 600; }
        .px .btn-ghost-x:hover { background: var(--p-soft); border-color: #d3dbe6; color: var(--p-ink); }

        /* ---------- Panels & filters ---------- */
        .px .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--p-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .px .filters { padding: 1.1rem 1.25rem; }
        .px .filters label { margin-bottom: .35rem; font-size: .78rem; font-weight: 600; color: var(--p-muted); }

        .px .filters .form-control,
        .px .filters .form-select { height: 2.5rem; border-radius: .65rem; border-color: var(--p-line); background-color: var(--p-soft); font-size: .88rem; transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .px .filters .form-control:focus,
        .px .filters .form-select:focus { background-color: #fff; border-color: var(--p-blue); box-shadow: 0 0 0 .22rem rgba(29, 78, 216, .14); }

        .px .search-field { position: relative; }
        .px .search-field .bi { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
        .px .search-field .form-control { padding-left: 2.4rem; }

        .px .filter-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #eef1f6; }
        .px .chips { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; min-height: 2rem; }
        .px .chips-label { margin-right: .15rem; font-size: .78rem; color: var(--p-muted); }
        .px .chip { display: inline-flex; align-items: center; gap: .4rem; padding: .22rem .35rem .22rem .65rem; border: 1px solid #c7d6fb; border-radius: 999px; background: #eff4ff; color: var(--p-blue-dark); font-size: .78rem; font-weight: 600; }
        .px .chip a { display: grid; place-items: center; width: 1.15rem; height: 1.15rem; border-radius: 50%; color: var(--p-blue); font-size: .7rem; }
        .px .chip a:hover { background: #d6e2ff; }

        .px .panel-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.05rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .px .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--p-ink); }
        .px .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--p-muted); }
        .px .panel-body { padding: 1.35rem; }

        /* ---------- Tabs ---------- */
        .px .tabs { display: flex; gap: .25rem; padding: .6rem 1rem 0; border-bottom: 1px solid var(--p-line); overflow-x: auto; scrollbar-width: none; }
        .px .tabs::-webkit-scrollbar { display: none; }
        .px .tab { position: relative; flex: none; padding: .6rem .9rem .8rem; font-size: .86rem; font-weight: 600; color: var(--p-muted); transition: color .15s; }
        .px .tab:hover { color: var(--p-ink); }
        .px .tab.active { color: var(--p-blue); }
        .px .tab.active::after { content: ""; position: absolute; left: .6rem; right: .6rem; bottom: -1px; height: 2px; border-radius: 2px 2px 0 0; background: var(--p-blue); }

        /* ---------- Table ---------- */
        .px .ptable { width: 100%; margin: 0; border-collapse: collapse; }
        .px .ptable th { padding: .7rem 1.25rem; background: var(--p-soft); border-bottom: 1px solid var(--p-line); font-size: .76rem; font-weight: 600; color: var(--p-muted); white-space: nowrap; }
        .px .ptable td { padding: .85rem 1.25rem; font-size: .86rem; vertical-align: middle; border-bottom: 1px solid #eef1f6; }
        .px .ptable tbody tr:last-child td { border-bottom: 0; }
        .px .ptable tbody tr { transition: background-color .12s; }
        .px .ptable tbody tr:hover { background: #fafbfe; }

        .px .code { display: inline-block; padding: .15rem .55rem; border: 1px solid var(--p-line); border-radius: .45rem; background: var(--p-soft); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .8rem; font-weight: 600; color: #1e293b; }
        .px .strong { font-weight: 600; color: var(--p-ink); }
        .px .roles-pill { display: inline-flex; align-items: center; gap: .35rem; padding: .15rem .65rem; border-radius: 999px; background: #eef2f7; color: #475569; font-size: .78rem; font-weight: 700; }
        .px .roles-pill.has { background: #e3ebff; color: var(--p-blue-dark); }
        .px .type-tag { display: inline-flex; align-items: center; gap: .35rem; padding: .15rem .65rem; border-radius: 999px; font-size: .76rem; font-weight: 700; }
        .px .type-tag.standard { background: #eef2f7; color: #475569; }
        .px .type-tag.legacy { background: #fef3c7; color: #92400e; }

        .px .actions { display: flex; align-items: center; justify-content: flex-end; gap: .2rem; }
        .px .actions form { margin: 0; }
        .px .icon-btn { width: 2.1rem; height: 2.1rem; display: inline-grid; place-items: center; padding: 0; border: 1px solid transparent; border-radius: .55rem; background: transparent; color: var(--p-muted); font-size: .95rem; transition: background-color .15s, color .15s, border-color .15s; }
        .px .icon-btn:hover { background: #eff4ff; color: var(--p-blue); border-color: #d6e2ff; }
        .px .icon-btn.danger:hover { background: #fef2f2; color: #b91c1c; border-color: #fcd5d5; }

        /* ---------- Catalog ---------- */
        .px .legend { display: flex; flex-wrap: wrap; gap: .4rem 1.1rem; padding: .85rem 1.35rem; border-bottom: 1px solid #eef1f6; background: var(--p-soft); font-size: .78rem; color: var(--p-muted); }
        .px .legend span { display: inline-flex; align-items: center; gap: .45rem; }
        .px .dot { width: .7rem; height: .7rem; border-radius: .25rem; }
        .px .dot.reg { background: #e3ebff; border: 1px solid #b7c9f5; }
        .px .dot.miss { background: #fff; border: 1px dashed #94a3b8; }
        .px .dot.leg { background: #fef3c7; border: 1px solid #f5d98a; }

        .px .group-card { height: 100%; padding: 1.1rem 1.2rem; border: 1px solid var(--p-line); border-radius: .8rem; background: #fff; }
        .px .group-top { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: .75rem; }
        .px .group-name { font-size: .95rem; font-weight: 700; color: var(--p-ink); }
        .px .group-meta { padding: .1rem .55rem; border-radius: 999px; background: #eef2f7; color: #475569; font-size: .74rem; font-weight: 700; white-space: nowrap; }

        .px .tags { display: flex; flex-wrap: wrap; gap: .35rem; }
        .px .tag { padding: .15rem .55rem; border-radius: .45rem; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .73rem; font-weight: 600; }
        .px .tag.reg { border: 1px solid #b7c9f5; background: #eff4ff; color: var(--p-blue-dark); }
        .px .tag.miss { border: 1px dashed #94a3b8; background: #fff; color: #64748b; }
        .px .tag.leg { border: 1px solid #f5d98a; background: #fffbeb; color: #92400e; }

        .px .legacy-block { padding: 1.1rem 1.35rem 1.35rem; border-top: 1px solid #eef1f6; }
        .px .legacy-title { margin-bottom: .65rem; font-size: .9rem; font-weight: 700; color: var(--p-ink); }

        .px .btn-primary-x:focus-visible,
        .px .btn-ghost-x:focus-visible,
        .px .icon-btn:focus-visible,
        .px .tab:focus-visible,
        .px .chip a:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        .px .empty-wrap { padding: 2rem 1rem; }

        @media (prefers-reduced-motion: reduce) { .px * { transition: none !important; } }
    </style>

    <div class="px">
        {{-- ============ Toolbar ============ --}}
        <div class="toolbar">
            <div class="count"><b>{{ number_format($total) }}</b>{{ Str::plural('permission', $total) }} shown</div>

            @if (auth()->user()?->can('permissions.create'))
                <a class="btn-primary-x" href="{{ route('admin.permissions.create') }}"><i class="bi bi-plus-lg"></i> New permission</a>
            @endif
        </div>

        {{-- ============ Filters ============ --}}
        <form class="panel filters" method="GET" action="{{ route('admin.permissions.index') }}" role="search">
            <input type="hidden" name="type" value="{{ $typeFilter }}">

            <div class="row g-3 align-items-end">
                <div class="col-lg-7">
                    <label for="filter-search">Search</label>
                    <div class="search-field">
                        <i class="bi bi-search"></i>
                        <input class="form-control" id="filter-search" name="search" type="search" placeholder="Name or label" value="{{ $filters['search'] ?? '' }}">
                    </div>
                </div>

                <div class="col-lg-5">
                    <label for="filter-module">Module</label>
                    <select class="form-select" id="filter-module" name="module" data-searchable>
                        <option value="">All modules</option>
                        @foreach ($moduleOptions as $module => $label)
                            <option value="{{ $module }}" @selected(($filters['module'] ?? '') === $module)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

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
                        <a class="btn-ghost-x" href="{{ route('admin.permissions.index') }}">Reset</a>
                    @endif
                    <button class="btn-primary-x" type="submit"><i class="bi bi-funnel"></i> Apply filters</button>
                </div>
            </div>
        </form>

        {{-- ============ Registered permissions ============ --}}
        <section class="panel">
            <nav class="tabs" aria-label="Filter permissions by type">
                @foreach ($tabs as $key => [$label, $url])
                    <a class="tab {{ $typeFilter === $key ? 'active' : '' }}" href="{{ $url }}" @if ($typeFilter === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="table-responsive">
                <table class="ptable">
                    <thead>
                        <tr>
                            <th>Permission</th>
                            <th class="d-none d-md-table-cell">Label</th>
                            <th>Roles</th>
                            <th class="d-none d-md-table-cell">Type</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($permissions as $permission)
                            @php $rolesCount = (int) $permission['roles_count']; @endphp
                            <tr>
                                <td>
                                    <span class="code">{{ $permission['name'] }}</span>
                                    <span class="d-md-none d-block mt-1 strong">{{ $permission['label'] }}</span>
                                </td>
                                <td class="d-none d-md-table-cell strong">{{ $permission['label'] }}</td>
                                <td><span class="roles-pill {{ $rolesCount > 0 ? 'has' : '' }}"><i class="bi bi-shield-check"></i>{{ number_format($rolesCount) }}</span></td>
                                <td class="d-none d-md-table-cell">
                                    @if ($permission['is_legacy'])
                                        <span class="type-tag legacy"><i class="bi bi-clock-history"></i> Legacy</span>
                                    @else
                                        <span class="type-tag standard">Standard</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="actions">
                                        @if ($canEdit)
                                            <a class="icon-btn" href="{{ route('admin.permissions.edit', $permission['id']) }}" title="Edit" aria-label="Edit {{ $permission['name'] }}"><i class="bi bi-pencil"></i></a>
                                        @endif

                                        @if ($canDelete)
                                            <form method="POST" action="{{ route('admin.permissions.destroy', $permission['id']) }}" onsubmit="return confirm({{ Js::from('Delete '.$permission['name'].'?') }})">
                                                @csrf
                                                @method('DELETE')
                                                <button class="icon-btn danger" type="submit" title="Delete" aria-label="Delete {{ $permission['name'] }}"><i class="bi bi-trash"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="empty-wrap"><x-admin.empty message="No permissions match the current filters." icon="bi-key" /></div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- ============ Catalog ============ --}}
        <section class="panel">
            <header class="panel-head">
                <div>
                    <h2 class="panel-title">Permission catalog</h2>
                    <p class="panel-sub">Grouped definitions used when configuring roles</p>
                </div>
            </header>

            <div class="legend">
                <span><i class="dot reg"></i> Registered</span>
                <span><i class="dot miss"></i> Not registered yet</span>
                @if (! empty($catalog['legacy']))
                    <span><i class="dot leg"></i> Legacy</span>
                @endif
            </div>

            <div class="panel-body">
                <div class="row g-3">
                    @foreach ($catalog['groups'] as $group)
                        <div class="col-lg-6">
                            <div class="group-card">
                                <div class="group-top">
                                    <span class="group-name">{{ $group['label'] }}</span>
                                    <span class="group-meta">{{ count($group['permissions']) }} items</span>
                                </div>
                                <div class="tags">
                                    @foreach ($group['permissions'] as $permission)
                                        <span class="tag {{ $permission['exists'] ? 'reg' : 'miss' }}" title="{{ $permission['exists'] ? 'Registered' : 'Not registered yet' }}">{{ $permission['name'] }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            @if (! empty($catalog['legacy']))
                <div class="legacy-block">
                    <div class="legacy-title">Legacy permissions</div>
                    <div class="tags">
                        @foreach ($catalog['legacy'] as $permission)
                            <span class="tag {{ $permission['exists'] ? 'leg' : 'miss' }}" title="{{ $permission['exists'] ? 'Registered (legacy)' : 'Not registered yet' }}">{{ $permission['name'] }}</span>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    </div>
@endsection