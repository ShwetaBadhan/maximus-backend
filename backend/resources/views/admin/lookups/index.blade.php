@extends('admin.layouts.master')

@section('title', 'Lookups')
@section('heading', 'Lookups')
@section('subheading', 'Manage the reference data used by jobs and candidate profiles')

@section('content')
    @php
        $canManage = auth()->user()?->can('jobs.edit');
        $item = $editingItem;
        $isEditing = $item !== null;

        $statusClass = fn($active) => $active ? 'success' : 'secondary';
    @endphp

    <style>
        .pf {
            --f-blue: #1d4ed8;
            --f-blue-dark: #1e3a8a;
            --f-green: #65a30d;
            --f-ink: #0f172a;
            --f-text: #334155;
            --f-muted: #64748b;
            --f-line: #e5e9f0;
            --f-soft: #f6f8fb;
            --f-danger: #dc2626;
            color: var(--f-text);
        }
        .pf a { text-decoration: none; }

        /* Panels */
        .pf .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .pf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .pf .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
        .pf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .pf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .pf .panel-body { padding: 1.35rem; }

        /* Nav Tabs */
        .pf .nav-tabs { display: flex; flex-wrap: wrap; gap: .35rem; margin: 0 0 1.5rem; padding: .5rem; list-style: none; background: var(--f-soft); border: 1px solid var(--f-line); border-radius: .8rem; }
        .pf .nav-tabs > li { display: contents; }
        .pf .nav-tab { display: inline-flex; align-items: center; gap: .45rem; padding: .55rem 1.1rem; border: 0; border-radius: .6rem; background: transparent; font-size: .86rem; font-weight: 600; color: var(--f-muted); cursor: pointer; text-decoration: none; transition: background-color .15s, color .15s; }
        .pf .nav-tab:hover { background: #fff; color: var(--f-ink); }
        .pf .nav-tab.active { background: #fff; color: var(--f-blue); box-shadow: 0 1px 2px rgba(15, 23, 42, .06); }

        /* Forms */
        .pf .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); display: block; }
        .pf .form-label .req { color: var(--f-danger); margin-left: .15rem; }
        .pf .form-control, .pf .form-select { width: 100%; min-height: 2.8rem; padding: .5rem .9rem; border-radius: .7rem; border: 1px solid var(--f-line); background-color: var(--f-soft); font-size: .9rem; color: var(--f-ink); transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .pf .form-control:focus, .pf .form-select:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); outline: none; }
        .pf .form-control::placeholder { color: #a8b3c4; }
        .pf .form-text { font-size: .78rem; color: var(--f-muted); margin-top: .4rem; }
        .pf .invalid-feedback { font-size: .8rem; color: var(--f-danger); margin-top: .4rem; }

        /* Toggle switch */
        .pf .switch { display: flex; align-items: center; gap: .75rem; padding: .65rem .9rem; border: 1px solid var(--f-line); border-radius: .7rem; background: var(--f-soft); min-height: 2.8rem; }
        .pf .switch-input { position: relative; flex: none; width: 2.4rem; height: 1.35rem; appearance: none; border-radius: 999px; background: #cbd5e1; cursor: pointer; transition: background-color .15s; }
        .pf .switch-input:checked { background: var(--f-blue); }
        .pf .switch-input::after { content: ''; position: absolute; top: .18rem; left: .18rem; width: 1rem; height: 1rem; border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, .25); transition: transform .15s; }
        .pf .switch-input:checked::after { transform: translateX(1.05rem); }
        .pf .switch-label { font-size: .88rem; font-weight: 500; color: var(--f-ink); cursor: pointer; }

        /* Search */
        .pf .search-wrap { position: relative; margin-bottom: 1rem; }
        .pf .search-wrap .bi { position: absolute; left: .95rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
        .pf .search-input { width: 100%; min-height: 2.8rem; padding: .5rem .9rem .5rem 2.6rem; border-radius: .7rem; border: 1px solid var(--f-line); background-color: var(--f-soft); font-size: .9rem; color: var(--f-ink); }
        .pf .search-input:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); outline: none; }

        /* Table */
        .pf .table-wrap { overflow-x: auto; }
        .pf table { width: 100%; border-collapse: collapse; font-size: .9rem; }
        .pf thead { background: var(--f-soft); }
        .pf th { padding: .85rem 1rem; text-align: left; font-size: .78rem; font-weight: 700; color: var(--f-muted); text-transform: uppercase; letter-spacing: .03em; border-bottom: 1px solid var(--f-line); white-space: nowrap; }
        .pf td { padding: 1rem; border-bottom: 1px solid #f1f4f8; vertical-align: middle; }
        .pf tbody tr:last-child td { border-bottom: 0; }
        .pf tbody tr:hover { background: #fafbfd; }
        .pf .text-secondary { color: var(--f-muted); font-size: .84rem; }
        .pf .text-end { text-align: right; }
        .pf .fw-semibold { font-weight: 600; color: var(--f-ink); }

        /* Badges */
        .pf .badge-x { display: inline-flex; align-items: center; gap: .3rem; padding: .2rem .55rem; border-radius: .45rem; font-size: .76rem; font-weight: 700; }
        .pf .badge-x.success { background: #ecfccb; color: #3f6212; }
        .pf .badge-x.secondary { background: #f1f5f9; color: #475569; }

        /* Empty State */
        .pf .empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 3rem 1rem; text-align: center; }
        .pf .empty-state .bi { font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem; }
        .pf .empty-state .empty-title { font-size: 1rem; font-weight: 600; color: var(--f-ink); margin-bottom: .3rem; }
        .pf .empty-state .empty-sub { font-size: .88rem; color: var(--f-muted); }

        /* Buttons */
        .pf .btn-primary-x, .pf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.3rem; border-radius: .65rem; font-size: .9rem; font-weight: 700; transition: all .15s; border: 0; cursor: pointer; text-decoration: none; }
        .pf .btn-primary-x { background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .pf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .pf .btn-ghost-x { border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .pf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }
        .pf .btn-sm { height: 2.2rem; padding: 0 .8rem; font-size: .82rem; }
        .pf .btn-danger-x { color: var(--f-danger); border-color: #fecaca; }
        .pf .btn-danger-x:hover { background: #fef2f2; border-color: var(--f-danger); color: var(--f-danger); }

        /* Actions */
        .pf .actions { display: flex; flex-wrap: wrap; gap: .6rem; padding: 1.1rem 1.35rem; border-top: 1px solid #eef1f6; background: #fcfdfe; border-radius: 0 0 .9rem .9rem; }

        .pf .nav-tab:focus-visible, .pf .btn-primary-x:focus-visible, .pf .btn-ghost-x:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }
        @media (prefers-reduced-motion: reduce) { .pf * { transition: none !important; } }
    </style>

    <div class="pf">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="small text-secondary">
                <i class="bi bi-list-check me-1"></i>
                {{ $config['label'] }} · {{ $items->count() }} {{ \Illuminate\Support\Str::plural('entry', $items->count()) }}
            </div>
            @if ($canManage)
                <a class="btn-primary-x" href="{{ route('admin.lookups.index', ['type' => $type, 'create' => 1]) }}"><i class="bi bi-plus-lg"></i> New entry</a>
            @endif
        </div>

        {{-- =================== Type Tabs =================== --}}
        <ul class="nav-tabs" role="tablist">
            @foreach ($types as $key => $option)
                <li role="presentation">
                    <a class="nav-tab {{ $type === $key ? 'active' : '' }}" href="{{ route('admin.lookups.index', ['type' => $key]) }}">{{ $option['label'] }}</a>
                </li>
            @endforeach
        </ul>

        {{-- =================== Edit Form =================== --}}
        @if ($isEditing)
            <section class="panel mb-4">
                <header class="panel-head">
                    <span class="panel-icon"><i class="bi bi-{{ $editing === 'new' ? 'plus-lg' : 'pencil' }}"></i></span>
                    <div>
                        <h2 class="panel-title">{{ $editing === 'new' ? 'New '.$config['label'].' entry' : 'Edit '.$config['label'].' entry' }}</h2>
                        <p class="panel-sub">Fill in the details for this reference entry</p>
                    </div>
                </header>

                <form method="POST" action="{{ $editing === 'new' ? route('admin.lookups.store', $type) : route('admin.lookups.update', [$type, $item->id]) }}">
                    @csrf
                    @if ($editing !== 'new') @method('PUT') @endif
                    <input name="_editing" type="hidden" value="{{ $editing }}">

                    <div class="panel-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="name">Name <span class="req">*</span></label>
                                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" value="{{ old('name', $item->name) }}" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="slug">Slug</label>
                                <input class="form-control @error('slug') is-invalid @enderror" id="slug" name="slug" type="text" value="{{ old('slug', $item->slug) }}" placeholder="auto-generated from name">
                                @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Leave empty to generate a slug automatically.</div>
                            </div>

                            @if ($config['has_industry'])
                                <div class="col-md-4">
                                    <label class="form-label" for="lookup-industry">Industry</label>
                                    <select class="form-select @error('industry_id') is-invalid @enderror" id="lookup-industry" name="industry_id">
                                        <option value="">No industry</option>
                                        @foreach ($industries as $industry)
                                            <option value="{{ $industry->id }}" @selected((int) old('industry_id', $item->industry_id) === $industry->id)>{{ $industry->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('industry_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            @endif

                            @if ($config['has_years'])
                                <div class="col-md-2">
                                    <label class="form-label" for="min_years">Min years</label>
                                    <input class="form-control" id="min_years" name="min_years" type="number" min="0" value="{{ old('min_years', $item->min_years ?? 0) }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label" for="max_years">Max years</label>
                                    <input class="form-control" id="max_years" name="max_years" type="number" min="0" value="{{ old('max_years', $item->max_years) }}">
                                </div>
                            @endif

                            @if ($config['has_sort'])
                                <div class="col-md-2">
                                    <label class="form-label" for="sort_order">Sort order</label>
                                    <input class="form-control" id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $item->sort_order ?? 0) }}">
                                </div>
                            @endif

                            @if ($config['has_active'])
                                <div class="col-md-auto d-flex align-items-end">
                                    <div class="mb-2">
                                        <input name="is_active" type="hidden" value="0">
                                        <div class="switch">
                                            <input class="switch-input" id="lookup-active" name="is_active" type="checkbox" value="1" @checked((bool) old('is_active', $item->is_active ?? true))>
                                            <label class="switch-label" for="lookup-active">Active</label>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="actions">
                        <button class="btn-primary-x" type="submit"><i class="bi bi-check-lg"></i> {{ $editing === 'new' ? 'Create entry' : 'Save changes' }}</button>
                        <a class="btn-ghost-x" href="{{ route('admin.lookups.index', ['type' => $type]) }}">Cancel</a>
                    </div>
                </form>
            </section>
        @endif

        {{-- =================== Entries Table =================== --}}
        <section class="panel">
            <header class="panel-head">
                <span class="panel-icon"><i class="bi bi-list-check"></i></span>
                <div>
                    <h2 class="panel-title">{{ $config['label'] }}</h2>
                    <p class="panel-sub">Search, edit or toggle any reference entry</p>
                </div>
            </header>

            <div class="panel-body">
                <div class="search-wrap">
                    <i class="bi bi-search"></i>
                    <input class="search-input" id="lookupSearch" type="search" placeholder="Search by name or slug" aria-label="Search lookup entries">
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                @if ($config['has_industry'])<th>Industry</th>@endif
                                @if ($config['has_years'])<th>Years</th>@endif
                                @if ($config['has_active'])<th>Status</th>@endif
                                @if ($config['has_sort'])<th>Sort</th>@endif
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $entry)
                                <tr class="lookup-row" data-search="{{ mb_strtolower($entry->name.' '.$entry->slug) }}">
                                    <td>
                                        <div class="fw-semibold">{{ $entry->name }}</div>
                                        <div class="text-secondary">{{ $entry->slug }}</div>
                                    </td>
                                    @if ($config['has_industry'])
                                        <td class="text-secondary">{{ $entry->industry?->name ?: '—' }}</td>
                                    @endif
                                    @if ($config['has_years'])
                                        <td class="text-secondary">
                                            @if ($entry->max_years === null)
                                                {{ $entry->min_years }}+ yrs
                                            @elseif ($entry->max_years === $entry->min_years)
                                                {{ $entry->max_years }} yrs
                                            @else
                                                {{ $entry->min_years }}–{{ $entry->max_years }} yrs
                                            @endif
                                        </td>
                                    @endif
                                    @if ($config['has_active'])
                                        <td>
                                            <span class="badge-x {{ $statusClass($entry->is_active) }}">
                                                {{ $entry->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                    @endif
                                    @if ($config['has_sort'])
                                        <td class="text-secondary">{{ $entry->sort_order }}</td>
                                    @endif
                                    <td class="text-end">
                                        @if ($canManage)
                                            <div class="d-flex justify-content-end gap-2">
                                                <a class="btn-ghost-x btn-sm" href="{{ route('admin.lookups.index', ['type' => $type, 'edit' => $entry->id]) }}"><i class="bi bi-pencil"></i> Edit</a>
                                                @if ($config['has_active'])
                                                    <form method="POST" action="{{ route('admin.lookups.toggle', [$type, $entry->id]) }}">
                                                        @csrf
                                                        <input name="is_active" type="hidden" value="{{ $entry->is_active ? 0 : 1 }}">
                                                        <button class="btn-ghost-x btn-sm" type="submit"><i class="bi bi-{{ $entry->is_active ? 'pause' : 'play' }}"></i> {{ $entry->is_active ? 'Deactivate' : 'Activate' }}</button>
                                                    </form>
                                                @endif
                                                <form method="POST" action="{{ route('admin.lookups.destroy', [$type, $entry->id]) }}" onsubmit="return confirm('Delete {{ $entry->name }}? Linked records will lose this reference.');">
                                                    @csrf @method('DELETE')
                                                    <button class="btn-ghost-x btn-sm btn-danger-x" type="submit"><i class="bi bi-trash"></i> Delete</button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="text-secondary">View only</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 2 + ($config['has_industry'] ? 1 : 0) + ($config['has_years'] ? 1 : 0) + ($config['has_active'] ? 1 : 0) + ($config['has_sort'] ? 1 : 0) }}">
                                        <div class="empty-state">
                                            <i class="bi bi-list-check"></i>
                                            <div class="empty-title">No entries yet</div>
                                            <div class="empty-sub">Add the first one to get started.</div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            const lookupSearch = document.getElementById('lookupSearch');
            if (lookupSearch) {
                lookupSearch.addEventListener('input', () => {
                    const term = lookupSearch.value.trim().toLowerCase();
                    document.querySelectorAll('.lookup-row').forEach((row) => {
                        row.style.display = (row.dataset.search || '').includes(term) ? '' : 'none';
                    });
                });
            }
        </script>
    @endpush
@endsection