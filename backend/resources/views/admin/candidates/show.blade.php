@extends('admin.layouts.master')

@section('title', $candidate->user?->name ?? 'Candidate')
@section('heading', $candidate->user?->name ?? 'Candidate')
@section('subheading', $candidate->candidate_id.' · '.($candidate->headline ?: 'Candidate profile'))

@section('content')
    @php
        use Illuminate\Support\Js;
        use Illuminate\Support\Str;

        $name = $candidate->user?->name;
        $completion = max(0, min(100, (float) $candidate->profile_completion));
        $canManage = auth()->user()?->canAny(['candidates.edit', 'candidates.manage']);
        $canDelete = auth()->user()?->canAny(['candidates.delete', 'candidates.manage']);
        $canNotes = auth()->user()?->canAny(['candidates.notes', 'candidates.manage']);
        $cvAccept = implode(',', array_map(fn ($mime) => '.'.$mime, config('maximus.cv.mimes', [])));
        $prefs = $candidate->jobPreferences;
        $notif = $candidate->notificationSetting;

        $initials = fn (?string $value): string => $value
            ? Str::of($value)->squish()->explode(' ')->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('')
            : '?';
    @endphp

    <style>
        .cp {
            --p-blue: #1d4ed8;
            --p-blue-dark: #1e3a8a;
            --p-green: #65a30d;
            --p-ink: #0f172a;
            --p-text: #334155;
            --p-muted: #64748b;
            --p-line: #e5e9f0;
            --p-soft: #f6f8fb;
            color: var(--p-text);
            font-variant-numeric: tabular-nums;
        }

        .cp a { text-decoration: none; }

        .cp .back { display: inline-flex; align-items: center; gap: .4rem; margin-bottom: 1rem; font-size: .85rem; font-weight: 600; color: var(--p-muted); }
        .cp .back:hover { color: var(--p-blue); }

        /* ---------- Panels ---------- */
        .cp .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--p-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); overflow: hidden; }
        .cp .panel-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.05rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .cp .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--p-ink); }
        .cp .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--p-muted); }
        .cp .panel-body { padding: 1.35rem; }
        .cp .panel-body.flush { padding: 0; }
        .cp .empty-pad { padding: 1.25rem; }

        /* ---------- Hero ---------- */
        .cp .hero-banner { position: relative; height: 6.5rem; background: radial-gradient(520px 200px at 100% 0%, rgba(37, 99, 235, .6), transparent 65%), linear-gradient(135deg, #0b1e5b, #1e3a8a); }
        .cp .hero-banner::after { content: ""; position: absolute; inset: 0; background-image: linear-gradient(rgba(255, 255, 255, .05) 1px, transparent 1px), linear-gradient(90deg, rgba(255, 255, 255, .05) 1px, transparent 1px); background-size: 36px 36px; -webkit-mask-image: linear-gradient(to right, transparent, #000 80%); mask-image: linear-gradient(to right, transparent, #000 80%); }

        .cp .hero-main { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; padding: 0 1.5rem 1.35rem; }
        .cp .hero-id { display: flex; align-items: flex-end; gap: 1.1rem; min-width: 0; }

        .cp .hero-avatar { flex: none; width: 5.5rem; height: 5.5rem; margin-top: -2.75rem; border: 4px solid #fff; border-radius: 50%; box-shadow: 0 8px 20px -10px rgba(15, 23, 42, .45); position: relative; z-index: 1; object-fit: cover; background: #fff; }
        .cp .hero-avatar.fallback { display: grid; place-items: center; background: linear-gradient(135deg, #e3ebff, #c9d9fb); color: var(--p-blue-dark); font-size: 1.6rem; font-weight: 800; }

        .cp .hero-name { margin: 0 0 .25rem; font-size: 1.5rem; font-weight: 800; letter-spacing: -.025em; line-height: 1.2; color: var(--p-ink); }
        .cp .hero-line { display: flex; flex-wrap: wrap; gap: .15rem 1.1rem; font-size: .84rem; color: var(--p-muted); }
        .cp .hero-line i { margin-right: .3rem; }
        .cp .hero-badges { display: flex; flex-wrap: wrap; gap: .45rem; margin-top: .6rem; }

        .cp .hero-actions { display: flex; flex-wrap: wrap; gap: .5rem; }
        .cp .hero-actions form { margin: 0; }

        .cp .btn-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.5rem; padding: 0 1.05rem; border: 1px solid var(--p-line); border-radius: .65rem; background: #fff; color: var(--p-text); font-size: .86rem; font-weight: 700; white-space: nowrap; transition: background-color .15s, border-color .15s, color .15s; }
        .cp .btn-x:hover { background: var(--p-soft); border-color: #d3dbe6; color: var(--p-ink); }
        .cp .btn-x.primary { border-color: var(--p-blue); background: var(--p-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .cp .btn-x.primary:hover { background: var(--p-blue-dark); border-color: var(--p-blue-dark); color: #fff; }
        .cp .btn-x.warn { color: #b45309; }
        .cp .btn-x.warn:hover { background: #fffbeb; border-color: #fcd9a0; color: #92400e; }
        .cp .btn-x.success { color: #3f6212; }
        .cp .btn-x.success:hover { background: #f4fbe4; border-color: #d3eaa5; }
        .cp .btn-x.danger { color: #b91c1c; }
        .cp .btn-x.danger:hover { background: #fef2f2; border-color: #fcd5d5; color: #991b1b; }
        .cp .btn-x.block { width: 100%; }
        .cp .btn-x.sm { height: 2.2rem; padding: 0 .9rem; font-size: .82rem; }

        /* ---------- Stats ---------- */
        .cp .stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); border-top: 1px solid #eef1f6; }
        .cp .stat { display: flex; align-items: center; gap: .85rem; padding: 1rem 1.4rem; min-width: 0; }
        .cp .stat + .stat { border-left: 1px solid #eef1f6; }
        .cp .stat-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--p-blue); font-size: 1.05rem; }
        .cp .stat:nth-child(2) .stat-icon { background: #ecfccb; color: #4d7c0f; }
        .cp .stat:nth-child(3) .stat-icon { background: #e0f2fe; color: #0369a1; }
        .cp .stat:nth-child(4) .stat-icon { background: #fef3c7; color: #b45309; }
        .cp .stat-value { font-size: 1.2rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.1; color: var(--p-ink); }
        .cp .stat-label { font-size: .76rem; color: var(--p-muted); }

        @media (max-width: 991.98px) {
            .cp .stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .cp .stat:nth-child(3) { border-left: 0; }
            .cp .stat:nth-child(n+3) { border-top: 1px solid #eef1f6; }
        }

        @media (max-width: 575.98px) {
            .cp .hero-id { flex-direction: column; align-items: flex-start; gap: .6rem; }
            .cp .stats { grid-template-columns: 1fr; }
            .cp .stat + .stat { border-left: 0; border-top: 1px solid #eef1f6; }
        }

        /* ---------- Content ---------- */
        .cp .prose { margin: 0; font-size: .92rem; line-height: 1.75; white-space: pre-wrap; }
        .cp .sub { display: block; font-size: .8rem; line-height: 1.5; color: var(--p-muted); }
        .cp .strong { font-weight: 600; color: var(--p-ink); }
        .cp .muted { font-weight: 500; color: #94a3b8; }

        .cp .timeline { list-style: none; margin: 0; padding: 0; }
        .cp .timeline li { position: relative; display: flex; gap: 1rem; padding-bottom: 1.4rem; }
        .cp .timeline li:last-child { padding-bottom: 0; }
        .cp .timeline li:not(:last-child)::before { content: ""; position: absolute; left: .45rem; top: 1.25rem; bottom: -.1rem; width: 2px; background: var(--p-line); }
        .cp .timeline .pin { flex: none; width: .95rem; height: .95rem; margin-top: .3rem; border: 3px solid #fff; border-radius: 50%; background: var(--p-blue); box-shadow: 0 0 0 1px #c7d6fb; position: relative; z-index: 1; }
        .cp .timeline li.is-current .pin { background: var(--p-green); box-shadow: 0 0 0 1px #c5e08a; }
        .cp .tl-top { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .25rem 1rem; }
        .cp .tl-title { font-size: .95rem; font-weight: 700; color: var(--p-ink); }
        .cp .tl-dates { font-size: .78rem; font-weight: 600; color: var(--p-muted); white-space: nowrap; }
        .cp .tl-dates .now { padding: .02rem .5rem; border-radius: 999px; background: #ecfccb; color: #3f6212; font-size: .72rem; font-weight: 700; }
        .cp .tl-desc { margin: .55rem 0 0; font-size: .86rem; line-height: 1.65; white-space: pre-wrap; }

        .cp .tags { display: flex; flex-wrap: wrap; gap: .4rem; }
        .cp .tag { display: inline-flex; align-items: center; gap: .4rem; padding: .25rem .7rem; border: 1px solid var(--p-line); border-radius: 999px; background: var(--p-soft); font-size: .8rem; font-weight: 600; color: var(--p-text); }
        .cp .tag small { font-size: .72rem; font-weight: 600; color: var(--p-muted); }

        .cp .cert { display: flex; gap: .85rem; padding: 1rem 1.35rem; border-top: 1px solid #eef1f6; }
        .cp .cert:first-child { border-top: 0; }
        .cp .cert-icon { flex: none; width: 2.2rem; height: 2.2rem; display: grid; place-items: center; border-radius: .6rem; background: #fef3c7; color: #b45309; font-size: 1rem; }

        /* ---------- Table ---------- */
        .cp .atable { width: 100%; margin: 0; border-collapse: collapse; }
        .cp .atable th { padding: .65rem 1.35rem; background: var(--p-soft); border-bottom: 1px solid var(--p-line); font-size: .76rem; font-weight: 600; color: var(--p-muted); white-space: nowrap; }
        .cp .atable td { padding: .85rem 1.35rem; font-size: .86rem; vertical-align: middle; border-bottom: 1px solid #eef1f6; }
        .cp .atable tbody tr:last-child td { border-bottom: 0; }
        .cp .atable tbody tr:hover { background: #fafbfe; }
        .cp a.app-id { font-weight: 700; color: var(--p-ink); }
        .cp a.app-id:hover { color: var(--p-blue); }

        .cp .icon-btn { width: 2.1rem; height: 2.1rem; display: inline-grid; place-items: center; border: 1px solid transparent; border-radius: .55rem; color: var(--p-muted); font-size: .95rem; transition: background-color .15s, color .15s, border-color .15s; }
        .cp .icon-btn:hover { background: #eff4ff; color: var(--p-blue); border-color: #d6e2ff; }

        /* ---------- Notes ---------- */
        .cp .note-form { padding: 1.25rem 1.35rem; border-bottom: 1px solid #eef1f6; background: var(--p-soft); }
        .cp .note { display: flex; gap: .85rem; padding: 1.05rem 1.35rem; border-top: 1px solid #eef1f6; }
        .cp .note:first-child { border-top: 0; }
        .cp .note-avatar { flex: none; width: 2.2rem; height: 2.2rem; display: grid; place-items: center; border-radius: 50%; background: #e3ebff; color: var(--p-blue-dark); font-size: .74rem; font-weight: 700; }
        .cp .note-who { font-size: .84rem; font-weight: 700; color: var(--p-ink); }
        .cp .note-when { margin-left: .4rem; font-size: .76rem; font-weight: 500; color: var(--p-muted); }
        .cp .note-text { margin: .2rem 0 0; font-size: .88rem; line-height: 1.6; white-space: pre-wrap; }
        .cp .note-del { border: 0; background: transparent; padding: 0; font-size: .76rem; font-weight: 700; color: #94a3b8; }
        .cp .note-del:hover { color: #b91c1c; }

        .cp .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--p-ink); }
        .cp .form-control { min-height: 2.6rem; border-radius: .65rem; border-color: var(--p-line); font-size: .9rem; transition: border-color .15s, box-shadow .15s; }
        .cp textarea.form-control { padding-top: .65rem; padding-bottom: .65rem; line-height: 1.55; }
        .cp .form-control:focus { border-color: var(--p-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); }
        .cp .err { margin-top: .35rem; font-size: .8rem; font-weight: 500; color: #dc2626; }

        /* ---------- Side lists ---------- */
        .cp .kv { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; padding: .75rem 1.35rem; border-top: 1px solid #eef1f6; font-size: .84rem; }
        .cp .kv:first-child { border-top: 0; }
        .cp .kv .k { flex: none; color: var(--p-muted); }
        .cp .kv .v { min-width: 0; font-weight: 600; text-align: right; color: var(--p-ink); word-break: break-word; }

        .cp .meter-row { padding: 1.15rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .cp .meter-top { display: flex; justify-content: space-between; margin-bottom: .45rem; font-size: .84rem; }
        .cp .meter-top b { color: var(--p-ink); }
        .cp .meter { height: 8px; border-radius: 999px; background: #e3e8f0; overflow: hidden; }
        .cp .meter span { display: block; height: 100%; border-radius: 999px; background: var(--p-blue); }
        .cp .meter span.low { background: #f59e0b; }
        .cp .meter span.high { background: var(--p-green); }

        .cp .file-card { display: flex; align-items: center; gap: .85rem; padding: .9rem 1rem; border: 1px solid var(--p-line); border-radius: .8rem; background: var(--p-soft); }
        .cp .file-icon { flex: none; width: 2.6rem; height: 2.6rem; display: grid; place-items: center; border-radius: .7rem; background: #e3ebff; color: var(--p-blue); font-size: 1.25rem; }
        .cp .file-name { font-size: .88rem; font-weight: 700; color: var(--p-ink); word-break: break-word; }

        .cp .drop { display: flex; align-items: center; gap: .75rem; padding: .8rem 1rem; border: 1.5px dashed #bcc9de; border-radius: .75rem; background: var(--p-soft); cursor: pointer; transition: border-color .15s, background-color .15s; }
        .cp .drop:hover { border-color: var(--p-blue); background: #eff4ff; }
        .cp .drop:focus-within { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; }
        .cp .drop .bi { font-size: 1.2rem; color: var(--p-blue); }
        .cp .drop .t { font-size: .84rem; font-weight: 700; color: var(--p-ink); }
        .cp .drop .s { font-size: .74rem; color: var(--p-muted); word-break: break-all; }
        .cp .drop input { position: absolute; width: 1px; height: 1px; opacity: 0; }
        .cp .side-avatar { display: block; width: 7rem; height: 7rem; margin: 0 auto 1rem; border-radius: 50%; border: 1px solid var(--p-line); object-fit: cover; }

        .cp .switch-state { display: inline-flex; align-items: center; gap: .4rem; padding: .12rem .6rem; border-radius: 999px; font-size: .76rem; font-weight: 700; }
        .cp .switch-state::before { content: ""; width: .45rem; height: .45rem; border-radius: 50%; background: currentColor; }
        .cp .switch-state.on { background: #ecfccb; color: #3f6212; }
        .cp .switch-state.off { background: #eef2f7; color: #64748b; }

        .cp .back:focus-visible,
        .cp .btn-x:focus-visible,
        .cp .icon-btn:focus-visible,
        .cp .note-del:focus-visible,
        .cp a.app-id:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        @media (prefers-reduced-motion: reduce) { .cp * { transition: none !important; } }
    </style>

    <div class="cp">
        <a class="back" href="{{ route('admin.candidates.index') }}"><i class="bi bi-arrow-left"></i> Back to candidates</a>

        <x-admin.alert type="success" :message="session('success')" />

        {{-- ============ Hero ============ --}}
        <section class="panel">
            <div class="hero-banner" aria-hidden="true"></div>

            <div class="hero-main">
                <div class="hero-id">
                    @if ($candidate->avatarUrl())
                        <img alt="" class="hero-avatar" src="{{ $candidate->avatarUrl() }}" width="88" height="88">
                    @else
                        <span class="hero-avatar fallback" aria-hidden="true">{{ $initials($name) }}</span>
                    @endif

                    <div style="min-width:0" class="pt-3">
                        <h2 class="hero-name">{{ $name ?? 'Unknown candidate' }}</h2>
                        <div class="hero-line">
                            @if ($candidate->user?->email)<span><i class="bi bi-envelope"></i>{{ $candidate->user->email }}</span>@endif
                            @if ($candidate->user?->phone)<span><i class="bi bi-telephone"></i>{{ $candidate->user->phone }}</span>@endif
                            <span><i class="bi bi-hash"></i>{{ $candidate->candidate_id }}@if ($candidate->professionalCategory) &middot; {{ $candidate->professionalCategory->name }}@endif</span>
                        </div>

                        <div class="hero-badges">
                            @if ($candidate->archived_at)
                                <x-admin.badge status="archived" />
                            @elseif ($candidate->user?->isSuspended())
                                <x-admin.badge value="Suspended" tone="danger" />
                            @else
                                <x-admin.badge status="active" />
                            @endif

                            @if ($candidate->hasCv())
                                <x-admin.badge value="CV uploaded" tone="success" />
                            @else
                                <x-admin.badge value="No CV" tone="secondary" />
                            @endif

                            <x-admin.badge :value="number_format($completion, 0).'% complete'" tone="primary" />
                        </div>
                    </div>
                </div>

                <div class="hero-actions">
                    @if ($candidate->hasCv())
                        <a class="btn-x" href="{{ route('admin.candidates.cv', $candidate) }}"><i class="bi bi-download"></i> Download CV</a>
                    @endif

                    @if ($canManage)
                        @if ($candidate->archived_at)
                            <button class="btn-x success" type="submit" form="candidate-restore-form"><i class="bi bi-arrow-counterclockwise"></i> Restore</button>
                        @else
                            <button class="btn-x warn" type="submit" form="candidate-archive-form"><i class="bi bi-archive"></i> Archive</button>
                        @endif
                        <a class="btn-x primary" href="{{ route('admin.candidates.edit', $candidate) }}"><i class="bi bi-pencil"></i> Edit profile</a>
                    @endif

                    @if ($canDelete)
                        <button class="btn-x danger" type="submit" form="candidate-delete-form" onclick="return confirm({{ Js::from('Delete this candidate permanently?') }})"><i class="bi bi-trash"></i> Delete</button>
                    @endif
                </div>
            </div>

            <div class="stats">
                <div class="stat">
                    <span class="stat-icon"><i class="bi bi-person-check"></i></span>
                    <div><div class="stat-value">{{ number_format($completion, 0) }}%</div><div class="stat-label">Profile completion</div></div>
                </div>
                <div class="stat">
                    <span class="stat-icon"><i class="bi bi-briefcase"></i></span>
                    <div><div class="stat-value">{{ $candidate->totalExperienceYears() }} yrs</div><div class="stat-label">Total experience</div></div>
                </div>
                <div class="stat">
                    <span class="stat-icon"><i class="bi bi-file-earmark-text"></i></span>
                    <div><div class="stat-value">{{ number_format($candidate->applications->count()) }}</div><div class="stat-label">Applications</div></div>
                </div>
                <div class="stat">
                    <span class="stat-icon"><i class="bi bi-lightning-charge"></i></span>
                    <div><div class="stat-value">{{ number_format($candidate->skills->count()) }}</div><div class="stat-label">Skills</div></div>
                </div>
            </div>
        </section>

        @if ($canManage)
            <form class="d-none" id="candidate-archive-form" method="POST" action="{{ route('admin.candidates.archive', $candidate) }}">@csrf</form>
            <form class="d-none" id="candidate-restore-form" method="POST" action="{{ route('admin.candidates.restore', $candidate) }}">@csrf</form>
        @endif
        @if ($canDelete)
            <form class="d-none" id="candidate-delete-form" method="POST" action="{{ route('admin.candidates.destroy', $candidate) }}">@csrf @method('DELETE')</form>
        @endif

        <div class="row g-3">
            {{-- =================== Main column =================== --}}
            <div class="col-xl-8">
                {{-- Summary --}}
                <section class="panel">
                    <header class="panel-head"><h2 class="panel-title">Professional summary</h2></header>
                    @if ($candidate->summary)
                        <div class="panel-body"><p class="prose">{{ $candidate->summary }}</p></div>
                    @else
                        <div class="empty-pad"><x-admin.empty message="No professional summary provided." icon="bi-text-paragraph" /></div>
                    @endif
                </section>

                {{-- Experience --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Work experience</h2>
                            <p class="panel-sub">{{ $candidate->experiences->count() }} records</p>
                        </div>
                    </header>

                    @if ($candidate->experiences->isNotEmpty())
                        <div class="panel-body">
                            <ol class="timeline">
                                @foreach ($candidate->experiences->sortByDesc('start_date') as $experience)
                                    <li class="{{ $experience->is_current ? 'is-current' : '' }}">
                                        <span class="pin"></span>
                                        <div style="min-width:0; flex:1">
                                            <div class="tl-top">
                                                <div>
                                                    <div class="tl-title">{{ $experience->job_title }}</div>
                                                    <span class="sub">{{ $experience->company_name }}@if ($experience->location) &middot; {{ $experience->location }}@endif @if ($experience->employmentType) &middot; {{ $experience->employmentType->name }}@endif</span>
                                                </div>
                                                <div class="tl-dates">
                                                    {{ \App\Support\JobView::date($experience->start_date) ?: 'Not set' }} –
                                                    @if ($experience->is_current)<span class="now">Present</span>@else{{ \App\Support\JobView::date($experience->end_date) ?: 'Not set' }}@endif
                                                </div>
                                            </div>
                                            @if ($experience->description)
                                                <p class="tl-desc">{{ $experience->description }}</p>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @else
                        <div class="empty-pad"><x-admin.empty message="No work experience recorded." icon="bi-briefcase" /></div>
                    @endif
                </section>

                {{-- Education --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Education</h2>
                            <p class="panel-sub">{{ $candidate->educations->count() }} records</p>
                        </div>
                    </header>

                    @if ($candidate->educations->isNotEmpty())
                        <div class="panel-body">
                            <ol class="timeline">
                                @foreach ($candidate->educations->sortByDesc('start_date') as $education)
                                    <li class="{{ $education->is_current ? 'is-current' : '' }}">
                                        <span class="pin"></span>
                                        <div style="min-width:0; flex:1">
                                            <div class="tl-top">
                                                <div>
                                                    <div class="tl-title">{{ $education->qualification }}</div>
                                                    <span class="sub">{{ $education->institution }}@if ($education->field_of_study) &middot; {{ $education->field_of_study }}@endif @if ($education->grade) &middot; {{ $education->grade }}@endif</span>
                                                </div>
                                                <div class="tl-dates">
                                                    {{ \App\Support\JobView::date($education->start_date) ?: 'Not set' }} –
                                                    @if ($education->is_current)<span class="now">Present</span>@else{{ \App\Support\JobView::date($education->end_date) ?: 'Not set' }}@endif
                                                </div>
                                            </div>
                                            @if ($education->description)
                                                <p class="tl-desc">{{ $education->description }}</p>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @else
                        <div class="empty-pad"><x-admin.empty message="No education records." icon="bi-mortarboard" /></div>
                    @endif
                </section>

                {{-- Skills + languages --}}
                <div class="row g-3">
                    <div class="col-md-6">
                        <section class="panel h-100">
                            <header class="panel-head"><h2 class="panel-title">Skills</h2></header>
                            <div class="panel-body">
                                @if ($candidate->skills->isNotEmpty())
                                    <div class="tags">
                                        @foreach ($candidate->skills as $skill)
                                            <span class="tag">{{ $skill->name }}@if ($skill->pivot?->proficiency) <small>{{ $skill->pivot->proficiency }}</small>@endif</span>
                                        @endforeach
                                    </div>
                                @else
                                    <x-admin.empty message="No skills listed." icon="bi-patch-check" />
                                @endif
                            </div>
                        </section>
                    </div>

                    <div class="col-md-6">
                        <section class="panel h-100">
                            <header class="panel-head"><h2 class="panel-title">Languages</h2></header>
                            <div class="panel-body">
                                @if ($candidate->languages->isNotEmpty())
                                    <div class="tags">
                                        @foreach ($candidate->languages as $language)
                                            <span class="tag">{{ $language->language }} <small>{{ $language->proficiency?->value ?? $language->proficiency }}</small></span>
                                        @endforeach
                                    </div>
                                @else
                                    <x-admin.empty message="No languages listed." icon="bi-chat-left-text" />
                                @endif
                            </div>
                        </section>
                    </div>
                </div>

                {{-- Certifications --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Certifications</h2>
                            <p class="panel-sub">{{ $candidate->certifications->count() }} records</p>
                        </div>
                    </header>

                    @if ($candidate->certifications->isNotEmpty())
                        <div class="panel-body flush">
                            @foreach ($candidate->certifications as $certification)
                                <div class="cert">
                                    <span class="cert-icon"><i class="bi bi-award"></i></span>
                                    <div style="min-width:0">
                                        <div class="strong">{{ $certification->name }}</div>
                                        <span class="sub">
                                            {{ $certification->issuing_organization ?: 'No issuer' }}
                                            @if ($certification->issue_date) &middot; {{ \App\Support\JobView::date($certification->issue_date) }} @endif
                                            @if ($certification->expiry_date) &middot; Expires {{ \App\Support\JobView::date($certification->expiry_date) }} @endif
                                        </span>
                                        @if ($certification->credential_id)
                                            <span class="sub">Credential: {{ $certification->credential_id }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-pad"><x-admin.empty message="No certifications listed." icon="bi-award" /></div>
                    @endif
                </section>

                {{-- Applications --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Applications</h2>
                            <p class="panel-sub">{{ $candidate->applications->count() }} applications</p>
                        </div>
                    </header>

                    @if ($candidate->applications->isNotEmpty())
                        <div class="table-responsive">
                            <table class="atable">
                                <thead>
                                    <tr>
                                        <th>Application</th>
                                        <th>Job</th>
                                        <th class="d-none d-md-table-cell">Company</th>
                                        <th>Status</th>
                                        <th class="d-none d-md-table-cell">Applied</th>
                                        <th class="text-end">View</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($candidate->applications->sortByDesc('created_at') as $application)
                                        <tr>
                                            <td><a class="app-id" href="{{ route('admin.applications.show', $application) }}">{{ $application->application_id }}</a></td>
                                            <td>{{ $application->job?->title ?? 'Deleted job' }}</td>
                                            <td class="d-none d-md-table-cell">{{ $application->job?->company?->name ?? '—' }}</td>
                                            <td><x-admin.badge :status="$application->status?->value" /></td>
                                            <td class="d-none d-md-table-cell sub" style="white-space: nowrap">{{ $application->created_at?->format('M j, Y') }}</td>
                                            <td class="text-end"><a class="icon-btn" href="{{ route('admin.applications.show', $application) }}" title="View" aria-label="View {{ $application->application_id }}"><i class="bi bi-eye"></i></a></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="empty-pad"><x-admin.empty message="This candidate has not applied for any jobs." icon="bi-file-earmark-text" /></div>
                    @endif
                </section>

                {{-- Notes --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Internal notes</h2>
                            <p class="panel-sub">{{ $candidate->notes->count() }} {{ Str::plural('note', $candidate->notes->count()) }} · only visible to administrators</p>
                        </div>
                    </header>

                    @if ($canNotes)
                        <form class="note-form" method="POST" action="{{ route('admin.candidates.notes.store', $candidate) }}">
                            @csrf
                            <label class="form-label" for="candidate-note">Add a note</label>
                            <textarea class="form-control @error('note') is-invalid @enderror" id="candidate-note" name="note" rows="3" maxlength="5000" required placeholder="Write something your team should know…">{{ old('note') }}</textarea>
                            @error('note')<div class="err">{{ $message }}</div>@enderror
                            <div class="d-flex justify-content-end mt-2">
                                <button class="btn-x primary sm" type="submit"><i class="bi bi-plus-lg"></i> Add note</button>
                            </div>
                        </form>
                    @endif

                    <div class="panel-body flush">
                        @forelse ($candidate->notes->sortByDesc('created_at') as $note)
                            <div class="note">
                                <span class="note-avatar" aria-hidden="true">{{ $initials($note->admin?->name ?? 'System') }}</span>
                                <div style="min-width:0; flex:1">
                                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                        <div><span class="note-who">{{ $note->admin?->name ?? 'System' }}</span><span class="note-when">{{ $note->created_at?->format('M j, Y g:i A') }}</span></div>

                                        @if ($canNotes)
                                            <form class="m-0" method="POST" action="{{ route('admin.candidates.notes.destroy', [$candidate, $note]) }}" onsubmit="return confirm({{ Js::from('Delete this note?') }})">
                                                @csrf
                                                @method('DELETE')
                                                <button class="note-del" type="submit"><i class="bi bi-trash"></i> Delete</button>
                                            </form>
                                        @endif
                                    </div>
                                    <p class="note-text">{{ $note->note }}</p>
                                </div>
                            </div>
                        @empty
                            <div class="empty-pad"><x-admin.empty message="No notes yet." icon="bi-sticky" /></div>
                        @endforelse
                    </div>
                </section>
            </div>

            {{-- =================== Side column =================== --}}
            <div class="col-xl-4">
                {{-- Profile --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Profile</h2>
                            <p class="panel-sub">Completion and account state</p>
                        </div>
                    </header>

                    <div class="meter-row">
                        <div class="meter-top"><span>Completion</span><b>{{ number_format($completion, 0) }}%</b></div>
                        <div class="meter"><span class="{{ $completion < 50 ? 'low' : ($completion >= 80 ? 'high' : '') }}" style="width: {{ $completion }}%"></span></div>
                    </div>

                    <div class="panel-body flush">
                        <div class="kv"><span class="k">Business ID</span><span class="v">{{ $candidate->candidate_id }}</span></div>
                        <div class="kv"><span class="k">Category</span><span class="v">{!! $candidate->professionalCategory?->name ? e($candidate->professionalCategory->name) : '<span class="muted">Not set</span>' !!}</span></div>
                        <div class="kv"><span class="k">Location</span><span class="v">{!! $candidate->location ? e($candidate->location) : '<span class="muted">Not set</span>' !!}</span></div>
                        <div class="kv"><span class="k">Availability</span><span class="v">{{ $candidate->availability?->label() ?? 'Not set' }}</span></div>
                        <div class="kv">
                            <span class="k">Expected salary</span>
                            <span class="v">
                                @if ($candidate->expected_salary !== null)
                                    {{ number_format((float) $candidate->expected_salary, 2) }} {{ $candidate->salary_currency }}@if ($candidate->salary_period) / {{ $candidate->salary_period->value }}@endif
                                @else
                                    <span class="muted">Not set</span>
                                @endif
                            </span>
                        </div>
                        <div class="kv"><span class="k">Total experience</span><span class="v">{{ $candidate->totalExperienceYears() }} years</span></div>
                    </div>
                </section>

                {{-- CV --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">CV</h2>
                            <p class="panel-sub">Upload or download the candidate CV</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        @if ($candidate->hasCv())
                            <div class="file-card mb-3">
                                <span class="file-icon"><i class="bi bi-file-earmark-text"></i></span>
                                <div style="min-width:0">
                                    <div class="file-name">{{ $candidate->cv_original_name ?: 'Candidate CV' }}</div>
                                    <span class="sub">
                                        @if ($candidate->cv_size) {{ number_format($candidate->cv_size / 1024, 1) }} KB @endif
                                        @if ($candidate->cv_uploaded_at) &middot; {{ $candidate->cv_uploaded_at->format('M j, Y') }} @endif
                                    </span>
                                </div>
                            </div>
                            <a class="btn-x sm block" href="{{ route('admin.candidates.cv', $candidate) }}"><i class="bi bi-download"></i> Download CV</a>
                        @else
                            <x-admin.empty message="No CV uploaded." icon="bi-file-earmark" />
                        @endif

                        @if ($canManage)
                            <form class="{{ $candidate->hasCv() ? 'mt-4 pt-3 border-top' : 'mt-3' }}" method="POST" action="{{ route('admin.candidates.cv.upload', $candidate) }}" enctype="multipart/form-data">
                                @csrf
                                <div class="form-label">{{ $candidate->hasCv() ? 'Replace CV' : 'Upload CV' }}</div>
                                <label class="drop mb-2">
                                    <i class="bi bi-cloud-arrow-up"></i>
                                    <span>
                                        <span class="t d-block">Choose a file</span>
                                        <span class="s d-block" data-file-name>{{ $cvAccept ?: 'Select a document' }}</span>
                                    </span>
                                    <input type="file" name="cv" accept="{{ $cvAccept }}" required>
                                </label>
                                @error('cv')<div class="err mb-2">{{ $message }}</div>@enderror
                                <button class="btn-x sm block" type="submit"><i class="bi bi-upload"></i> Upload CV</button>
                            </form>
                        @endif
                    </div>
                </section>

                {{-- Avatar --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Avatar</h2>
                            <p class="panel-sub">Profile photo</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        @if ($candidate->avatarUrl())
                            <img alt="" class="side-avatar" src="{{ $candidate->avatarUrl() }}">
                        @endif

                        @if ($canManage)
                            <form method="POST" action="{{ route('admin.candidates.avatar.upload', $candidate) }}" enctype="multipart/form-data">
                                @csrf
                                <label class="drop mb-2">
                                    <i class="bi bi-image"></i>
                                    <span>
                                        <span class="t d-block">{{ $candidate->avatarUrl() ? 'Replace image' : 'Upload image' }}</span>
                                        <span class="s d-block" data-file-name>JPG, PNG or WEBP</span>
                                    </span>
                                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                                </label>
                                @error('avatar')<div class="err mb-2">{{ $message }}</div>@enderror
                                <button class="btn-x sm block" type="submit"><i class="bi bi-upload"></i> Upload avatar</button>
                            </form>
                        @elseif (! $candidate->avatarUrl())
                            <x-admin.empty message="No profile image." icon="bi-image" />
                        @endif
                    </div>
                </section>

                {{-- Job preferences --}}
                <section class="panel">
                    <header class="panel-head"><h2 class="panel-title">Job preferences</h2></header>

                    @if ($prefs)
                        <div class="panel-body flush">
                            <div class="kv"><span class="k">Preferred location</span><span class="v">{!! $prefs->preferred_location ? e($prefs->preferred_location) : '<span class="muted">Not set</span>' !!}</span></div>
                            <div class="kv">
                                <span class="k">Minimum salary</span>
                                <span class="v">
                                    @if ($prefs->minimum_salary !== null)
                                        {{ number_format((float) $prefs->minimum_salary, 2) }} {{ $prefs->salary_currency }}
                                    @else
                                        <span class="muted">Not set</span>
                                    @endif
                                </span>
                            </div>
                            <div class="kv"><span class="k">Open to relocate</span><span class="v">{{ $prefs->is_open_to_relocate ? 'Yes' : 'No' }}</span></div>
                            <div class="kv"><span class="k">Availability</span><span class="v">{{ $prefs->availability?->label() ?? 'Not set' }}</span></div>
                            <div class="kv"><span class="k">Categories</span><span class="v">{{ implode(', ', $prefs->preferred_job_category_ids ?? []) ?: 'Any' }}</span></div>
                        </div>
                    @else
                        <div class="empty-pad"><x-admin.empty message="No job preferences recorded." icon="bi-sliders" /></div>
                    @endif
                </section>

                {{-- Notifications --}}
                <section class="panel">
                    <header class="panel-head"><h2 class="panel-title">Notifications</h2></header>

                    @if ($notif)
                        <div class="panel-body flush">
                            @foreach ([
                                'Application updates' => $notif->application_updates,
                                'Interview updates' => $notif->interview_updates,
                                'Job alerts' => $notif->job_alerts,
                                'Marketing' => $notif->marketing,
                            ] as $label => $enabled)
                                <div class="kv">
                                    <span class="k">{{ $label }}</span>
                                    <span class="v"><span class="switch-state {{ $enabled ? 'on' : 'off' }}">{{ $enabled ? 'On' : 'Off' }}</span></span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-pad"><x-admin.empty message="No notification preferences recorded." icon="bi-bell" /></div>
                    @endif
                </section>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            /* Show the chosen file name inside the upload boxes */
            document.querySelectorAll('.cp .drop input[type="file"]').forEach(function (input) {
                input.addEventListener('change', function () {
                    var label = input.closest('.drop').querySelector('[data-file-name]');
                    if (label && input.files && input.files[0]) {
                        label.textContent = input.files[0].name;
                    }
                });
            });
        })();
    </script>
@endpush