@php
    $interview = $interview ?? null;
    $mode = $mode ?? ($interview ? 'edit' : 'create');
    $selectedApp = old('application_id', $interview?->application_id);
    $selectedInterviewer = old('interviewer_user_id', $interview?->interviewer_user_id);
    $selectedType = old('type', $interview?->type?->value);
    $selectedStatus = old('status', $interview?->status?->value ?? 'scheduled');
    $durationValue = old('duration_minutes', $interview?->duration_minutes ?? 30);
    $cancelUrl = $interview ? route('admin.interviews.show', $interview) : route('admin.interviews.index');
@endphp

<style>
    .ivf {
        --f-blue: #1d4ed8;
        --f-blue-dark: #1e3a8a;
        --f-ink: #0f172a;
        --f-text: #334155;
        --f-muted: #64748b;
        --f-line: #e5e9f0;
        --f-soft: #f6f8fb;
        --f-danger: #dc2626;
        color: var(--f-text);
    }

    .ivf a { text-decoration: none; }

    /* ---------- Panels ---------- */
    .ivf .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
    .ivf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
    .ivf .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
    .ivf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
    .ivf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
    .ivf .panel-body { padding: 1.35rem; }
    .ivf .panel-body.flush { padding: 0; }

    /* ---------- Fields ---------- */
    .ivf .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); }
    .ivf .req { margin-left: .15rem; color: var(--f-danger); }
    .ivf .hint { margin-top: .4rem; font-size: .78rem; color: var(--f-muted); }
    .ivf .err { margin-top: .4rem; font-size: .8rem; font-weight: 500; color: var(--f-danger); }

    .ivf .form-control,
    .ivf .form-select { min-height: 2.75rem; border-radius: .65rem; border-color: var(--f-line); background-color: var(--f-soft); font-size: .92rem; transition: border-color .15s, box-shadow .15s, background-color .15s; }
    .ivf textarea.form-control { padding-top: .7rem; padding-bottom: .7rem; line-height: 1.6; }
    .ivf .form-control::placeholder { color: #a8b3c4; }
    .ivf .form-control:focus,
    .ivf .form-select:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); }
    .ivf .form-control.is-invalid,
    .ivf .form-select.is-invalid { border-color: var(--f-danger); background-image: none; }
    .ivf .form-select.is-invalid { background-image: var(--bs-form-select-bg-img); }

    .ivf .addon { position: relative; }
    .ivf .addon > .bi { position: absolute; left: .9rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
    .ivf .addon .form-control { padding-left: 2.6rem; }

    /* ---------- Application summary ---------- */
    .ivf .summary { margin-top: .85rem; border: 1px dashed #cbd5e1; border-radius: .8rem; background: var(--f-soft); overflow: hidden; }
    .ivf .summary-empty { display: flex; align-items: center; gap: .6rem; padding: .85rem 1rem; font-size: .84rem; color: var(--f-muted); }
    .ivf .summary.is-filled { border-style: solid; border-color: #c7d6fb; background: #f5f8ff; }
    .ivf .summary-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .ivf .summary-cell { display: flex; gap: .75rem; padding: .9rem 1rem; min-width: 0; }
    .ivf .summary-cell + .summary-cell { border-left: 1px solid #dbe5fb; }
    .ivf .summary-icon { flex: none; width: 2rem; height: 2rem; display: grid; place-items: center; border-radius: .55rem; background: #e3ebff; color: var(--f-blue); font-size: .92rem; }
    .ivf .summary-label { font-size: .72rem; font-weight: 600; color: var(--f-muted); }
    .ivf .summary-main { font-size: .86rem; font-weight: 700; color: var(--f-ink); word-break: break-word; }
    .ivf .summary-meta { font-size: .76rem; color: var(--f-muted); word-break: break-word; }
    .ivf .summary-foot { padding: .5rem 1rem; border-top: 1px solid #dbe5fb; font-size: .76rem; color: var(--f-muted); }
    .ivf .summary-foot b { color: var(--f-blue-dark); }

    @media (max-width: 767.98px) {
        .ivf .summary-grid { grid-template-columns: 1fr; }
        .ivf .summary-cell + .summary-cell { border-left: 0; border-top: 1px solid #dbe5fb; }
    }

    /* ---------- Duration chips ---------- */
    .ivf .quick { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .5rem; }
    .ivf .quick button { padding: .15rem .6rem; border: 1px solid var(--f-line); border-radius: 999px; background: #fff; font-size: .74rem; font-weight: 700; color: var(--f-muted); transition: background-color .15s, border-color .15s, color .15s; }
    .ivf .quick button:hover { border-color: #b7c9f5; color: var(--f-blue); }
    .ivf .quick button.is-on { border-color: var(--f-blue); background: #eff4ff; color: var(--f-blue-dark); }

    /* ---------- Toggle ---------- */
    .ivf .toggle-row { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .85rem 1rem; border: 1px solid var(--f-line); border-radius: .75rem; background: var(--f-soft); }
    .ivf .toggle-row .t { font-size: .88rem; font-weight: 700; color: var(--f-ink); }
    .ivf .toggle-row .s { font-size: .76rem; color: var(--f-muted); }
    .ivf .form-switch { margin: 0; padding: 0; min-height: 0; }
    .ivf .form-switch .form-check-input { width: 2.5rem; height: 1.4rem; margin: 0; float: none; cursor: pointer; border-color: #cbd5e1; }
    .ivf .form-switch .form-check-input:checked { background-color: var(--f-blue); border-color: var(--f-blue); }
    .ivf .form-switch .form-check-input:focus { box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); border-color: var(--f-blue); }

    /* ---------- Identifiers ---------- */
    .ivf .kv { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; padding: .75rem 1.35rem; border-top: 1px solid #eef1f6; font-size: .84rem; }
    .ivf .kv:first-child { border-top: 0; }
    .ivf .kv .k { flex: none; color: var(--f-muted); }
    .ivf .kv .v { min-width: 0; font-weight: 600; text-align: right; color: var(--f-ink); word-break: break-word; }

    /* ---------- Action bar ---------- */
    .ivf .action-bar { position: sticky; bottom: 0; z-index: 10; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-top: .5rem; padding: .85rem 1.25rem; border: 1px solid var(--f-line); border-radius: .9rem; background: rgba(255, 255, 255, .92); -webkit-backdrop-filter: saturate(180%) blur(10px); backdrop-filter: saturate(180%) blur(10px); box-shadow: 0 -8px 24px -14px rgba(15, 23, 42, .25); }
    .ivf .ab-info { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; font-size: .84rem; color: var(--f-muted); }
    .ivf .id-chip { padding: .15rem .6rem; border: 1px solid var(--f-line); border-radius: 999px; background: var(--f-soft); font-size: .78rem; font-weight: 700; color: var(--f-text); }

    .ivf .btn-primary-x,
    .ivf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.25rem; border-radius: .65rem; font-size: .9rem; font-weight: 700; transition: background-color .15s, border-color .15s, color .15s, opacity .15s; }
    .ivf .btn-primary-x { border: 0; background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
    .ivf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
    .ivf .btn-primary-x:disabled { opacity: .6; cursor: not-allowed; }
    .ivf .btn-ghost-x { border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
    .ivf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }
    .ivf .btn-ghost-x.warn { color: #b45309; }
    .ivf .btn-ghost-x.warn:hover { background: #fffbeb; border-color: #fcd9a0; color: #92400e; }

    .ivf .btn-primary-x:focus-visible,
    .ivf .btn-ghost-x:focus-visible,
    .ivf .quick button:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; }

    @media (prefers-reduced-motion: reduce) { .ivf * { transition: none !important; } }
</style>

<div class="ivf">
    <div class="row g-3">
        {{-- =================== Main column =================== --}}
        <div class="col-lg-8">
            {{-- Application --}}
            <section class="panel">
                <header class="panel-head">
                    <span class="panel-icon"><i class="bi bi-person-badge"></i></span>
                    <div>
                        <h2 class="panel-title">Application</h2>
                        <p class="panel-sub">Who is being interviewed, and for which job</p>
                    </div>
                </header>

                <div class="panel-body">
                    <label class="form-label" for="application_id">Candidate, application and job<span class="req" aria-hidden="true">*</span></label>
                    <select class="form-select @error('application_id') is-invalid @enderror" id="application_id" name="application_id" data-searchable data-placeholder="Select application" required>
                        <option value="">Select candidate/application/job</option>
                        @foreach ($applications as $application)
                            @php
                                $cand = $application->candidate;
                                $job = $application->job;
                            @endphp
                            <option value="{{ $application->id }}"
                                data-candidate-id="{{ $cand?->candidate_id }}"
                                data-candidate-name="{{ $cand?->user?->name }}"
                                data-candidate-email="{{ $cand?->user?->email }}"
                                data-job-id="{{ $job?->job_id }}"
                                data-job-title="{{ $job?->title }}"
                                data-company="{{ $job?->company?->name }}"
                                data-application-label="{{ $application->application_id }}"
                                @selected((string) $selectedApp === (string) $application->id)>
                                {{ $application->application_id }} — {{ $cand?->user?->name }} ({{ $cand?->candidate_id }}) — {{ $job?->title }} ({{ $job?->job_id }}) @if ($job?->company) — {{ $job->company->name }} @endif
                            </option>
                        @endforeach
                    </select>
                    @error('application_id')<div class="err">{{ $message }}</div>@enderror

                    <div class="summary" id="applicationSummary" aria-live="polite">
                        <div class="summary-empty" id="summaryEmpty">
                            <i class="bi bi-info-circle"></i>
                            <span>Select an application to view candidate, job and company details.</span>
                        </div>

                        <div id="summaryFilled" hidden>
                            <div class="summary-grid">
                                <div class="summary-cell">
                                    <span class="summary-icon"><i class="bi bi-person"></i></span>
                                    <div style="min-width:0">
                                        <div class="summary-label">Candidate</div>
                                        <div class="summary-main" id="sumCandidate"></div>
                                        <div class="summary-meta" id="sumCandidateMeta"></div>
                                    </div>
                                </div>
                                <div class="summary-cell">
                                    <span class="summary-icon"><i class="bi bi-briefcase"></i></span>
                                    <div style="min-width:0">
                                        <div class="summary-label">Job</div>
                                        <div class="summary-main" id="sumJob"></div>
                                        <div class="summary-meta" id="sumJobMeta"></div>
                                    </div>
                                </div>
                                <div class="summary-cell">
                                    <span class="summary-icon"><i class="bi bi-building"></i></span>
                                    <div style="min-width:0">
                                        <div class="summary-label">Company</div>
                                        <div class="summary-main" id="sumCompany"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="summary-foot">Application <b id="sumApp"></b></div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Schedule --}}
            <section class="panel">
                <header class="panel-head">
                    <span class="panel-icon"><i class="bi bi-calendar-event"></i></span>
                    <div>
                        <h2 class="panel-title">Schedule</h2>
                        <p class="panel-sub">When the interview takes place and what kind it is</p>
                    </div>
                </header>

                <div class="panel-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="interview_date">Interview date<span class="req" aria-hidden="true">*</span></label>
                            <input type="date" class="form-control @error('interview_date') is-invalid @enderror" id="interview_date" name="interview_date" value="{{ old('interview_date', optional($interview?->interview_date)->format('Y-m-d')) }}" required>
                            @error('interview_date')<div class="err">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label" for="interview_time">Interview time<span class="req" aria-hidden="true">*</span></label>
                            <input type="time" class="form-control @error('interview_time') is-invalid @enderror" id="interview_time" name="interview_time" value="{{ old('interview_time', $interview?->interview_time ? substr($interview->interview_time, 0, 5) : '') }}" required>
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
                                <option value="">Select type</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type->value }}" @selected($selectedType === $type->value)>{{ $type->label() }}</option>
                                @endforeach
                            </select>
                            @error('type')<div class="err">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="status">Status</label>
                            <select class="form-select @error('status') is-invalid @enderror" id="status" name="status">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>{{ $status->label() }}</option>
                                @endforeach
                            </select>
                            @error('status')<div class="err">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </section>

            {{-- Where + guidance --}}
            <section class="panel">
                <header class="panel-head">
                    <span class="panel-icon"><i class="bi bi-geo-alt"></i></span>
                    <div>
                        <h2 class="panel-title">Location and guidance</h2>
                        <p class="panel-sub">Where to join and what the candidate should know</p>
                    </div>
                </header>

                <div class="panel-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="meeting_link">Meeting link</label>
                            <div class="addon">
                                <i class="bi bi-camera-video"></i>
                                <input type="url" class="form-control @error('meeting_link') is-invalid @enderror" id="meeting_link" name="meeting_link" value="{{ old('meeting_link', $interview?->meeting_link) }}" placeholder="https://...">
                            </div>
                            @error('meeting_link')<div class="err">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="location">Location</label>
                            <div class="addon">
                                <i class="bi bi-geo-alt"></i>
                                <input type="text" class="form-control @error('location') is-invalid @enderror" id="location" name="location" value="{{ old('location', $interview?->location) }}">
                            </div>
                            @error('location')<div class="err">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="instructions">Instructions</label>
                            <textarea class="form-control @error('instructions') is-invalid @enderror" id="instructions" name="instructions" rows="4">{{ old('instructions', $interview?->instructions) }}</textarea>
                            @error('instructions')<div class="err">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="notes">Notes</label>
                            <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="4">{{ old('notes', $interview?->notes) }}</textarea>
                            @error('notes')<div class="err">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- =================== Side column =================== --}}
        <div class="col-lg-4">
            {{-- Interviewer --}}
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
                                <option value="{{ $user->id }}" data-name="{{ $user->name }}" data-email="{{ $user->email }}" @selected((string) $selectedInterviewer === (string) $user->id)>{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                        @error('interviewer_user_id')<div class="err">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="interviewer_name">Interviewer name</label>
                        <input type="text" class="form-control @error('interviewer_name') is-invalid @enderror" id="interviewer_name" name="interviewer_name" value="{{ old('interviewer_name', $interview?->interviewer_name) }}">
                        @error('interviewer_name')<div class="err">{{ $message }}</div>@enderror
                    </div>

                    <div>
                        <label class="form-label" for="interviewer_email">Interviewer email</label>
                        <div class="addon">
                            <i class="bi bi-envelope"></i>
                            <input type="email" class="form-control @error('interviewer_email') is-invalid @enderror" id="interviewer_email" name="interviewer_email" value="{{ old('interviewer_email', $interview?->interviewer_email) }}">
                        </div>
                        @error('interviewer_email')<div class="err">{{ $message }}</div>@enderror
                    </div>
                </div>
            </section>

            {{-- Notifications --}}
            <section class="panel">
                <header class="panel-head">
                    <span class="panel-icon"><i class="bi bi-bell"></i></span>
                    <div>
                        <h2 class="panel-title">Notifications</h2>
                        <p class="panel-sub">Let the candidate know</p>
                    </div>
                </header>

                <div class="panel-body">
                    <div class="toggle-row">
                        <label for="notify" class="mb-0" style="cursor:pointer">
                            <div class="t">Send invitation email</div>
                            <div class="s">Queued via EmailService and logged in Email Logs</div>
                        </label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" value="1" id="notify" name="notify" @checked(old('notify', $mode === 'create' ? '1' : '0') == '1')>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Identifiers --}}
            @if ($interview)
                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-hash"></i></span>
                        <h2 class="panel-title">Interview identifiers</h2>
                    </header>

                    <div class="panel-body flush">
                        <div class="kv"><span class="k">Interview ID</span><span class="v">{{ $interview->interview_id }}</span></div>
                        <div class="kv"><span class="k">DB ID</span><span class="v">#{{ $interview->id }}</span></div>
                        <div class="kv"><span class="k">Application ID</span><span class="v">{{ $interview->application?->application_id }}</span></div>
                        <div class="kv"><span class="k">Candidate ID</span><span class="v">{{ $interview->application?->candidate?->candidate_id }}</span></div>
                        <div class="kv"><span class="k">Job ID</span><span class="v">{{ $interview->application?->job?->job_id }}</span></div>
                        <div class="kv"><span class="k">Batch</span><span class="v">{{ $interview->batch_id ?: '—' }}</span></div>
                    </div>
                </section>
            @endif
        </div>
    </div>

    {{-- =================== Action bar =================== --}}
    <div class="action-bar">
        <div class="ab-info">
            @if ($interview)
                <span class="id-chip">{{ $interview->interview_id }}</span>
                <span>Editing this interview</span>
            @else
                <i class="bi bi-info-circle"></i>
                <span>The candidate is only emailed if invitations are switched on.</span>
            @endif
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a class="btn-ghost-x" href="{{ $cancelUrl }}">Cancel</a>
            @if ($interview)
                <a class="btn-ghost-x warn" href="{{ route('admin.interviews.reschedule', $interview) }}"><i class="bi bi-calendar2-week"></i> Open reschedule form</a>
            @endif
            <button type="submit" class="btn-primary-x" id="saveInterview">
                <i class="bi bi-check-lg"></i> {{ $mode === 'create' ? 'Schedule interview' : 'Save changes' }}
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        var appSelect = document.getElementById('application_id');
        var interviewerSelect = document.getElementById('interviewer_user_id');
        var interviewerName = document.getElementById('interviewer_name');
        var interviewerEmail = document.getElementById('interviewer_email');

        var summaryBox = document.getElementById('applicationSummary');
        var summaryEmpty = document.getElementById('summaryEmpty');
        var summaryFilled = document.getElementById('summaryFilled');

        function setText(id, value) {
            var el = document.getElementById(id);
            if (el) el.textContent = value || '';
        }

        function updateSummary() {
            if (!appSelect || !summaryBox) return;
            var opt = appSelect.options[appSelect.selectedIndex];

            if (!opt || !opt.value) {
                summaryBox.classList.remove('is-filled');
                summaryEmpty.hidden = false;
                summaryFilled.hidden = true;
                return;
            }

            var d = opt.dataset;
            setText('sumCandidate', d.candidateName || 'Unknown candidate');
            setText('sumCandidateMeta', [d.candidateId, d.candidateEmail].filter(Boolean).join(' · '));
            setText('sumJob', d.jobTitle || 'Job unavailable');
            setText('sumJobMeta', d.jobId || '');
            setText('sumCompany', d.company || '—');
            setText('sumApp', d.applicationLabel || '');

            summaryBox.classList.add('is-filled');
            summaryEmpty.hidden = true;
            summaryFilled.hidden = false;
        }

        function updateInterviewer() {
            if (!interviewerSelect) return;
            var opt = interviewerSelect.options[interviewerSelect.selectedIndex];
            if (!opt || !opt.value) return;
            if (interviewerName && (!interviewerName.value || interviewerName.dataset.autofilled === '1')) {
                interviewerName.value = opt.dataset.name || '';
                interviewerName.dataset.autofilled = '1';
            }
            if (interviewerEmail && (!interviewerEmail.value || interviewerEmail.dataset.autofilled === '1')) {
                interviewerEmail.value = opt.dataset.email || '';
                interviewerEmail.dataset.autofilled = '1';
            }
        }

        if (appSelect) appSelect.addEventListener('change', updateSummary);
        if (interviewerSelect) interviewerSelect.addEventListener('change', updateInterviewer);
        if (interviewerName) interviewerName.addEventListener('input', function () { interviewerName.dataset.autofilled = '0'; });
        if (interviewerEmail) interviewerEmail.addEventListener('input', function () { interviewerEmail.dataset.autofilled = '0'; });
        updateSummary();

        /* Duration quick-picks */
        var duration = document.getElementById('duration_minutes');
        var chips = Array.prototype.slice.call(document.querySelectorAll('.ivf .quick button'));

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

        /* Prevent double submit */
        var save = document.getElementById('saveInterview');
        if (save && save.form) {
            save.form.addEventListener('submit', function () {
                setTimeout(function () { save.disabled = true; }, 0);
            });
        }
    })();
</script>
@endpush