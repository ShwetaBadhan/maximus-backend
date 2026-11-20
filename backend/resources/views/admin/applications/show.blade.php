@extends('admin.layouts.master')

@section('title', $application->application_id)
@section('heading', 'Application '.$application->application_id)
@section('subheading', ($application->job?->title ?? 'Job removed').' · '.($application->candidate?->user?->name ?? 'Candidate removed'))

@section('content')
    @php
        $meta = \App\Support\ApplicationView::meta($application->status?->value ?? '');
        $currentStatus = $application->status?->value ?? '';
        $steps = \App\Support\ApplicationView::steps();
    @endphp

    <x-admin.alert type="success" :message="session('success')" />

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <x-admin.badge :status="$currentStatus" :value="$application->status?->label()" />
                @if ($application->trashed())
                    <x-admin.badge status="archived" value="Deleted" />
                @endif
                @if ($application->cv_snapshot_path)
                    <x-admin.badge value="CV attached" tone="primary" />
                @endif
            </div>
            <div class="small text-secondary">
                Applied {{ $application->created_at?->format('M j, Y g:i A') }}
                @if ($application->status_updated_at) &middot; Status updated {{ $application->status_updated_at->format('M j, Y g:i A') }} @endif
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <x-admin.button :href="route('admin.applications.index')" variant="outline-secondary" icon="bi-arrow-left">Back to applications</x-admin.button>
            @if ($application->cv_snapshot_path)
                <x-admin.button :href="route('admin.applications.cv', $application)" variant="outline-secondary" icon="bi-download">Download CV</x-admin.button>
            @endif
            @canany(['applications.edit', 'applications.manage'])
                <x-admin.button :href="route('admin.applications.edit', $application)" variant="outline-primary" icon="bi-pencil">Edit application</x-admin.button>
            @endcanany
            @canany(['applications.delete', 'applications.manage'])
                @if ($application->trashed())
                    <x-admin.button type="submit" form="application-restore-form" variant="outline-success" icon="bi-arrow-counterclockwise">Restore</x-admin.button>
                @else
                    <x-admin.button type="submit" form="application-delete-form" variant="outline-danger" icon="bi-trash" confirm="Delete this application?">Delete</x-admin.button>
                @endif
            @endcanany
        </div>
    </div>

    @canany(['applications.delete', 'applications.manage'])
        <form class="d-none" id="application-delete-form" method="POST" action="{{ route('admin.applications.destroy', $application) }}">@csrf @method('DELETE')</form>
        <form class="d-none" id="application-restore-form" method="POST" action="{{ route('admin.applications.restore', $application) }}">@csrf</form>
    @endcanany

    <div class="row g-3">
        <div class="col-xl-8">
            <x-admin.card title="Progress" :subtitle="$meta['description'] ?: 'Application status timeline'">
                <div class="row g-2">
                    @foreach ($steps as $index => $step)
                        @php($state = \App\Support\ApplicationView::progressState($currentStatus, $index))
                        <div class="col">
                            <div class="border rounded p-2 h-100 {{ $state === 'current' ? 'border-primary bg-primary-subtle' : '' }} {{ $state === 'complete' ? 'border-success bg-success-subtle' : '' }} {{ $state === 'muted' ? 'opacity-50' : '' }}">
                                <div class="small fw-semibold">{{ $step['label'] }}</div>
                                <div class="small text-secondary">
                                    @if ($state === 'complete') Completed
                                    @elseif ($state === 'current') Current stage
                                    @else Pending @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if (in_array($currentStatus, ['rejected', 'withdrawn'], true))
                    <div class="alert alert-secondary mt-3 mb-0">
                        This application is closed with status <strong>{{ $application->status?->label() }}</strong>.
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card title="Candidate" :subtitle="$application->candidate?->candidate_id ?? 'No candidate record'">
                @if ($application->candidate)
                    <div class="d-flex align-items-center gap-3 mb-3">
                        @if ($application->candidate->avatarUrl())
                            <img alt="" class="rounded-circle border object-fit-cover" height="64" src="{{ $application->candidate->avatarUrl() }}" width="64">
                        @else
                            <span class="badge text-bg-light border rounded-circle p-3 fs-5">{{ mb_substr($application->candidate->user?->name ?? '?', 0, 2) }}</span>
                        @endif
                        <div>
                            <a class="fw-semibold text-decoration-none" href="{{ route('admin.candidates.show', $application->candidate) }}">{{ $application->candidate->user?->name ?? 'Unknown candidate' }}</a>
                            <div class="small text-secondary">{{ $application->candidate->headline ?: 'No headline' }}</div>
                            <div class="small text-secondary">{{ $application->candidate->user?->email }} @if ($application->candidate->user?->phone) &middot; {{ $application->candidate->user->phone }} @endif</div>
                        </div>
                    </div>
                    <dl class="row small mb-0">
                        <dt class="col-sm-3 text-secondary fw-medium">Location</dt>
                        <dd class="col-sm-9">{{ $application->candidate->location ?: 'Not set' }}</dd>
                        <dt class="col-sm-3 text-secondary fw-medium">Category</dt>
                        <dd class="col-sm-9">{{ $application->candidate->professionalCategory?->name ?: 'Not set' }}</dd>
                        <dt class="col-sm-3 text-secondary fw-medium">Experience</dt>
                        <dd class="col-sm-9">{{ $application->candidate->totalExperienceYears() }} years</dd>
                        <dt class="col-sm-3 text-secondary fw-medium">Completion</dt>
                        <dd class="col-sm-9">{{ number_format((float) $application->candidate->profile_completion, 0) }}%</dd>
                        <dt class="col-sm-3 text-secondary fw-medium">Skills</dt>
                        <dd class="col-sm-9">
                            @forelse ($application->candidate->skills as $skill)
                                <span class="badge text-bg-light border mb-1">{{ $skill->name }}</span>
                            @empty
                                <span class="text-secondary">No skills listed</span>
                            @endforelse
                        </dd>
                        <dt class="col-sm-3 text-secondary fw-medium">Languages</dt>
                        <dd class="col-sm-9">
                            @forelse ($application->candidate->languages as $language)
                                <span class="badge text-bg-light border mb-1">{{ $language->language }} ({{ $language->proficiency?->value ?? $language->proficiency }})</span>
                            @empty
                                <span class="text-secondary">No languages listed</span>
                            @endforelse
                        </dd>
                    </dl>
                @else
                    <x-admin.empty message="The candidate record is no longer available." icon="bi-person-x" />
                @endif
            </x-admin.card>

            <x-admin.card title="Job" :subtitle="$application->job?->job_id ?? 'No job record'">
                @if ($application->job)
                    <div class="fw-semibold">{{ $application->job->title }}</div>
                    <div class="small text-secondary mb-3">
                        {{ $application->job->company?->name ?: 'Company unavailable' }}
                        @if ($application->job->location) &middot; {{ $application->job->location }} @endif
                    </div>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge text-bg-light border">{{ $application->job->job_id }}</span>
                        @if ($application->job->category)
                            <span class="badge text-bg-light border">{{ $application->job->category->name }}</span>
                        @endif
                        @if ($application->job->employmentType)
                            <span class="badge text-bg-light border">{{ $application->job->employmentType->name }}</span>
                        @endif
                        <x-admin.badge :status="$application->job->status?->value" :value="$application->job->status?->label()" />
                    </div>
                    @if ($application->job->description)
                        <div class="small" style="white-space: pre-wrap">{{ strip_tags($application->job->description) }}</div>
                    @endif
                @else
                    <x-admin.empty message="The job record is no longer available." icon="bi-briefcase" />
                @endif
            </x-admin.card>

            <div class="row g-3">
                <div class="col-xl-6">
                    <x-admin.card title="Cover letter">
                        @if ($application->cover_letter)
                            <p class="mb-0" style="white-space: pre-wrap">{{ $application->cover_letter }}</p>
                        @else
                            <x-admin.empty message="No cover letter provided." icon="bi-text-paragraph" />
                        @endif
                    </x-admin.card>
                </div>
                <div class="col-xl-6">
                    <x-admin.card title="Additional information">
                        @if ($application->additional_information)
                            <p class="mb-0" style="white-space: pre-wrap">{{ $application->additional_information }}</p>
                        @else
                            <x-admin.empty message="No additional information provided." icon="bi-info-circle" />
                        @endif
                    </x-admin.card>
                </div>
            </div>

            <x-admin.card title="Interviews" :subtitle="$application->interviews->count().' scheduled'">
                <x-admin.table :headers="['Date', 'Type', 'Interviewer', 'Location / Link', 'Status']">
                    @forelse ($application->interviews->sortBy('interview_date') as $interview)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ \App\Support\JobView::date($interview->interview_date) }}</div>
                                <div class="small text-secondary">
                                    {{ $interview->interview_time }}
                                    @if ($interview->duration_minutes) &middot; {{ $interview->duration_minutes }} min @endif
                                </div>
                            </td>
                            <td>{{ $interview->type?->label() ?: 'Not set' }}</td>
                            <td>
                                <div>{{ $interview->interviewer_name ?: ($interview->interviewer?->name ?? 'Not assigned') }}</div>
                                <div class="small text-secondary">{{ $interview->interviewer_email ?: ($interview->interviewer?->email ?? '') }}</div>
                            </td>
                            <td class="small">
                                @if ($interview->meeting_link)
                                    <a href="{{ $interview->meeting_link }}" target="_blank" rel="noopener">Meeting link</a>
                                @else
                                    {{ $interview->location ?: 'Not set' }}
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ \App\Support\ApplicationView::interviewBadge($interview->status?->value ?? '') }}">{{ $interview->status?->label() }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-admin.empty message="No interviews scheduled for this application." icon="bi-calendar-x" />
                            </td>
                        </tr>
                    @endforelse
                </x-admin.table>
            </x-admin.card>

            <x-admin.card title="Internal notes" :subtitle="$application->notes->count().' notes'">
                @canany(['applications.edit', 'applications.manage'])
                    <form class="mb-4" method="POST" action="{{ route('admin.applications.notes.store', $application) }}">
                        @csrf
                        <x-admin.field label="Add a note" name="note" type="textarea" :rows="3" :value="old('note')" required />
                        <x-admin.button type="submit" size="sm" icon="bi-plus-lg">Add note</x-admin.button>
                    </form>
                @endcanany

                @forelse ($application->notes->sortByDesc('created_at') as $note)
                    <div class="border-bottom pb-3 mb-3 {{ $loop->last ? 'border-0 pb-0 mb-0' : '' }}">
                        <div class="small text-secondary mb-1">{{ $note->admin?->name ?? 'System' }} &middot; {{ $note->created_at?->format('M j, Y g:i A') }}</div>
                        <p class="mb-0" style="white-space: pre-wrap">{{ $note->note }}</p>
                    </div>
                @empty
                    <x-admin.empty message="No notes yet." icon="bi-sticky" />
                @endforelse
            </x-admin.card>
        </div>

        <div class="col-xl-4">
            <x-admin.card title="Update status" subtitle="Move this application through the hiring workflow">
                @canany(['applications.edit', 'applications.manage', 'applications.shortlist', 'applications.reject'])
                    @if ($statusOptions->isNotEmpty())
                        <form method="POST" action="{{ route('admin.applications.status', $application) }}">
                            @csrf
                            <x-admin.field label="New status" name="status" type="select" :options="$statusOptions->pluck('label', 'value')->all()" :value="old('status')" required />
                            <x-admin.field label="Note (optional)" name="note" type="textarea" :rows="3" :value="old('note')" />
                            <x-admin.button type="submit" icon="bi-arrow-right-circle">Update status</x-admin.button>
                        </form>
                    @else
                        <x-admin.empty message="No further status changes are available." icon="bi-check2-circle" />
                    @endif
                @else
                    <x-admin.empty message="You do not have permission to change this status." icon="bi-lock" />
                @endcanany
            </x-admin.card>

            <x-admin.card title="Application details">
                <dl class="row small mb-0">
                    <dt class="col-6 text-secondary fw-medium">Application ID</dt>
                    <dd class="col-6">{{ $application->application_id }}</dd>
                    <dt class="col-6 text-secondary fw-medium">Database ID</dt>
                    <dd class="col-6">{{ $application->id }}</dd>
                    <dt class="col-6 text-secondary fw-medium">Status</dt>
                    <dd class="col-6"><x-admin.badge :status="$currentStatus" :value="$application->status?->label()" /></dd>
                    <dt class="col-6 text-secondary fw-medium">Reviewer</dt>
                    <dd class="col-6">{{ $application->reviewer?->name ?? 'Not assigned' }}</dd>
                    <dt class="col-6 text-secondary fw-medium">CV snapshot</dt>
                    <dd class="col-6">
                        @if ($application->cv_snapshot_path)
                            <a href="{{ route('admin.applications.cv', $application) }}">{{ $application->cv_original_name ?: 'Download CV' }}</a>
                        @else
                            Not available
                        @endif
                    </dd>
                    <dt class="col-6 text-secondary fw-medium">Created</dt>
                    <dd class="col-6">{{ $application->created_at?->format('M j, Y g:i A') }}</dd>
                    <dt class="col-6 text-secondary fw-medium">Deleted</dt>
                    <dd class="col-6">{{ $application->deleted_at?->format('M j, Y g:i A') ?? 'No' }}</dd>
                </dl>
            </x-admin.card>

            <x-admin.card title="Quick actions">
                <div class="d-grid gap-2">
                    <x-admin.button variant="outline-primary" icon="bi-envelope" data-bs-toggle="modal" data-bs-target="#application-reminder-modal">Send reminder</x-admin.button>
                    <x-admin.button variant="outline-primary" icon="bi-calendar-plus" data-bs-toggle="modal" data-bs-target="#application-interview-modal">Schedule interview</x-admin.button>
                    @if ($application->candidate)
                        <x-admin.button :href="route('admin.candidates.show', $application->candidate)" variant="outline-secondary" icon="bi-person">Open candidate profile</x-admin.button>
                    @endif
                </div>
            </x-admin.card>

            <x-admin.card title="Status history" :subtitle="$application->histories->count().' changes'">
                @forelse ($application->histories->sortByDesc('created_at') as $history)
                    <div class="border-bottom pb-3 mb-3 {{ $loop->last ? 'border-0 pb-0 mb-0' : '' }}">
                        <div class="small fw-semibold">
                            {{ $history->from_status?->label() ?? 'Created' }} &rarr; {{ $history->to_status?->label() }}
                        </div>
                        <div class="small text-secondary">
                            {{ $history->created_at?->format('M j, Y g:i A') }}
                            @if ($history->changedBy) &middot; {{ $history->changedBy->name }} @endif
                        </div>
                        @if ($history->note)
                            <div class="small mt-1">{{ $history->note }}</div>
                        @endif
                    </div>
                @empty
                    <x-admin.empty message="No status history recorded." icon="bi-clock-history" />
                @endforelse
            </x-admin.card>
        </div>
    </div>

    <x-admin.modal id="application-reminder-modal" title="Send application reminder">
        <form method="POST" action="{{ route('admin.applications.bulk-reminders') }}">
            @csrf
            <input type="hidden" name="application_ids[]" value="{{ $application->id }}">
            <x-admin.field label="Subject" name="subject" :value="old('subject')" placeholder="Application reminder" required />
            <x-admin.field label="Message" name="message" type="textarea" :rows="8" :value="old('message')" required />
            <x-admin.button type="submit" icon="bi-envelope">Send reminder</x-admin.button>
        </form>
    </x-admin.modal>

    <x-admin.modal id="application-interview-modal" title="Schedule application interview">
        <form method="POST" action="{{ route('admin.applications.bulk-interviews') }}">
            @csrf
            <input type="hidden" name="application_ids[]" value="{{ $application->id }}">
            <div class="row g-3">
                <div class="col-md-6">
                    <x-admin.field label="Date" name="interview_date" type="date" :value="old('interview_date', date('Y-m-d'))" required />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Time" name="interview_time" type="time" :value="old('interview_time', '09:00')" required />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Duration (minutes)" name="duration_minutes" type="number" min="5" max="600" :value="old('duration_minutes', 30)" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Interview type" name="type" type="select" :options="$interviewTypes" :value="old('type')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Registered interviewer" name="interviewer_user_id" type="select" searchable :options="$interviewers->pluck('name', 'id')->all()" :value="old('interviewer_user_id')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Interviewer name" name="interviewer_name" :value="old('interviewer_name')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Interviewer email" name="interviewer_email" type="email" :value="old('interviewer_email')" />
                </div>
                <div class="col-md-6">
                    <x-admin.field label="Meeting link" name="meeting_link" type="url" :value="old('meeting_link')" />
                </div>
                <div class="col-12">
                    <x-admin.field label="Location" name="location" :value="old('location')" />
                </div>
                <div class="col-12">
                    <x-admin.field label="Notes" name="notes" type="textarea" :rows="3" :value="old('notes')" />
                </div>
                <div class="col-12">
                    <x-admin.field label="Instructions" name="instructions" type="textarea" :rows="3" :value="old('instructions')" />
                </div>
                <div class="col-12">
                    <input type="hidden" name="notify" value="0">
                    <x-admin.field label="Notify candidate" name="notify" type="checkbox" :value="old('notify', true)" placeholder="Send interview notification" />
                </div>
            </div>
            <x-admin.button type="submit" icon="bi-calendar-plus">Schedule interview</x-admin.button>
        </form>
    </x-admin.modal>
@endsection
