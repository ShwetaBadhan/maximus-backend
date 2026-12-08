@extends('admin.layouts.master')

@section('title', 'Email Logs')
@section('heading', 'Email Logs')
@section('subheading', 'Audit every email queued by the portal, including delivery status and failures')

@section('content')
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

        /* Panels */
        .pf .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .pf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .pf .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
        .pf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .pf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .pf .panel-body { padding: 1.35rem; }

        /* Filters */
        .pf .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
        .pf .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); display: block; }
        .pf .form-control, .pf .form-select { width: 100%; min-height: 2.8rem; padding: .5rem .9rem; border-radius: .7rem; border: 1px solid var(--f-line); background-color: var(--f-soft); font-size: .9rem; color: var(--f-ink); transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .pf .form-control:focus, .pf .form-select:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); outline: none; }
        .pf .form-control::placeholder { color: #a8b3c4; }

        /* Table */
        .pf .table-wrap { overflow-x: auto; }
        .pf table { width: 100%; border-collapse: collapse; font-size: .88rem; }
        .pf thead { background: var(--f-soft); }
        .pf th { padding: .85rem 1rem; text-align: left; font-size: .76rem; font-weight: 700; color: var(--f-muted); text-transform: uppercase; letter-spacing: .03em; border-bottom: 1px solid var(--f-line); white-space: nowrap; }
        .pf td { padding: 1rem; border-bottom: 1px solid #f1f4f8; vertical-align: middle; }
        .pf tbody tr:last-child td { border-bottom: 0; }
        .pf tbody tr:hover { background: #fafbfd; }
        .pf code { padding: .15rem .45rem; border-radius: .35rem; background: var(--f-soft); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .78rem; color: var(--f-ink); font-weight: 600; }
        .pf .text-secondary { color: var(--f-muted); font-size: .82rem; }
        .pf .text-end { text-align: right; }
        .pf .fw-semibold { font-weight: 600; color: var(--f-ink); }
        .pf .truncate { max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: block; }

        /* Badges */
        .pf .badge-x { display: inline-flex; align-items: center; gap: .3rem; padding: .2rem .55rem; border-radius: .45rem; font-size: .76rem; font-weight: 700; }
        .pf .badge-x.success { background: #ecfccb; color: #3f6212; }
        .pf .badge-x.warning { background: #fef3c7; color: #92400e; }
        .pf .badge-x.danger { background: #fee2e2; color: #991b1b; }
        .pf .badge-x.secondary { background: #f1f5f9; color: #475569; }
        .pf .badge-x.info { background: #e3ebff; color: var(--f-blue-dark); }
        .pf .badge-x.neutral { background: var(--f-soft); color: var(--f-text); border: 1px solid var(--f-line); }

        /* Empty State */
        .pf .empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 3rem 1rem; text-align: center; }
        .pf .empty-state .bi { font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem; }
        .pf .empty-state .empty-title { font-size: 1rem; font-weight: 600; color: var(--f-ink); margin-bottom: .3rem; }
        .pf .empty-state .empty-sub { font-size: .88rem; color: var(--f-muted); }

        /* Pagination */
        .pf .pagination-wrap { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; padding: 1.1rem 1.35rem; border-top: 1px solid #eef1f6; background: #fcfdfe; border-radius: 0 0 .9rem .9rem; }
        .pf .pagination-info { font-size: .84rem; color: var(--f-muted); }
        .pf .pagination-links { display: flex; gap: .4rem; }
        .pf .page-link { display: inline-flex; align-items: center; justify-content: center; min-width: 2.2rem; height: 2.2rem; padding: 0 .6rem; border: 1px solid var(--f-line); border-radius: .5rem; background: #fff; font-size: .84rem; font-weight: 600; color: var(--f-text); transition: all .15s; }
        .pf .page-link:hover:not(.disabled):not(.active) { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }
        .pf .page-link.active { background: var(--f-blue); border-color: var(--f-blue); color: #fff; }
        .pf .page-link.disabled { opacity: .5; cursor: not-allowed; }

        /* Buttons */
        .pf .btn-primary-x, .pf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.3rem; border-radius: .65rem; font-size: .9rem; font-weight: 700; transition: all .15s; border: 0; cursor: pointer; }
        .pf .btn-primary-x { background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .pf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .pf .btn-ghost-x { border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .pf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }
        .pf .btn-sm { height: 2.2rem; padding: 0 .8rem; font-size: .82rem; }

        /* Actions */
        .pf .actions { display: flex; flex-wrap: wrap; gap: .6rem; padding: 1.1rem 1.35rem; border-top: 1px solid #eef1f6; background: #fcfdfe; border-radius: 0 0 .9rem .9rem; }

        .pf .back:focus-visible, .pf .btn-primary-x:focus-visible, .pf .btn-ghost-x:focus-visible, .pf .page-link:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }
        @media (prefers-reduced-motion: reduce) { .pf * { transition: none !important; } }
    </style>

    <div class="pf">
        <a class="back" href="{{ route('admin.communications.index') }}"><i class="bi bi-arrow-left"></i> Back to communications</a>

        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
                <div class="text-secondary">@yield('subheading')</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn-ghost-x" href="{{ route('admin.communications.index') }}"><i class="bi bi-envelope-paper"></i> Send email</a>
            </div>
        </div>

        {{-- =================== Filters =================== --}}
        <form method="GET" action="{{ route('admin.email-logs.index') }}">
            <section class="panel">
                <header class="panel-head">
                    <span class="panel-icon"><i class="bi bi-funnel"></i></span>
                    <div>
                        <h2 class="panel-title">Filter logs</h2>
                        <p class="panel-sub">Narrow down email logs by recipient, template, status or date</p>
                    </div>
                </header>

                <div class="panel-body">
                    <div class="filter-grid">
                        <div>
                            <label class="form-label" for="filter-search">Search</label>
                            <input class="form-control" id="filter-search" name="search" placeholder="Recipient, subject or message" value="{{ $filters['search'] ?? '' }}">
                        </div>
                        <div>
                            <label class="form-label" for="filter-template">Template</label>
                            <select class="form-select" id="filter-template" name="template_key">
                                <option value="">All templates</option>
                                @foreach ($templates as $template)
                                    <option value="{{ $template['key'] }}" @selected(($filters['template_key'] ?? '') === $template['key'])>{{ $template['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="filter-type">Type</label>
                            <input class="form-control" id="filter-type" name="email_type" placeholder="e.g. reminder" value="{{ $filters['email_type'] ?? '' }}">
                        </div>
                        <div>
                            <label class="form-label" for="filter-candidate">Candidate</label>
                            <select class="form-select" id="filter-candidate" name="candidate_id">
                                <option value="">All candidates</option>
                                @foreach ($candidates as $id => $label)
                                    <option value="{{ $id }}" @selected((int) ($filters['candidate_id'] ?? 0) === (int) $id)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="filter-application">Application</label>
                            <select class="form-select" id="filter-application" name="application_id">
                                <option value="">All applications</option>
                                @foreach ($applications as $id => $label)
                                    <option value="{{ $id }}" @selected((int) ($filters['application_id'] ?? 0) === (int) $id)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="filter-status">Status</label>
                            <select class="form-select" id="filter-status" name="status">
                                <option value="">Any status</option>
                                @foreach (['queued' => 'Queued', 'sent' => 'Sent', 'failed' => 'Failed'] as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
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
                    <button class="btn-primary-x btn-sm" type="submit"><i class="bi bi-search"></i> Apply filters</button>
                    <a class="btn-ghost-x btn-sm" href="{{ route('admin.email-logs.index') }}"><i class="bi bi-x-lg"></i> Reset</a>
                </div>
            </section>
        </form>

        {{-- =================== Table =================== --}}
        <section class="panel">
            <header class="panel-head">
                <span class="panel-icon"><i class="bi bi-envelope"></i></span>
                <div>
                    <h2 class="panel-title">Email log</h2>
                    <p class="panel-sub">{{ $logs->total() }} matching records</p>
                </div>
            </header>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Recipient</th>
                            <th>Subject / template</th>
                            <th>Type</th>
                            <th>Message</th>
                            <th>Related</th>
                            <th>Status</th>
                            <th>Attempts</th>
                            <th>Queued</th>
                            <th>Sent</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            @php
                                $statusClass = match($log->status) {
                                    'sent' => 'success',
                                    'queued' => 'info',
                                    'failed' => 'danger',
                                    default => 'secondary'
                                };
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $log->candidate?->user?->name ?? $log->user?->name ?? $log->to_email }}</div>
                                    <div class="text-secondary">{{ $log->to_email }}</div>
                                    @if ($log->candidate?->candidate_id)
                                        <div class="text-secondary">{{ $log->candidate->candidate_id }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold" style="font-size: .88rem;">{{ $log->subject ?: 'No subject' }}</div>
                                    <div><code>{{ $log->template_key }}</code></div>
                                </td>
                                <td>
                                    <span class="badge-x neutral">{{ $log->email_type ?: '—' }}</span>
                                </td>
                                <td>
                                    <span class="truncate text-secondary" title="{{ $log->message ?? '' }}">
                                        {{ \Illuminate\Support\Str::limit(strip_tags((string) $log->message), 90) ?: '—' }}
                                    </span>
                                </td>
                                <td>
                                    <div style="font-size: .86rem;">
                                        @if ($log->application)
                                            <a href="{{ route('admin.applications.show', $log->application) }}" style="color: var(--f-blue); font-weight: 600;">{{ $log->application->application_id }}</a>
                                        @endif
                                        @if ($log->candidate)
                                            <div class="text-secondary">{{ $log->candidate->candidate_id }}</div>
                                        @endif
                                        @if (! $log->application && ! $log->candidate)
                                            <span class="text-secondary">—</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-x {{ $statusClass }}">{{ ucfirst((string) $log->status) }}</span>
                                </td>
                                <td>
                                    <span class="badge-x neutral">{{ $log->attempts }}</span>
                                </td>
                                <td class="text-secondary">{{ $log->created_at?->format('M j, Y H:i') }}</td>
                                <td class="text-secondary">{{ $log->sent_at?->format('M j, Y H:i') ?? '—' }}</td>
                                <td class="text-end">
                                    <a class="btn-ghost-x btn-sm" href="{{ route('admin.email-logs.show', $log) }}"><i class="bi bi-eye"></i> View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10">
                                    <div class="empty-state">
                                        <i class="bi bi-envelope"></i>
                                        <div class="empty-title">No email logs</div>
                                        <div class="empty-sub">No email logs match the selected filters.</div>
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