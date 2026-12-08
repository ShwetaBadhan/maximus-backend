@extends('admin.layouts.master')

@section('title', 'Reschedule Interview '.$interview->interview_id)
@section('heading', 'Reschedule Interview')
@section('subheading', $interview->interview_id.' — '.$interview->application?->candidate?->user?->name)

@section('content')
    @php
        $app = $interview->application;
        $candidateName = $app?->candidate?->user?->name;
        $currentDate = $interview->interview_date?->format('Y-m-d');
        $currentTime = $interview->interview_time ? substr($interview->interview_time, 0, 5) : '';
        $durationValue = old('duration_minutes', $interview->duration_minutes ?? 30);
        $markRescheduled = old('mark_rescheduled', '1') == '1';
    @endphp

    <style>
        .rf {
            --f-blue: #1d4ed8;
            --f-blue-dark: #1e3a8a;
            --f-amber: #d97706;
            --f-ink: #0f172a;
            --f-text: #334155;
            --f-muted: #64748b;
            --f-line: #e5e9f0;
            --f-soft: #f6f8fb;
            --f-danger: #dc2626;
            color: var(--f-text);
            font-variant-numeric: tabular-nums;
        }

        .rf a { text-decoration: none; }

        .rf .topline { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: 1rem; }
        .rf .back { display: inline-flex; align-items: center; gap: .4rem; font-size: .85rem; font-weight: 600; color: var(--f-muted); }
        .rf .back:hover { color: var(--f-blue); }

        /* ---------- Panels ---------- */
        .rf .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .rf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .rf .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
        .rf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .rf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .rf .panel-body { padding: 1.35rem; }
        .rf .panel-body.flush { padding: 0; }

        /* ---------- Current → New comparison ---------- */
        .rf .compare { display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: stretch; margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); overflow: hidden; }
        .rf .slot { display: flex; align-items: center; gap: 1rem; padding: 1.15rem 1.4rem; min-width: 0; }
        .rf .slot.new { background: #f5f8ff; }
        .rf .slot-label { margin-bottom: .15rem; font-size: .74rem; font-weight: 700; color: var(--f-muted); }
        .rf .slot.new .slot-label { color: var(--f-blue); }
        .rf .slot-main { font-size: 1rem; font-weight: 800; letter-spacing: -.02em; color: var(--f-ink); }
        .rf .slot-sub { font-size: .82rem; color: var(--f-muted); }

        .rf .date-tile { flex: none; width: 3.8rem; padding: .4rem 0; text-align: center; border: 1px solid var(--f-line); border-radius: .8rem; background: var(--f-soft); line-height: 1.1; }
        .rf .date-tile .m { font-size: .68rem; font-weight: 700; color: var(--f-muted); }
        .rf .date-tile .d { font-size: 1.5rem; font-weight: 800; letter-spacing: -.03em; color: var(--f-ink); }
        .rf .slot.new .date-tile { border-color: #bcd0fb; background: #fff; }
        .rf .slot.new .date-tile .m,
        .rf .slot.new .date-tile .d { color: var(--f-blue); }

        .rf .arrow { display: grid; place-items: center; padding: 0 .25rem; color: #94a3b8; font-size: 1.15rem; border-left: 1px solid #eef1f6; border-right: 1px solid #dbe5fb; background: #fff; width: 3rem; }

        .rf .shift { display: inline-flex; align-items: center; gap: .35rem; margin-top: .35rem; padding: .1rem .6rem; border-radius: 999px; background: #eef2f7; color: #475569; font-size: .74rem; font-weight: 700; }
        .rf .shift.changed { background: #fef3c7; color: #92400e; }

        @media (max-width: 767.98px) {
            .rf .compare { grid-template-columns: 1fr; }
            .rf .arrow { width: auto; padding: .35rem 0; border: 0; border-top: 1px solid #eef1f6; border-bottom: 1px solid #dbe5fb; transform: rotate(90deg); height: 2.2rem; }
        }

        /* ---------- Fields ---------- */
        .rf .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); }
        .rf .req { margin-left: .15rem; color: var(--f-danger); }
        .rf .err { margin-top: .4rem; font-size: .8rem; font-weight: 500; color: var(--f-danger); }
        .rf .hint { margin-top: .5rem; font-size: .78rem; line-height: 1.5; color: var(--f-muted); }

        .rf .form-control,
        .rf .form-select { min-height: 2.75rem; border-radius: .65rem; border-color: var(--f-line); background-color: var(--f-soft); font-size: .92rem; transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .rf textarea.form-control { padding-top: .7rem; padding-bottom: .7rem; line-height: 1.6; }
        .rf .form-control:focus,
        .rf .form-select:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); }
        .rf .form-control.is-invalid,
        .rf .form-select.is-invalid { border-color: var(--f-danger); background-image: none; }
        .rf .form-select.is-invalid { background-image: var(--bs-form-select-bg-img); }

        .rf .addon { position: relative; }
        .rf .addon > .bi { position: absolute; left: .9rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
        .rf .addon .form-control { padding-left: 2.6rem; }

        .rf .quick { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .5rem; }
        .rf .quick button { padding: .15rem .6rem; border: 1px solid var(--f-line); border-radius: 999px; background: #fff; font-size: .74rem; font-weight: 700; color: var(--f-muted); transition: background-color .15s, border-color .15s, color .15s; }
        .rf .quick button:hover { border-color: #b7c9f5; color: var(--f-blue); }
        .rf .quick button.is-on { border-color: var(--f-blue); background: #eff4ff; color: var(--f-blue-dark); }

        /* ---------- Option cards ---------- */
        .rf .options { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; }
        .rf .option input { position: absolute; opacity: 0; pointer-events: none; }

        .rf .option label { display: flex; align-items: flex-start; gap: .75rem; height: 100%; margin: 0; padding: .9rem 1rem; border: 1px solid var(--f-line); border-radius: .8rem; background: #fff; cursor: pointer; transition: border-color .15s, background-color .15s, box-shadow .15s; }
        .rf .option label:hover { border-color: #b7c9f5; }
        .rf .option .radio-dot { flex: none; width: 1.1rem; height: 1.1rem; margin-top: .15rem; border: 2px solid #b6c2d4; border-radius: 50%; background: #fff; position: relative; transition: border-color .15s; }
        .rf .option .t { display: block; font-size: .88rem; font-weight: 700; color: var(--f-ink); }
        .rf .option .s { display: block; margin-top: .1rem; font-size: .78rem; line-height: 1.45; color: var(--f-muted); }
        .rf .option input:checked + label { border-color: var(--f-blue); background: #f5f8ff; box-shadow: 0 0 0 3px rgba(29, 78, 216, .1); }
        .rf .option input:checked + label .radio-dot { border-color: var(--f-blue); }
        .rf .option input:checked + label .radio-dot::after { content: ""; position: absolute; inset: 2px; border-radius: 50%; background: var(--f-blue); }
        .rf .option input:focus-visible + label { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; }

        @media (max-width: 575.98px) { .rf .options { grid-template-columns: 1fr; } }

        /* ---------- Toggle ---------- */
        .rf .toggle-row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .85rem 1rem; border: 1px solid var(--f-line); border-radius: .75rem; background: var(--f-soft); }
        .rf .toggle-row .t { font-size: .88rem; font-weight: 700; color: var(--f-ink); }
        .rf .toggle-row .s { font-size: .76rem; color: var(--f-muted); }
        .rf .form-switch { margin: 0; padding: 0; min-height: 0; }
        .rf .form-switch .form-check-input { width: 2.5rem; height: 1.4rem; margin: 0; float: none; cursor: pointer; border-color: #cbd5e1; }
        .rf .form-switch .form-check-input:checked { background-color: var(--f-blue); border-color: var(--f-blue); }
        .rf .form-switch .form-check-input:focus { box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); border-color: var(--f-blue); }

        /* ---------- Key/value ---------- */
        .rf .kv { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; padding: .75rem 1.35rem; border-top: 1px solid #eef1f6; font-size: .84rem; }
        .rf .kv:first-child { border-top: 0; }
        .rf .kv .k { flex: none; color: var(--f-muted); }
        .rf .kv .v { min-width: 0; font-weight: 600; text-align: right; color: var(--f-ink); word-break: break-word; }

        /* ---------- Action bar ---------- */
        .rf .action-bar { position: sticky; bottom: 0; z-index: 10; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-top: .5rem; padding: .85rem 1.25rem; border: 1px solid var(--f-line); border-radius: .9rem; background: rgba(255, 255, 255, .92); -webkit-backdrop-filter: saturate(180%) blur(10px); backdrop-filter: saturate(180%) blur(10px); box-shadow: 0 -8px 24px -14px rgba(15, 23, 42, .25); }
        .rf .ab-info { display: flex; align-items: center; gap: .5rem; font-size: .84rem; color: var(--f-muted); }

        .rf .btn-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.25rem; border: 1px solid var(--f-line); border-radius: .65rem; background: #fff; color: var(--f-text); font-size: .9rem; font-weight: 700; white-space: nowrap; transition: background-color .15s, border-color .15s, color .15s, opacity .15s; }
        .rf .btn-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }
        .rf .btn-x.sm { height: 2.3rem; padding: 0 .95rem; font-size: .84rem; }
        .rf .btn-save { border: 0; background: var(--f-amber); color: #fff; box-shadow: 0 10px 20px -12px rgba(217, 119, 6, .8); }
        .rf .btn-save:hover { background: #b45309; color: #fff; }
        .rf .btn-save:disabled { opacity: .6; cursor: not-allowed; }

        .rf .back:focus-visible,
        .rf .btn-x:focus-visible,
        .rf .quick button:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        @media (prefers-reduced-motion: reduce) { .rf * { transition: none !important; } }
    </style>

    <div class="rf">
        <div class="topline">
            <a class="back" href="{{ route('admin.interviews.show', $interview) }}"><i class="bi bi-arrow-left"></i> Back to interview</a>
            <a class="btn-x sm" href="{{ route('admin.interviews.edit', $interview) }}"><i class="bi bi-pencil"></i> Full edit</a>
        </div>

        {{-- ============ Current → New ============ --}}
        <section class="compare" aria-label="Schedule change preview" data-current-date="{{ $currentDate }}" data-current-time="{{ $currentTime }}" id="compare">
            <div class="slot">
                <div class="date-tile" aria-hidden="true">
                    <div class="m">{{ $interview->interview_date?->format('M') }}</div>
                    <div class="d">{{ $interview->interview_date?->format('j') }}</div>
                </div>
                <div style="min-width:0">
                    <div class="slot-label">Current schedule</div>
                    <div class="slot-main">{{ $interview->interview_date?->format('D, M j, Y') }}</div>
                    <div class="slot-sub">{{ $interview->interview_time }} &middot; {{ $interview->duration_minutes }} min &middot; {{ $interview->status?->label() }}</div>
                </div>
            </div>

            <div class="arrow" aria-hidden="true"><i class="bi bi-arrow-right"></i></div>

            <div class="slot new" aria-live="polite">
                <div class="date-tile" aria-hidden="true">
                    <div class="m" id="newMonth">—</div>
                    <div class="d" id="newDay">—</div>
                </div>
                <div style="min-width:0">
                    <div class="slot-label">New schedule</div>
                    <div class="slot-main" id="newDate">Pick a date</div>
                    <div class="slot-sub" id="newTime">&nbsp;</div>
                    <span class="shift" id="shiftNote"><i class="bi bi-dash-circle"></i> No change yet</span>
                </div>
            </div>
        </section>

        <form method="POST" id="rescheduleForm" action="{{ route('admin.interviews.reschedule.store', $interview) }}">
            @csrf
            <input type="hidden" name="application_id" value="{{ $interview->application_id }}">

            <div class="row g-3">
                {{-- =================== Main column =================== --}}
                <div class="col-lg-8">
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-calendar-event"></i></span>
                            <div>
                                <h2 class="panel-title">New schedule</h2>
                                <p class="panel-sub">Choose the new date, time and format</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label" for="interview_date">Interview date<span class="req" aria-hidden="true">*</span></label>
                                    <input type="date" class="form-control @error('interview_date') is-invalid @enderror" id="interview_date" name="interview_date" value="{{ old('interview_date', $currentDate) }}" required>
                                    @error('interview_date')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label" for="interview_time">Interview time<span class="req" aria-hidden="true">*</span></label>
                                    <input type="time" class="form-control @error('interview_time') is-invalid @enderror" id="interview_time" name="interview_time" value="{{ old('interview_time', $currentTime) }}" required>
                                    @error('interview_time')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label" for="duration_minutes">Duration (minutes)</label>
                                    <input type="number" min="5" max="600" class="form-control @error('duration_minutes') is-invalid @enderror" id="duration_minutes" name="duration_minutes" value="{{ $durationValue }}">
                                    <div class="quick" role="group" aria-label="Common durations">
                                        @foreach ([15, 30, 45, 60, 90] as $minutes)
                                            <button type="button" data-minutes="{{ $minutes }}">{{ $minutes }}m</button>
                                        @endforeach
                                    </div>
                                    @error('duration_minutes')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="type">Interview type</label>
                                    <select class="form-select @error('type') is-invalid @enderror" id="type" name="type">
                                        @foreach ($types as $type)
                                            <option value="{{ $type->value }}" @selected(old('type', $interview->type?->value) === $type->value)>{{ $type->label() }}</option>
                                        @endforeach
                                    </select>
                                    @error('type')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="meeting_link">Meeting link</label>
                                    <div class="addon">
                                        <i class="bi bi-camera-video"></i>
                                        <input type="url" class="form-control @error('meeting_link') is-invalid @enderror" id="meeting_link" name="meeting_link" value="{{ old('meeting_link', $interview->meeting_link) }}">
                                    </div>
                                    @error('meeting_link')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="location">Location</label>
                                    <div class="addon">
                                        <i class="bi bi-geo-alt"></i>
                                        <input type="text" class="form-control @error('location') is-invalid @enderror" id="location" name="location" value="{{ old('location', $interview->location) }}">
                                    </div>
                                    @error('location')<div class="err">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-flag"></i></span>
                            <div>
                                <h2 class="panel-title">Reschedule status</h2>
                                <p class="panel-sub">How this interview should be labelled afterwards</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="options" role="radiogroup" aria-label="Reschedule status">
                                <div class="option">
                                    <input type="radio" name="mark_rescheduled" id="mark_rescheduled_yes" value="1" @checked($markRescheduled)>
                                    <label for="mark_rescheduled_yes">
                                        <span class="radio-dot"></span>
                                        <span>
                                            <span class="t">Mark as Rescheduled</span>
                                            <span class="s">The interview status changes to Rescheduled.</span>
                                        </span>
                                    </label>
                                </div>

                                <div class="option">
                                    <input type="radio" name="mark_rescheduled" id="mark_rescheduled_no" value="0" @checked(old('mark_rescheduled') == '0')>
                                    <label for="mark_rescheduled_no">
                                        <span class="radio-dot"></span>
                                        <span>
                                            <span class="t">Keep as Scheduled</span>
                                            <span class="s">Update the time but keep the status as Scheduled.</span>
                                        </span>
                                    </label>
                                </div>
                            </div>

                            <input type="hidden" name="keep_scheduled" value="0" id="keep_scheduled_flag">
                        </div>
                    </section>

                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-card-text"></i></span>
                            <div>
                                <h2 class="panel-title">Instructions and notes</h2>
                                <p class="panel-sub">What the candidate should know about the new slot</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label" for="instructions">Instructions</label>
                                    <textarea class="form-control @error('instructions') is-invalid @enderror" id="instructions" name="instructions" rows="3">{{ old('instructions', $interview->instructions) }}</textarea>
                                    @error('instructions')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="notes">Notes</label>
                                    <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3">{{ old('notes', $interview->notes) }}</textarea>
                                    @error('notes')<div class="err">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                {{-- =================== Side column =================== --}}
                <div class="col-lg-4">
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-person-workspace"></i></span>
                            <div>
                                <h2 class="panel-title">Interviewer</h2>
                                <p class="panel-sub">Pick a user or enter details by hand</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="mb-3">
                                <label class="form-label" for="interviewer_user_id">Interviewer (user)</label>
                                <select class="form-select @error('interviewer_user_id') is-invalid @enderror" id="interviewer_user_id" name="interviewer_user_id" data-searchable data-placeholder="Select interviewer">
                                    <option value="">Select user</option>
                                    @foreach ($users as $user)
                                        <option value="{{ $user->id }}" data-name="{{ $user->name }}" data-email="{{ $user->email }}" @selected((string) old('interviewer_user_id', $interview->interviewer_user_id) === (string) $user->id)>{{ $user->name }} ({{ $user->email }})</option>
                                    @endforeach
                                </select>
                                @error('interviewer_user_id')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="interviewer_name">Interviewer name</label>
                                <input type="text" class="form-control @error('interviewer_name') is-invalid @enderror" id="interviewer_name" name="interviewer_name" value="{{ old('interviewer_name', $interview->interviewer_name) }}">
                                @error('interviewer_name')<div class="err">{{ $message }}</div>@enderror
                            </div>

                            <div>
                                <label class="form-label" for="interviewer_email">Interviewer email</label>
                                <div class="addon">
                                    <i class="bi bi-envelope"></i>
                                    <input type="email" class="form-control @error('interviewer_email') is-invalid @enderror" id="interviewer_email" name="interviewer_email" value="{{ old('interviewer_email', $interview->interviewer_email) }}">
                                </div>
                                @error('interviewer_email')<div class="err">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </section>

                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-bell"></i></span>
                            <div>
                                <h2 class="panel-title">Notification</h2>
                                <p class="panel-sub">Tell the candidate about the change</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="toggle-row">
                                <label for="notify" class="mb-0" style="cursor:pointer">
                                    <div class="t">Send / update invitation</div>
                                    <div class="s">Also queue an email on submit</div>
                                </label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" value="1" id="notify" name="notify" @checked(old('notify') == '1')>
                                </div>
                            </div>
                            <div class="hint">Rescheduling a scheduled interview triggers an update email automatically when the schedule changes. Use this to also queue one on submit if desired.</div>
                        </div>
                    </section>

                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-info-circle"></i></span>
                            <h2 class="panel-title">Current details</h2>
                        </header>

                        <div class="panel-body flush">
                            <div class="kv"><span class="k">Candidate</span><span class="v">{{ $candidateName ?: '—' }}</span></div>
                            <div class="kv"><span class="k">Job</span><span class="v">{{ $app?->job?->title ?: '—' }}</span></div>
                            <div class="kv"><span class="k">Current date</span><span class="v">{{ $interview->interview_date?->format('M j, Y') }}</span></div>
                            <div class="kv"><span class="k">Current time</span><span class="v">{{ $interview->interview_time }}</span></div>
                            <div class="kv"><span class="k">Status</span><span class="v">{{ $interview->status?->label() }}</span></div>
                        </div>
                    </section>
                </div>
            </div>

            {{-- =================== Action bar =================== --}}
            <div class="action-bar">
                <div class="ab-info">
                    <i class="bi bi-info-circle"></i>
                    <span>Review the new schedule above before saving.</span>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a class="btn-x" href="{{ route('admin.interviews.show', $interview) }}">Cancel</a>
                    <button type="submit" class="btn-x btn-save" id="saveReschedule"><i class="bi bi-calendar2-check"></i> Save reschedule</button>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            /* ---- Reschedule status flag ---- */
            var yes = document.getElementById('mark_rescheduled_yes');
            var no = document.getElementById('mark_rescheduled_no');
            var keep = document.getElementById('keep_scheduled_flag');
            function sync() { if (keep) keep.value = (no && no.checked) ? '1' : '0'; }
            if (yes) yes.addEventListener('change', sync);
            if (no) no.addEventListener('change', sync);
            sync();

            /* ---- Interviewer autofill ---- */
            var interviewerSelect = document.getElementById('interviewer_user_id');
            var interviewerName = document.getElementById('interviewer_name');
            var interviewerEmail = document.getElementById('interviewer_email');
            function updateInterviewer() {
                if (!interviewerSelect) return;
                var opt = interviewerSelect.options[interviewerSelect.selectedIndex];
                if (!opt || !opt.value) return;
                if (interviewerName && (!interviewerName.value || interviewerName.dataset.autofilled === '1')) { interviewerName.value = opt.dataset.name || ''; interviewerName.dataset.autofilled = '1'; }
                if (interviewerEmail && (!interviewerEmail.value || interviewerEmail.dataset.autofilled === '1')) { interviewerEmail.value = opt.dataset.email || ''; interviewerEmail.dataset.autofilled = '1'; }
            }
            if (interviewerSelect) interviewerSelect.addEventListener('change', updateInterviewer);
            if (interviewerName) interviewerName.addEventListener('input', function () { interviewerName.dataset.autofilled = '0'; });
            if (interviewerEmail) interviewerEmail.addEventListener('input', function () { interviewerEmail.dataset.autofilled = '0'; });

            /* ---- Duration quick-picks ---- */
            var duration = document.getElementById('duration_minutes');
            var chips = Array.prototype.slice.call(document.querySelectorAll('.rf .quick button'));
            function markChips() {
                chips.forEach(function (chip) {
                    chip.classList.toggle('is-on', duration && String(duration.value) === chip.dataset.minutes);
                });
            }
            chips.forEach(function (chip) {
                chip.addEventListener('click', function () {
                    if (!duration) return;
                    duration.value = chip.dataset.minutes;
                    markChips();
                });
            });
            if (duration) duration.addEventListener('input', markChips);
            markChips();

            /* ---- Live "new schedule" preview ---- */
            var compare = document.getElementById('compare');
            var dateInput = document.getElementById('interview_date');
            var timeInput = document.getElementById('interview_time');
            if (compare && dateInput && timeInput) {
                var currentDate = compare.dataset.currentDate || '';
                var currentTime = compare.dataset.currentTime || '';
                var elMonth = document.getElementById('newMonth');
                var elDay = document.getElementById('newDay');
                var elDate = document.getElementById('newDate');
                var elTime = document.getElementById('newTime');
                var elShift = document.getElementById('shiftNote');

                function parse(dateStr) {
                    var p = dateStr.split('-');
                    if (p.length !== 3) return null;
                    var d = new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]));
                    return isNaN(d.getTime()) ? null : d;
                }

                function setShift(text, icon, changed) {
                    elShift.className = 'shift' + (changed ? ' changed' : '');
                    elShift.innerHTML = '<i class="bi ' + icon + '"></i> ';
                    elShift.appendChild(document.createTextNode(text));
                }

                function render() {
                    var d = parse(dateInput.value);
                    var t = timeInput.value;

                    if (!d) {
                        elMonth.textContent = '—';
                        elDay.textContent = '—';
                        elDate.textContent = 'Pick a date';
                    } else {
                        elMonth.textContent = d.toLocaleDateString('en-US', { month: 'short' });
                        elDay.textContent = d.getDate();
                        elDate.textContent = d.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
                    }

                    var minutes = duration && duration.value ? duration.value + ' min' : '';
                    elTime.textContent = [t, minutes].filter(Boolean).join(' · ') || '\u00A0';

                    var base = parse(currentDate);
                    if (!d || !base) { setShift('No change yet', 'bi-dash-circle', false); return; }

                    var days = Math.round((d - base) / 86400000);
                    if (days === 0 && t === currentTime) { setShift('No change yet', 'bi-dash-circle', false); }
                    else if (days === 0) { setShift('Same day, new time', 'bi-clock', true); }
                    else if (days > 0) { setShift(days + (days === 1 ? ' day later' : ' days later'), 'bi-arrow-right-circle', true); }
                    else { setShift(Math.abs(days) + (days === -1 ? ' day earlier' : ' days earlier'), 'bi-arrow-left-circle', true); }
                }

                dateInput.addEventListener('input', render);
                timeInput.addEventListener('input', render);
                if (duration) duration.addEventListener('input', render);
                render();
            }

            /* ---- Prevent double submit ---- */
            var form = document.getElementById('rescheduleForm');
            var save = document.getElementById('saveReschedule');
            if (form && save) {
                form.addEventListener('submit', function () {
                    setTimeout(function () { save.disabled = true; }, 0);
                });
            }
        })();
    </script>
@endpush