@extends('admin.layouts.master')

@section('title', 'Audit Event #'.$log->id)
@section('heading', 'Audit Event #'.$log->id)
@section('subheading', 'Administrator action details and metadata')

@section('content')
    @php
        $metadata = $log->metadata
            ? json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            : null;
        $model = $log->model;
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
            <div class="text-secondary">@yield('subheading')</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <x-admin.button href="{{ route('admin.audit-logs.index') }}" variant="outline-secondary" icon="bi-arrow-left">Back to audit logs</x-admin.button>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <x-admin.card title="Event details" subtitle="Action, administrator and request context">
                <dl class="row mb-0">
                    <dt class="col-sm-3 text-secondary fw-medium">Action</dt>
                    <dd class="col-sm-9"><code>{{ $log->action }}</code></dd>
                    <dt class="col-sm-3 text-secondary fw-medium">Description</dt>
                    <dd class="col-sm-9">{{ $log->description ?: '—' }}</dd>
                    <dt class="col-sm-3 text-secondary fw-medium">Administrator</dt>
                    <dd class="col-sm-9">{{ $log->user?->name ?? 'System' }}</dd>
                    <dt class="col-sm-3 text-secondary fw-medium">IP address</dt>
                    <dd class="col-sm-9">{{ $log->ip_address ?: '—' }}</dd>
                    <dt class="col-sm-3 text-secondary fw-medium">Time</dt>
                    <dd class="col-sm-9">{{ $log->created_at?->format('M j, Y H:i:s') ?? '—' }}</dd>
                    <dt class="col-sm-3 text-secondary fw-medium">User agent</dt>
                    <dd class="col-sm-9 text-break small">{{ $log->user_agent ?: '—' }}</dd>
                </dl>
            </x-admin.card>

            <x-admin.card title="Metadata" subtitle="Additional action context">
                @if ($metadata)
                    <pre class="bg-light border rounded p-3 mb-0 small" style="white-space: pre-wrap; word-break: break-word">{{ $metadata }}</pre>
                @else
                    <x-admin.empty message="No metadata was recorded for this event." icon="bi-braces" />
                @endif
            </x-admin.card>
        </div>

        <div class="col-lg-5">
            <x-admin.card title="Record information" subtitle="The related model captured by this event">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-secondary fw-medium">Record type</dt>
                    <dd class="col-7">{{ filled($log->model_type) ? $log->model_type : '—' }}</dd>
                    <dt class="col-5 text-secondary fw-medium">Short name</dt>
                    <dd class="col-7">{{ filled($log->model_type) ? class_basename((string) $log->model_type) : '—' }}</dd>
                    <dt class="col-5 text-secondary fw-medium">Record ID</dt>
                    <dd class="col-7">{{ $log->model_id ?? '—' }}</dd>
                    <dt class="col-5 text-secondary fw-medium">Record found</dt>
                    <dd class="col-7">{{ $model ? 'Yes' : 'No / not applicable' }}</dd>
                </dl>

                @if ($model instanceof \App\Models\Candidate)
                    <div class="mt-3">
                        <x-admin.button href="{{ route('admin.candidates.show', $model) }}" variant="outline-primary" size="sm">View candidate</x-admin.button>
                    </div>
                @elseif ($model instanceof \App\Models\Application)
                    <div class="mt-3">
                        <x-admin.button href="{{ route('admin.applications.show', $model) }}" variant="outline-primary" size="sm">View application</x-admin.button>
                    </div>
                @elseif ($model instanceof \App\Models\EmailTemplate)
                    <div class="mt-3">
                        <x-admin.button href="{{ route('admin.email-templates.show', $model) }}" variant="outline-primary" size="sm">View email template</x-admin.button>
                    </div>
                @endif
            </x-admin.card>
        </div>
    </div>
@endsection
