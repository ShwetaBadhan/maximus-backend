@extends('admin.layouts.master')

@section('title', 'Interview '.$interview->interview_id)
@section('heading', 'Interview Details')
@section('subheading', $interview->interview_id)

@section('content')
    @php($app = $interview->application)
    @php($candidate = $app?->candidate)
    @php($job = $app?->job)
    @php($company = $job?->company)

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <x-admin.badge :status="$interview->status?->value" :value="$interview->status?->label()" />
            <x-admin.badge :status="$interview->type?->value" :value="$interview->type?->label()" tone="info" />
            @if ($interview->batch_id)
                <span class="badge text-bg-light border">Batch {{ $interview->batch_id }}</span>
            @endif
        </div>
        <div class="d-flex flex-wrap gap-2">
            <x-admin.button :href="route('admin.interviews.index')" variant="outline-secondary" icon="bi-arrow-left">Back</x-admin.button>
            <x-admin.button :href="route('admin.interviews.edit', $interview)" variant="primary" icon="bi-pencil">Edit</x-admin.button>
            <x-admin.button :href="route('admin.interviews.reschedule', $interview)" variant="outline-warning" icon="bi-calendar-event">Reschedule</x-admin.button>
            <x-admin.button :href="route('admin.interviews.history', $interview)" variant="outline-info" icon="bi-clock-history">History</x-admin.button>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <x-admin.card title="Interview information">
                <dl class="row mb-0">
                    <dt class="col-sm-4 text-secondary">Interview ID</dt><dd class="col-sm-8 fw-semibold">{{ $interview->interview_id }} <span class="text-secondary fw-normal">(DB #{{ $interview->id }})</span></dd>
                    <dt class="col-sm-4 text-secondary">Date</dt><dd class="col-sm-8">{{ $interview->interview_date?->format('l, F j, Y') }}</dd>
                    <dt class="col-sm-4 text-secondary">Time</dt><dd class="col-sm-8">{{ $interview->interview_time }}</dd>
                    <dt class="col-sm-4 text-secondary">Duration</dt><dd class="col-sm-8">{{ $interview->duration_minutes }} minutes</dd>
                    <dt class="col-sm-4 text-secondary">Starts at</dt><dd class="col-sm-8">{{ $interview->starts_at?->format('M j, Y g:i A') ?: '—' }}</dd>
                    <dt class="col-sm-4 text-secondary">Ends at</dt><dd class="col-sm-8">{{ $interview->ends_at?->format('M j, Y g:i A') ?: '—' }}</dd>
                    <dt class="col-sm-4 text-secondary">Status</dt><dd class="col-sm-8"><x-admin.badge :status="$interview->status?->value" :value="$interview->status?->label()" /></dd>
                    <dt class="col-sm-4 text-secondary">Type</dt><dd class="col-sm-8">{{ $interview->type?->label() }}</dd>
                    <dt class="col-sm-4 text-secondary">Meeting link</dt><dd class="col-sm-8">@if ($interview->meeting_link)<a href="{{ $interview->meeting_link }}" target="_blank" rel="noopener">{{ $interview->meeting_link }}</a>@else — @endif</dd>
                    <dt class="col-sm-4 text-secondary">Location</dt><dd class="col-sm-8">{{ $interview->location ?: '—' }}</dd>
                    <dt class="col-sm-4 text-secondary">Created by</dt><dd class="col-sm-8">{{ $interview->creator?->name ?: '—' }}</dd>
                    <dt class="col-sm-4 text-secondary">Created at</dt><dd class="col-sm-8">{{ $interview->created_at?->format('M j, Y g:i A') }}</dd>
                    <dt class="col-sm-4 text-secondary">Updated at</dt><dd class="col-sm-8">{{ $interview->updated_at?->format('M j, Y g:i A') }}</dd>
                </dl>
            </x-admin.card>

            <x-admin.card title="Instructions">
                @if ($interview->instructions)
                    <div style="white-space: pre-wrap">{{ $interview->instructions }}</div>
                @else
                    <p class="text-secondary mb-0">No instructions provided.</p>
                @endif
            </x-admin.card>

            <x-admin.card title="Notes">
                @if ($interview->notes)
                    <div style="white-space: pre-wrap">{{ $interview->notes }}</div>
                @else
                    <p class="text-secondary mb-0">No notes provided.</p>
                @endif
            </x-admin.card>

            <x-admin.card title="Invitation history (Email Logs)">
                <x-admin.table :headers="['ID', 'To', 'Subject', 'Template', 'Status', 'Attempts', 'Error', 'Sent at']">
                    @forelse ($emailLogs as $log)
                        <tr>
                            <td>#{{ $log->id }}</td>
                            <td>{{ $log->to_email }}</td>
                            <td class="small">{{ $log->subject }}</td>
                            <td class="small">{{ $log->template_key }}</td>
                            <td><x-admin.badge :status="$log->status" /></td>
                            <td>{{ $log->attempts }}</td>
                            <td class="small text-danger">{{ $log->error_message ? \Illuminate\Support\Str::limit($log->error_message, 80) : '' }}</td>
                            <td class="small">{{ $log->sent_at?->format('M j, Y g:i A') ?: $log->created_at?->format('M j, Y g:i A') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-secondary py-3">No invitation emails logged for this interview.</td></tr>
                    @endforelse
                </x-admin.table>
            </x-admin.card>

            <x-admin.card title="Audit history">
                <x-admin.table :headers="['Time', 'User', 'Action', 'Description', 'Metadata']">
                    @forelse ($auditLogs as $log)
                        <tr>
                            <td class="small">{{ $log->created_at?->format('M j, Y g:i A') }}</td>
                            <td>{{ $log->user?->name ?: 'System' }}</td>
                            <td class="small"><code>{{ $log->action }}</code></td>
                            <td class="small">{{ $log->description }}</td>
                            <td class="small"><pre class="mb-0 small" style="white-space: pre-wrap">{{ $log->metadata ? json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '' }}</pre></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-3">No audit logs found for this interview.</td></tr>
                    @endforelse
                </x-admin.table>
            </x-admin.card>
        </div>

        <div class="col-lg-4">
            <x-admin.card title="Candidate">
                @if ($candidate)
                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary">Candidate ID</dt><dd class="col-7">{{ $candidate->candidate_id }}</dd>
                        <dt class="col-5 text-secondary">Name</dt><dd class="col-7">{{ $candidate->user?->name }}</dd>
                        <dt class="col-5 text-secondary">Email</dt><dd class="col-7">{{ $candidate->user?->email }}</dd>
                        <dt class="col-5 text-secondary">Phone</dt><dd class="col-7">{{ $candidate->user?->phone ?: '—' }}</dd>
                        <dt class="col-5 text-secondary">Location</dt><dd class="col-7">{{ $candidate->location ?: '—' }}</dd>
                    </dl>
                    <div class="mt-2"><a href="{{ route('admin.candidates.show', $candidate) }}" class="btn btn-sm btn-outline-secondary">Open candidate profile</a></div>
                @else
                    <p class="text-secondary mb-0">Candidate unavailable.</p>
                @endif
            </x-admin.card>

            <x-admin.card title="Application & Job">
                @if ($app)
                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary">Application ID</dt><dd class="col-7">{{ $app->application_id }} <span class="text-secondary">(DB #{{ $app->id }})</span></dd>
                        <dt class="col-5 text-secondary">App status</dt><dd class="col-7">{{ $app->status?->label() }}</dd>
                        <dt class="col-5 text-secondary">Job ID</dt><dd class="col-7">{{ $job?->job_id }} <span class="text-secondary">(DB #{{ $job?->id }})</span></dd>
                        <dt class="col-5 text-secondary">Job title</dt><dd class="col-7">{{ $job?->title }}</dd>
                        <dt class="col-5 text-secondary">Job status</dt><dd class="col-7">{{ $job?->status?->label() }}</dd>
                    </dl>
                    <div class="mt-2"><a href="{{ route('admin.applications.show', $app) }}" class="btn btn-sm btn-outline-secondary">Open application</a></div>
                @else
                    <p class="text-secondary mb-0">Application unavailable.</p>
                @endif
            </x-admin.card>

            <x-admin.card title="Company">
                @if ($company)
                    <dl class="row small mb-0">
                        <dt class="col-5 text-secondary">Company</dt><dd class="col-7">{{ $company->name }}</dd>
                        <dt class="col-5 text-secondary">Company ID</dt><dd class="col-7">{{ $company->company_id ?? ('#'.$company->id) }}</dd>
                        <dt class="col-5 text-secondary">Email</dt><dd class="col-7">{{ $company->email ?: '—' }}</dd>
                        <dt class="col-5 text-secondary">Phone</dt><dd class="col-7">{{ $company->phone ?: '—' }}</dd>
                        <dt class="col-5 text-secondary">Location</dt><dd class="col-7">{{ $company->location ?: trim(($company->city ?? '').' '.($company->country ?? '')) ?: '—' }}</dd>
                    </dl>
                @else
                    <p class="text-secondary mb-0">Company information unavailable.</p>
                @endif
            </x-admin.card>

            <x-admin.card title="Interviewer">
                <dl class="row small mb-0">
                    <dt class="col-5 text-secondary">User</dt><dd class="col-7">{{ $interview->interviewer?->name ?: '—' }} @if($interview->interviewer_user_id)<span class="text-secondary">(ID {{ $interview->interviewer_user_id }})</span>@endif</dd>
                    <dt class="col-5 text-secondary">Name</dt><dd class="col-7">{{ $interview->interviewer_name ?: '—' }}</dd>
                    <dt class="col-5 text-secondary">Email</dt><dd class="col-7">{{ $interview->interviewer_email ?: ($interview->interviewer?->email ?? '—') }}</dd>
                    <dt class="col-5 text-secondary">IDs</dt><dd class="col-7">{{ !empty($interview->interviewer_ids) ? implode(', ', $interview->interviewer_ids) : '—' }}</dd>
                </dl>
            </x-admin.card>

            <x-admin.card title="Status actions">
                <div class="d-grid gap-2">
                    @foreach ($statuses as $status)
                        @if ($status->value !== $interview->status?->value)
                            <form method="POST" action="{{ route('admin.interviews.status', $interview) }}">
                                @csrf
                                <input type="hidden" name="status" value="{{ $status->value }}">
                                <button type="submit" class="btn btn-outline-secondary w-100">Set {{ $status->label() }}</button>
                            </form>
                        @endif
                    @endforeach
                    <form method="POST" action="{{ route('admin.interviews.resend', $interview) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-send"></i> Resend invitation</button>
                    </form>
                    <form method="POST" action="{{ route('admin.interviews.destroy', $interview) }}" data-confirm="Delete this interview? This cannot be undone.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger w-100"><i class="bi bi-trash"></i> Delete interview</button>
                    </form>
                </div>
            </x-admin.card>
        </div>
    </div>
@endsection
