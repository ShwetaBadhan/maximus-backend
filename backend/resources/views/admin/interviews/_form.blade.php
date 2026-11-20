@php
    $interview = $interview ?? null;
    $mode = $mode ?? ($interview ? 'edit' : 'create');
    $selectedApp = old('application_id', $interview?->application_id);
    $selectedInterviewer = old('interviewer_user_id', $interview?->interviewer_user_id);
    $selectedType = old('type', $interview?->type?->value);
    $selectedStatus = old('status', $interview?->status?->value ?? 'scheduled');
@endphp

<div class="row g-3">
    <div class="col-lg-8">
        <x-admin.card title="Interview details">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label required" for="application_id">Candidate, application and job</label>
                    <select class="form-select @error('application_id') is-invalid @enderror" id="application_id" name="application_id" data-searchable data-placeholder="Select application" required>
                        <option value="">Select candidate/application/job</option>
                        @foreach ($applications as $application)
                            @php($cand = $application->candidate)
                            @php($job = $application->job)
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
                    @error('application_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text" id="applicationSummary">Select an application to view candidate, job and company details.</div>
                </div>

                <div class="col-md-4">
                    <label class="form-label required" for="interview_date">Interview date</label>
                    <input type="date" class="form-control @error('interview_date') is-invalid @enderror" id="interview_date" name="interview_date" value="{{ old('interview_date', optional($interview?->interview_date)->format('Y-m-d')) }}" required>
                    @error('interview_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="interview_time">Interview time</label>
                    <input type="time" class="form-control @error('interview_time') is-invalid @enderror" id="interview_time" name="interview_time" value="{{ old('interview_time', $interview?->interview_time ? substr($interview->interview_time, 0, 5) : '') }}" required>
                    @error('interview_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="duration_minutes">Duration (minutes)</label>
                    <input type="number" min="5" max="600" class="form-control @error('duration_minutes') is-invalid @enderror" id="duration_minutes" name="duration_minutes" value="{{ old('duration_minutes', $interview?->duration_minutes ?? 30) }}">
                    @error('duration_minutes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="type">Interview type</label>
                    <select class="form-select @error('type') is-invalid @enderror" id="type" name="type">
                        <option value="">Select type</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected($selectedType === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                    @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select @error('status') is-invalid @enderror" id="status" name="status">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="meeting_link">Meeting link</label>
                    <input type="url" class="form-control @error('meeting_link') is-invalid @enderror" id="meeting_link" name="meeting_link" value="{{ old('meeting_link', $interview?->meeting_link) }}" placeholder="https://...">
                    @error('meeting_link')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="location">Location</label>
                    <input type="text" class="form-control @error('location') is-invalid @enderror" id="location" name="location" value="{{ old('location', $interview?->location) }}">
                    @error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="instructions">Instructions</label>
                    <textarea class="form-control @error('instructions') is-invalid @enderror" id="instructions" name="instructions" rows="4">{{ old('instructions', $interview?->instructions) }}</textarea>
                    @error('instructions')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="notes">Notes</label>
                    <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="4">{{ old('notes', $interview?->notes) }}</textarea>
                    @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </x-admin.card>
    </div>

    <div class="col-lg-4">
        <x-admin.card title="Interviewer">
            <div class="mb-3">
                <label class="form-label" for="interviewer_user_id">Interviewer (user)</label>
                <select class="form-select @error('interviewer_user_id') is-invalid @enderror" id="interviewer_user_id" name="interviewer_user_id" data-searchable data-placeholder="Select interviewer">
                    <option value="">Select user</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" data-name="{{ $user->name }}" data-email="{{ $user->email }}" @selected((string) $selectedInterviewer === (string) $user->id)>{{ $user->name }} ({{ $user->email }})</option>
                    @endforeach
                </select>
                @error('interviewer_user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="interviewer_name">Interviewer name</label>
                <input type="text" class="form-control @error('interviewer_name') is-invalid @enderror" id="interviewer_name" name="interviewer_name" value="{{ old('interviewer_name', $interview?->interviewer_name) }}">
                @error('interviewer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="interviewer_email">Interviewer email</label>
                <input type="email" class="form-control @error('interviewer_email') is-invalid @enderror" id="interviewer_email" name="interviewer_email" value="{{ old('interviewer_email', $interview?->interviewer_email) }}">
                @error('interviewer_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </x-admin.card>

        <x-admin.card title="Notifications">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" value="1" id="notify" name="notify" @checked(old('notify', $mode === 'create' ? '1' : '0') == '1')>
                <label class="form-check-label" for="notify">Send interview invitation email</label>
            </div>
            <div class="form-text">Invitation will be queued via EmailService and logged in Email Logs.</div>
        </x-admin.card>

        @if ($interview)
            <x-admin.card title="Interview identifiers">
                <dl class="row small mb-0">
                    <dt class="col-5 text-secondary">Interview ID</dt><dd class="col-7">{{ $interview->interview_id }}</dd>
                    <dt class="col-5 text-secondary">DB ID</dt><dd class="col-7">#{{ $interview->id }}</dd>
                    <dt class="col-5 text-secondary">Application ID</dt><dd class="col-7">{{ $interview->application?->application_id }}</dd>
                    <dt class="col-5 text-secondary">Candidate ID</dt><dd class="col-7">{{ $interview->application?->candidate?->candidate_id }}</dd>
                    <dt class="col-5 text-secondary">Job ID</dt><dd class="col-7">{{ $interview->application?->job?->job_id }}</dd>
                    <dt class="col-5 text-secondary">Batch</dt><dd class="col-7">{{ $interview->batch_id ?: '—' }}</dd>
                </dl>
            </x-admin.card>
        @endif

        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary">{{ $mode === 'create' ? 'Schedule interview' : 'Save changes' }}</button>
            @if ($interview)
                <a href="{{ route('admin.interviews.reschedule', $interview) }}" class="btn btn-outline-warning">Open reschedule form</a>
                <a href="{{ route('admin.interviews.show', $interview) }}" class="btn btn-outline-secondary">Cancel</a>
            @else
                <a href="{{ route('admin.interviews.index') }}" class="btn btn-outline-secondary">Cancel</a>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        var appSelect = document.getElementById('application_id');
        var summary = document.getElementById('applicationSummary');
        var interviewerSelect = document.getElementById('interviewer_user_id');
        var interviewerName = document.getElementById('interviewer_name');
        var interviewerEmail = document.getElementById('interviewer_email');

        function updateSummary() {
            if (!appSelect || !summary) return;
            var opt = appSelect.options[appSelect.selectedIndex];
            if (!opt || !opt.value) {
                summary.textContent = 'Select an application to view candidate, job and company details.';
                return;
            }
            summary.innerHTML =
                '<strong>Application:</strong> ' + (opt.dataset.applicationLabel || '') +
                ' &middot; <strong>Candidate:</strong> ' + (opt.dataset.candidateName || '') + ' (' + (opt.dataset.candidateId || '') + ', ' + (opt.dataset.candidateEmail || '') + ')' +
                ' &middot; <strong>Job:</strong> ' + (opt.dataset.jobTitle || '') + ' (' + (opt.dataset.jobId || '') + ')' +
                ' &middot; <strong>Company:</strong> ' + (opt.dataset.company || '—');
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
    })();
</script>
@endpush
