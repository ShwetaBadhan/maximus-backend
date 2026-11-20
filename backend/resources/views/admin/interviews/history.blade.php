@extends('admin.layouts.master')

@section('title', 'Interview History '.$interview->interview_id)
@section('heading', 'Interview History')
@section('subheading', $interview->interview_id)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap gap-2">
            <x-admin.button :href="route('admin.interviews.show', $interview)" variant="outline-secondary" icon="bi-arrow-left">Back to interview</x-admin.button>
            <x-admin.button :href="route('admin.interviews.edit', $interview)" variant="outline-primary" icon="bi-pencil">Edit</x-admin.button>
            <x-admin.button :href="route('admin.interviews.reschedule', $interview)" variant="outline-warning" icon="bi-calendar-event">Reschedule</x-admin.button>
        </div>
        <div>
            <x-admin.badge :status="$interview->status?->value" :value="$interview->status?->label()" />
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <x-admin.card title="Interview summary">
                <dl class="row small mb-0">
                    <dt class="col-5 text-secondary">Interview ID</dt><dd class="col-7">{{ $interview->interview_id }}</dd>
                    <dt class="col-5 text-secondary">Candidate</dt><dd class="col-7">{{ $interview->application?->candidate?->user?->name }}</dd>
                    <dt class="col-5 text-secondary">Candidate ID</dt><dd class="col-7">{{ $interview->application?->candidate?->candidate_id }}</dd>
                    <dt class="col-5 text-secondary">Application</dt><dd class="col-7">{{ $interview->application?->application_id }}</dd>
                    <dt class="col-5 text-secondary">Job</dt><dd class="col-7">{{ $interview->application?->job?->title }}</dd>
                    <dt class="col-5 text-secondary">Date</dt><dd class="col-7">{{ $interview->interview_date?->format('M j, Y') }} {{ $interview->interview_time }}</dd>
                    <dt class="col-5 text-secondary">Type</dt><dd class="col-7">{{ $interview->type?->label() }}</dd>
                    <dt class="col-5 text-secondary">Interviewer</dt><dd class="col-7">{{ $interview->interviewer_name ?: $interview->interviewer?->name ?: '—' }}</dd>
                </dl>
            </x-admin.card>
        </div>
        <div class="col-lg-8">
            <x-admin.card title="Audit history (interview)">
                <x-admin.table :headers="['Time', 'User', 'Action', 'Description', 'IP', 'Metadata']">
                    @forelse ($auditLogs as $log)
                        <tr>
                            <td class="small text-nowrap">{{ $log->created_at?->format('M j, Y g:i A') }}</td>
                            <td>{{ $log->user?->name ?: 'System' }}</td>
                            <td class="small"><code>{{ $log->action }}</code></td>
                            <td class="small">{{ $log->description }}</td>
                            <td class="small">{{ $log->ip_address }}</td>
                            <td class="small"><pre class="mb-0 small" style="white-space: pre-wrap; max-width: 320px;">{{ $log->metadata ? json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '' }}</pre></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-3">No audit log entries for this interview.</td></tr>
                    @endforelse
                </x-admin.table>
            </x-admin.card>
        </div>
    </div>

    <x-admin.card title="Email / invitation history">
        <x-admin.table :headers="['ID', 'Recipient', 'Subject', 'Template', 'Status', 'Attempts', 'Error', 'Sent/Created']">
            @forelse ($emailLogs as $log)
                <tr>
                    <td>#{{ $log->id }}</td>
                    <td class="small">{{ $log->to_email }}</td>
                    <td class="small">{{ $log->subject }}</td>
                    <td class="small">{{ $log->template_key }}</td>
                    <td><x-admin.badge :status="$log->status" /></td>
                    <td>{{ $log->attempts }}</td>
                    <td class="small text-danger">{{ $log->error_message ? \Illuminate\Support\Str::limit($log->error_message, 120) : '' }}</td>
                    <td class="small">{{ ($log->sent_at ?? $log->created_at)?->format('M j, Y g:i A') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-3">No email logs for this interview.</td></tr>
            @endforelse
        </x-admin.table>
        <div class="mt-3">
            <form method="POST" action="{{ route('admin.interviews.resend', $interview) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-send"></i> Resend invitation</button>
            </form>
        </div>
    </x-admin.card>

    <x-admin.card title="Application status history (related)">
        @if ($interview->application)
            <div class="small text-secondary mb-2">Application {{ $interview->application->application_id }} — {{ $interview->application->job?->title }}</div>
            <x-admin.table :headers="['Time', 'From', 'To', 'Changed by', 'Note']">
                @forelse ($applicationHistories as $history)
                    <tr>
                        <td class="small">{{ $history->created_at?->format('M j, Y g:i A') }}</td>
                        <td><x-admin.badge :status="$history->from_status?->value" :value="$history->from_status?->label() ?? '—'" /></td>
                        <td><x-admin.badge :status="$history->to_status?->value" :value="$history->to_status?->label() ?? '—'" /></td>
                        <td>{{ $history->changedBy?->name ?: 'System' }}</td>
                        <td class="small">{{ $history->note }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-3">No application status history recorded.</td></tr>
                @endforelse
            </x-admin.table>
        @else
            <x-admin.empty message="No related application found." />
        @endif
    </x-admin.card>
@endsection
