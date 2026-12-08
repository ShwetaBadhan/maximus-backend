@extends('admin.layouts.master')

@section('title', 'Email Log #'.$log->id)
@section('heading', 'Email Log #'.$log->id)
@section('subheading', 'Complete delivery details for this email')

@section('content')
    @php
        $application = $log->application ?? ($log->related instanceof \App\Models\Application ? $log->related : null);
        $interview = $log->related instanceof \App\Models\Interview
            ? $log->related
            : $application?->interviews->sortByDesc('interview_date')->first();
        
        $statusClass = match($log->status) {
            'sent' => 'success',
            'queued' => 'info',
            'failed' => 'danger',
            default => 'secondary'
        };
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
            --f-warning: #d97706;
            color: var(--f-text);
        }
        .pf a { text-decoration: none; }
        .pf .back { display: inline-flex; align-items: center; gap: .4rem; margin-bottom: 1rem; font-size: .85rem; font-weight: 600; color: var(--f-muted); }
        .pf .back:hover { color: var(--f-blue); }

        /* Panels */
        .pf .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .pf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .pf .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
        .pf .panel-icon.danger { background: #fee2e2; color: #991b1b; }
        .pf .panel-icon.warning { background: #fef3c7; color: #92400e; }
        .pf .panel-icon.green { background: #ecfccb; color: #3f6212; }
        .pf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .pf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .pf .panel-body { padding: 1.35rem; }

        /* Key-Value List */
        .pf .kv { margin: 0; padding: 0; }
        .pf .kv-row { display: grid; grid-template-columns: 9rem 1fr; gap: 1rem; padding: .85rem 0; border-top: 1px solid #f1f4f8; align-items: flex-start; }
        .pf .kv-row:first-child { border-top: 0; padding-top: 0; }
        .pf .kv-row:last-child { padding-bottom: 0; }
        .pf .kv-key { font-size: .82rem; font-weight: 600; color: var(--f-muted); }
        .pf .kv-val { font-size: .9rem; color: var(--f-ink); word-break: break-word; }
        .pf .kv-val code { padding: .15rem .45rem; border-radius: .35rem; background: var(--f-soft); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .82rem; color: var(--f-ink); font-weight: 600; }
        .pf .kv-val a { color: var(--f-blue); font-weight: 600; }
        .pf .kv-val a:hover { color: var(--f-blue-dark); }

        /* Meta Block */
        .pf .meta-block { margin: 0; padding: 1rem 1.1rem; border-radius: .7rem; background: var(--f-soft); border: 1px solid var(--f-line); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .85rem; line-height: 1.6; color: var(--f-ink); white-space: pre-wrap; word-break: break-word; max-height: 28rem; overflow: auto; }

        /* Error Alert */
        .pf .alert-error { padding: 1rem 1.1rem; border-radius: .7rem; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: .88rem; line-height: 1.5; }
        .pf .alert-error .bi { margin-right: .5rem; }

        /* Info Box */
        .pf .info-box { padding: .85rem 1rem; border-radius: .7rem; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: .84rem; line-height: 1.5; margin-bottom: 1rem; }
        .pf .info-box .bi { margin-right: .4rem; }

        /* Badges */
        .pf .badge-x { display: inline-flex; align-items: center; gap: .3rem; padding: .2rem .55rem; border-radius: .45rem; font-size: .76rem; font-weight: 700; }
        .pf .badge-x.success { background: #ecfccb; color: #3f6212; }
        .pf .badge-x.warning { background: #fef3c7; color: #92400e; }
        .pf .badge-x.danger { background: #fee2e2; color: #991b1b; }
        .pf .badge-x.secondary { background: #f1f5f9; color: #475569; }
        .pf .badge-x.info { background: #e3ebff; color: var(--f-blue-dark); }

        /* Forms */
        .pf .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); display: block; }
        .pf .form-control { width: 100%; min-height: 2.8rem; padding: .5rem .9rem; border-radius: .7rem; border: 1px solid var(--f-line); background-color: var(--f-soft); font-size: .9rem; color: var(--f-ink); transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .pf .form-control:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); outline: none; }
        .pf .form-text { font-size: .8rem; color: var(--f-muted); margin-top: .3rem; }

        /* Buttons */
        .pf .btn-primary-x, .pf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.3rem; border-radius: .65rem; font-size: .9rem; font-weight: 700; transition: all .15s; border: 0; cursor: pointer; }
        .pf .btn-primary-x { background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .pf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .pf .btn-primary-x.warning { background: var(--f-warning); box-shadow: 0 10px 20px -12px rgba(217, 119, 6, .75); }
        .pf .btn-primary-x.warning:hover { background: #b45309; color: #fff; }
        .pf .btn-ghost-x { border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .pf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }

        .pf .back:focus-visible, .pf .btn-primary-x:focus-visible, .pf .btn-ghost-x:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }
        @media (prefers-reduced-motion: reduce) { .pf * { transition: none !important; } }
    </style>

    <div class="pf">
        <a class="back" href="{{ route('admin.email-logs.index') }}"><i class="bi bi-arrow-left"></i> Back to logs</a>

        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
                <div class="text-secondary">@yield('subheading')</div>
            </div>
        </div>

        <div class="row g-3">
            {{-- =================== Left Column =================== --}}
            <div class="col-lg-8">
                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-envelope"></i></span>
                        <div>
                            <h2 class="panel-title">Message</h2>
                            <p class="panel-sub">Subject, template and rendered content</p>
                        </div>
                    </header>
                    <div class="panel-body">
                        <dl class="kv">
                            <div class="kv-row">
                                <dt class="kv-key">Subject</dt>
                                <dd class="kv-val" style="font-weight: 600; color: var(--f-ink);">{{ $log->subject ?: 'No subject' }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">Template</dt>
                                <dd class="kv-val"><code>{{ $log->template_key }}</code></dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">Email type</dt>
                                <dd class="kv-val">{{ $log->email_type ?: '—' }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">Status</dt>
                                <dd class="kv-val"><span class="badge-x {{ $statusClass }}">{{ ucfirst((string) $log->status) }}</span></dd>
                            </div>
                        </dl>

                        <div class="mt-4">
                            <div class="kv-key mb-2">Message</div>
                            <div class="meta-block">{{ $log->message ?: 'No message recorded.' }}</div>
                        </div>
                    </div>
                </section>

                @if ($log->error_message)
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon danger"><i class="bi bi-exclamation-triangle"></i></span>
                            <div>
                                <h2 class="panel-title" style="color: var(--f-danger);">Delivery error</h2>
                            </div>
                        </header>
                        <div class="panel-body">
                            <div class="alert-error">
                                <i class="bi bi-exclamation-circle-fill"></i>
                                {{ $log->error_message }}
                            </div>
                        </div>
                    </section>
                @endif

                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon green"><i class="bi bi-link-45deg"></i></span>
                        <div>
                            <h2 class="panel-title">Related records</h2>
                            <p class="panel-sub">Candidate, application and interview context</p>
                        </div>
                    </header>
                    <div class="panel-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="kv-key mb-1">Candidate</div>
                                @if ($log->candidate)
                                    <div style="font-weight: 600; color: var(--f-ink);">
                                        <a href="{{ route('admin.candidates.show', $log->candidate) }}">{{ $log->candidate->user?->name ?? $log->candidate->candidate_id }}</a>
                                    </div>
                                    <div class="text-secondary" style="font-size: .84rem; color: var(--f-muted);">
                                        {{ $log->candidate->candidate_id }} · {{ $log->candidate->user?->email }}
                                    </div>
                                @else
                                    <div class="text-secondary" style="color: var(--f-muted);">—</div>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <div class="kv-key mb-1">Application</div>
                                @if ($application)
                                    <div style="font-weight: 600; color: var(--f-ink);">
                                        <a href="{{ route('admin.applications.show', $application) }}">{{ $application->application_id }}</a>
                                    </div>
                                    <div class="text-secondary" style="font-size: .84rem; color: var(--f-muted);">{{ $application->job?->title ?? 'Unknown job' }}</div>
                                @else
                                    <div class="text-secondary" style="color: var(--f-muted);">—</div>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <div class="kv-key mb-1">Related record</div>
                                <div style="font-size: .9rem; color: var(--f-ink);">
                                    {{ filled($log->related_type) ? class_basename((string) $log->related_type).' #'.$log->related_id : '—' }}
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="kv-key mb-1">Interview</div>
                                @if ($interview)
                                    <div style="font-weight: 600; color: var(--f-ink);">{{ $interview->interview_id }}</div>
                                    <div class="text-secondary" style="font-size: .84rem; color: var(--f-muted);">
                                        {{ $interview->interview_date?->format('M j, Y') ?? '—' }}
                                        @if ($interview->interview_time) · {{ $interview->interview_time }} @endif
                                        @if ($interview->type) · {{ $interview->type->label() }} @endif
                                    </div>
                                    @if ($interview->location || $interview->meeting_link)
                                        <div class="text-secondary" style="font-size: .84rem; color: var(--f-muted);">{{ $interview->location ?: $interview->meeting_link }}</div>
                                    @endif
                                    @if ($interview->interviewer_name)
                                        <div class="text-secondary" style="font-size: .84rem; color: var(--f-muted);">Interviewer: {{ $interview->interviewer_name }}</div>
                                    @endif
                                    @if ($interview->notes)
                                        <div class="mt-2" style="font-size: .86rem; white-space: pre-wrap; color: var(--f-text);">{{ $interview->notes }}</div>
                                    @endif
                                @else
                                    <div class="text-secondary" style="color: var(--f-muted);">—</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- =================== Right Column =================== --}}
            <div class="col-lg-4">
                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-clock-history"></i></span>
                        <div>
                            <h2 class="panel-title">Delivery details</h2>
                        </div>
                    </header>
                    <div class="panel-body">
                        <dl class="kv">
                            <div class="kv-row">
                                <dt class="kv-key">Recipient</dt>
                                <dd class="kv-val" style="word-break: break-all;">{{ $log->to_email }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">User</dt>
                                <dd class="kv-val">{{ $log->user?->name ?? '—' }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">Sender</dt>
                                <dd class="kv-val">{{ $log->sender?->name ?? '—' }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">Attempts</dt>
                                <dd class="kv-val"><span class="badge-x info">{{ $log->attempts }}</span></dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">Queued</dt>
                                <dd class="kv-val">{{ $log->created_at?->format('M j, Y H:i') ?? '—' }}</dd>
                            </div>
                            <div class="kv-row">
                                <dt class="kv-key">Sent</dt>
                                <dd class="kv-val">{{ $log->sent_at?->format('M j, Y H:i') ?? '—' }}</dd>
                            </div>
                        </dl>
                    </div>
                </section>

                @if (auth()->user()?->can('email_logs.send'))
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon warning"><i class="bi bi-send"></i></span>
                            <div>
                                <h2 class="panel-title">Resend email</h2>
                                <p class="panel-sub">Creates a new queued email; the original schedule is unchanged</p>
                            </div>
                        </header>
                        <div class="panel-body">
                            <form method="POST" action="{{ route('admin.email-logs.resend', $log) }}" onsubmit="return confirm('Queue a resend of this email?');">
                                @csrf
                                <div class="info-box">
                                    <i class="bi bi-info-circle-fill"></i>
                                    Change the address below to resend to someone else.
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="resend-email">Recipient email</label>
                                    <input class="form-control" id="resend-email" name="email" type="email" value="{{ old('email', $log->to_email) }}" required>
                                </div>
                                <button class="btn-primary-x warning" type="submit" style="width: 100%;"><i class="bi bi-send"></i> Resend email</button>
                            </form>
                        </div>
                    </section>
                @endif
            </div>
        </div>
    </div>
@endsection