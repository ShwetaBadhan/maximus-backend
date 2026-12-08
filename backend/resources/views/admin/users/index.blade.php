@extends('admin.layouts.master')

@section('title', 'Admin Users')
@section('heading', 'User Management')
@section('subheading', 'Manage administrator accounts, access roles and account status')

@section('content')
    @php
        use Illuminate\Support\Js;
        use Illuminate\Support\Str;

        $total = $users->total();
        $statusFilter = $filters['status'] ?? '';
        $trashedFilter = $filters['trashed'] ?? '';
        $sort = $filters['sort'] ?? 'latest';

        $canView = auth()->user()?->can('users.view');
        $canEdit = auth()->user()?->can('users.edit');
        $canDelete = auth()->user()?->can('users.delete');

        /* The tabs drive both `status` and `trashed` */
        $currentTab = $trashedFilter === 'only' ? 'deleted' : ($statusFilter !== '' ? $statusFilter : 'all');
        $tabs = [
            'all' => ['All', request()->fullUrlWithoutQuery(['status', 'trashed', 'page'])],
            'active' => ['Active', request()->fullUrlWithQuery(['status' => 'active', 'trashed' => null, 'page' => null])],
            'suspended' => ['Suspended', request()->fullUrlWithQuery(['status' => 'suspended', 'trashed' => null, 'page' => null])],
            'deleted' => ['Deleted', request()->fullUrlWithQuery(['trashed' => 'only', 'status' => null, 'page' => null])],
        ];

        /* ---- Active filter chips ---- */
        $chips = [];
        if (! empty($filters['search'])) {
            $chips[] = ['icon' => 'bi-search', 'label' => '“'.$filters['search'].'”', 'url' => request()->fullUrlWithoutQuery(['search', 'page'])];
        }
        if (! empty($filters['role'])) {
            $chips[] = ['icon' => 'bi-shield-check', 'label' => $filters['role'], 'url' => request()->fullUrlWithoutQuery(['role', 'page'])];
        }
        $isFiltered = count($chips) > 0 || $currentTab !== 'all' || $sort !== 'latest';

        $initials = fn (?string $value): string => $value
            ? Str::of($value)->squish()->explode(' ')->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('')
            : '?';
    @endphp

    <style>
        .ux {
            --u-blue: #1d4ed8;
            --u-blue-dark: #1e3a8a;
            --u-ink: #0f172a;
            --u-text: #334155;
            --u-muted: #64748b;
            --u-line: #e5e9f0;
            --u-soft: #f6f8fb;
            color: var(--u-text);
            font-variant-numeric: tabular-nums;
        }

        .ux a { text-decoration: none; }

        .ux .toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: 1rem; }
        .ux .count { font-size: .9rem; color: var(--u-muted); }
        .ux .count b { margin-right: .15rem; font-size: 1.05rem; font-weight: 800; color: var(--u-ink); }

        .ux .btn-primary-x,
        .ux .btn-ghost-x { display: inline-flex; align-items: center; gap: .5rem; height: 2.5rem; padding: 0 1.1rem; border-radius: .65rem; font-size: .88rem; font-weight: 700; white-space: nowrap; transition: background-color .15s, border-color .15s, color .15s; }
        .ux .btn-primary-x { border: 0; background: var(--u-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .ux .btn-primary-x:hover { background: var(--u-blue-dark); color: #fff; }
        .ux .btn-ghost-x { border: 1px solid var(--u-line); background: #fff; color: var(--u-text); font-weight: 600; }
        .ux .btn-ghost-x:hover { background: var(--u-soft); border-color: #d3dbe6; color: var(--u-ink); }

        /* ---------- Panels & filters ---------- */
        .ux .panel { background: #fff; border: 1px solid var(--u-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .ux .filters { padding: 1.1rem 1.25rem; margin-bottom: 1rem; }
        .ux .filters label { margin-bottom: .35rem; font-size: .78rem; font-weight: 600; color: var(--u-muted); }

        .ux .filters .form-control,
        .ux .filters .form-select { height: 2.5rem; border-radius: .65rem; border-color: var(--u-line); background-color: var(--u-soft); font-size: .88rem; transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .ux .filters .form-control:focus,
        .ux .filters .form-select:focus { background-color: #fff; border-color: var(--u-blue); box-shadow: 0 0 0 .22rem rgba(29, 78, 216, .14); }

        .ux .search-field { position: relative; }
        .ux .search-field .bi { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
        .ux .search-field .form-control { padding-left: 2.4rem; }

        .ux .filter-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #eef1f6; }
        .ux .chips { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; min-height: 2rem; }
        .ux .chips-label { margin-right: .15rem; font-size: .78rem; color: var(--u-muted); }
        .ux .chip { display: inline-flex; align-items: center; gap: .4rem; padding: .22rem .35rem .22rem .65rem; border: 1px solid #c7d6fb; border-radius: 999px; background: #eff4ff; color: var(--u-blue-dark); font-size: .78rem; font-weight: 600; }
        .ux .chip a { display: grid; place-items: center; width: 1.15rem; height: 1.15rem; border-radius: 50%; color: var(--u-blue); font-size: .7rem; }
        .ux .chip a:hover { background: #d6e2ff; }

        /* ---------- Tabs ---------- */
        .ux .tabs { display: flex; gap: .25rem; padding: .6rem 1rem 0; border-bottom: 1px solid var(--u-line); overflow-x: auto; scrollbar-width: none; }
        .ux .tabs::-webkit-scrollbar { display: none; }
        .ux .tab { position: relative; flex: none; padding: .6rem .9rem .8rem; font-size: .86rem; font-weight: 600; color: var(--u-muted); transition: color .15s; }
        .ux .tab:hover { color: var(--u-ink); }
        .ux .tab.active { color: var(--u-blue); }
        .ux .tab.active::after { content: ""; position: absolute; left: .6rem; right: .6rem; bottom: -1px; height: 2px; border-radius: 2px 2px 0 0; background: var(--u-blue); }

        /* ---------- Table ---------- */
        .ux .utable { width: 100%; margin: 0; border-collapse: collapse; }
        .ux .utable th { padding: .7rem 1.25rem; background: var(--u-soft); border-bottom: 1px solid var(--u-line); font-size: .76rem; font-weight: 600; color: var(--u-muted); white-space: nowrap; }
        .ux .utable td { padding: .9rem 1.25rem; font-size: .86rem; vertical-align: middle; border-bottom: 1px solid #eef1f6; }
        .ux .utable tbody tr:last-child td { border-bottom: 0; }
        .ux .utable tbody tr { transition: background-color .12s; }
        .ux .utable tbody tr:hover { background: #fafbfe; }
        .ux .utable tbody tr.is-deleted .dim { opacity: .55; }

        .ux .person { display: flex; align-items: center; gap: .8rem; min-width: 14rem; }
        .ux .avatar { flex: none; width: 2.5rem; height: 2.5rem; display: grid; place-items: center; border-radius: 50%; background: linear-gradient(135deg, #e3ebff, #c9d9fb); color: var(--u-blue-dark); font-size: .78rem; font-weight: 800; }
        .ux .name { display: block; font-weight: 700; color: var(--u-ink); line-height: 1.25; }
        .ux a.name:hover { color: var(--u-blue); }
        .ux .sub { display: block; font-size: .76rem; line-height: 1.45; color: var(--u-muted); }
        .ux .roles { display: flex; flex-wrap: wrap; align-items: center; gap: .3rem; max-width: 16rem; }
        .ux .more { padding: .1rem .45rem; border-radius: 999px; background: #eef2f7; color: #475569; font-size: .72rem; font-weight: 700; }

        .ux .actions { display: flex; align-items: center; justify-content: flex-end; gap: .2rem; }
        .ux .actions form { margin: 0; }
        .ux .icon-btn { width: 2.1rem; height: 2.1rem; display: inline-grid; place-items: center; padding: 0; border: 1px solid transparent; border-radius: .55rem; background: transparent; color: var(--u-muted); font-size: .95rem; transition: background-color .15s, color .15s, border-color .15s; }
        .ux .icon-btn:hover,
        .ux .icon-btn[aria-expanded="true"] { background: #eff4ff; color: var(--u-blue); border-color: #d6e2ff; }
        .ux .icon-btn::after { display: none; }

        .ux .restore-btn { display: inline-flex; align-items: center; gap: .4rem; height: 2.05rem; padding: 0 .85rem; border: 1px solid #d3eaa5; border-radius: .55rem; background: #f4fbe4; font-size: .8rem; font-weight: 700; color: #3f6212; transition: background-color .15s, border-color .15s; }
        .ux .restore-btn:hover { background: #e9f7c9; border-color: #bfe07a; }

        .ux .dropdown-menu { min-width: 11.5rem; padding: .4rem; border: 1px solid var(--u-line); border-radius: .8rem; box-shadow: 0 18px 40px -16px rgba(15, 23, 42, .3); font-size: .85rem; }
        .ux .dropdown-menu form { margin: 0; }
        .ux .dropdown-item { display: flex; align-items: center; gap: .6rem; padding: .5rem .6rem; border-radius: .5rem; font-weight: 600; color: var(--u-text); }
        .ux .dropdown-item .bi { width: 1rem; color: #94a3b8; }
        .ux .dropdown-item:hover { background: var(--u-soft); }
        .ux .dropdown-item.danger,
        .ux .dropdown-item.danger .bi { color: #b91c1c; }
        .ux .dropdown-item.danger:hover { background: #fef2f2; }

        .ux .btn-primary-x:focus-visible,
        .ux .btn-ghost-x:focus-visible,
        .ux .icon-btn:focus-visible,
        .ux .restore-btn:focus-visible,
        .ux .tab:focus-visible,
        .ux .chip a:focus-visible,
        .ux a.name:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        .ux .empty-wrap { padding: 2rem 1rem; }
        .ux .pager { margin-top: 1rem; }

        @media (prefers-reduced-motion: reduce) { .ux * { transition: none !important; } }
    </style>

    <div class="ux">
        {{-- ============ Toolbar ============ --}}
        <div class="toolbar">
            <div class="count"><b>{{ number_format($total) }}</b>{{ Str::plural('administrator', $total) }} in this view</div>

            @if (auth()->user()?->can('users.create'))
                <a class="btn-primary-x" href="{{ route('admin.users.create') }}"><i class="bi bi-person-plus"></i> New admin</a>
            @endif
        </div>

        {{-- ============ Filters ============ --}}
        <form class="panel filters" method="GET" action="{{ route('admin.users.index') }}" role="search">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <input type="hidden" name="trashed" value="{{ $trashedFilter }}">

            <div class="row g-3 align-items-end">
                <div class="col-lg-5">
                    <label for="filter-search">Search</label>
                    <div class="search-field">
                        <i class="bi bi-search"></i>
                        <input class="form-control" id="filter-search" name="search" type="search" placeholder="Name, email or phone" value="{{ $filters['search'] ?? '' }}">
                    </div>
                </div>

                <div class="col-sm-6 col-lg-4">
                    <label for="filter-role">Role</label>
                    <select class="form-select" id="filter-role" name="role" data-searchable>
                        <option value="">All roles</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>{{ $role }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <label for="filter-sort">Sort by</label>
                    <select class="form-select" id="filter-sort" name="sort">
                        <option value="latest" @selected($sort === 'latest')>Newest</option>
                        <option value="name" @selected($sort === 'name')>Name</option>
                        <option value="email" @selected($sort === 'email')>Email</option>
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
                        <a class="btn-ghost-x" href="{{ route('admin.users.index') }}">Reset</a>
                    @endif
                    <button class="btn-primary-x" type="submit"><i class="bi bi-funnel"></i> Apply filters</button>
                </div>
            </div>
        </form>

        {{-- ============ Table ============ --}}
        <div class="panel">
            <nav class="tabs" aria-label="Filter administrators by state">
                @foreach ($tabs as $key => [$label, $url])
                    <a class="tab {{ $currentTab === $key ? 'active' : '' }}" href="{{ $url }}" @if ($currentTab === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="table-responsive">
                <table class="utable">
                    <thead>
                        <tr>
                            <th>Administrator</th>
                            <th class="d-none d-lg-table-cell">Email</th>
                            <th class="d-none d-md-table-cell">Roles</th>
                            <th>Status</th>
                            <th class="d-none d-xl-table-cell">Last login</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            @php
                                $isActive = $user->account_status?->value === 'active';
                                $hasMenu = ! $user->trashed() && ($canEdit || $canDelete);
                            @endphp
                            <tr class="{{ $user->trashed() ? 'is-deleted' : '' }}">
                                <td>
                                    <div class="person dim">
                                        <span class="avatar" aria-hidden="true">{{ $initials($user->name) }}</span>
                                        <div style="min-width:0">
                                            @if ($canView)
                                                <a class="name" href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a>
                                            @else
                                                <span class="name">{{ $user->name }}</span>
                                            @endif
                                            <span class="sub">{{ $user->phone ?: 'No phone' }}</span>
                                            <span class="sub d-lg-none">{{ $user->email }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="d-none d-lg-table-cell dim">{{ $user->email }}</td>

                                <td class="d-none d-md-table-cell dim">
                                    @if ($user->roles->isNotEmpty())
                                        <div class="roles">
                                            @foreach ($user->roles->take(2) as $role)
                                                <x-admin.badge :value="$role->name" tone="light" />
                                            @endforeach
                                            @if ($user->roles->count() > 2)
                                                <span class="more" title="{{ $user->roles->skip(2)->pluck('name')->implode(', ') }}">+{{ $user->roles->count() - 2 }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="sub">No roles</span>
                                    @endif
                                </td>

                                <td>
                                    @if ($user->trashed())
                                        <x-admin.badge value="Deleted" tone="danger" />
                                    @else
                                        <x-admin.badge :status="$user->account_status?->value" :value="ucfirst($user->account_status?->value ?: 'unknown')" />
                                    @endif
                                </td>

                                <td class="d-none d-xl-table-cell sub" style="white-space: nowrap" title="{{ $user->last_login_at?->format('M j, Y g:i A') }}">{{ $user->last_login_at?->diffForHumans() ?: 'Never' }}</td>

                                <td>
                                    <div class="actions">
                                        @if ($user->trashed())
                                            @if ($canDelete)
                                                <form method="POST" action="{{ route('admin.users.restore', $user->id) }}">
                                                    @csrf
                                                    <button class="restore-btn" type="submit"><i class="bi bi-arrow-counterclockwise"></i> Restore</button>
                                                </form>
                                            @endif
                                        @else
                                            @if ($canView)
                                                <a class="icon-btn" href="{{ route('admin.users.show', $user) }}" title="View" aria-label="View {{ $user->name }}"><i class="bi bi-eye"></i></a>
                                            @endif

                                            @if ($canEdit)
                                                <a class="icon-btn" href="{{ route('admin.users.edit', $user) }}" title="Edit" aria-label="Edit {{ $user->name }}"><i class="bi bi-pencil"></i></a>
                                            @endif

                                            @if ($hasMenu)
                                                <div class="dropdown">
                                                    <button class="icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More actions for {{ $user->name }}"><i class="bi bi-three-dots-vertical"></i></button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        @if ($canEdit)
                                                            <li>
                                                                <form method="POST" action="{{ route('admin.users.status', $user) }}">
                                                                    @csrf
                                                                    <input name="status" type="hidden" value="{{ $isActive ? 'suspended' : 'active' }}">
                                                                    <button class="dropdown-item" type="submit">
                                                                        <i class="bi {{ $isActive ? 'bi-pause-circle' : 'bi-play-circle' }}"></i> {{ $isActive ? 'Suspend account' : 'Activate account' }}
                                                                    </button>
                                                                </form>
                                                            </li>
                                                        @endif

                                                        @if ($canDelete)
                                                            @if ($canEdit)<li><hr class="dropdown-divider my-1"></li>@endif
                                                            <li>
                                                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm({{ Js::from('Delete '.$user->name.'?') }})">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button class="dropdown-item danger" type="submit"><i class="bi bi-trash"></i> Delete</button>
                                                                </form>
                                                            </li>
                                                        @endif
                                                    </ul>
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="empty-wrap"><x-admin.empty message="No administrators match the current filters." icon="bi-person-gear" /></div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pager"><x-admin.pagination :paginator="$users" /></div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            /* Row menus: fixed positioning so the scrollable table does not clip them */
            if (window.bootstrap) {
                document.querySelectorAll('.ux [data-bs-toggle="dropdown"]').forEach((el) => {
                    new bootstrap.Dropdown(el, {
                        popperConfig: (defaults) => ({ ...defaults, strategy: 'fixed' }),
                    });
                });
            }
        })();
    </script>
@endpush