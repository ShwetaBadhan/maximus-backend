@extends('admin.layouts.master')

@section('title', 'Email Template: '.$template->label)
@section('heading', $template->label)
@section('subheading', 'Template details and placeholder preview')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
            <div class="text-secondary">@yield('subheading')</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <x-admin.button href="{{ route('admin.email-templates.index') }}" variant="outline-secondary" icon="bi-arrow-left">Back to templates</x-admin.button>
            @if (auth()->user()?->can('email_templates.edit') || auth()->user()?->can('email_templates.manage'))
                <x-admin.button href="{{ route('admin.email-templates.edit', $template) }}" variant="outline-primary" icon="bi-pencil">Edit</x-admin.button>
            @endif
            @if (auth()->user()?->can('email_templates.create') || auth()->user()?->can('email_templates.manage'))
                <form method="POST" action="{{ route('admin.email-templates.duplicate', $template) }}">
                    @csrf
                    <x-admin.button type="submit" variant="outline-secondary" icon="bi-files">Duplicate</x-admin.button>
                </form>
            @endif
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <x-admin.card title="Subject and body" subtitle="Stored template content">
                <dl class="row mb-3">
                    <dt class="col-sm-3 text-secondary fw-medium">Subject</dt>
                    <dd class="col-sm-9">{{ $template->subject }}</dd>
                    <dt class="col-sm-3 text-secondary fw-medium">Template key</dt>
                    <dd class="col-sm-9"><code>{{ $template->template_key }}</code></dd>
                </dl>
                <div class="small text-secondary mb-2">Body</div>
                <div class="border rounded bg-light p-3" style="white-space: pre-wrap; word-break: break-word">{{ $template->body }}</div>
            </x-admin.card>
        </div>

        <div class="col-lg-4">
            <x-admin.card title="Template details">
                <dl class="row mb-0 small">
                    <dt class="col-6 text-secondary fw-medium">Status</dt>
                    <dd class="col-6"><x-admin.badge :status="$template->is_active ? 'active' : 'inactive'" /></dd>
                    <dt class="col-6 text-secondary fw-medium">Created</dt>
                    <dd class="col-6">{{ $template->created_at?->format('M j, Y H:i') ?? '—' }}</dd>
                    <dt class="col-6 text-secondary fw-medium">Updated</dt>
                    <dd class="col-6">{{ $template->updated_at?->format('M j, Y H:i') ?? '—' }}</dd>
                </dl>
            </x-admin.card>

            <x-admin.card title="Variables" subtitle="Tokens detected in the subject and body">
                @php
                    preg_match_all('/\{([a-z_]+)\}/', $template->subject.' '.$template->body, $matches);
                    $detected = array_values(array_unique($matches[1] ?? []));
                @endphp
                <div class="d-flex flex-wrap gap-1">
                    @forelse ($detected as $token)
                        <span class="badge text-bg-light border">{{ '{'.$token.'}' }}</span>
                    @empty
                        <span class="small text-secondary">No tokens detected.</span>
                    @endforelse
                </div>
                <hr>
                <div class="small text-secondary mb-1">Available tokens</div>
                <div class="d-flex flex-wrap gap-1">
                    @foreach ($tokens as $token)
                        <span class="badge {{ in_array($token, $detected, true) ? 'text-bg-primary' : 'text-bg-light border' }}">{{ '{'.$token.'}' }}</span>
                    @endforeach
                </div>
            </x-admin.card>

            @if (auth()->user()?->can('email_templates.delete') || auth()->user()?->can('email_templates.manage'))
                <x-admin.card title="Danger zone">
                    <form method="POST" action="{{ route('admin.email-templates.destroy', $template) }}" data-confirm="Delete this email template?">
                        @csrf
                        @method('DELETE')
                        <x-admin.button type="submit" variant="outline-danger" confirm="Delete this email template?">Delete template</x-admin.button>
                    </form>
                </x-admin.card>
            @endif
        </div>
    </div>
@endsection
