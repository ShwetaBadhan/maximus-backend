@extends('admin.layouts.master')

@section('title', 'Audit Logs')
@section('heading', 'Audit Logs')
@section('subheading', 'A chronological record of administrator actions across the portal')

@section('content')
    @php
        $filters = $filters ?? [];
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

        .pf .back { display: inline-flex; align-items: center; gap: .4rem; margin-bottom: 1rem; font-size: .85rem; font-weight: 600; color: var(--f-muted); }
        .pf .back:hover { color: var(--f-blue); }

        /* ---------- Panels ---------- */
        .pf .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .pf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .pf .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
        .pf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .pf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .pf .panel-body { padding: 1.35rem; }

        /* ---------- Filters ---------- */
        .pf .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1rem; }
        .pf .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); }
        .pf .form-control { min-height: 2.8rem; padding: .5rem .9rem; border-radius: .7rem; border: 1px solid var(--f-line); background-color: var(--f-soft); font-size: .9rem; color: var(--f-ink); transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .pf .form-control:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); outline: none; }
        .pf .form-control::placeholder { color: #a8b3c4; }

        /* ---------- Table ---------- */
        .pf .table-wrap { overflow-x: auto; }
        .pf table { width: 100%; border-collapse: collapse; font-size: .9rem; }
        .pf thead { background: var(--f-soft); }
        .pf th { padding: .85rem 1rem; text-align: left; font-size: .78rem; font-weight: 700; color: var(--f-muted); text-transform: uppercase; letter-spacing: .03em; border-bottom: 1px solid var(--f-line); }
        .pf td { padding: 1rem; border-bottom: 1px solid #f1f4f8; vertical-align: middle; }
        .pf tbody tr:last-child td { border-bottom: 0; }
        .pf tbody tr:hover { background: #fafbfd; }
        .pf code { padding: .15rem .45rem; border-radius: .35rem; background: var(--f-soft); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .82rem; color: var(--f-ink); font-weight: 600; }
        .pf .text-secondary { color: var(--f-muted); font-size: .84rem; }
        .pf .text-end { text-align: right; }

        /* ---------- Empty State ---------- */
        .pf .empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 3rem 1rem; text-align: center; }
        .pf .empty-state .bi { font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem; }
        .pf .empty-state .empty-title { font-size: 1rem; font-weight: 600; color: var(--f-ink); margin-bottom: .3rem; }
        .pf .empty-state .empty-sub { font-size: .88rem; color: var(--f-muted); }

        /* ---------- Pagination ---------- */
        .pf .pagination-wrap { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; padding: 1.1rem 1.35rem; border-top: 1px solid #eef1f6; background: #fcfdfe; border-radius: 0 0 .9rem .9rem; }
        .pf .pagination-info { font-size: .84rem; color: var(--f-muted); }
        .pf .pagination-links { display: flex; gap: .4rem; }
        .pf .page-link { display: inline-flex; align-items: center; justify-content: center; min-width: 2.2rem; height: 2.2rem; padding: 0 .6rem; border: 1px solid var(--f-line); border-radius: .5rem; background: #fff; font-size: .84rem; font-weight: 600; color: var(--f-text); transition: all .15s; }
        .pf .page-link:hover:not(.disabled):not(.active) { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }
        .pf .page-link.active { background: var(--f-blue); border-color: var(--f-blue); color: #fff; }
        .pf .page-link.disabled { opacity: .5; cursor: not-allowed; }

        /* ---------- Actions ---------- */
        .pf .actions { display: flex; flex-wrap: wrap; gap: .6rem; padding: 1.1rem 1.35rem; border-top: 1px solid #eef1f6; background: #fcfdfe; border-radius: 0 0 .9rem .9rem; }
        .pf .btn-primary-x,
        .pf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.3rem; border-radius: .65rem; font-size: .9rem; font-weight: 700; transition: background-color .15s, border-color .15s, opacity .15s; }
        .pf .btn-primary-x { border: 0; background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .pf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .pf .btn-ghost-x { border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .pf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }

        .pf .back:focus-visible,
        .pf .btn-primary-x:focus-visible,
        .pf .btn-ghost-x:focus-visible,
        .pf .page-link:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        @media (prefers-reduced-motion: reduce) { .pf * { transition: none !important; } }
    </style>

    <div class="pf">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
                <div class="text-secondary">@yield('subheading')</div>
            </div>
        </div>

        {{-- =================== Filters =================== --}}
        <form method="GET" action="{{ route('admin.audit-logs.index') }}">
            <section class="panel">
                <header class="panel-head">
                    <span class="panel-icon"><i class="bi bi-funnel"></i></span>
                    <div>
                        <h2 class="panel-title">Filter events</h2>
                        <p class="panel-sub">Narrow down audit logs by action, user, or date range</p>
                    </div>
                </header>

                <div class="panel-body">
                    <div class="filter-grid">
                        <div>
                            <label class="form-label" for="filter-search">Search</label>
                            <input class="form-control" id="filter-search" name="search" placeholder="Action, description or IP" value="{{ $filters['search'] ?? '' }}">
                        </div>
                        <div>
                            <label class="form-label" for="filter-action">Action</label>
                            <input class="form-control" id="filter-action" name="action" list="audit-actions" placeholder="e.g. settings.updated" value="{{ $filters['action'] ?? '' }}">
                            <datalist id="audit-actions">
                                @foreach ($actions as $action)
                                    <option value="{{ $action }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                        <div>
                            <label class="form-label" for="filter-user">User ID</label>
                            <input class="form-control" id="filter-user" name="user_id" type="number" min="1" value="{{ $filters['user_id'] ?? '' }}">
                        </div>
                        <div>
                            <label class="form-label" for="filter-from">From</label>
                            <input class="form-control" id="filter-from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}">
                        </div>
                        <div>
                            <label class="form-label" for="filter-to">To</label>
                            <input class="form-control" id="filter-to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}">
                        </div>
                    </div>
                </div>

                <div class="actions">
                    <button class="btn-primary-x" type="submit"><i class="bi bi-search"></i> Apply filters</button>
                    <a class="btn-ghost-x" href="{{ route('admin.audit-logs.index') }}"><i class="bi bi-x-lg"></i> Reset</a>
                </div>
            </section>
        </form>

        {{-- =================== Table =================== --}}
        <section class="panel">
            <header class="panel-head">
                <span class="panel-icon"><i class="bi bi-clock-history"></i></span>
                <div>
                    <h2 class="panel-title">Events</h2>
                    <p class="panel-sub">{{ $logs->total() }} matching events</p>
                </div>
            </header>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Action</th>
                            <th>Administrator</th>
                            <th>Record</th>
                            <th>IP address</th>
                            <th>When</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td>
                                    <div><code>{{ $log->action }}</code></div>
                                    <div class="text-secondary">{{ $log->description ?: 'No description' }}</div>
                                </td>
                                <td class="text-secondary">{{ $log->user?->name ?? 'System' }}</td>
                                <td>
                                    @if ($log->model_type)
                                        <div>{{ class_basename((string) $log->model_type) }}</div>
                                        <div class="text-secondary">#{{ $log->model_id }}</div>
                                    @else
                                        <span class="text-secondary">—</span>
                                    @endif
                                </td>
                                <td><code>{{ $log->ip_address ?: '—' }}</code></td>
                                <td class="text-secondary">{{ $log->created_at?->format('M j, Y H:i') }}</td>
                                <td class="text-end">
                                    <a class="btn-ghost-x" href="{{ route('admin.audit-logs.show', $log) }}"><i class="bi bi-eye"></i> Details</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <i class="bi bi-clock-history"></i>
                                        <div class="empty-title">No audit events</div>
                                        <div class="empty-sub">No audit events match the selected filters.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="pagination-wrap">
                    <div class="pagination-info">
                        Showing {{ $logs->firstItem() ?? 0 }} to {{ $logs->lastItem() ?? 0 }} of {{ $logs->total() }} results
                    </div>
                    <div class="pagination-links">
                        @if ($logs->onFirstPage())
                            <span class="page-link disabled"><i class="bi bi-chevron-left"></i></span>
                        @else
                            <a class="page-link" href="{{ $logs->previousPageUrl() }}"><i class="bi bi-chevron-left"></i></a>
                        @endif

                        @foreach ($logs->getUrlRange(1, $logs->lastPage()) as $page => $url)
                            @if ($page == $logs->currentPage())
                                <span class="page-link active">{{ $page }}</span>
                            @else
                                <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                            @endif
                        @endforeach

                        @if ($logs->hasMorePages())
                            <a class="page-link" href="{{ $logs->nextPageUrl() }}"><i class="bi bi-chevron-right"></i></a>
                        @else
                            <span class="page-link disabled"><i class="bi bi-chevron-right"></i></span>
                        @endif
                    </div>
                </div>
            @endif
        </section>
    </div>
@endsection