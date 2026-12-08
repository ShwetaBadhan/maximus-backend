@extends('admin.layouts.master')

@section('title', 'Interview '.$interview->interview_id)
@section('heading', 'Interview Details')
@section('subheading', $interview->interview_id)

@section('content')
    @php
        use Illuminate\Support\Str;

        $app = $interview->application;
        $candidate = $app?->candidate;
        $job = $app?->job;
        $company = $job?->company;
        $candidateName = $candidate?->user?->name;
        $isToday = (bool) $interview->interview_date?->isToday();
        $companyLocation = $company?->location ?: trim(($company?->city ?? '').' '.($company?->country ?? ''));

        $initials = fn (?string $name): string => $name
            ? Str::of($name)->squish()->explode(' ')->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('')
            : '?';
    @endphp

    <style>
        .iw {
            --w-blue: #1d4ed8;
            --w-blue-dark: #1e3a8a;
            --w-ink: #0f172a;
            --w-text: #334155;
            --w-muted: #64748b;
            --w-line: #e5e9f0;
            --w-soft: #f6f8fb;
            color: var(--w-text);
            font-variant-numeric: tabular-nums;
        }

        .iw a { text-decoration: none; }

        .iw .back { display: inline-flex; align-items: center; gap: .4rem; margin-bottom: 1rem; font-size: .85rem; font-weight: 600; color: var(--w-muted); }
        .iw .back:hover { color: var(--w-blue); }

        /* ---------- Panels ---------- */
        .iw .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--w-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); overflow: hidden; }
        .iw .panel-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.05rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .iw .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--w-ink); }
        .iw .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--w-muted); }
        .iw .panel-body { padding: 1.35rem; }
        .iw .panel-body.flush { padding: 0; }
        .iw .empty-note { padding: 1.5rem 1.35rem; text-align: center; font-size: .86rem; color: var(--w-muted); }
        .iw .muted { font-weight: 500; color: #94a3b8; }

        /* ---------- Hero ---------- */
        .iw .hero { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1.25rem; padding: 1.35rem 1.5rem; }
        .iw .hero-main { display: flex; align-items: center; gap: 1.1rem; min-width: 0; }

        .iw .date-tile { flex: none; width: 4.4rem; padding: .5rem 0; text-align: center; border: 1px solid var(--w-line); border-radius: .9rem; background: var(--w-soft); line-height: 1.1; }
        .iw .date-tile .m { font-size: .76rem; font-weight: 700; color: var(--w-muted); }
        .iw .date-tile .d { font-size: 1.8rem; font-weight: 800; letter-spacing: -.03em; color: var(--w-ink); }
        .iw .date-tile .w { font-size: .72rem; font-weight: 600; color: var(--w-muted); }
        .iw .date-tile.today { border-color: #bcd0fb; background: #eff4ff; }
        .iw .date-tile.today .m,
        .iw .date-tile.today .d,
        .iw .date-tile.today .w { color: var(--w-blue); }

        .iw .hero-badges { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin-bottom: .45rem; }
        .iw .hero-title { margin: 0 0 .2rem; font-size: 1.35rem; font-weight: 800; letter-spacing: -.025em; color: var(--w-ink); }
        .iw .hero-meta { display: flex; flex-wrap: wrap; gap: .2rem 1.1rem; font-size: .84rem; color: var(--w-muted); }
        .iw .hero-meta i { margin-right: .3rem; }
        .iw .rel { padding: .02rem .5rem; border-radius: 999px; background: #eef2f7; color: #475569; font-size: .74rem; font-weight: 700; }
        .iw .batch-tag { display: inline-flex; align-items: center; gap: .3rem; padding: .12rem .6rem; border: 1px solid var(--w-line); border-radius: 999px; background: var(--w-soft); font-size: .76rem; font-weight: 700; color: var(--w-text); }

        .iw .hero-actions { display: flex; flex-wrap: wrap; gap: .5rem; }

        .iw .btn-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.5rem; padding: 0 1.05rem; border: 1px solid var(--w-line); border-radius: .65rem; background: #fff; color: var(--w-text); font-size: .86rem; font-weight: 700; white-space: nowrap; transition: background-color .15s, border-color .15s, color .15s; }
        .iw .btn-x:hover { background: var(--w-soft); border-color: #d3dbe6; color: var(--w-ink); }
        .iw .btn-x.primary { border-color: var(--w-blue); background: var(--w-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .iw .btn-x.primary:hover { background: var(--w-blue-dark); border-color: var(--w-blue-dark); color: #fff; }
        .iw .btn-x.warn { color: #b45309; }
        .iw .btn-x.warn:hover { background: #fffbeb; border-color: #fcd9a0; color: #92400e; }
        .iw .btn-x.danger { color: #b91c1c; }
        .iw .btn-x.danger:hover { background: #fef2f2; border-color: #fcd5d5; color: #991b1b; }
        .iw .btn-x.block { width: 100%; }
        .iw .btn-x.sm { height: 2.2rem; padding: 0 .9rem; font-size: .82rem; }

        /* ---------- Facts ---------- */
        .iw .facts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.15rem 1.75rem; margin: 0; }
        .iw .fact dt { margin-bottom: .15rem; font-size: .74rem; font-weight: 600; color: var(--w-muted); }
        .iw .fact dd { margin: 0; font-size: .88rem; font-weight: 600; color: var(--w-ink); word-break: break-word; }
        .iw .fact dd small { font-weight: 500; color: var(--w-muted); }
        .iw .fact.wide { grid-column: 1 / -1; }
        .iw .join { display: inline-flex; align-items: center; gap: .45rem; padding: .35rem .8rem; border-radius: .55rem; background: #eff4ff; color: var(--w-blue); font-size: .84rem; font-weight: 700; }
        .iw .join:hover { background: #dbe6ff; }
        .iw .link-url { display: block; margin-top: .3rem; font-size: .76rem; font-weight: 500; color: var(--w-muted); }

        .iw .prose { margin: 0; font-size: .9rem; line-height: 1.7; white-space: pre-wrap; }

        /* ---------- Tables ---------- */
        .iw .wtable { width: 100%; margin: 0; border-collapse: collapse; }
        .iw .wtable th { padding: .65rem 1.35rem; background: var(--w-soft); border-bottom: 1px solid var(--w-line); font-size: .76rem; font-weight: 600; color: var(--w-muted); white-space: nowrap; }
        .iw .wtable td { padding: .85rem 1.35rem; font-size: .85rem; vertical-align: top; border-bottom: 1px solid #eef1f6; }
        .iw .wtable tbody tr:last-child td { border-bottom: 0; }
        .iw .strong { font-weight: 600; color: var(--w-ink); }
        .iw .sub { display: block; font-size: .76rem; line-height: 1.45; color: var(--w-muted); }
        .iw .sub.err { color: #b91c1c; }
        .iw .code { padding: .1rem .45rem; border-radius: .4rem; background: #eef2f7; color: #334155; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .76rem; font-weight: 600; }

        .iw details.meta summary { display: inline-flex; align-items: center; gap: .3rem; font-size: .78rem; font-weight: 700; color: var(--w-blue); cursor: pointer; list-style: none; user-select: none; }
        .iw details.meta summary::-webkit-details-marker { display: none; }
        .iw details.meta pre { max-width: 26rem; max-height: 12rem; overflow: auto; margin: .5rem 0 0; padding: .65rem .8rem; border-radius: .6rem; background: var(--w-soft); border: 1px solid #eef1f6; font-size: .74rem; white-space: pre-wrap; color: #334155; }

        /* ---------- Side lists ---------- */
        .iw .kv { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; padding: .75rem 1.35rem; border-top: 1px solid #eef1f6; font-size: .84rem; }
        .iw .kv:first-child { border-top: 0; }
        .iw .kv .k { flex: none; color: var(--w-muted); }
        .iw .kv .v { min-width: 0; font-weight: 600; text-align: right; color: var(--w-ink); word-break: break-word; }

        .iw .person { display: flex; align-items: center; gap: .85rem; padding: 1.15rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .iw .avatar { flex: none; width: 2.7rem; height: 2.7rem; display: grid; place-items: center; border-radius: 50%; background: linear-gradient(135deg, #e3ebff, #c9d9fb); color: var(--w-blue-dark); font-size: .9rem; font-weight: 800; }
        .iw .person-name { font-size: .95rem; font-weight: 700; color: var(--w-ink); }
        .iw .panel-foot { padding: 1rem 1.35rem; border-top: 1px solid #eef1f6; }

        /* ---------- Status actions ---------- */
        .iw .set-label { margin-bottom: .6rem; font-size: .78rem; font-weight: 600; color: var(--w-muted); }
        .iw .status-grid { display: flex; flex-wrap: wrap; gap: .5rem; }
        .iw .status-grid form { margin: 0; }

        .iw .status-btn { display: inline-flex; align-items: center; padding: .38rem .85rem; border: 1px solid var(--w-line); border-radius: 999px; background: #fff; font-size: .82rem; font-weight: 700; color: var(--w-text); transition: background-color .15s, border-color .15s, color .15s; }
        .iw .status-btn:hover { border-color: #b7c9f5; background: #eff4ff; color: var(--w-blue-dark); }

        .iw .action-stack { display: grid; gap: .6rem; margin-top: 1.1rem; padding-top: 1.1rem; border-top: 1px solid #eef1f6; }
        .iw .action-stack form { margin: 0; }

        .iw .back:focus-visible,
        .iw .btn-x:focus-visible,
        .iw .status-btn:focus-visible,
        .iw .join:focus-visible,
        .iw details.meta summary:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        @media (max-width: 575.98px) { .iw .facts { grid-template-columns: 1fr; } }
        @media (prefers-reduced-motion: reduce) { .iw * { transition: none !important; } }
    </style>

    <div class="iw">
        <a class="back" href="{{ route('admin.interviews.index') }}"><i class="bi bi-arrow-left"></i> Back to interviews</a>

        {{-- ============ Hero ============ --}}
        <section class="panel">
            <div class="hero">
                <div class="hero-main">
                    <div class="date-tile {{ $isToday ? 'today' : '' }}" aria-hidden="true">
                        <div class="m">{{ $interview->interview_date?->format('M') }}</div>
                        <div class="d">{{ $interview->interview_date?->format('j') }}</div>
                        <div class="w">{{ $interview->interview_date?->format('D') }}</div>
                    </div>

                    <div style="min-width:0">
                        <div class="hero-badges">
                            <x-admin.badge :status="$interview->status?->value" :value="$interview->status?->label()" />
                            <x-admin.badge :status="$interview->type?->value" :value="$interview->type?->label()" tone="info" />
                            @if ($interview->batch_id)
                                <span class="batch-tag"><i class="bi bi-collection"></i>Batch {{ $interview->batch_id }}</span>
                            @endif
                        </div>

                        <h2 class="hero-title">{{ $interview->interview_id }}</h2>

                        <div class="hero-meta">
                            <span><i class="bi bi-clock"></i>{{ $interview->interview_time }} &middot; {{ $interview->duration_minutes }} min</span>
                            @if ($candidateName)
                                <span><i class="bi bi-person"></i>{{ $candidateName }}</span>
                            @endif
                            @if ($job)
                                <span><i class="bi bi-briefcase"></i>{{ $job->title }}</span>
                            @endif
                            @if ($interview->starts_at)
                                <span class="rel">{{ $interview->starts_at->diffForHumans() }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="hero-actions">
                    <a class="btn-x" href="{{ route('admin.interviews.history', $interview) }}"><i class="bi bi-clock-history"></i> History</a>
                    <a class="btn-x warn" href="{{ route('admin.interviews.reschedule', $interview) }}"><i class="bi bi-calendar-event"></i> Reschedule</a>
                    <a class="btn-x primary" href="{{ route('admin.interviews.edit', $interview) }}"><i class="bi bi-pencil"></i> Edit</a>
                </div>
            </div>
        </section>

        <div class="row g-3">
            {{-- =================== Main column =================== --}}
            <div class="col-lg-8">
                {{-- Information --}}
                <section class="panel">
                    <header class="panel-head"><h2 class="panel-title">Interview information</h2></header>

                    <div class="panel-body">
                        <dl class="facts">
                            <div class="fact"><dt>Interview ID</dt><dd>{{ $interview->interview_id }} <small>(DB #{{ $interview->id }})</small></dd></div>
                            <div class="fact"><dt>Status</dt><dd><x-admin.badge :status="$interview->status?->value" :value="$interview->status?->label()" /></dd></div>

                            <div class="fact wide"><dt>Date</dt><dd>{{ $interview->interview_date?->format('l, F j, Y') }}</dd></div>

                            <div class="fact"><dt>Time</dt><dd>{{ $interview->interview_time }}</dd></div>
                            <div class="fact"><dt>Duration</dt><dd>{{ $interview->duration_minutes }} minutes</dd></div>

                            <div class="fact"><dt>Starts at</dt><dd class="{{ $interview->starts_at ? '' : 'muted' }}">{{ $interview->starts_at?->format('M j, Y g:i A') ?: '—' }}</dd></div>
                            <div class="fact"><dt>Ends at</dt><dd class="{{ $interview->ends_at ? '' : 'muted' }}">{{ $interview->ends_at?->format('M j, Y g:i A') ?: '—' }}</dd></div>

                            <div class="fact"><dt>Type</dt><dd>{{ $interview->type?->label() ?: '—' }}</dd></div>
                            <div class="fact"><dt>Location</dt><dd class="{{ $interview->location ? '' : 'muted' }}">{{ $interview->location ?: '—' }}</dd></div>

                            <div class="fact wide">
                                <dt>Meeting link</dt>
                                <dd>
                                    @if ($interview->meeting_link)
                                        <a class="join" href="{{ $interview->meeting_link }}" target="_blank" rel="noopener"><i class="bi bi-camera-video"></i> Join meeting</a>
                                        <span class="link-url">{{ $interview->meeting_link }}</span>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </dd>
                            </div>

                            <div class="fact"><dt>Created by</dt><dd class="{{ $interview->creator?->name ? '' : 'muted' }}">{{ $interview->creator?->name ?: '—' }}</dd></div>
                            <div class="fact"><dt>Created at</dt><dd>{{ $interview->created_at?->format('M j, Y g:i A') }}</dd></div>
                            <div class="fact"><dt>Updated at</dt><dd>{{ $interview->updated_at?->format('M j, Y g:i A') }}</dd></div>
                        </dl>
                    </div>
                </section>

                {{-- Instructions + notes --}}
                <div class="row g-3">
                    <div class="col-xl-6">
                        <section class="panel h-100">
                            <header class="panel-head"><h2 class="panel-title">Instructions</h2></header>
                            @if ($interview->instructions)
                                <div class="panel-body"><p class="prose">{{ $interview->instructions }}</p></div>
                            @else
                                <div class="empty-note">No instructions provided.</div>
                            @endif
                        </section>
                    </div>

                    <div class="col-xl-6">
                        <section class="panel h-100">
                            <header class="panel-head"><h2 class="panel-title">Notes</h2></header>
                            @if ($interview->notes)
                                <div class="panel-body"><p class="prose">{{ $interview->notes }}</p></div>
                            @else
                                <div class="empty-note">No notes provided.</div>
                            @endif
                        </section>
                    </div>
                </div>

                {{-- Invitation history --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Invitation history</h2>
                            <p class="panel-sub">Emails logged for this interview</p>
                        </div>
                    </header>

                    @if ($emailLogs->isNotEmpty())
                        <div class="table-responsive">
                            <table class="wtable">
                                <thead>
                                    <tr>
                                        <th>Email</th>
                                        <th class="d-none d-md-table-cell">Template</th>
                                        <th>Status</th>
                                        <th class="d-none d-md-table-cell">Attempts</th>
                                        <th>Sent at</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($emailLogs as $log)
                                        <tr>
                                            <td style="min-width: 14rem">
                                                <span class="strong d-block">{{ $log->to_email }}</span>
                                                <span class="sub">{{ $log->subject }}</span>
                                                <span class="sub">Log #{{ $log->id }}</span>
                                                @if ($log->error_message)
                                                    <span class="sub err">{{ Str::limit($log->error_message, 80) }}</span>
                                                @endif
                                            </td>
                                            <td class="d-none d-md-table-cell"><span class="code">{{ $log->template_key }}</span></td>
                                            <td><x-admin.badge :status="$log->status" /></td>
                                            <td class="d-none d-md-table-cell">{{ $log->attempts }}</td>
                                            <td style="white-space: nowrap">{{ $log->sent_at?->format('M j, Y g:i A') ?: $log->created_at?->format('M j, Y g:i A') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="empty-note">No invitation emails logged for this interview.</div>
                    @endif
                </section>

                {{-- Audit history --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Audit history</h2>
                            <p class="panel-sub">Every change made to this interview</p>
                        </div>
                    </header>

                    @if ($auditLogs->isNotEmpty())
                        <div class="table-responsive">
                            <table class="wtable">
                                <thead>
                                    <tr>
                                        <th>Time</th>
                                        <th>User</th>
                                        <th>Action</th>
                                        <th>Description</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($auditLogs as $log)
                                        <tr>
                                            <td style="white-space: nowrap">{{ $log->created_at?->format('M j, Y g:i A') }}</td>
                                            <td>{{ $log->user?->name ?: 'System' }}</td>
                                            <td><span class="code">{{ $log->action }}</span></td>
                                            <td style="min-width: 14rem">
                                                {{ $log->description }}
                                                @if ($log->metadata)
                                                    <details class="meta mt-1">
                                                        <summary><i class="bi bi-braces"></i> Metadata</summary>
                                                        <pre>{{ json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                                    </details>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="empty-note">No audit logs found for this interview.</div>
                    @endif
                </section>
            </div>

            {{-- =================== Side column =================== --}}
            <div class="col-lg-4">
                {{-- Candidate --}}
                <section class="panel">
                    <header class="panel-head"><h2 class="panel-title">Candidate</h2></header>

                    @if ($candidate)
                        <div class="person">
                            <span class="avatar" aria-hidden="true">{{ $initials($candidateName) }}</span>
                            <div style="min-width:0">
                                <div class="person-name">{{ $candidateName }}</div>
                                <span class="sub">{{ $candidate->user?->email }}</span>
                            </div>
                        </div>

                        <div class="panel-body flush">
                            <div class="kv"><span class="k">Candidate ID</span><span class="v">{{ $candidate->candidate_id }}</span></div>
                            <div class="kv"><span class="k">Phone</span><span class="v">{{ $candidate->user?->phone ?: '—' }}</span></div>
                            <div class="kv"><span class="k">Location</span><span class="v">{{ $candidate->location ?: '—' }}</span></div>
                        </div>

                        <div class="panel-foot">
                            <a class="btn-x sm block" href="{{ route('admin.candidates.show', $candidate) }}"><i class="bi bi-person"></i> Open candidate profile</a>
                        </div>
                    @else
                        <div class="empty-note">Candidate unavailable.</div>
                    @endif
                </section>

                {{-- Application & job --}}
                <section class="panel">
                    <header class="panel-head"><h2 class="panel-title">Application &amp; Job</h2></header>

                    @if ($app)
                        <div class="panel-body flush">
                            <div class="kv"><span class="k">Application ID</span><span class="v">{{ $app->application_id }} <span class="muted">(#{{ $app->id }})</span></span></div>
                            <div class="kv"><span class="k">App status</span><span class="v">{{ $app->status?->label() }}</span></div>
                            <div class="kv"><span class="k">Job ID</span><span class="v">{{ $job?->job_id }} <span class="muted">(#{{ $job?->id }})</span></span></div>
                            <div class="kv"><span class="k">Job title</span><span class="v">{{ $job?->title }}</span></div>
                            <div class="kv"><span class="k">Job status</span><span class="v">{{ $job?->status?->label() }}</span></div>
                        </div>

                        <div class="panel-foot">
                            <a class="btn-x sm block" href="{{ route('admin.applications.show', $app) }}"><i class="bi bi-file-earmark-text"></i> Open application</a>
                        </div>
                    @else
                        <div class="empty-note">Application unavailable.</div>
                    @endif
                </section>

                {{-- Company --}}
                <section class="panel">
                    <header class="panel-head"><h2 class="panel-title">Company</h2></header>

                    @if ($company)
                        <div class="panel-body flush">
                            <div class="kv"><span class="k">Company</span><span class="v">{{ $company->name }}</span></div>
                            <div class="kv"><span class="k">Company ID</span><span class="v">{{ $company->company_id ?? ('#'.$company->id) }}</span></div>
                            <div class="kv"><span class="k">Email</span><span class="v">{{ $company->email ?: '—' }}</span></div>
                            <div class="kv"><span class="k">Phone</span><span class="v">{{ $company->phone ?: '—' }}</span></div>
                            <div class="kv"><span class="k">Location</span><span class="v">{{ $companyLocation ?: '—' }}</span></div>
                        </div>
                    @else
                        <div class="empty-note">Company information unavailable.</div>
                    @endif
                </section>

                {{-- Interviewer --}}
                <section class="panel">
                    <header class="panel-head"><h2 class="panel-title">Interviewer</h2></header>

                    <div class="panel-body flush">
                        <div class="kv">
                            <span class="k">User</span>
                            <span class="v">{{ $interview->interviewer?->name ?: '—' }}@if ($interview->interviewer_user_id) <span class="muted">(ID {{ $interview->interviewer_user_id }})</span>@endif</span>
                        </div>
                        <div class="kv"><span class="k">Name</span><span class="v">{{ $interview->interviewer_name ?: '—' }}</span></div>
                        <div class="kv"><span class="k">Email</span><span class="v">{{ $interview->interviewer_email ?: ($interview->interviewer?->email ?? '—') }}</span></div>
                        <div class="kv"><span class="k">IDs</span><span class="v">{{ ! empty($interview->interviewer_ids) ? implode(', ', $interview->interviewer_ids) : '—' }}</span></div>
                    </div>
                </section>

                {{-- Status actions --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Status actions</h2>
                            <p class="panel-sub">Update the status or follow up</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        <div class="set-label">Set status to</div>
                        <div class="status-grid">
                            @foreach ($statuses as $status)
                                @if ($status->value !== $interview->status?->value)
                                    <form method="POST" action="{{ route('admin.interviews.status', $interview) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $status->value }}">
                                        <button type="submit" class="status-btn">{{ $status->label() }}</button>
                                    </form>
                                @endif
                            @endforeach
                        </div>

                        <div class="action-stack">
                            <form method="POST" action="{{ route('admin.interviews.resend', $interview) }}">
                                @csrf
                                <button type="submit" class="btn-x primary block"><i class="bi bi-send"></i> Resend invitation</button>
                            </form>

                            <form method="POST" action="{{ route('admin.interviews.destroy', $interview) }}" data-confirm="Delete this interview? This cannot be undone.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-x danger block"><i class="bi bi-trash"></i> Delete interview</button>
                            </form>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection