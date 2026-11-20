@extends('admin.layouts.master')

@section('title', 'Communications')
@section('heading', 'Communications')
@section('subheading', 'Send templated emails and application reminders')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
            <div class="text-secondary">@yield('subheading')</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (auth()->user()?->can('email_templates.view') || auth()->user()?->can('email_templates.manage'))
                <x-admin.button href="{{ route('admin.email-templates.index') }}" variant="outline-secondary" icon="bi-envelope-gear">Manage templates</x-admin.button>
            @endif
            <x-admin.button href="{{ route('admin.email-logs.index') }}" variant="outline-secondary" icon="bi-envelope-check">Email logs</x-admin.button>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            @if (auth()->user()?->can('communications.send'))
                <x-admin.card title="Send communication" subtitle="Choose an audience, personalise the template and queue the emails">
                    <form method="POST" action="{{ route('admin.communications.send') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required" for="audience">Audience</label>
                                <select class="form-select @error('audience') is-invalid @enderror" id="audience" name="audience" required>
                                    @foreach (['manual' => 'Specific email address', 'candidate' => 'One candidate', 'candidates' => 'Selected candidates', 'all_candidates' => 'All active candidates'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('audience', 'manual') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('audience')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required" for="template-key">Template</label>
                                <select class="form-select @error('template_key') is-invalid @enderror" id="template-key" name="template_key" data-searchable data-placeholder="Select template" required>
                                    @foreach ($templates as $template)
                                        <option
                                            value="{{ $template['key'] }}"
                                            data-subject="{{ $template['subject'] ?? '' }}"
                                            data-body="{{ $template['body'] ?? '' }}"
                                            data-variables="{{ json_encode($template['variables'] ?? []) }}"
                                            @selected(old('template_key') === $template['key'])
                                        >{{ $template['label'] }}</option>
                                    @endforeach
                                </select>
                                @error('template_key')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12" data-audience="manual">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <x-admin.field name="email" type="email" label="Email address" :value="old('email')" required help="Required for a manual recipient." />
                                    </div>
                                    <div class="col-md-6">
                                        <x-admin.field name="name" label="Recipient name" :value="old('name')" />
                                    </div>
                                </div>
                            </div>

                            <div class="col-12" data-audience="candidate">
                                <x-admin.field
                                    name="candidate_id"
                                    type="select"
                                    searchable
                                    label="Candidate"
                                    :options="$candidates"
                                    :value="old('candidate_id')"
                                    placeholder="Select a candidate"
                                    help="The candidate's registered email address is used."
                                />
                            </div>

                            <div class="col-12" data-audience="candidates">
                                <label class="form-label">Candidates</label>
                                <div class="border rounded p-3" style="max-height: 260px; overflow-y: auto">
                                    <div class="row g-2">
                                        @forelse ($candidates as $id => $label)
                                            <div class="col-md-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="candidate_ids[]" value="{{ $id }}" id="candidate-{{ $id }}" @checked(is_array(old('candidate_ids')) && in_array((string) $id, array_map('strval', old('candidate_ids')), true))>
                                                    <label class="form-check-label small" for="candidate-{{ $id }}">{{ $label }}</label>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="col-12 text-secondary small">No candidates are available.</div>
                                        @endforelse
                                    </div>
                                </div>
                                @error('candidate_ids')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12" data-audience="all_candidates">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <x-admin.field name="job_category_id" type="select" searchable label="Filter by category" :options="$categories" :value="old('job_category_id')" placeholder="All categories" />
                                    </div>
                                    <div class="col-md-6">
                                        <x-admin.field name="location" label="Filter by location" :value="old('location')" placeholder="e.g. Dubai" />
                                    </div>
                                </div>
                            </div>

                            <div class="col-12"><hr class="my-1"></div>
                            <div class="col-12">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold">Template tokens</div>
                                        <div class="small text-secondary">Fields shown here are based on the selected template.</div>
                                    </div>
                                    <div class="d-flex flex-wrap gap-1">
                                        <select class="form-select form-select-sm w-auto" id="token-target" aria-label="Insert token into">
                                            <option value="subject">Subject</option>
                                            <option value="body" selected>Body</option>
                                            <option value="message">Message</option>
                                        </select>
                                        @foreach ($tokenFields as $token => $definition)
                                            <button class="btn btn-sm btn-outline-secondary" type="button" data-token-insert="{{ $token }}">{{ '{'.$token.'}' }}</button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            @foreach ($tokenFields as $token => $definition)
                                <div class="{{ ! empty($definition['textarea']) ? 'col-12' : 'col-md-6' }}" data-token="{{ $token }}">
                                    <x-admin.field
                                        :name="$token"
                                        :type="! empty($definition['textarea']) ? 'textarea' : 'text'"
                                        :label="$definition['label']"
                                        :value="old($token)"
                                        :placeholder="$definition['placeholder']"
                                        :rows="3"
                                    />
                                </div>
                            @endforeach

                            <div class="col-12"><hr class="my-1"></div>
                            <div class="col-md-4">
                                <x-admin.field name="email_type" label="Email type" :value="old('email_type', 'announcement')" placeholder="announcement" help="Used for filtering in email logs." />
                            </div>
                            <div class="col-md-8">
                                <x-admin.field name="application_id" type="select" searchable label="Related application" :options="$applications" :value="old('application_id')" placeholder="No related application" />
                            </div>
                            <div class="col-12">
                                <x-admin.field name="subject" label="Subject override" :value="old('subject')" placeholder="Optional subject override" help="Tokens such as {name} and {job_title} are replaced per recipient." />
                            </div>
                            <div class="col-12">
                                <x-admin.field name="body" type="textarea" label="Body override" :value="old('body')" :rows="7" help="Prefilled from the selected template. Edit it for this send if needed." />
                            </div>
                        </div>
                        <div class="d-flex justify-content-end mt-4">
                            <x-admin.button type="submit" icon="bi-send">Send communication</x-admin.button>
                        </div>
                    </form>
                </x-admin.card>
            @endif
        </div>

        <div class="col-xl-4">
            @if (auth()->user()?->can('email_logs.send') || auth()->user()?->can('communications.send'))
                <x-admin.card title="Application reminders" subtitle="Send a subject and message to selected applications">
                    <form method="POST" action="{{ route('admin.communications.reminders') }}">
                        @csrf
                        <label class="form-label">Applications</label>
                        <div class="border rounded p-3 mb-3" style="max-height: 260px; overflow-y: auto">
                            @forelse ($applications as $id => $label)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="application_ids[]" value="{{ $id }}" id="reminder-{{ $id }}" @checked(is_array(old('application_ids')) && in_array((string) $id, array_map('strval', old('application_ids')), true))>
                                    <label class="form-check-label small" for="reminder-{{ $id }}">{{ $label }}</label>
                                </div>
                            @empty
                                <div class="text-secondary small">No applications are available.</div>
                            @endforelse
                        </div>
                        @error('application_ids')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <x-admin.field name="subject" label="Reminder subject" :value="old('subject')" required />
                        <x-admin.field name="message" type="textarea" label="Reminder message" :value="old('message')" :rows="5" required />
                        <x-admin.button type="submit" variant="outline-primary" icon="bi-bell">Send reminders</x-admin.button>
                    </form>
                </x-admin.card>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const templates = @json($templates);
            const audience = document.getElementById('audience');
            const templateSelect = document.getElementById('template-key');
            const subject = document.getElementById('field-subject');
            const body = document.getElementById('field-body');
            const audienceBlocks = document.querySelectorAll('[data-audience]');
            const tokenBlocks = document.querySelectorAll('[data-token]');

            const currentTemplate = () => templates.find((template) => String(template.key) === String(templateSelect?.value)) || null;

            const syncAudience = () => {
                audienceBlocks.forEach((block) => {
                    const visible = block.dataset.audience === audience?.value;
                    block.hidden = !visible;
                    block.querySelectorAll('input, select, textarea').forEach((field) => {
                        field.disabled = !visible;
                    });
                });
            };

            const syncTokens = () => {
                const variables = currentTemplate()?.variables ?? [];
                const showAll = !Array.isArray(variables) || variables.length === 0;
                tokenBlocks.forEach((block) => {
                    const visible = showAll || variables.includes(block.dataset.token);
                    block.hidden = !visible;
                    block.querySelectorAll('input, select, textarea').forEach((field) => {
                        field.disabled = !visible;
                    });
                });
            };

            const applyTemplate = (force) => {
                const template = currentTemplate();
                if (!template) return;
                if (force || subject?.value === '') subject.value = template.subject ?? '';
                if (force || body?.value === '') body.value = template.body ?? '';
                syncTokens();
            };

            audience?.addEventListener('change', syncAudience);
            templateSelect?.addEventListener('change', () => applyTemplate(true));
            document.querySelectorAll('[data-token-insert]').forEach((button) => {
                button.addEventListener('click', () => {
                    const target = document.getElementById('token-target')?.value || 'body';
                    const field = document.getElementById('field-'+target);
                    if (!field) return;
                    const token = '{'+button.dataset.tokenInsert+'}';
                    field.value = field.value.trimEnd()+(field.value.trimEnd() ? ' ' : '')+token;
                });
            });

            syncAudience();
            applyTemplate(false);
        })();
    </script>
@endpush
