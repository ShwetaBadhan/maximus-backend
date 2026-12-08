@extends('admin.layouts.master')

@section('title', 'Audit Event #'.$log->id)
@section('heading', 'Audit Event #'.$log->id)
@section('subheading', 'Administrator action details and metadata')

@section('content')
    @php
        $metadata = $log->metadata
            ? json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            : null;
        $model = $log->model;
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
        .pf .panel-icon.green { background: #ecfccb; color: #3f6212; }
        .pf .panel-icon.amber { background: #fef3c7; color: #92400e; }
        .pf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .pf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .pf .panel-body { padding: 1.35rem; }

        /* ---------- Definition List ---------- */
        .pf .kv { margin: 0; padding: 0; }
        .pf .kv-row { display: grid; grid-template-columns: 10rem 1fr; gap: 1rem; padding: .85rem 0; border-top: 1px solid #f1f4f8; align-items: flex-start; }
        .pf .kv-row:first-child { border-top: 0; padding-top: 0; }
        .pf .kv-row:last-child { padding-bottom: 0; }
        .pf .kv-key { font-size: .82rem; font-weight: 600; color: var(--f-muted); }
        .pf .kv-val { font-size: .9rem; color: var(--f-ink); word-break: break-word; }
        .pf .kv-val code { padding: .15rem .45rem; border-radius: .35rem; background: var(--f-soft); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .82rem; color: var(--f-ink); font-weight: 600; }
        .pf .kv-val .muted { color: var(--f-muted); }

        /* ---------- Metadata ---------- */
        .pf .meta-block { margin: 0; padding: 1rem 1.1rem; border-radius: .7rem; background: var(--f-soft); border: 1px solid var(--f-line); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .82rem; line-height: 1.6; color: var(--f-ink); white-space: pre-wrap; word-break: break-word; max-height: 28rem; overflow: auto; }

        .pf .empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 2.5rem 1rem; text-align: center; }
        .pf .empty-state .bi { font-size: 2.4rem; color: #cbd5e1; margin-bottom: .75rem; }
        .pf .empty-state .empty-title { font-size: .95rem; font-weight: 600; color: var(--f-ink); margin-bottom: .25rem; }
        .pf .empty-state .empty-sub { font-size: .84rem; color: var(--f-muted); }

        /* ---------- Record badge ---------- */
        .pf .record-badge { display: inline-flex; align-items: center; gap: .4rem; padding: .3rem .7rem; border-radius: .5rem; background: #e3ebff; color: var(--f-blue-dark); font-size: .82rem; font-weight: 600; }
        .pf .record-badge.ok { background: #ecfccb; color: #3f6212; }
        .pf .record-badge.no { background: #fee2e2; color: #991b1b; }

        /* ---------- Actions ---------- */
        .pf .btn-primary-x,
        .pf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.3rem; border-radius: .65rem; font-size: .9rem; font-weight: 700; transition: background-color .15s, border-color .15s, opacity .15s; }
        .pf .btn-primary-x { border: 0; background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .pf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .pf .btn-ghost-x { border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .pf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }

        .pf .record-actions { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1.1rem; padding-top: 1.1rem; border-top: 1px solid #f1f4f8; }

        .pf .back:focus-visible,
        .pf .btn-primary-x:focus-visible,
        .pf .btn-ghost-x:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        @media (prefers-reduced-motion: reduce) { .pf * { transition: none !important; } }
    </style>

    <div class="pf">
        <a class="back" href="{{ route('admin.audit-logs.index') }}"><i class="bi bi-arrow-left"></i> Back to audit logs</a>

        <div class="row g-3">
            {{-- =================== Left Column =================== --}}
            <div class="col-lg-7">
                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-clipboard-data"></i></span>
                        <div>
                            <h2 class="panel-title">Event details</h2>
                            <p class="panel-sub">Action, administrator and request context</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        <dl class="kv">
                            <div class="kv-row">
                                <dt class="kv-key">Action</dt>
                                <dd class="kv-val"><code>{{ $log->action }}</code></dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">Description</dt>
                                <dd class="kv-val">{{ $log->description ?: '—' }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">Administrator</dt>
                                <dd class="kv-val">{{ $log->user?->name ?? 'System' }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">IP address</dt>
                                <dd class="kv-val"><code>{{ $log->ip_address ?: '—' }}</code></dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">Time</dt>
                                <dd class="kv-val">{{ $log->created_at?->format('M j, Y H:i:s') ?? '—' }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">User agent</dt>
                                <dd class="kv-val"><span class="muted small">{{ $log->user_agent ?: '—' }}</span></dd>
                            </div>
                        </dl>
                    </div>
                </section>

                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon amber"><i class="bi bi-braces"></i></span>
                        <div>
                            <h2 class="panel-title">Metadata</h2>
                            <p class="panel-sub">Additional action context</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        @if ($metadata)
                            <pre class="meta-block">{{ $metadata }}</pre>
                        @else
                            <div class="empty-state">
                                <i class="bi bi-braces"></i>
                                <div class="empty-title">No metadata</div>
                                <div class="empty-sub">No metadata was recorded for this event.</div>
                            </div>
                        @endif
                    </div>
                </section>
            </div>

            {{-- =================== Right Column =================== --}}
            <div class="col-lg-5">
                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon green"><i class="bi bi-box-seam"></i></span>
                        <div>
                            <h2 class="panel-title">Record information</h2>
                            <p class="panel-sub">The related model captured by this event</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        <dl class="kv">
                            <div class="kv-row">
                                <dt class="kv-key">Record type</dt>
                                <dd class="kv-val">
                                    @if (filled($log->model_type))
                                        <span class="record-badge"><i class="bi bi-file-earmark-code"></i> {{ $log->model_type }}</span>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">Short name</dt>
                                <dd class="kv-val">
                                    @if (filled($log->model_type))
                                        <code>{{ class_basename((string) $log->model_type) }}</code>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">Record ID</dt>
                                <dd class="kv-val">
                                    @if ($log->model_id)
                                        <code>#{{ $log->model_id }}</code>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">Record found</dt>
                                <dd class="kv-val">
                                    @if ($model)
                                        <span class="record-badge ok"><i class="bi bi-check-circle-fill"></i> Yes</span>
                                    @else
                                        <span class="record-badge no"><i class="bi bi-x-circle-fill"></i> No / not applicable</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>

                        @if ($model instanceof \App\Models\Candidate
                            || $model instanceof \App\Models\Application
                            || $model instanceof \App\Models\EmailTemplate)
                            <div class="record-actions">
                                @if ($model instanceof \App\Models\Candidate)
                                    <a class="btn-primary-x" href="{{ route('admin.candidates.show', $model) }}"><i class="bi bi-person"></i> View candidate</a>
                                @elseif ($model instanceof \App\Models\Application)
                                    <a class="btn-primary-x" href="{{ route('admin.applications.show', $model) }}"><i class="bi bi-file-earmark-text"></i> View application</a>
                                @elseif ($model instanceof \App\Models\EmailTemplate)
                                    <a class="btn-primary-x" href="{{ route('admin.email-templates.show', $model) }}"><i class="bi bi-envelope"></i> View email template</a>
                                @endif
                            </div>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection