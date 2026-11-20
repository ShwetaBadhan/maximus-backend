@extends('admin.layouts.master')

@section('title', 'Interviews')
@section('heading', 'Interview Management')
@section('subheading', 'Schedule, track, reschedule and review interview activity')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <x-admin.filter :action="route('admin.interviews.index')">
            <div class="col-12 col-md-auto">
                <input class="form-control form-control-sm" name="search" placeholder="Interview ID, candidate, job, interviewer" value="{{ $filters['search'] ?? '' }}">
            </div>
            <div class="col-6 col-md-auto">
                <select class="form-select form-select-sm" name="status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-auto">
                <select class="form-select form-select-sm" name="type">
                    <option value="">All types</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-auto">
                <select class="form-select form-select-sm" name="interviewer_user_id" data-searchable>
                    <option value="">All interviewers</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected((int) ($filters['interviewer_user_id'] ?? 0) === $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-auto">
                <select class="form-select form-select-sm" name="application_id" data-searchable>
                    <option value="">All applications</option>
                    @foreach ($applications as $application)
                        <option value="{{ $application->id }}" @selected((int) ($filters['application_id'] ?? 0) === $application->id)>
                            {{ $application->application_id }} — {{ $application->candidate?->user?->name }} ({{ $application->job?->title }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-auto">
                <input class="form-control form-control-sm" name="batch_id" placeholder="Batch ID" value="{{ $filters['batch_id'] ?? '' }}">
            </div>
            <div class="col-6 col-md-auto">
                <input class="form-control form-control-sm" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" title="Date from">
            </div>
            <div class="col-6 col-md-auto">
                <input class="form-control form-control-sm" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" title="Date to">
            </div>
            <div class="col-6 col-md-auto">
                <select class="form-select form-select-sm" name="upcoming">
                    <option value="">All dates</option>
                    <option value="1" @selected(($filters['upcoming'] ?? '') === '1')>Upcoming</option>
                </select>
            </div>
            <div class="col-6 col-md-auto">
                <select class="form-select form-select-sm" name="direction">
                    <option value="asc" @selected(($filters['direction'] ?? 'asc') === 'asc')>Ascending</option>
                    <option value="desc" @selected(($filters['direction'] ?? '') === 'desc')>Descending</option>
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-search"></i> Filter</button>
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.interviews.index') }}">Reset</a>
            </div>
        </x-admin.filter>

        <div class="d-flex flex-wrap gap-2">
            <x-admin.button :href="route('admin.interviews.calendar')" variant="outline-secondary" icon="bi-calendar3">Calendar</x-admin.button>
            <x-admin.button :href="route('admin.interviews.import')" variant="outline-secondary" icon="bi-upload">Import CSV</x-admin.button>
            <x-admin.button :href="route('admin.interviews.create')" variant="primary" icon="bi-plus-lg">Schedule interview</x-admin.button>
            <x-admin.button type="button" variant="outline-primary" icon="bi-collection" data-bs-toggle="modal" data-bs-target="#bulkInterviewModal">Bulk schedule</x-admin.button>
        </div>
    </div>

    @if (session('bulk_result'))
        @php($bulk = session('bulk_result'))
        <x-admin.card title="Bulk scheduling result" subtitle="Batch {{ $bulk['batch_id'] ?? '' }}">
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-2"><div class="fw-bold fs-5">{{ $bulk['total'] ?? 0 }}</div><div class="small text-secondary">Total</div></div>
                <div class="col-6 col-md-2"><div class="fw-bold fs-5 text-success">{{ $bulk['created'] ?? 0 }}</div><div class="small text-secondary">Created</div></div>
                <div class="col-6 col-md-2"><div class="fw-bold fs-5 text-warning">{{ $bulk['skipped'] ?? 0 }}</div><div class="small text-secondary">Skipped</div></div>
                <div class="col-6 col-md-2"><div class="fw-bold fs-5 text-danger">{{ $bulk['failed'] ?? 0 }}</div><div class="small text-secondary">Failed</div></div>
                <div class="col-6 col-md-2"><div class="fw-bold fs-5">{{ $bulk['emails_sent'] ?? 0 }}</div><div class="small text-secondary">Emails sent</div></div>
                <div class="col-6 col-md-2"><div class="fw-bold fs-5 text-danger">{{ $bulk['emails_failed'] ?? 0 }}</div><div class="small text-secondary">Emails failed</div></div>
            </div>
            @if (! empty($bulk['skipped_applications']))
                <div class="mb-2 fw-semibold">Skipped applications</div>
                <ul class="small mb-3">
                    @foreach ($bulk['skipped_applications'] as $skip)
                        <li>{{ $skip['application_id_label'] ?? $skip['application_id'] }}: {{ $skip['message'] ?? '' }}</li>
                    @endforeach
                </ul>
            @endif
            @if (! empty($bulk['errors']))
                <div class="mb-2 fw-semibold">Errors</div>
                <ul class="small mb-0">
                    @foreach ($bulk['errors'] as $error)
                        <li>Application #{{ $error['application_id'] ?? '' }}: {{ $error['message'] ?? '' }}</li>
                    @endforeach
                </ul>
            @endif
        </x-admin.card>
    @endif

    <x-admin.card>
        <x-admin.table :headers="['Interview', 'Candidate', 'Job', 'Date & time', 'Type', 'Interviewer', 'Status', 'Batch', 'Actions']">
            @forelse ($interviews as $interview)
                @php($app = $interview->application)
                @php($candidate = $app?->candidate)
                @php($job = $app?->job)
                <tr>
                    <td>
                        <a class="fw-semibold text-decoration-none" href="{{ route('admin.interviews.show', $interview) }}">{{ $interview->interview_id }}</a>
                        <div class="small text-secondary">#{{ $interview->id }}</div>
                    </td>
                    <td>
                        @if ($candidate)
                            <div class="fw-semibold">{{ $candidate->user?->name }}</div>
                            <div class="small text-secondary">{{ $candidate->candidate_id }} &middot; {{ $candidate->user?->email }}</div>
                        @else
                            <span class="text-secondary">Unavailable</span>
                        @endif
                    </td>
                    <td>
                        <div class="fw-semibold">{{ $job?->title ?? 'Unavailable' }}</div>
                        <div class="small text-secondary">{{ $job?->job_id }} @if ($job?->company) &middot; {{ $job->company->name }} @endif</div>
                        @if ($app)<div class="small text-secondary">App: {{ $app->application_id }}</div>@endif
                    </td>
                    <td>
                        <div>{{ $interview->interview_date?->format('M j, Y') }}</div>
                        <div class="small text-secondary">{{ $interview->interview_time }} ({{ $interview->duration_minutes }} min)</div>
                    </td>
                    <td><x-admin.badge :status="$interview->type?->value" :value="$interview->type?->label()" tone="info" /></td>
                    <td>
                        <div>{{ $interview->interviewer_name ?: ($interview->interviewer?->name ?? '—') }}</div>
                        <div class="small text-secondary">{{ $interview->interviewer_email ?: ($interview->interviewer?->email ?? '') }}</div>
                    </td>
                    <td><x-admin.badge :status="$interview->status?->value" :value="$interview->status?->label()" /></td>
                    <td class="small">{{ $interview->batch_id ?: '—' }}</td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.interviews.show', $interview) }}">View</a>
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.interviews.edit', $interview) }}">Edit</a>
                            <a class="btn btn-sm btn-outline-warning" href="{{ route('admin.interviews.reschedule', $interview) }}">Reschedule</a>
                            <a class="btn btn-sm btn-outline-info" href="{{ route('admin.interviews.history', $interview) }}">History</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9"><x-admin.empty message="No interviews found." /></td></tr>
            @endforelse
        </x-admin.table>
        <div class="mt-3"><x-admin.pagination :paginator="$interviews" /></div>
    </x-admin.card>

    <x-admin.modal id="bulkInterviewModal" title="Bulk schedule interviews" size="xl">
        <form method="POST" action="{{ route('admin.interviews.bulk') }}" id="bulkInterviewForm">
            @csrf
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Applications</label>
                    <div class="border rounded p-2" style="max-height: 260px; overflow:auto;">
                        @foreach ($applications as $application)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="application_ids[]" value="{{ $application->id }}" id="bulk-app-{{ $application->id }}">
                                <label class="form-check-label" for="bulk-app-{{ $application->id }}">
                                    {{ $application->application_id }} — {{ $application->candidate?->user?->name }} — {{ $application->job?->title }} ({{ $application->job?->company?->name }})
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <div class="form-text">Select one or more applications to schedule with the same slot.</div>
                </div>
                <div class="col-md-4"><x-admin.field label="Interview date" name="interview_date" type="date" required="1" /></div>
                <div class="col-md-4"><x-admin.field label="Interview time" name="interview_time" type="time" required="1" /></div>
                <div class="col-md-4"><x-admin.field label="Duration (minutes)" name="duration_minutes" type="number" value="30" min="5" max="600" /></div>
                <div class="col-md-4">
                    <x-admin.field label="Type" name="type" type="select" :options="collect($types)->mapWithKeys(fn($t) => [$t->value => $t->label()])->all()" />
                </div>
                <div class="col-md-4">
                    <x-admin.field label="Interviewer (user)" name="interviewer_user_id" type="select" searchable :options="$users->mapWithKeys(fn($u) => [$u->id => $u->name.' ('.$u->email.')'])->all()" placeholder="Select interviewer" />
                </div>
                <div class="col-md-4"><x-admin.field label="Interviewer name" name="interviewer_name" /></div>
                <div class="col-md-4"><x-admin.field label="Interviewer email" name="interviewer_email" type="email" /></div>
                <div class="col-md-4"><x-admin.field label="Meeting link" name="meeting_link" type="url" /></div>
                <div class="col-md-4"><x-admin.field label="Location" name="location" /></div>
                <div class="col-md-6"><x-admin.field label="Instructions" name="instructions" type="textarea" rows="3" /></div>
                <div class="col-md-6"><x-admin.field label="Notes" name="notes" type="textarea" rows="3" /></div>
                <div class="col-12"><x-admin.field label="Notify candidates" name="notify" type="checkbox" value="1" placeholder="Send interview invitations" /></div>
            </div>
        </form>
        <x-slot name="footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" form="bulkInterviewForm" class="btn btn-primary">Schedule selected</button>
        </x-slot>
    </x-admin.modal>
@endsection
