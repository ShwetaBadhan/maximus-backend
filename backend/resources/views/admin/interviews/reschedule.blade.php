@extends('admin.layouts.master')

@section('title', 'Reschedule Interview '.$interview->interview_id)
@section('heading', 'Reschedule Interview')
@section('subheading', $interview->interview_id.' — '.$interview->application?->candidate?->user?->name)

@section('content')
    <div class="mb-3 d-flex flex-wrap gap-2">
        <x-admin.button :href="route('admin.interviews.show', $interview)" variant="outline-secondary" icon="bi-arrow-left">Back to interview</x-admin.button>
        <x-admin.button :href="route('admin.interviews.edit', $interview)" variant="outline-primary" icon="bi-pencil">Full edit</x-admin.button>
    </div>

    <form method="POST" action="{{ route('admin.interviews.reschedule.store', $interview) }}">
        @csrf
        <input type="hidden" name="application_id" value="{{ $interview->application_id }}">
        <div class="row g-3">
            <div class="col-lg-8">
                <x-admin.card title="New schedule">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label required" for="interview_date">Interview date</label>
                            <input type="date" class="form-control @error('interview_date') is-invalid @enderror" id="interview_date" name="interview_date" value="{{ old('interview_date', optional($interview->interview_date)->format('Y-m-d')) }}" required>
                            @error('interview_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required" for="interview_time">Interview time</label>
                            <input type="time" class="form-control @error('interview_time') is-invalid @enderror" id="interview_time" name="interview_time" value="{{ old('interview_time', $interview->interview_time ? substr($interview->interview_time, 0, 5) : '') }}" required>
                            @error('interview_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="duration_minutes">Duration (minutes)</label>
                            <input type="number" min="5" max="600" class="form-control @error('duration_minutes') is-invalid @enderror" id="duration_minutes" name="duration_minutes" value="{{ old('duration_minutes', $interview->duration_minutes ?? 30) }}">
                            @error('duration_minutes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="type">Interview type</label>
                            <select class="form-select @error('type') is-invalid @enderror" id="type" name="type">
                                @foreach ($types as $type)
                                    <option value="{{ $type->value }}" @selected(old('type', $interview->type?->value) === $type->value)>{{ $type->label() }}</option>
                                @endforeach
                            </select>
                            @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="meeting_link">Meeting link</label>
                            <input type="url" class="form-control @error('meeting_link') is-invalid @enderror" id="meeting_link" name="meeting_link" value="{{ old('meeting_link', $interview->meeting_link) }}">
                            @error('meeting_link')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="location">Location</label>
                            <input type="text" class="form-control @error('location') is-invalid @enderror" id="location" name="location" value="{{ old('location', $interview->location) }}">
                            @error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Reschedule status</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="mark_rescheduled" id="mark_rescheduled_yes" value="1" @checked(old('mark_rescheduled', '1') == '1')>
                                <label class="form-check-label" for="mark_rescheduled_yes">Mark interview as Rescheduled</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="mark_rescheduled" id="mark_rescheduled_no" value="0" @checked(old('mark_rescheduled') == '0')>
                                <label class="form-check-label" for="mark_rescheduled_no">Keep/update as Scheduled</label>
                                <input type="hidden" name="keep_scheduled" value="0" id="keep_scheduled_flag">
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="instructions">Instructions</label>
                            <textarea class="form-control @error('instructions') is-invalid @enderror" id="instructions" name="instructions" rows="3">{{ old('instructions', $interview->instructions) }}</textarea>
                            @error('instructions')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="notes">Notes</label>
                            <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3">{{ old('notes', $interview->notes) }}</textarea>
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
                                <option value="{{ $user->id }}" data-name="{{ $user->name }}" data-email="{{ $user->email }}" @selected((string) old('interviewer_user_id', $interview->interviewer_user_id) === (string) $user->id)>{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                        @error('interviewer_user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="interviewer_name">Interviewer name</label>
                        <input type="text" class="form-control @error('interviewer_name') is-invalid @enderror" id="interviewer_name" name="interviewer_name" value="{{ old('interviewer_name', $interview->interviewer_name) }}">
                        @error('interviewer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="interviewer_email">Interviewer email</label>
                        <input type="email" class="form-control @error('interviewer_email') is-invalid @enderror" id="interviewer_email" name="interviewer_email" value="{{ old('interviewer_email', $interview->interviewer_email) }}">
                        @error('interviewer_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </x-admin.card>

                <x-admin.card title="Current details">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary">Candidate</dt><dd class="col-7">{{ $interview->application?->candidate?->user?->name }}</dd>
                        <dt class="col-5 text-secondary">Job</dt><dd class="col-7">{{ $interview->application?->job?->title }}</dd>
                        <dt class="col-5 text-secondary">Current date</dt><dd class="col-7">{{ $interview->interview_date?->format('M j, Y') }}</dd>
                        <dt class="col-5 text-secondary">Current time</dt><dd class="col-7">{{ $interview->interview_time }}</dd>
                        <dt class="col-5 text-secondary">Status</dt><dd class="col-7">{{ $interview->status?->label() }}</dd>
                    </dl>
                </x-admin.card>

                <x-admin.card title="Notification">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="notify" name="notify" @checked(old('notify') == '1')>
                        <label class="form-check-label" for="notify">Send/update invitation notification</label>
                    </div>
                    <div class="form-text">Rescheduling a scheduled interview triggers an update email automatically when schedule changes; use this to also queue on submit if desired.</div>
                </x-admin.card>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-warning">Save reschedule</button>
                    <a href="{{ route('admin.interviews.show', $interview) }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </div>
        </div>
    </form>

    @push('scripts')
    <script>
        (function () {
            var yes = document.getElementById('mark_rescheduled_yes');
            var no = document.getElementById('mark_rescheduled_no');
            var keep = document.getElementById('keep_scheduled_flag');
            var interviewerSelect = document.getElementById('interviewer_user_id');
            var interviewerName = document.getElementById('interviewer_name');
            var interviewerEmail = document.getElementById('interviewer_email');
            function sync() { if (keep) keep.value = (no && no.checked) ? '1' : '0'; }
            if (yes) yes.addEventListener('change', sync);
            if (no) no.addEventListener('change', sync);
            sync();
            function updateInterviewer() {
                if (!interviewerSelect) return;
                var opt = interviewerSelect.options[interviewerSelect.selectedIndex];
                if (!opt || !opt.value) return;
                if (interviewerName && (!interviewerName.value || interviewerName.dataset.autofilled === '1')) { interviewerName.value = opt.dataset.name || ''; interviewerName.dataset.autofilled = '1'; }
                if (interviewerEmail && (!interviewerEmail.value || interviewerEmail.dataset.autofilled === '1')) { interviewerEmail.value = opt.dataset.email || ''; interviewerEmail.dataset.autofilled = '1'; }
            }
            if (interviewerSelect) interviewerSelect.addEventListener('change', updateInterviewer);
            if (interviewerName) interviewerName.addEventListener('input', function(){ interviewerName.dataset.autofilled='0'; });
            if (interviewerEmail) interviewerEmail.addEventListener('input', function(){ interviewerEmail.dataset.autofilled='0'; });
        })();
    </script>
    @endpush
@endsection
