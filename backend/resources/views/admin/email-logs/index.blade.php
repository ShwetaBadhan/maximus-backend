@extends('admin.layouts.master')

@section('title', 'Email Logs')
@section('heading', 'Email Logs')
@section('subheading', 'Audit every email queued by the portal, including delivery status and failures')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
            <div class="text-secondary">@yield('subheading')</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <x-admin.button href="{{ route('admin.communications.index') }}" variant="outline-secondary" icon="bi-envelope-paper">Send email</x-admin.button>
        </div>
    </div>

    <x-admin.filter action="{{ route('admin.email-logs.index') }}" class="mb-4">
        <div class="col-md-3">
            <label class="form-label small fw-semibold" for="filter-search">Search</label>
            <input class="form-control form-control-sm" id="filter-search" name="search" placeholder="Recipient, subject or message" value="{{ $filters['search'] ?? '' }}">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold" for="filter-template">Template</label>
            <select class="form-select form-select-sm" id="filter-template" name="template_key" data-searchable>
                <option value="">All templates</option>
                @foreach ($templates as $template)
                    <option value="{{ $template['key'] }}" @selected(($filters['template_key'] ?? '') === $template['key'])>{{ $template['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold" for="filter-type">Type</label>
            <input class="form-control form-control-sm" id="filter-type" name="email_type" placeholder="e.g. reminder" value="{{ $filters['email_type'] ?? '' }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold" for="filter-candidate">Candidate</label>
            <select class="form-select form-select-sm" id="filter-candidate" name="candidate_id" data-searchable>
                <option value="">All candidates</option>
                @foreach ($candidates as $id => $label)
                    <option value="{{ $id }}" @selected((int) ($filters['candidate_id'] ?? 0) === (int) $id)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold" for="filter-application">Application</label>
            <select class="form-select form-select-sm" id="filter-application" name="application_id" data-searchable>
                <option value="">All applications</option>
                @foreach ($applications as $id => $label)
                    <option value="{{ $id }}" @selected((int) ($filters['application_id'] ?? 0) === (int) $id)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold" for="filter-status">Status</label>
            <select class="form-select form-select-sm" id="filter-status" name="status">
                <option value="">Any status</option>
                @foreach (['queued' => 'Queued', 'sent' => 'Sent', 'failed' => 'Failed'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold" for="filter-from">From</label>
            <input class="form-control form-control-sm" id="filter-from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold" for="filter-to">To</label>
            <input class="form-control form-control-sm" id="filter-to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <x-admin.button type="submit" size="sm" icon="bi-search">Filter</x-admin.button>
            <x-admin.button href="{{ route('admin.email-logs.index') }}" size="sm" variant="outline-secondary">Reset</x-admin.button>
        </div>
    </x-admin.filter>

    <x-admin.card title="Email log" subtitle="{{ $logs->total() }} matching records">
        <x-admin.table :headers="['Recipient', 'Subject / template', 'Type', 'Message', 'Related', 'Status', 'Attempts', 'Queued', 'Sent', '']">
            @forelse ($logs as $log)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $log->candidate?->user?->name ?? $log->user?->name ?? $log->to_email }}</div>
                        <div class="small text-secondary">{{ $log->to_email }}</div>
                        @if ($log->candidate?->candidate_id)
                            <div class="small text-secondary">{{ $log->candidate->candidate_id }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="small fw-semibold">{{ $log->subject ?: 'No subject' }}</div>
                        <div><code class="small">{{ $log->template_key }}</code></div>
                    </td>
                    <td><x-admin.badge :value="$log->email_type ?: '—'" tone="light" /></td>
                    <td>
                        <div class="small text-truncate" style="max-width: 260px" title="{{ $log->message ?? '' }}">
                            {{ \Illuminate\Support\Str::limit(strip_tags((string) $log->message), 90) ?: '—' }}
                        </div>
                    </td>
                    <td>
                        <div class="small">
                            @if ($log->application)
                                <a href="{{ route('admin.applications.show', $log->application) }}">{{ $log->application->application_id }}</a>
                            @endif
                            @if ($log->candidate)
                                <div class="text-secondary">{{ $log->candidate->candidate_id }}</div>
                            @endif
                            @if (! $log->application && ! $log->candidate)
                                <span class="text-secondary">—</span>
                            @endif
                        </div>
                    </td>
                    <td><x-admin.badge :status="$log->status" /></td>
                    <td><span class="badge text-bg-light border">{{ $log->attempts }}</span></td>
                    <td class="small text-secondary">{{ $log->created_at?->format('M j, Y H:i') }}</td>
                    <td class="small text-secondary">{{ $log->sent_at?->format('M j, Y H:i') ?? '—' }}</td>
                    <td class="text-end">
                        <x-admin.button href="{{ route('admin.email-logs.show', $log) }}" size="sm" variant="outline-secondary">View</x-admin.button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10">
                        <x-admin.empty message="No email logs match the selected filters." icon="bi-envelope" />
                    </td>
                </tr>
            @endforelse
        </x-admin.table>
    </x-admin.card>

    <x-admin.pagination :paginator="$logs" />
@endsection
