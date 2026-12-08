@extends('admin.layouts.master')

@section('title', 'Roles')
@section('heading', 'Roles')
@section('subheading', 'Role definitions and permission assignments')

@section('content')
    @php
        use Illuminate\Support\Js;
        use Illuminate\Support\Str;

        $total = count($roles);
        $typeFilter = $filters['type'] ?? 'all';
        $canEdit = auth()->user()?->can('roles.edit');
        $canDelete = auth()->user()?->can('roles.delete');

        $tabs = [
            'all' => ['All roles', request()->fullUrlWithoutQuery(['type', 'page'])],
            'system' => ['System', request()->fullUrlWithQuery(['type' => 'system', 'page' => null])],
            'custom' => ['Custom', request()->fullUrlWithQuery(['type' => 'custom', 'page' => null])],
        ];

        /* ---- Active filter chips ---- */
        $chips = [];
        if (! empty($filters['search'])) {
            $chips[] = ['icon' => 'bi-search', 'label' => '“'.$filters['search'].'”', 'url' => request()->fullUrlWithoutQuery(['search', 'page'])];
        }
        if (! empty($filters['permission'])) {
            $chips[] = ['icon' => 'bi-key', 'label' => $filters['permission'], 'url' => request()->fullUrlWithoutQuery(['permission', 'page'])];
        }
        $isFiltered = count($chips) > 0 || $typeFilter !== 'all';
    @endphp

    <style>
        .rx {
            --r-blue: #1d4ed8;
            --r-blue-dark: #1e3a8a;
            --r-ink: #0f172a;
            --r-text: #334155;
            --r-muted: #64748b;
            --r-line: #e5e9f0;
            --r-soft: #f6f8fb;
            color: var(--r-text);
            font-variant-numeric: tabular-nums;
        }

        .rx a { text-decoration: none; }

        .rx .toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: 1rem; }
        .rx .count { font-size: .9rem; color: var(--r-muted); }
        .rx .count b { margin-right: .15rem; font-size: 1.05rem; font-weight: 800; color: var(--r-ink); }
        .rx .count .note { display: block; margin-top: .1rem; font-size: .8rem; }

        .rx .btn-primary-x,
        .rx .btn-ghost-x { display: inline-flex; align-items: center; gap: .5rem; height: 2.5rem; padding: 0 1.1rem; border-radius: .65rem; font-size: .88rem; font-weight: 700; white-space: nowrap; transition: background-color .15s, border-color .15s, color .15s; }
        .rx .btn-primary-x { border: 0; background: var(--r-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .rx .btn-primary-x:hover { background: var(--r-blue-dark); color: #fff; }
        .rx .btn-ghost-x { border: 1px solid var(--r-line); background: #fff; color: var(--r-text); font-weight: 600; }
        .rx .btn-ghost-x:hover { background: var(--r-soft); border-color: #d3dbe6; color: var(--r-ink); }

        /* ---------- Panels & filters ---------- */
        .rx .panel { background: #fff; border: 1px solid var(--r-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .rx .filters { padding: 1.1rem 1.25rem; margin-bottom: 1rem; }
        .rx .filters label { margin-bottom: .35rem; font-size: .78rem; font-weight: 600; color: var(--r-muted); }

        .rx .filters .form-control { height: 2.5rem; border-radius: .65rem; border-color: var(--r-line); background-color: var(--r-soft); font-size: .88rem; transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .rx .filters .form-control:focus { background-color: #fff; border-color: var(--r-blue); box-shadow: 0 0 0 .22rem rgba(29, 78, 216, .14); }

        .rx .search-field { position: relative; }
        .rx .search-field .bi { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
        .rx .search-field .form-control { padding-left: 2.4rem; }

        .rx .filter-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #eef1f6; }
        .rx .chips { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; min-height: 2rem; }
        .rx .chips-label { margin-right: .15rem; font-size: .78rem; color: var(--r-muted); }
        .rx .chip { display: inline-flex; align-items: center; gap: .4rem; padding: .22rem .35rem .22rem .65rem; border: 1px solid #c7d6fb; border-radius: 999px; background: #eff4ff; color: var(--r-blue-dark); font-size: .78rem; font-weight: 600; }
        .rx .chip a { display: grid; place-items: center; width: 1.15rem; height: 1.15rem; border-radius: 50%; color: var(--r-blue); font-size: .7rem; }
        .rx .chip a:hover { background: #d6e2ff; }

        /* ---------- Tabs ---------- */
        .rx .tabs { display: flex; gap: .25rem; padding: .6rem 1rem 0; border-bottom: 1px solid var(--r-line); overflow-x: auto; scrollbar-width: none; }
        .rx .tabs::-webkit-scrollbar { display: none; }
        .rx .tab { position: relative; flex: none; padding: .6rem .9rem .8rem; font-size: .86rem; font-weight: 600; color: var(--r-muted); transition: color .15s; }
        .rx .tab:hover { color: var(--r-ink); }
        .rx .tab.active { color: var(--r-blue); }
        .rx .tab.active::after { content: ""; position: absolute; left: .6rem; right: .6rem; bottom: -1px; height: 2px; border-radius: 2px 2px 0 0; background: var(--r-blue); }

        /* ---------- Table ---------- */
        .rx .rtable { width: 100%; margin: 0; border-collapse: collapse; }
        .rx .rtable th { padding: .7rem 1.25rem; background: var(--r-soft); border-bottom: 1px solid var(--r-line); font-size: .76rem; font-weight: 600; color: var(--r-muted); white-space: nowrap; }
        .rx .rtable td { padding: .95rem 1.25rem; font-size: .86rem; vertical-align: middle; border-bottom: 1px solid #eef1f6; }
        .rx .rtable tbody tr:last-child td { border-bottom: 0; }
        .rx .rtable tbody tr { transition: background-color .12s; }
        .rx .rtable tbody tr:hover { background: #fafbfe; }

        .rx .role { display: flex; align-items: center; gap: .8rem; min-width: 12rem; }
        .rx .role-icon { flex: none; width: 2.4rem; height: 2.4rem; display: grid; place-items: center; border-radius: .7rem; background: #e3ebff; color: var(--r-blue); font-size: 1.05rem; }
        .rx .role-icon.custom { background: #eef2f7; color: #475569; }
        .rx .role-name { display: block; font-weight: 700; color: var(--r-ink); line-height: 1.25; }
        .rx .sub { display: block; font-size: .76rem; line-height: 1.45; color: var(--r-muted); }

        .rx .perm-cell { min-width: 15rem; }
        .rx .perm-count { display: inline-flex; align-items: center; gap: .35rem; padding: .12rem .6rem; border-radius: 999px; background: #eef2f7; color: #475569; font-size: .78rem; font-weight: 700; }
        .rx .perm-tags { display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .45rem; }
        .rx .perm-tag { padding: .08rem .5rem; border: 1px solid var(--r-line); border-radius: .4rem; background: var(--r-soft); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .72rem; font-weight: 600; color: #334155; }
        .rx .perm-more { padding: .08rem .5rem; border-radius: 999px; background: #e3ebff; color: var(--r-blue-dark); font-size: .72rem; font-weight: 700; }

        .rx .users { display: inline-flex; align-items: center; gap: .4rem; font-weight: 700; color: var(--r-ink); }
        .rx .users .bi { color: #94a3b8; font-size: .9rem; }

        .rx .type-tag { display: inline-flex; align-items: center; gap: .35rem; padding: .15rem .65rem; border-radius: 999px; font-size: .76rem; font-weight: 700; }
        .rx .type-tag.system { background: #e3ebff; color: var(--r-blue-dark); }
        .rx .type-tag.custom { background: #eef2f7; color: #475569; }

        .rx .actions { display: flex; align-items: center; justify-content: flex-end; gap: .2rem; }
        .rx .actions form { margin: 0; }
        .rx .icon-btn { width: 2.1rem; height: 2.1rem; display: inline-grid; place-items: center; padding: 0; border: 1px solid transparent; border-radius: .55rem; background: transparent; color: var(--r-muted); font-size: .95rem; transition: background-color .15s, color .15s, border-color .15s; }
        .rx .icon-btn:hover { background: #eff4ff; color: var(--r-blue); border-color: #d6e2ff; }
        .rx .icon-btn.danger:hover { background: #fef2f2; color: #b91c1c; border-color: #fcd5d5; }

        .rx .btn-primary-x:focus-visible,
        .rx .btn-ghost-x:focus-visible,
        .rx .icon-btn:focus-visible,
        .rx .tab:focus-visible,
        .rx .chip a:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        .rx .empty-wrap { padding: 2rem 1rem; }

        @media (prefers-reduced-motion: reduce) { .rx * { transition: none !important; } }
    </style>

    <div class="rx">
        {{-- ============ Toolbar ============ --}}
        <div class="toolbar">
            <div class="count">
                <b>{{ number_format($total) }}</b>{{ Str::plural('role', $total) }} shown
                <span class="note">System roles cannot be deleted or renamed.</span>
            </div>

            @if (auth()->user()?->can('roles.create'))
                <a class="btn-primary-x" href="{{ route('admin.roles.create') }}"><i class="bi bi-plus-lg"></i> New role</a>
            @endif
        </div>

        {{-- ============ Filters ============ --}}
        <form class="panel filters" method="GET" action="{{ route('admin.roles.index') }}" role="search">
            <input type="hidden" name="type" value="{{ $typeFilter }}">

            <div class="row g-3 align-items-end">
                <div class="col-lg-6">
                    <label for="filter-search">Role name</label>
                    <div class="search-field">
                        <i class="bi bi-search"></i>
                        <input class="form-control" id="filter-search" name="search" type="search" placeholder="Search by role name" value="{{ $filters['search'] ?? '' }}">
                    </div>
                </div>

                <div class="col-lg-6">
                    <label for="filter-permission">Permission name</label>
                    <div class="search-field">
                        <i class="bi bi-key"></i>
                        <input class="form-control" id="filter-permission" name="permission" placeholder="e.g. jobs.publish" value="{{ $filters['permission'] ?? '' }}">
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
                                <a href="{{ $chip['url'] }}" aria-label="Remove filter {{ $chip['label'] }}"><i class="bi bi-x-lg"></i></a>
                            </span>
                        @endforeach
                    @endif
                </div>

                <div class="d-flex gap-2">
                    @if ($isFiltered)
                        <a class="btn-ghost-x" href="{{ route('admin.roles.index') }}">Reset</a>
                    @endif
                    <button class="btn-primary-x" type="submit"><i class="bi bi-funnel"></i> Apply filters</button>
                </div>
            </div>
        </form>

        {{-- ============ Table ============ --}}
        <div class="panel">
            <nav class="tabs" aria-label="Filter roles by type">
                @foreach ($tabs as $key => [$label, $url])
                    <a class="tab {{ $typeFilter === $key ? 'active' : '' }}" href="{{ $url }}" @if ($typeFilter === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="table-responsive">
                <table class="rtable">
                    <thead>
                        <tr>
                            <th>Role</th>
                            <th>Permissions</th>
                            <th>Users</th>
                            <th class="d-none d-md-table-cell">Type</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($roles as $role)
                            @php
                                $perms = $role['permissions'] ?? [];
                                $extra = max(0, count($perms) - 3);
                            @endphp
                            <tr>
                                <td>
                                    <div class="role">
                                        <span class="role-icon {{ $role['is_system'] ? '' : 'custom' }}"><i class="bi {{ $role['is_system'] ? 'bi-shield-lock' : 'bi-shield' }}"></i></span>
                                        <div style="min-width:0">
                                            <span class="role-name">{{ $role['name'] }}</span>
                                            <span class="sub d-md-none">{{ $role['is_system'] ? 'System role' : 'Custom role' }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="perm-cell">
                                    <span class="perm-count"><i class="bi bi-key"></i>{{ number_format((int) $role['permissions_count']) }}</span>
                                    @if (! empty($perms))
                                        <div class="perm-tags">
                                            @foreach (array_slice($perms, 0, 3) as $permission)
                                                <span class="perm-tag">{{ $permission }}</span>
                                            @endforeach
                                            @if ($extra > 0)
                                                <span class="perm-more" title="{{ implode(', ', array_slice($perms, 3)) }}">+{{ $extra }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>

                                <td><span class="users"><i class="bi bi-people"></i>{{ number_format($role['users_count']) }}</span></td>

                                <td class="d-none d-md-table-cell">
                                    @if ($role['is_system'])
                                        <span class="type-tag system"><i class="bi bi-lock"></i> System</span>
                                    @else
                                        <span class="type-tag custom">Custom</span>
                                    @endif
                                </td>

                                <td>
                                    <div class="actions">
                                        @if ($canEdit)
                                            <a class="icon-btn" href="{{ route('admin.roles.edit', $role['id']) }}" title="Edit" aria-label="Edit {{ $role['name'] }}"><i class="bi bi-pencil"></i></a>
                                        @endif

                                        @if (! $role['is_system'] && $canDelete)
                                            <form method="POST" action="{{ route('admin.roles.destroy', $role['id']) }}" onsubmit="return confirm({{ Js::from('Delete '.$role['name'].'?') }})">
                                                @csrf
                                                @method('DELETE')
                                                <button class="icon-btn danger" type="submit" title="Delete" aria-label="Delete {{ $role['name'] }}"><i class="bi bi-trash"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="empty-wrap"><x-admin.empty message="No roles match the current filters." icon="bi-shield-lock" /></div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection