@extends('admin.layouts.master')

@section('title', $mode === 'edit' ? 'Edit Email Template' : 'New Email Template')
@section('heading', $mode === 'edit' ? 'Edit Email Template' : 'New Email Template')
@section('subheading', $mode === 'edit' ? 'Update the reusable email template' : 'Create a reusable subject and message body')

@section('content')
    @php
        $isEdit = $mode === 'edit';
        $subjectValue = old('subject', $template?->subject ?? '');
        $bodyValue = old('body', $template?->body ?? '');
        preg_match_all('/\{([a-z_]+)\}/', $subjectValue.' '.$bodyValue, $matches);
        $detected = array_values(array_unique($matches[1] ?? []));
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
            <div class="text-secondary">@yield('subheading')</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <x-admin.button href="{{ route('admin.email-templates.index') }}" variant="outline-secondary" icon="bi-arrow-left">Back to templates</x-admin.button>
        </div>
    </div>

    <form method="POST" action="{{ $isEdit ? route('admin.email-templates.update', $template) : route('admin.email-templates.store') }}">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="row g-4">
            <div class="col-lg-7">
                <x-admin.card title="Template details" subtitle="Keys, subject line, message body and status">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <x-admin.field name="label" label="Label" :value="old('label', $template?->label ?? '')" required />
                        </div>
                        <div class="col-md-4">
                            <input name="is_active" type="hidden" value="0">
                            <x-admin.field
                                name="is_active"
                                type="checkbox"
                                label="Active"
                                :value="old('is_active', $template?->is_active ?? true)"
                            />
                        </div>
                        <div class="col-12">
                            <x-admin.field
                                name="template_key"
                                label="Template key"
                                :value="old('template_key', $template?->template_key ?? '')"
                                :disabled="$isEdit"
                                :required="! $isEdit"
                                pattern="[a-z0-9]+(?:[-_][a-z0-9]+)*"
                                help="Lowercase letters, numbers, hyphens and underscores. Fixed after creation."
                            />
                        </div>
                        <div class="col-12">
                            <x-admin.field name="subject" label="Subject" :value="old('subject', $template?->subject ?? '')" placeholder="A message from {company_name}" required />
                        </div>
                        <div class="col-12">
                            <x-admin.field name="body" type="textarea" label="Body" :value="old('body', $template?->body ?? '')" :rows="12" required help="HTML is supported. Insert placeholders with the buttons beside this form." />
                        </div>
                    </div>
                </x-admin.card>
            </div>

            <div class="col-lg-5">
                <x-admin.card title="Tokens" subtitle="Insert placeholders into the subject or body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="token-target">Insert into</label>
                        <select class="form-select form-select-sm" id="token-target">
                            <option value="subject">Subject</option>
                            <option value="body" selected>Body</option>
                        </select>
                    </div>
                    <div class="d-flex flex-wrap gap-1 mb-3">
                        @foreach ($tokens as $token)
                            <button class="btn btn-sm btn-outline-secondary" type="button" data-token="{{ $token }}">{{ '{'.$token.'}' }}</button>
                        @endforeach
                    </div>
                    <hr>
                    <div class="small text-secondary mb-1">Detected in this template</div>
                    <div class="d-flex flex-wrap gap-1">
                        @forelse ($detected as $token)
                            <span class="badge text-bg-light border">{{ '{'.$token.'}' }}</span>
                        @empty
                            <span class="small text-secondary">No tokens detected yet.</span>
                        @endforelse
                    </div>
                    <div class="form-text mt-3">{message} is filled from the message field on the send page. Other tokens are replaced with recipient and job details when available.</div>
                </x-admin.card>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-end gap-2">
            <x-admin.button href="{{ route('admin.email-templates.index') }}" variant="outline-secondary">Cancel</x-admin.button>
            <x-admin.button type="submit" icon="bi-check-lg">{{ $isEdit ? 'Save changes' : 'Create template' }}</x-admin.button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (() => {
            const target = document.getElementById('token-target');
            document.querySelectorAll('[data-token]').forEach((button) => {
                button.addEventListener('click', () => {
                    const field = document.getElementById('field-'+(target?.value || 'body'));
                    if (!field) return;
                    const token = '{'+button.dataset.token+'}';
                    field.value = field.value.trimEnd()+(field.value.trimEnd() ? ' ' : '')+token;
                });
            });
        })();
    </script>
@endpush
