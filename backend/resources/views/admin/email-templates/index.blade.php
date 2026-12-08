@extends('admin.layouts.master')

@section('title', 'Email Templates')
@section('heading', 'Email Templates')
@section('subheading', 'Manage reusable subjects and message bodies for communications')

@section('content')
    @php
        $canCreate = auth()->user()?->can('email_templates.create') || auth()->user()?->can('email_templates.manage');
        $canEdit = auth()->user()?->can('email_templates.edit') || auth()->user()?->can('email_templates.manage');
        $canDelete = auth()->user()?->can('email_templates.delete') || auth()->user()?->can('email_templates.manage');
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
        .pf code { padding: .15rem .45rem; border-radius: .35rem; background: var(--f-soft); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .82rem; color: var(--f-ink); font-weight: 600; }

        /* Badges & Tags */
        .pf .badge-x { display: inline-flex; align-items: center; gap: .3rem; padding: .2rem .55rem; border-radius: .45rem; font-size: .76rem; font-weight: 700; }
        .pf .badge-x.success { background: #ecfccb; color: #3f6212; }
        .pf .badge-x.secondary { background: #f1f5f9; color: #475569; }
        .pf .var-tag { display: inline-flex; align-items: center; padding: .15rem .45rem; border-radius: .35rem; background: var(--f-soft); border: 1px solid var(--f-line); font-family: ui-monospace, monospace; font-size: .75rem; font-weight: 600; color: var(--f-blue-dark); }

        /* Buttons */
        .pf .btn-primary-x, .pf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.3rem; border-radius: .65rem; font-size: .9rem; font-weight: 700; transition: all .15s; border: 0; cursor: pointer; text-decoration: none; }
        .pf .btn-primary-x { background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .pf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .pf .btn-ghost-x { border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .pf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }
        .pf .btn-sm { height: 2.2rem; padding: 0 .8rem; font-size: .82rem; }
        .pf .btn-danger-ghost { color: var(--f-danger); }
        .pf .btn-danger-ghost:hover { background: #fef2f2; border-color: #fecaca; color: var(--f-danger); }

        /* Empty State */
        .pf .empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 3rem 1rem; text-align: center; }
        .pf .empty-state .bi { font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem; }
        .pf .empty-state .empty-title { font-size: 1rem; font-weight: 600; color: var(--f-ink); margin-bottom: .3rem; }
        .pf .empty-state .empty-sub { font-size: .88rem; color: var(--f-muted); }

        /* Pagination */
        .pf .pagination-wrap { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; padding: 1.1rem 1.35rem; border-top: 1px solid #eef1f6; background: #fcfdfe; border-radius: 0 0 .9rem .9rem; }
        .pf .pagination-info { font-size: .84rem; color: var(--f-muted); }
        .pf .pagination-links { display: flex; gap: .4rem; }
        .pf .page-link { display: inline-flex; align-items: center; justify-content: center; min-width: 2.2rem; height: 2.2rem; padding: 0 .6rem; border: 1px solid var(--f-line); border-radius: .5rem; background: #fff; font-size: .84rem; font-weight: 600; color: var(--f-text); transition: all .15s; text-decoration: none; }
        .pf .page-link:hover:not(.disabled):not(.active) { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }
        .pf .page-link.active { background: var(--f-blue); border-color: var(--f-blue); color: #fff; }
        .pf .page-link.disabled { opacity: .5; cursor: not-allowed; }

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
            @if ($canCreate)
                <a class="btn-primary-x" href="{{ route('admin.email-templates.create') }}">
                    <i class="bi bi-plus-lg"></i> New template
                </a>
            @endif
        </div>

        {{-- =================== Filters =================== --}}
        <form method="GET" action="{{ route('admin.email-templates.index') }}">
            <section class="panel">
                <header class="panel-head">
                    <span class="panel-icon"><i class="bi bi-funnel"></i></span>
                    <div>
                        <h2 class="panel-title">Filter templates</h2>
                        <p class="panel-sub">Narrow down templates by label, key, subject or status</p>
                    </div>
                </header>

                <div class="panel-body">
                    <div class="filter-grid">
                        <div style="grid-column: span 2;">
                            <label class="form-label" for="filter-search">Search</label>
                            <input class="form-control" id="filter-search" name="search" placeholder="Label, key or subject" value="{{ $filters['search'] ?? '' }}">
                        </div>
                        <div>
                            <label class="form-label" for="filter-status">Status</label>
                            <select class="form-select" id="filter-status" name="status">
                                @foreach (['all' => 'All statuses', 'active' => 'Active', 'inactive' => 'Inactive'] as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters['status'] ?? 'all') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3 pt-3 border-top">
                        <button class="btn-primary-x btn-sm" type="submit"><i class="bi bi-search"></i> Apply filters</button>
                        <a class="btn-ghost-x btn-sm" href="{{ route('admin.email-templates.index') }}"><i class="bi bi-x-lg"></i> Reset</a>
                    </div>
                </div>
            </section>
        </form>

        {{-- =================== Table =================== --}}
        <section class="panel">
            <header class="panel-head">
                <span class="panel-icon"><i class="bi bi-envelope-gear"></i></span>
                <div>
                    <h2 class="panel-title">Templates</h2>
                    <p class="panel-sub">{{ $templates->total() }} matching templates</p>
                </div>
            </header>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Template</th>
                            <th>Subject</th>
                            <th>Variables</th>
                            <th>Status</th>
                            <th>Updated</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($templates as $template)
                            <tr>
                                <td>
                                    <div class="fw-semibold">
                                        <a class="text-decoration-none" style="color: var(--f-blue);" href="{{ route('admin.email-templates.show', $template) }}">{{ $template->label }}</a>
                                    </div>
                                    <div><code>{{ $template->template_key }}</code></div>
                                </td>
                                <td class="text-secondary">{{ \Illuminate\Support\Str::limit($template->subject, 80) }}</td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        @forelse ($template->variables ?? [] as $variable)
                                            <span class="var-tag">{{ '{'.$variable.'}' }}</span>
                                        @empty
                                            <span class="text-secondary">None</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-x {{ $template->is_active ? 'success' : 'secondary' }}">
                                        {{ $template->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-secondary">{{ $template->updated_at?->format('M j, Y') }}</td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a class="btn-ghost-x btn-sm" href="{{ route('admin.email-templates.show', $template) }}">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                        @if ($canEdit)
                                            <a class="btn-ghost-x btn-sm" href="{{ route('admin.email-templates.edit', $template) }}">
                                                <i class="bi bi-pencil"></i> Edit
                                            </a>
                                        @endif
                                        @if ($canCreate)
                                            <form method="POST" action="{{ route('admin.email-templates.duplicate', $template) }}">
                                                @csrf
                                                <button class="btn-ghost-x btn-sm" type="submit">
                                                    <i class="bi bi-files"></i> Duplicate
                                                </button>
                                            </form>
                                        @endif
                                        @if ($canDelete)
                                            <form method="POST" action="{{ route('admin.email-templates.destroy', $template) }}" onsubmit="return confirm('Delete this email template?');">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn-ghost-x btn-sm btn-danger-ghost" type="submit">
                                                    <i class="bi bi-trash"></i> Delete
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <i class="bi bi-envelope-gear"></i>
                                        <div class="empty-title">No email templates found</div>
                                        <div class="empty-sub">No email templates match the selected filters.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($templates->hasPages())
                <div class="pagination-wrap">
                    <div class="pagination-info">
                        Showing {{ $templates->firstItem() ?? 0 }} to {{ $templates->lastItem() ?? 0 }} of {{ $templates->total() }} results
                    </div>
                    <div class="pagination-links">
                        @if ($templates->onFirstPage())
                            <span class="page-link disabled"><i class="bi bi-chevron-left"></i></span>
                        @else
                            <a class="page-link" href="{{ $templates->previousPageUrl() }}"><i class="bi bi-chevron-left"></i></a>
                        @endif

                        @foreach ($templates->getUrlRange(1, $templates->lastPage()) as $page => $url)
                            @if ($page == $templates->currentPage())
                                <span class="page-link active">{{ $page }}</span>
                            @else
                                <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                            @endif
                        @endforeach

                        @if ($templates->hasMorePages())
                            <a class="page-link" href="{{ $templates->nextPageUrl() }}"><i class="bi bi-chevron-right"></i></a>
                        @else
                            <span class="page-link disabled"><i class="bi bi-chevron-right"></i></span>
                        @endif
                    </div>
                </div>
            @endif
        </section>
    </div>
@endsection