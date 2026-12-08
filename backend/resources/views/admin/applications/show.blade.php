@extends('admin.layouts.master')

@section('title', $application->application_id)
@section('heading', 'Application ' . $application->application_id)
@section('subheading', ($application->job?->title ?? 'Job removed') . ' · ' . ($application->candidate?->user?->name ?? 'Candidate removed'))

@section('content')
    @php
        use Illuminate\Support\Js;
        use Illuminate\Support\Str;

        $meta = \App\Support\ApplicationView::meta($application->status?->value ?? '');
        $currentStatus = $application->status?->value ?? '';
        $steps = \App\Support\ApplicationView::steps();

        $candidate = $application->candidate;
        $candidateName = $candidate?->user?->name;
        $canManage = auth()->user()?->canAny(['applications.edit', 'applications.manage']);
        $canDelete = auth()->user()?->canAny(['applications.delete', 'applications.manage']);

        $initials = fn(?string $name): string => $name
            ? Str::of($name)->squish()->explode(' ')->take(2)->map(fn($w) => Str::upper(Str::substr($w, 0, 1)))->implode('')
            : '?';
    @endphp

    <style>
        .app-show {
            --s-blue: #1d4ed8;
            --s-blue-dark: #1e3a8a;
            --s-green: #65a30d;
            --s-ink: #0f172a;
            --s-text: #334155;
            --s-muted: #64748b;
            --s-line: #e5e9f0;
            --s-soft: #f6f8fb;
            color: var(--s-text);
            font-variant-numeric: tabular-nums;
        }

        .app-show a {
            text-decoration: none;
        }

        .app-show .back {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            margin-bottom: 1rem;
            font-size: .85rem;
            font-weight: 600;
            color: var(--s-muted);
        }

        .app-show .back:hover {
            color: var(--s-blue);
        }

        /* ---------- Panels ---------- */
        .app-show .panel {
            margin-bottom: 1rem;
            background: #fff;
            border: 1px solid var(--s-line);
            border-radius: .9rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
            overflow: hidden;
        }

        .app-show .panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1.05rem 1.35rem;
            border-bottom: 1px solid #eef1f6;
        }

        .app-show .panel-title {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            letter-spacing: -.01em;
            color: var(--s-ink);
        }

        .app-show .panel-sub {
            margin: .1rem 0 0;
            font-size: .82rem;
            color: var(--s-muted);
        }

        .app-show .panel-body {
            padding: 1.35rem;
        }

        .app-show .panel-body.flush {
            padding: 0;
        }

        .app-show .empty-pad {
            padding: 1.25rem;
        }

        /* ---------- Hero ---------- */
        .app-show .hero {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1.25rem 1.5rem;
        }

        .app-show .hero-badges {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .5rem;
            margin-bottom: .5rem;
        }

        .app-show .hero-id {
            margin: 0 0 .25rem;
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -.025em;
            color: var(--s-ink);
        }

        .app-show .hero-meta {
            display: flex;
            flex-wrap: wrap;
            gap: .25rem 1.25rem;
            font-size: .83rem;
            color: var(--s-muted);
        }

        .app-show .hero-meta i {
            margin-right: .3rem;
        }

        .app-show .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
        }

        .app-show .hero-actions form {
            margin: 0;
        }

        .app-show .btn-x {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .5rem;
            height: 2.5rem;
            padding: 0 1.05rem;
            border: 1px solid var(--s-line);
            border-radius: .65rem;
            background: #fff;
            color: var(--s-text);
            font-size: .86rem;
            font-weight: 700;
            transition: background-color .15s, border-color .15s, color .15s, opacity .15s;
        }

        .app-show .btn-x:hover {
            background: var(--s-soft);
            border-color: #d3dbe6;
            color: var(--s-ink);
        }

        .app-show .btn-x.primary {
            border-color: var(--s-blue);
            background: var(--s-blue);
            color: #fff;
            box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75);
        }

        .app-show .btn-x.primary:hover {
            background: var(--s-blue-dark);
            border-color: var(--s-blue-dark);
            color: #fff;
        }

        .app-show .btn-x.danger {
            color: #b91c1c;
        }

        .app-show .btn-x.danger:hover {
            background: #fef2f2;
            border-color: #fcd5d5;
            color: #991b1b;
        }

        .app-show .btn-x.success {
            color: #3f6212;
        }

        .app-show .btn-x.success:hover {
            background: #f4fbe4;
            border-color: #d3eaa5;
        }

        .app-show .btn-x.block {
            width: 100%;
        }

        .app-show .btn-x.sm {
            height: 2.2rem;
            padding: 0 .9rem;
            font-size: .82rem;
        }

        /* ---------- Stepper ---------- */
        .app-show .stepper {
            display: flex;
            list-style: none;
            margin: 0;
            padding: .25rem 0;
            overflow-x: auto;
        }

        .app-show .stepper li {
            flex: 1 0 5.5rem;
            position: relative;
            text-align: center;
            font-size: .82rem;
        }

        .app-show .stepper li::before {
            content: "";
            position: absolute;
            top: .95rem;
            left: -50%;
            width: 100%;
            height: 2px;
            background: var(--s-line);
        }

        .app-show .stepper li:first-child::before {
            display: none;
        }

        .app-show .stepper li.is-complete::before,
        .app-show .stepper li.is-current::before {
            background: var(--s-green);
        }

        .app-show .step-dot {
            position: relative;
            z-index: 1;
            width: 1.9rem;
            height: 1.9rem;
            margin: 0 auto .5rem;
            display: grid;
            place-items: center;
            border: 2px solid var(--s-line);
            border-radius: 50%;
            background: #fff;
            font-size: .75rem;
            font-weight: 700;
            color: var(--s-muted);
        }

        .app-show .is-complete .step-dot {
            background: var(--s-green);
            border-color: var(--s-green);
            color: #fff;
        }

        .app-show .is-current .step-dot {
            border-color: var(--s-blue);
            color: var(--s-blue);
            box-shadow: 0 0 0 4px #dbe6ff;
        }

        .app-show .step-label {
            font-weight: 600;
            color: var(--s-ink);
        }

        .app-show .is-pending .step-label {
            color: var(--s-muted);
            font-weight: 500;
        }

        .app-show .is-current .step-label {
            color: var(--s-blue);
            font-weight: 700;
        }

        .app-show .step-state {
            font-size: .74rem;
            color: var(--s-muted);
        }

        .app-show .closed-note {
            display: flex;
            align-items: flex-start;
            gap: .6rem;
            margin-top: 1rem;
            padding: .8rem 1rem;
            border-radius: .7rem;
            background: #f1f5f9;
            color: #475569;
            font-size: .86rem;
        }

        .app-show .closed-note .bi {
            margin-top: .15rem;
        }

        /* ---------- Candidate ---------- */
        .app-show .person {
            display: flex;
            align-items: center;
            gap: 1rem;
            min-width: 0;
        }

        .app-show .person-avatar {
            flex: none;
            width: 3.6rem;
            height: 3.6rem;
            border-radius: 50%;
            border: 2px solid #fff;
            box-shadow: 0 0 0 1px var(--s-line);
            object-fit: cover;
        }

        .app-show .person-avatar.fallback {
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #e3ebff, #c9d9fb);
            color: var(--s-blue-dark);
            font-size: 1.1rem;
            font-weight: 800;
            box-shadow: none;
            border: 0;
        }

        .app-show .person-name {
            display: block;
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--s-ink);
        }

        .app-show a.person-name:hover {
            color: var(--s-blue);
        }

        .app-show .sub {
            display: block;
            font-size: .8rem;
            line-height: 1.5;
            color: var(--s-muted);
        }

        .app-show .facts {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem 1.5rem;
            margin: 1.25rem 0 0;
            padding-top: 1.25rem;
            border-top: 1px solid #eef1f6;
        }

        .app-show .fact dt {
            margin-bottom: .15rem;
            font-size: .74rem;
            font-weight: 600;
            color: var(--s-muted);
        }

        .app-show .fact dd {
            margin: 0;
            font-size: .88rem;
            font-weight: 600;
            color: var(--s-ink);
        }

        .app-show .fact.wide {
            grid-column: 1 / -1;
        }

        .app-show .meter {
            height: 6px;
            max-width: 9rem;
            flex: 1;
            border-radius: 999px;
            background: #e3e8f0;
            overflow: hidden;
        }

        .app-show .meter span {
            display: block;
            height: 100%;
            border-radius: 999px;
            background: var(--s-blue);
        }

        .app-show .tags {
            display: flex;
            flex-wrap: wrap;
            gap: .4rem;
        }

        .app-show .tag {
            padding: .2rem .65rem;
            border: 1px solid var(--s-line);
            border-radius: 999px;
            background: var(--s-soft);
            font-size: .78rem;
            font-weight: 600;
            color: var(--s-text);
        }

        .app-show .muted {
            font-weight: 500;
            color: #94a3b8;
        }

        /* ---------- Job ---------- */
        .app-show .job-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--s-ink);
        }

        .app-show .job-desc {
            max-height: 11rem;
            overflow-y: auto;
            margin-top: 1rem;
            padding: .9rem 1rem;
            border: 1px solid #eef1f6;
            border-radius: .7rem;
            background: var(--s-soft);
            font-size: .86rem;
            line-height: 1.65;
            white-space: pre-wrap;
        }

        .app-show .prose {
            margin: 0;
            font-size: .9rem;
            line-height: 1.7;
            white-space: pre-wrap;
        }

        /* ---------- Interviews ---------- */
        .app-show .itable {
            width: 100%;
            margin: 0;
            border-collapse: collapse;
        }

        .app-show .itable th {
            padding: .65rem 1.35rem;
            background: var(--s-soft);
            border-bottom: 1px solid var(--s-line);
            font-size: .76rem;
            font-weight: 600;
            color: var(--s-muted);
            white-space: nowrap;
        }

        .app-show .itable td {
            padding: .85rem 1.35rem;
            font-size: .86rem;
            vertical-align: middle;
            border-bottom: 1px solid #eef1f6;
        }

        .app-show .itable tbody tr:last-child td {
            border-bottom: 0;
        }

        .app-show .strong {
            font-weight: 600;
            color: var(--s-ink);
        }

        .app-show .link {
            color: var(--s-blue);
            font-weight: 600;
        }

        .app-show .link:hover {
            text-decoration: underline !important;
        }

        /* ---------- Notes ---------- */
        .app-show .note-form {
            padding: 1.25rem 1.35rem;
            border-bottom: 1px solid #eef1f6;
            background: var(--s-soft);
        }

        .app-show .note {
            display: flex;
            gap: .85rem;
            padding: 1.05rem 1.35rem;
            border-top: 1px solid #eef1f6;
        }

        .app-show .note:first-child {
            border-top: 0;
        }

        .app-show .note-avatar {
            flex: none;
            width: 2.2rem;
            height: 2.2rem;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #e3ebff;
            color: var(--s-blue-dark);
            font-size: .74rem;
            font-weight: 700;
        }

        .app-show .note-who {
            font-size: .84rem;
            font-weight: 700;
            color: var(--s-ink);
        }

        .app-show .note-when {
            margin-left: .4rem;
            font-size: .76rem;
            font-weight: 500;
            color: var(--s-muted);
        }

        .app-show .note-text {
            margin: .2rem 0 0;
            font-size: .88rem;
            line-height: 1.6;
            white-space: pre-wrap;
        }

        /* ---------- Forms ---------- */
        .app-show .form-label {
            margin-bottom: .4rem;
            font-size: .84rem;
            font-weight: 600;
            color: var(--s-ink);
        }

        .app-show .form-control,
        .app-show .form-select {
            min-height: 2.6rem;
            border-radius: .65rem;
            border-color: var(--s-line);
            background-color: #fff;
            font-size: .9rem;
            transition: border-color .15s, box-shadow .15s;
        }

        .app-show .note-form .form-control {
            background-color: #fff;
        }

        .app-show textarea.form-control {
            padding-top: .65rem;
            padding-bottom: .65rem;
            line-height: 1.55;
        }

        .app-show .form-control:focus,
        .app-show .form-select:focus {
            border-color: var(--s-blue);
            box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14);
        }

        .app-show .err {
            margin-top: .35rem;
            font-size: .8rem;
            font-weight: 500;
            color: #dc2626;
        }

        /* ---------- History & details ---------- */
        .app-show .timeline {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .app-show .timeline li {
            position: relative;
            display: flex;
            gap: .9rem;
            padding-bottom: 1.15rem;
        }

        .app-show .timeline li:last-child {
            padding-bottom: 0;
        }

        .app-show .timeline li:not(:last-child)::before {
            content: "";
            position: absolute;
            left: .4rem;
            top: 1.15rem;
            bottom: -.1rem;
            width: 2px;
            background: var(--s-line);
        }

        .app-show .timeline .pin {
            flex: none;
            width: .85rem;
            height: .85rem;
            margin-top: .3rem;
            border: 3px solid #fff;
            border-radius: 50%;
            background: var(--s-blue);
            box-shadow: 0 0 0 1px #c7d6fb;
            position: relative;
            z-index: 1;
        }

        .app-show .timeline li:first-child .pin {
            background: var(--s-green);
            box-shadow: 0 0 0 1px #c5e08a;
        }

        .app-show .tl-title {
            font-size: .86rem;
            font-weight: 700;
            color: var(--s-ink);
        }

        .app-show .tl-title .bi {
            margin: 0 .2rem;
            color: #94a3b8;
            font-size: .75rem;
        }

        .app-show .tl-note {
            margin-top: .35rem;
            padding: .5rem .7rem;
            border-radius: .55rem;
            background: var(--s-soft);
            font-size: .82rem;
            color: var(--s-text);
        }

        .app-show .kv {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 1rem;
            padding: .8rem 1.35rem;
            border-top: 1px solid #eef1f6;
            font-size: .85rem;
        }

        .app-show .kv:first-child {
            border-top: 0;
        }

        .app-show .kv .k {
            flex: none;
            color: var(--s-muted);
        }

        .app-show .kv .v {
            min-width: 0;
            font-weight: 600;
            text-align: right;
            color: var(--s-ink);
            word-break: break-word;
        }

        .app-show .actions-stack {
            display: grid;
            gap: .6rem;
        }

        .app-show .back:focus-visible,
        .app-show .btn-x:focus-visible,
        .app-show .person-name:focus-visible,
        .app-show .link:focus-visible {
            outline: 3px solid rgba(29, 78, 216, .35);
            outline-offset: 2px;
            border-radius: .4rem;
        }

        @media (max-width: 575.98px) {
            .app-show .facts {
                grid-template-columns: 1fr;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .app-show * {
                transition: none !important;
            }
        }
    </style>

    <div class="app-show">
        <a class="back" href="{{ route('admin.applications.index') }}"><i class="bi bi-arrow-left"></i> Back to
            applications</a>

        <x-admin.alert type="success" :message="session('success')" />

        {{-- ============ Hero ============ --}}
        <section class="panel">
            <div class="hero">
                <div>
                    <div class="hero-badges">
                        <x-admin.badge :status="$currentStatus" :value="$application->status?->label()" />
                        @if ($application->trashed())
                            <x-admin.badge status="archived" value="Deleted" />
                        @endif
                        @if ($application->cv_snapshot_path)
                            <x-admin.badge value="CV attached" tone="primary" />
                        @endif
                    </div>
                    <h2 class="hero-id">{{ $application->application_id }}</h2>
                    <div class="hero-meta">
                        <span><i class="bi bi-calendar-check"></i>Applied
                            {{ $application->created_at?->format('M j, Y g:i A') }}</span>
                        @if ($application->status_updated_at)
                            <span><i class="bi bi-arrow-repeat"></i>Status updated
                                {{ $application->status_updated_at->format('M j, Y g:i A') }}</span>
                        @endif
                    </div>
                </div>

                <div class="hero-actions">
                    @if ($application->cv_snapshot_path)
                        <a class="btn-x" href="{{ route('admin.applications.cv', $application) }}"><i
                                class="bi bi-download"></i> Download CV</a>
                    @endif

                    @if ($canManage)
                        <a class="btn-x primary" href="{{ route('admin.applications.edit', $application) }}"><i
                                class="bi bi-pencil"></i> Edit application</a>
                    @endif

                    @if ($canDelete)
                        @if ($application->trashed())
                            <button class="btn-x success" type="submit" form="application-restore-form"><i
                                    class="bi bi-arrow-counterclockwise"></i> Restore</button>
                        @else
                            <button class="btn-x danger" type="submit" form="application-delete-form"
                                onclick="return confirm({{ Js::from('Delete this application?') }})"><i class="bi bi-trash"></i>
                                Delete</button>
                        @endif
                    @endif
                </div>
            </div>
        </section>

        @if ($canDelete)
            <form class="d-none" id="application-delete-form" method="POST"
                action="{{ route('admin.applications.destroy', $application) }}">@csrf @method('DELETE')</form>
            <form class="d-none" id="application-restore-form" method="POST"
                action="{{ route('admin.applications.restore', $application) }}">@csrf</form>
        @endif

        <div class="row g-3">
            {{-- =================== Main column =================== --}}
            <div class="col-xl-8">
                {{-- Progress --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Progress</h2>
                            <p class="panel-sub">{{ $meta['description'] ?: 'Application status timeline' }}</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        <ol class="stepper">
                            @foreach ($steps as $index => $step)
                                @php $state = \App\Support\ApplicationView::progressState($currentStatus, $index); @endphp
                                <li class="is-{{ $state }}">
                                    <div class="step-dot">
                                        @if ($state === 'complete') <i class="bi bi-check-lg"></i> @else {{ $index + 1 }} @endif
                                    </div>
                                    <div class="step-label">{{ $step['label'] }}</div>
                                    <div class="step-state">
                                        @if ($state === 'complete') Done
                                        @elseif ($state === 'current') Current
                                        @else Pending @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>

                        @if (in_array($currentStatus, ['rejected', 'withdrawn'], true))
                            <div class="closed-note">
                                <i class="bi bi-info-circle"></i>
                                <span>This application is closed with status
                                    <strong>{{ $application->status?->label() }}</strong>.</span>
                            </div>
                        @endif
                    </div>
                </section>

                {{-- Candidate --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Candidate</h2>
                            <p class="panel-sub">{{ $candidate?->candidate_id ?? 'No candidate record' }}</p>
                        </div>
                        @if ($candidate)
                            <a class="btn-x sm" href="{{ route('admin.candidates.show', $candidate) }}"><i
                                    class="bi bi-person"></i> Open profile</a>
                        @endif
                    </header>

                    <div class="panel-body">
                        @if ($candidate)
                            <div class="person">
                                @if ($candidate->avatarUrl())
                                    <img alt="" class="person-avatar" src="{{ $candidate->avatarUrl() }}">
                                @else
                                    <span class="person-avatar fallback" aria-hidden="true">{{ $initials($candidateName) }}</span>
                                @endif
                                <div style="min-width:0">
                                    <a class="person-name"
                                        href="{{ route('admin.candidates.show', $candidate) }}">{{ $candidateName ?? 'Unknown candidate' }}</a>
                                    <span class="sub">{{ $candidate->headline ?: 'No headline' }}</span>
                                    <span class="sub">{{ $candidate->user?->email }}@if ($candidate->user?->phone) &middot;
                                    {{ $candidate->user->phone }}@endif</span>
                                </div>
                            </div>

                            <dl class="facts">
                                <div class="fact">
                                    <dt>Location</dt>
                                    <dd class="{{ $candidate->location ? '' : 'muted' }}">
                                        {{ $candidate->location ?: 'Not set' }}</dd>
                                </div>
                                <div class="fact">
                                    <dt>Category</dt>
                                    <dd class="{{ $candidate->professionalCategory?->name ? '' : 'muted' }}">
                                        {{ $candidate->professionalCategory?->name ?: 'Not set' }}</dd>
                                </div>
                                <div class="fact">
                                    <dt>Experience</dt>
                                    <dd>{{ $candidate->totalExperienceYears() }} years</dd>
                                </div>
                                <div class="fact">
                                    <dt>Profile completion</dt>
                                    <dd>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="meter" role="progressbar"
                                                aria-valuenow="{{ (int) $candidate->profile_completion }}" aria-valuemin="0"
                                                aria-valuemax="100">
                                                <span
                                                    style="width: {{ min(100, max(0, (float) $candidate->profile_completion)) }}%"></span>
                                            </div>
                                            <span>{{ number_format((float) $candidate->profile_completion, 0) }}%</span>
                                        </div>
                                    </dd>
                                </div>
                                <div class="fact wide">
                                    <dt>Skills</dt>
                                    <dd>
                                        @forelse ($candidate->skills as $skill)
                                            @if ($loop->first)
                                            <div class="tags">@endif
                                                <span class="tag">{{ $skill->name }}</span>
                                                @if ($loop->last)
                                                </div>@endif
                                        @empty
                                            <span class="muted">No skills listed</span>
                                        @endforelse
                                    </dd>
                                </div>
                                <div class="fact wide">
                                    <dt>Languages</dt>
                                    <dd>
                                        @forelse ($candidate->languages as $language)
                                            @if ($loop->first)
                                            <div class="tags">@endif
                                                <span class="tag">{{ $language->language }}
                                                    ({{ $language->proficiency?->value ?? $language->proficiency }})</span>
                                                @if ($loop->last)
                                                </div>@endif
                                        @empty
                                            <span class="muted">No languages listed</span>
                                        @endforelse
                                    </dd>
                                </div>
                            </dl>
                        @else
                            <x-admin.empty message="The candidate record is no longer available." icon="bi-person-x" />
                        @endif
                    </div>
                </section>

                {{-- Job --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Job</h2>
                            <p class="panel-sub">{{ $application->job?->job_id ?? 'No job record' }}</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        @if ($application->job)
                            <div class="job-title">{{ $application->job->title }}</div>
                            <span class="sub mb-3">
                                {{ $application->job->company?->name ?: 'Company unavailable' }}@if ($application->job->location)
                                &middot; {{ $application->job->location }}@endif
                            </span>

                            <div class="tags">
                                <span class="tag">{{ $application->job->job_id }}</span>
                                @if ($application->job->category)
                                    <span class="tag">{{ $application->job->category->name }}</span>
                                @endif
                                @if ($application->job->employmentType)
                                    <span class="tag">{{ $application->job->employmentType->name }}</span>
                                @endif
                                <x-admin.badge :status="$application->job->status?->value"
                                    :value="$application->job->status?->label()" />
                            </div>

                            @if ($application->job->description)
                                <div class="job-desc">{{ strip_tags($application->job->description) }}</div>
                            @endif
                        @else
                            <x-admin.empty message="The job record is no longer available." icon="bi-briefcase" />
                        @endif
                    </div>
                </section>

                {{-- Cover letter + additional --}}
                <div class="row g-3">
                    <div class="col-xl-6">
                        <section class="panel h-100">
                            <header class="panel-head">
                                <h2 class="panel-title">Cover letter</h2>
                            </header>
                            <div class="panel-body">
                                @if ($application->cover_letter)
                                    <p class="prose">{{ $application->cover_letter }}</p>
                                @else
                                    <x-admin.empty message="No cover letter provided." icon="bi-text-paragraph" />
                                @endif
                            </div>
                        </section>
                    </div>

                    <div class="col-xl-6">
                        <section class="panel h-100">
                            <header class="panel-head">
                                <h2 class="panel-title">Additional information</h2>
                            </header>
                            <div class="panel-body">
                                @if ($application->additional_information)
                                    <p class="prose">{{ $application->additional_information }}</p>
                                @else
                                    <x-admin.empty message="No additional information provided." icon="bi-info-circle" />
                                @endif
                            </div>
                        </section>
                    </div>
                </div>

                {{-- Interviews --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Interviews</h2>
                            <p class="panel-sub">{{ $application->interviews->count() }} scheduled</p>
                        </div>
                        <button class="btn-x sm" type="button" data-bs-toggle="modal"
                            data-bs-target="#application-interview-modal"><i class="bi bi-calendar-plus"></i>
                            Schedule</button>
                    </header>

                    @if ($application->interviews->isNotEmpty())
                        <div class="table-responsive">
                            <table class="itable">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Interviewer</th>
                                        <th>Location / Link</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($application->interviews->sortBy('interview_date') as $interview)
                                        <tr>
                                            <td style="white-space: nowrap">
                                                <span
                                                    class="strong d-block">{{ \App\Support\JobView::date($interview->interview_date) }}</span>
                                                <span class="sub">{{ $interview->interview_time }}@if ($interview->duration_minutes)
                                                &middot; {{ $interview->duration_minutes }} min @endif</span>
                                            </td>
                                            <td>{{ $interview->type?->label() ?: 'Not set' }}</td>
                                            <td>
                                                <span
                                                    class="strong d-block">{{ $interview->interviewer_name ?: ($interview->interviewer?->name ?? 'Not assigned') }}</span>
                                                <span
                                                    class="sub">{{ $interview->interviewer_email ?: ($interview->interviewer?->email ?? '') }}</span>
                                            </td>
                                            <td>
                                                @if ($interview->meeting_link)
                                                    <a class="link" href="{{ $interview->meeting_link }}" target="_blank"
                                                        rel="noopener"><i class="bi bi-camera-video me-1"></i>Meeting link</a>
                                                @else
                                                    {{ $interview->location ?: 'Not set' }}
                                                @endif
                                            </td>
                                            <td><span
                                                    class="badge {{ \App\Support\ApplicationView::interviewBadge($interview->status?->value ?? '') }}">{{ $interview->status?->label() }}</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="empty-pad"><x-admin.empty message="No interviews scheduled for this application."
                                icon="bi-calendar-x" /></div>
                    @endif
                </section>

                {{-- Internal notes --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Internal notes</h2>
                            <p class="panel-sub">{{ $application->notes->count() }}
                                {{ Str::plural('note', $application->notes->count()) }} · only visible to administrators</p>
                        </div>
                    </header>

                    @if ($canManage)
                        <form class="note-form" method="POST"
                            action="{{ route('admin.applications.notes.store', $application) }}">
                            @csrf
                            <label class="form-label" for="note-add">Add a note</label>
                            <textarea class="form-control @error('note') is-invalid @enderror" id="note-add" name="note"
                                rows="3" required
                                placeholder="Write something your team should know…">{{ old('note') }}</textarea>
                            @error('note')
                            <div class="err">{{ $message }}</div>@enderror
                            <div class="d-flex justify-content-end mt-2">
                                <button class="btn-x primary sm" type="submit"><i class="bi bi-plus-lg"></i> Add note</button>
                            </div>
                        </form>
                    @endif

                    <div class="panel-body flush">
                        @forelse ($application->notes->sortByDesc('created_at') as $note)
                            <div class="note">
                                <span class="note-avatar"
                                    aria-hidden="true">{{ $initials($note->admin?->name ?? 'System') }}</span>
                                <div style="min-width:0">
                                    <div><span class="note-who">{{ $note->admin?->name ?? 'System' }}</span><span
                                            class="note-when">{{ $note->created_at?->format('M j, Y g:i A') }}</span></div>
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
                {{-- Update status --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Update status</h2>
                            <p class="panel-sub">Move this application through the hiring workflow</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        @canany(['applications.edit', 'applications.manage', 'applications.shortlist', 'applications.reject'])
                            @if ($statusOptions->isNotEmpty())
                                <form method="POST" action="{{ route('admin.applications.status', $application) }}">
                                    @csrf
                                    <div class="mb-3">
                                        <label class="form-label" for="new-status">New status</label>
                                        <select class="form-select @error('status') is-invalid @enderror" id="new-status"
                                            name="status" required>
                                            <option value="">Select status</option>
                                            @foreach ($statusOptions->pluck('label', 'value')->all() as $value => $label)
                                                <option value="{{ $value }}" @selected((string) old('status') === (string) $value)>
                                                    {{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @error('status')
                                        <div class="err">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label" for="status-note">Note <span
                                                class="text-secondary fw-normal">(optional)</span></label>
                                        <textarea class="form-control" id="status-note" name="note"
                                            rows="3">{{ old('note') }}</textarea>
                                    </div>

                                    <button class="btn-x primary block" type="submit"><i class="bi bi-arrow-right-circle"></i>
                                        Update status</button>
                                </form>
                            @else
                                <x-admin.empty message="No further status changes are available." icon="bi-check2-circle" />
                            @endif
                        @else
                            <x-admin.empty message="You do not have permission to change this status." icon="bi-lock" />
                        @endcanany
                    </div>
                </section>

                {{-- Quick actions --}}
                <section class="panel">
                    <header class="panel-head">
                        <h2 class="panel-title">Quick actions</h2>
                    </header>
                    <div class="panel-body">
                        <div class="actions-stack">
                            <button class="btn-x block" type="button" data-bs-toggle="modal"
                                data-bs-target="#application-reminder-modal"><i class="bi bi-envelope"></i> Send
                                reminder</button>
                            <button class="btn-x block" type="button" data-bs-toggle="modal"
                                data-bs-target="#application-interview-modal"><i class="bi bi-calendar-plus"></i> Schedule
                                interview</button>
                            @if ($candidate)
                                <a class="btn-x block" href="{{ route('admin.candidates.show', $candidate) }}"><i
                                        class="bi bi-person"></i> Open candidate profile</a>
                            @endif
                        </div>
                    </div>
                </section>

                {{-- Status history --}}
                <section class="panel">
                    <header class="panel-head">
                        <div>
                            <h2 class="panel-title">Status history</h2>
                            <p class="panel-sub">{{ $application->histories->count() }} changes</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        @if ($application->histories->isNotEmpty())
                            <ol class="timeline">
                                @foreach ($application->histories->sortByDesc('created_at') as $history)
                                    <li>
                                        <span class="pin"></span>
                                        <div style="min-width:0">
                                            <div class="tl-title">{{ $history->from_status?->label() ?? 'Created' }}<i
                                                    class="bi bi-arrow-right"></i>{{ $history->to_status?->label() }}</div>
                                            <div class="sub">
                                                {{ $history->created_at?->format('M j, Y g:i A') }}@if ($history->changedBy)
                                                &middot; {{ $history->changedBy->name }}@endif</div>
                                            @if ($history->note)
                                                <div class="tl-note">{{ $history->note }}</div>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        @else
                            <x-admin.empty message="No status history recorded." icon="bi-clock-history" />
                        @endif
                    </div>
                </section>

                {{-- Details --}}
                <section class="panel">
                    <header class="panel-head">
                        <h2 class="panel-title">Details</h2>
                    </header>
                    <div class="panel-body flush">
                        <div class="kv"><span class="k">Reviewer</span><span
                                class="v">{{ $application->reviewer?->name ?? 'Not assigned' }}</span></div>
                        <div class="kv">
                            <span class="k">CV snapshot</span>
                            <span class="v">
                                @if ($application->cv_snapshot_path)
                                    <a class="link"
                                        href="{{ route('admin.applications.cv', $application) }}">{{ $application->cv_original_name ?: 'Download CV' }}</a>
                                @else
                                    <span class="muted">Not available</span>
                                @endif
                            </span>
                        </div>
                        <div class="kv"><span class="k">Database ID</span><span class="v">{{ $application->id }}</span>
                        </div>
                        @if ($application->trashed())
                            <div class="kv"><span class="k">Deleted</span><span
                                    class="v">{{ $application->deleted_at?->format('M j, Y g:i A') }}</span></div>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>

    {{-- ============ Reminder modal ============ --}}
    <x-admin.modal id="application-reminder-modal" title="Send application reminder">
        <form id="application-reminder-form" method="POST" action="{{ route('admin.applications.bulk-reminders') }}">
            @csrf
            <input type="hidden" name="application_ids[]" value="{{ $application->id }}">
            <x-admin.field label="Subject" name="subject" :value="old('subject')" placeholder="Application reminder"
                required />
            <x-admin.field label="Message" name="message" type="textarea" :rows="8" :value="old('message')" required />
        </form>

        <x-slot:footer>
            <x-admin.button variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
            <x-admin.button type="submit" form="application-reminder-form" icon="bi-envelope">Send reminder</x-admin.button>
        </x-slot:footer>
    </x-admin.modal>

    {{-- ============ Interview modal ============ --}}
    <x-admin.modal id="application-interview-modal" title="Schedule application interview" size="lg">
        <form id="application-interview-form" method="POST" action="{{ route('admin.applications.bulk-interviews') }}">
            @csrf
            <input type="hidden" name="application_ids[]" value="{{ $application->id }}">
            <div class="row g-3">
                <div class="col-md-4">
                    <x-admin.field label="Date" name="interview_date" type="date" :value="old('interview_date', date('Y-m-d'))" required />
                </div>
                <div class="col-md-4">
                    <x-admin.field label="Time" name="interview_time" type="time" :value="old('interview_time', '09:00')"
                        required />
                </div>
                <div class="col-md-4">
                    <x-admin.field label="Duration (minutes)" name="duration_minutes" type="number" min="5" max="600"
                        :value="old('duration_minutes', 30)" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Interview type" name="type" type="select" :options="$interviewTypes"
                        :value="old('type')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Registered interviewer" name="interviewer_user_id" type="select" searchable
                        :options="$interviewers->pluck('name', 'id')->all()" :value="old('interviewer_user_id')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Interviewer name" name="interviewer_name" :value="old('interviewer_name')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Interviewer email" name="interviewer_email" type="email"
                        :value="old('interviewer_email')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Meeting link" name="meeting_link" type="url" :value="old('meeting_link')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Location" name="location" :value="old('location')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Notes" name="notes" type="textarea" :rows="3" :value="old('notes')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Instructions" name="instructions" type="textarea" :rows="3"
                        :value="old('instructions')" />
                </div>
                <div class="col-12">
                    <input type="hidden" name="notify" value="0">
                    <x-admin.field label="Notify candidate" name="notify" type="checkbox" :value="old('notify', true)"
                        placeholder="Send interview notification" />
                </div>
            </div>
        </form>

        <x-slot:footer>
            <x-admin.button variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
            <x-admin.button type="submit" form="application-interview-form" icon="bi-calendar-plus">Schedule
                interview</x-admin.button>
        </x-slot:footer>
    </x-admin.modal>
@endsection