@extends('admin.layouts.master')

@section('title', 'Interview History '.$interview->interview_id)
@section('heading', 'Interview History')
@section('subheading', $interview->interview_id)

@section('content')
    @php
        use Illuminate\Support\Str;

        $app = $interview->application;
        $candidate = $app?->candidate;
        $interviewerName = $interview->interviewer_name ?: $interview->interviewer?->name ?: '—';
    @endphp

    <style>
        .ih {
            --h-blue: #1d4ed8;
            --h-blue-dark: #1e3a8a;
            --h-green: #65a30d;
            --h-ink: #0f172a;
            --h-text: #334155;
            --h-muted: #64748b;
            --h-line: #e5e9f0;
            --h-soft: #f6f8fb;
            color: var(--h-text);
            font-variant-numeric: tabular-nums;
        }

        .ih a { text-decoration: none; }

        .ih .back { display: inline-flex; align-items: center; gap: .4rem; margin-bottom: 1rem; font-size: .85rem; font-weight: 600; color: var(--h-muted); }
        .ih .back:hover { color: var(--h-blue); }

        /* ---------- Top bar ---------- */
        .ih .topbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: 1rem; }
        .ih .topbar-title { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; }
        .ih .topbar-title h2 { margin: 0; font-size: 1.25rem; font-weight: 800; letter-spacing: -.025em; color: var(--h-ink); }
        .ih .topbar-actions { display: flex; flex-wrap: wrap; gap: .5rem; }

        .ih .btn-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.5rem; padding: 0 1.05rem; border: 1px solid var(--h-line); border-radius: .65rem; background: #fff; color: var(--h-text); font-size: .86rem; font-weight: 700; white-space: nowrap; transition: background-color .15s, border-color .15s, color .15s; }
        .ih .btn-x:hover { background: var(--h-soft); border-color: #d3dbe6; color: var(--h-ink); }
        .ih .btn-x.primary { border-color: var(--h-blue); background: var(--h-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .ih .btn-x.primary:hover { background: var(--h-blue-dark); border-color: var(--h-blue-dark); color: #fff; }
        .ih .btn-x.warn { color: #b45309; }
        .ih .btn-x.warn:hover { background: #fffbeb; border-color: #fcd9a0; color: #92400e; }
        .ih .btn-x.sm { height: 2.2rem; padding: 0 .9rem; font-size: .82rem; }

        /* ---------- Panels ---------- */
        .ih .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--h-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); overflow: hidden; }
        .ih .panel-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.05rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .ih .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--h-ink); }
        .ih .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--h-muted); }
        .ih .panel-body { padding: 1.35rem; }
        .ih .panel-body.flush { padding: 0; }
        .ih .empty-note { padding: 1.5rem 1.35rem; text-align: center; font-size: .86rem; color: var(--h-muted); }

        .ih .kv { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; padding: .75rem 1.35rem; border-top: 1px solid #eef1f6; font-size: .84rem; }
        .ih .kv:first-child { border-top: 0; }
        .ih .kv .k { flex: none; color: var(--h-muted); }
        .ih .kv .v { min-width: 0; font-weight: 600; text-align: right; color: var(--h-ink); word-break: break-word; }

        @media (min-width: 992px) { .ih .sticky-side { position: sticky; top: 5rem; } }

        /* ---------- Timeline ---------- */
        .ih .timeline { list-style: none; margin: 0; padding: 0; }
        .ih .timeline li { position: relative; display: flex; gap: 1rem; padding-bottom: 1.4rem; }
        .ih .timeline li:last-child { padding-bottom: 0; }
        .ih .timeline li:not(:last-child)::before { content: ""; position: absolute; left: .45rem; top: 1.25rem; bottom: -.1rem; width: 2px; background: var(--h-line); }
        .ih .timeline .pin { flex: none; width: .95rem; height: .95rem; margin-top: .25rem; border: 3px solid #fff; border-radius: 50%; background: var(--h-blue); box-shadow: 0 0 0 1px #c7d6fb; position: relative; z-index: 1; }
        .ih .timeline li:first-child .pin { background: var(--h-green); box-shadow: 0 0 0 1px #c5e08a; }

        .ih .tl-head { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin-bottom: .25rem; }
        .ih .tl-desc { font-size: .88rem; font-weight: 600; color: var(--h-ink); line-height: 1.5; }
        .ih .tl-meta { display: flex; flex-wrap: wrap; gap: .1rem 1rem; font-size: .76rem; color: var(--h-muted); }
        .ih .tl-meta i { margin-right: .25rem; }
        .ih .tl-note { margin-top: .45rem; padding: .5rem .75rem; border-radius: .6rem; background: var(--h-soft); font-size: .82rem; color: var(--h-text); }

        .ih .code { padding: .1rem .5rem; border-radius: .4rem; background: #eef2f7; color: #334155; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .76rem; font-weight: 600; }

        .ih details.meta { margin-top: .4rem; }
        .ih details.meta summary { display: inline-flex; align-items: center; gap: .3rem; font-size: .78rem; font-weight: 700; color: var(--h-blue); cursor: pointer; list-style: none; user-select: none; }
        .ih details.meta summary::-webkit-details-marker { display: none; }
        .ih details.meta pre { max-height: 12rem; overflow: auto; margin: .5rem 0 0; padding: .65rem .8rem; border-radius: .6rem; background: var(--h-soft); border: 1px solid #eef1f6; font-size: .74rem; white-space: pre-wrap; color: #334155; }

        .ih .transition { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin-bottom: .25rem; }
        .ih .transition .bi { color: #94a3b8; font-size: .8rem; }

        /* ---------- Table ---------- */
        .ih .htable { width: 100%; margin: 0; border-collapse: collapse; }
        .ih .htable th { padding: .65rem 1.35rem; background: var(--h-soft); border-bottom: 1px solid var(--h-line); font-size: .76rem; font-weight: 600; color: var(--h-muted); white-space: nowrap; }
        .ih .htable td { padding: .85rem 1.35rem; font-size: .85rem; vertical-align: top; border-bottom: 1px solid #eef1f6; }
        .ih .htable tbody tr:last-child td { border-bottom: 0; }
        .ih .strong { font-weight: 600; color: var(--h-ink); }
        .ih .sub { display: block; font-size: .76rem; line-height: 1.45; color: var(--h-muted); }
        .ih .sub.err { color: #b91c1c; }

        .ih .back:focus-visible,
        .ih .btn-x:focus-visible,
        .ih details.meta summary:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        @media (prefers-reduced-motion: reduce) { .ih * { transition: none !important; } }
    </style>

    <div class="ih">
        <a class="back" href="{{ route('admin.interviews.show', $interview) }}"><i class="bi bi-arrow-left"></i> Back to interview</a>

        <div class="topbar">
            <div class="topbar-title">
                <h2>{{ $interview->interview_id }}</h2>
                <x-admin.badge :status="$interview->status?->value" :value="$interview->status?->label()" />
            </div>

            <div class="topbar-actions">
                <a class="btn-x warn" href="{{ route('admin.interviews.reschedule', $interview) }}"><i class="bi bi-calendar-event"></i> Reschedule</a>
                <a class="btn-x primary" href="{{ route('admin.interviews.edit', $interview) }}"><i class="bi bi-pencil"></i> Edit</a>
            </div>
        </div>

        <div class="row g-3">
            {{-- ============ Summary ============ --}}
            <div class="col-lg-4">
                <div class="sticky-side">
                    <section class="panel">
                        <header class="panel-head"><h2 class="panel-title">Interview summary</h2></header>

                        <div class="panel-body flush">
                            <div class="kv"><span class="k">Interview ID</span><span class="v">{{ $interview->interview_id }}</span></div>
                            <div class="kv"><span class="k">Candidate</span><span class="v">{{ $candidate?->user?->name ?: '—' }}</span></div>
                            <div class="kv"><span class="k">Candidate ID</span><span class="v">{{ $candidate?->candidate_id ?: '—' }}</span></div>
                            <div class="kv"><span class="k">Application</span><span class="v">{{ $app?->application_id ?: '—' }}</span></div>
                            <div class="kv"><span class="k">Job</span><span class="v">{{ $app?->job?->title ?: '—' }}</span></div>
                            <div class="kv"><span class="k">Date</span><span class="v">{{ $interview->interview_date?->format('M j, Y') }} {{ $interview->interview_time }}</span></div>
                            <div class="kv"><span class="k">Type</span><span class="v">{{ $interview->type?->label() ?: '—' }}</span></div>
                            <div class="kv"><span class="k">Interviewer</span><span class="v">{{ $interviewerName }}</span></div>
                        </div>
                    </section>
                </div>
            </div>

            {{-- ============ Audit history ============ --}}
            <div class="col-lg-8">
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Audit history</h2>
                            <p class="panel-sub">{{ $auditLogs->count() }} {{ Str::plural('entry', $auditLogs->count()) }} for this interview, newest first</p>
                        </div>
                    </header>

                    @if ($auditLogs->isNotEmpty())
                        <div class="panel-body">
                            <ol class="timeline">
                                @foreach ($auditLogs as $log)
                                    <li>
                                        <span class="pin"></span>
                                        <div style="min-width:0; flex:1">
                                            <div class="tl-head"><span class="code">{{ $log->action }}</span></div>
                                            @if ($log->description)
                                                <div class="tl-desc">{{ $log->description }}</div>
                                            @endif
                                            <div class="tl-meta">
                                                <span><i class="bi bi-clock"></i>{{ $log->created_at?->format('M j, Y g:i A') }}</span>
                                                <span><i class="bi bi-person"></i>{{ $log->user?->name ?: 'System' }}</span>
                                                @if ($log->ip_address)
                                                    <span><i class="bi bi-hdd-network"></i>{{ $log->ip_address }}</span>
                                                @endif
                                            </div>
                                            @if ($log->metadata)
                                                <details class="meta">
                                                    <summary><i class="bi bi-braces"></i> Metadata</summary>
                                                    <pre>{{ json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                                </details>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @else
                        <div class="empty-note">No audit log entries for this interview.</div>
                    @endif
                </section>
            </div>
        </div>

        {{-- ============ Email history ============ --}}
        <section class="panel">
            <header class="panel-head">
                <div>
                    <h2 class="panel-title">Email and invitation history</h2>
                    <p class="panel-sub">Every message logged for this interview</p>
                </div>

                <form method="POST" action="{{ route('admin.interviews.resend', $interview) }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn-x primary sm"><i class="bi bi-send"></i> Resend invitation</button>
                </form>
            </header>

            @if ($emailLogs->isNotEmpty())
                <div class="table-responsive">
                    <table class="htable">
                        <thead>
                            <tr>
                                <th>Recipient</th>
                                <th class="d-none d-md-table-cell">Template</th>
                                <th>Status</th>
                                <th class="d-none d-md-table-cell">Attempts</th>
                                <th>Sent / Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($emailLogs as $log)
                                <tr>
                                    <td style="min-width: 15rem">
                                        <span class="strong d-block">{{ $log->to_email }}</span>
                                        <span class="sub">{{ $log->subject }}</span>
                                        <span class="sub">Log #{{ $log->id }}</span>
                                        @if ($log->error_message)
                                            <span class="sub err">{{ Str::limit($log->error_message, 120) }}</span>
                                        @endif
                                    </td>
                                    <td class="d-none d-md-table-cell"><span class="code">{{ $log->template_key }}</span></td>
                                    <td><x-admin.badge :status="$log->status" /></td>
                                    <td class="d-none d-md-table-cell">{{ $log->attempts }}</td>
                                    <td style="white-space: nowrap">{{ ($log->sent_at ?? $log->created_at)?->format('M j, Y g:i A') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-note">No email logs for this interview.</div>
            @endif
        </section>

        {{-- ============ Application status history ============ --}}
        <section class="panel">
            <header class="panel-head">
                <div>
                    <h2 class="panel-title">Application status history</h2>
                    <p class="panel-sub">
                        @if ($app)
                            {{ $app->application_id }} — {{ $app->job?->title }}
                        @else
                            Related application
                        @endif
                    </p>
                </div>

                @if ($app)
                    <a class="btn-x sm" href="{{ route('admin.applications.show', $app) }}"><i class="bi bi-file-earmark-text"></i> Open application</a>
                @endif
            </header>

            @if ($app)
                @if ($applicationHistories->isNotEmpty())
                    <div class="panel-body">
                        <ol class="timeline">
                            @foreach ($applicationHistories as $history)
                                <li>
                                    <span class="pin"></span>
                                    <div style="min-width:0; flex:1">
                                        <div class="transition">
                                            <x-admin.badge :status="$history->from_status?->value" :value="$history->from_status?->label() ?? '—'" />
                                            <i class="bi bi-arrow-right"></i>
                                            <x-admin.badge :status="$history->to_status?->value" :value="$history->to_status?->label() ?? '—'" />
                                        </div>
                                        <div class="tl-meta">
                                            <span><i class="bi bi-clock"></i>{{ $history->created_at?->format('M j, Y g:i A') }}</span>
                                            <span><i class="bi bi-person"></i>{{ $history->changedBy?->name ?: 'System' }}</span>
                                        </div>
                                        @if ($history->note)
                                            <div class="tl-note">{{ $history->note }}</div>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @else
                    <div class="empty-note">No application status history recorded.</div>
                @endif
            @else
                <div class="panel-body"><x-admin.empty message="No related application found." icon="bi-file-earmark-x" /></div>
            @endif
        </section>
    </div>
@endsection