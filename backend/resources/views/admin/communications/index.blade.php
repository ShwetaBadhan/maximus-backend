@extends('admin.layouts.master')

@section('title', 'Communications')
@section('heading', 'Communications')
@section('subheading', 'Send templated emails and application reminders')

@section('content')
    @php
        $canSend = auth()->user()?->can('communications.send');
        $canManageTemplates = auth()->user()?->can('email_templates.view') || auth()->user()?->can('email_templates.manage');
    @endphp

    <style>
        .pf {
            --f-blue: #1d4ed8;
            --f-blue-dark: #1e3a8a;
            --f-green: #65a30d;
            --f-ink: #0f172a;
            --f-text: #334155;
            --f-muted: #64748b;
            --f-line: #e5e9f0;
            --f-soft: #f6f8fb;
            --f-danger: #dc2626;
            color: var(--f-text);
        }
        .pf a { text-decoration: none; }
        .pf .back { display: inline-flex; align-items: center; gap: .4rem; margin-bottom: 1rem; font-size: .85rem; font-weight: 600; color: var(--f-muted); }
        .pf .back:hover { color: var(--f-blue); }

        /* Panels */
        .pf .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .pf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .pf .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
        .pf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .pf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .pf .panel-body { padding: 1.35rem; }

        /* Forms */
        .pf .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); display: block; }
        .pf .form-label .req { color: var(--f-danger); margin-left: .15rem; }
        .pf .form-control, .pf .form-select { width: 100%; min-height: 2.8rem; padding: .5rem .9rem; border-radius: .7rem; border: 1px solid var(--f-line); background-color: var(--f-soft); font-size: .9rem; color: var(--f-ink); transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .pf .form-control:focus, .pf .form-select:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); outline: none; }
        .pf .form-control.is-invalid, .pf .form-select.is-invalid { border-color: var(--f-danger); background-image: none; }
        .pf .invalid-feedback { font-size: .8rem; color: var(--f-danger); margin-top: .4rem; }
        .pf .form-text { font-size: .8rem; color: var(--f-muted); margin-top: .3rem; }

        /* Checkboxes */
        .pf .form-check { display: flex; align-items: flex-start; gap: .5rem; margin-bottom: .5rem; }
        .pf .form-check-input { margin-top: .2rem; width: 1rem; height: 1rem; border: 1px solid var(--f-line); border-radius: .25rem; cursor: pointer; }
        .pf .form-check-input:checked { background-color: var(--f-blue); border-color: var(--f-blue); }
        .pf .form-check-label { font-size: .88rem; color: var(--f-text); cursor: pointer; line-height: 1.4; }

        /* Scroll box */
        .pf .scroll-box { max-height: 260px; overflow-y: auto; border: 1px solid var(--f-line); border-radius: .7rem; padding: 1rem; background: var(--f-soft); }
        .pf .scroll-box::-webkit-scrollbar { width: 6px; }
        .pf .scroll-box::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }

        /* Tokens */
        .pf .token-target { min-height: 2.8rem; padding: .5rem .9rem; border-radius: .7rem; border: 1px solid var(--f-line); background-color: #fff; font-size: .88rem; font-weight: 600; color: var(--f-ink); }
        .pf .token-btn { display: inline-flex; align-items: center; padding: .25rem .6rem; border: 1px solid var(--f-line); border-radius: .4rem; background: #fff; font-family: ui-monospace, monospace; font-size: .78rem; font-weight: 600; color: var(--f-ink); transition: all .15s; cursor: pointer; }
        .pf .token-btn:hover { background: var(--f-soft); border-color: #b7c9f5; color: var(--f-blue); }

        /* Buttons */
        .pf .btn-primary-x, .pf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.3rem; border-radius: .65rem; font-size: .9rem; font-weight: 700; transition: all .15s; border: 0; cursor: pointer; }
        .pf .btn-primary-x { background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .pf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .pf .btn-ghost-x { border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .pf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }

        .pf .divider { border-top: 1px dashed var(--f-line); margin: 1.5rem 0; }

        @media (prefers-reduced-motion: reduce) { .pf * { transition: none !important; } }
    </style>

    <div class="pf">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
                <div class="text-secondary">@yield('subheading')</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if ($canManageTemplates)
                    <a class="btn-ghost-x" href="{{ route('admin.email-templates.index') }}"><i class="bi bi-envelope-gear"></i> Manage templates</a>
                @endif
                <a class="btn-ghost-x" href="{{ route('admin.email-logs.index') }}"><i class="bi bi-envelope-check"></i> Email logs</a>
            </div>
        </div>

        <div class="row g-4">
            {{-- =================== Left Column: Send Communication =================== --}}
            @if ($canSend)
                <div class="col-xl-8">
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-send"></i></span>
                            <div>
                                <h2 class="panel-title">Send communication</h2>
                                <p class="panel-sub">Choose an audience, personalise the template and queue the emails</p>
                            </div>
                        </header>

                        <form method="POST" action="{{ route('admin.communications.send') }}">
                            @csrf
                            <div class="panel-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="audience">Audience <span class="req">*</span></label>
                                        <select class="form-select @error('audience') is-invalid @enderror" id="audience" name="audience" required>
                                            @foreach (['manual' => 'Specific email address', 'candidate' => 'One candidate', 'candidates' => 'Selected candidates', 'all_candidates' => 'All active candidates'] as $value => $label)
                                                <option value="{{ $value }}" @selected(old('audience', 'manual') === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @error('audience')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="template-key">Template <span class="req">*</span></label>
                                        <select class="form-select @error('template_key') is-invalid @enderror" id="template-key" name="template_key" required>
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

                                    {{-- Manual Audience --}}
                                    <div class="col-12" data-audience="manual">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label" for="email">Email address <span class="req">*</span></label>
                                                <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" required>
                                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                <div class="form-text">Required for a manual recipient.</div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="name">Recipient name</label>
                                                <input class="form-control" id="name" name="name" type="text" value="{{ old('name') }}">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Single Candidate Audience --}}
                                    <div class="col-12" data-audience="candidate" hidden>
                                        <label class="form-label" for="candidate_id">Candidate <span class="req">*</span></label>
                                        <select class="form-select @error('candidate_id') is-invalid @enderror" id="candidate_id" name="candidate_id" disabled>
                                            <option value="">Select a candidate</option>
                                            @foreach ($candidates as $id => $label)
                                                <option value="{{ $id }}" @selected(old('candidate_id') == $id)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @error('candidate_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <div class="form-text">The candidate's registered email address is used.</div>
                                    </div>

                                    {{-- Multiple Candidates Audience --}}
                                    <div class="col-12" data-audience="candidates" hidden>
                                        <label class="form-label">Candidates</label>
                                        <div class="scroll-box">
                                            <div class="row g-2">
                                                @forelse ($candidates as $id => $label)
                                                    <div class="col-md-6">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" name="candidate_ids[]" value="{{ $id }}" id="candidate-{{ $id }}" @checked(is_array(old('candidate_ids')) && in_array((string) $id, array_map('strval', old('candidate_ids')), true)) disabled>
                                                            <label class="form-check-label" for="candidate-{{ $id }}">{{ $label }}</label>
                                                        </div>
                                                    </div>
                                                @empty
                                                    <div class="text-secondary small">No candidates are available.</div>
                                                @endforelse
                                            </div>
                                        </div>
                                        @error('candidate_ids')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    </div>

                                    {{-- All Candidates Audience --}}
                                    <div class="col-12" data-audience="all_candidates" hidden>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label" for="job_category_id">Filter by category</label>
                                                <select class="form-select" id="job_category_id" name="job_category_id" disabled>
                                                    <option value="">All categories</option>
                                                    @foreach ($categories as $id => $label)
                                                        <option value="{{ $id }}" @selected(old('job_category_id') == $id)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="location">Filter by location</label>
                                                <input class="form-control" id="location" name="location" type="text" value="{{ old('location') }}" placeholder="e.g. Dubai" disabled>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-12"><div class="divider"></div></div>

                                    {{-- Template Tokens --}}
                                    <div class="col-12">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                                            <div>
                                                <div class="fw-semibold" style="font-size: .9rem; color: var(--f-ink);">Template tokens</div>
                                                <div class="form-text" style="margin: 0;">Fields shown here are based on the selected template.</div>
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center gap-2">
                                                <select class="token-target" id="token-target" aria-label="Insert token into">
                                                    <option value="subject">Subject</option>
                                                    <option value="body" selected>Body</option>
                                                    <option value="message">Message</option>
                                                </select>
                                                @foreach ($tokenFields as $token => $definition)
                                                    <button class="token-btn" type="button" data-token-insert="{{ $token }}">{{ '{'.$token.'}' }}</button>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                    @foreach ($tokenFields as $token => $definition)
                                        <div class="{{ ! empty($definition['textarea']) ? 'col-12' : 'col-md-6' }}" data-token="{{ $token }}" hidden>
                                            <label class="form-label" for="token-{{ $token }}">{{ $definition['label'] }}</label>
                                            @if (! empty($definition['textarea']))
                                                <textarea class="form-control" id="token-{{ $token }}" name="{{ $token }}" rows="3" placeholder="{{ $definition['placeholder'] ?? '' }}" disabled>{{ old($token) }}</textarea>
                                            @else
                                                <input class="form-control" id="token-{{ $token }}" name="{{ $token }}" type="text" value="{{ old($token) }}" placeholder="{{ $definition['placeholder'] ?? '' }}" disabled>
                                            @endif
                                        </div>
                                    @endforeach

                                    <div class="col-12"><div class="divider"></div></div>

                                    {{-- Overrides --}}
                                    <div class="col-md-4">
                                        <label class="form-label" for="email_type">Email type</label>
                                        <input class="form-control" id="email_type" name="email_type" type="text" value="{{ old('email_type', 'announcement') }}" placeholder="announcement">
                                        <div class="form-text">Used for filtering in email logs.</div>
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label" for="application_id">Related application</label>
                                        <select class="form-select" id="application_id" name="application_id">
                                            <option value="">No related application</option>
                                            @foreach ($applications as $id => $label)
                                                <option value="{{ $id }}" @selected(old('application_id') == $id)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="field-subject">Subject override</label>
                                        <input class="form-control" id="field-subject" name="subject" type="text" value="{{ old('subject') }}" placeholder="Optional subject override">
                                        <div class="form-text">Tokens such as {name} and {job_title} are replaced per recipient.</div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="field-body">Body override</label>
                                        <textarea class="form-control" id="field-body" name="body" rows="7" placeholder="Prefilled from the selected template. Edit it for this send if needed.">{{ old('body') }}</textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end p-3 border-top" style="background: #fcfdfe; border-radius: 0 0 .9rem .9rem;">
                                <button class="btn-primary-x" type="submit"><i class="bi bi-send"></i> Send communication</button>
                            </div>
                        </form>
                    </section>
                </div>
            @endif

            {{-- =================== Right Column: Application Reminders =================== --}}
            <div class="col-xl-4">
                @if (auth()->user()?->can('email_logs.send') || $canSend)
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon" style="background: #ecfccb; color: #3f6212;"><i class="bi bi-bell"></i></span>
                            <div>
                                <h2 class="panel-title">Application reminders</h2>
                                <p class="panel-sub">Send a subject and message to selected applications</p>
                            </div>
                        </header>

                        <form method="POST" action="{{ route('admin.communications.reminders') }}">
                            @csrf
                            <div class="panel-body">
                                <label class="form-label">Applications</label>
                                <div class="scroll-box mb-3">
                                    @forelse ($applications as $id => $label)
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="application_ids[]" value="{{ $id }}" id="reminder-{{ $id }}" @checked(is_array(old('application_ids')) && in_array((string) $id, array_map('strval', old('application_ids')), true))>
                                            <label class="form-check-label" for="reminder-{{ $id }}">{{ $label }}</label>
                                        </div>
                                    @empty
                                        <div class="text-secondary small">No applications are available.</div>
                                    @endforelse
                                </div>
                                @error('application_ids')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror

                                <div class="mb-3">
                                    <label class="form-label" for="reminder-subject">Reminder subject <span class="req">*</span></label>
                                    <input class="form-control @error('subject') is-invalid @enderror" id="reminder-subject" name="subject" type="text" value="{{ old('subject') }}" required>
                                    @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="field-message">Reminder message <span class="req">*</span></label>
                                    <textarea class="form-control @error('message') is-invalid @enderror" id="field-message" name="message" rows="5" required>{{ old('message') }}</textarea>
                                    @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            <div class="d-flex justify-content-end p-3 border-top" style="background: #fcfdfe; border-radius: 0 0 .9rem .9rem;">
                                <button class="btn-primary-x" type="submit" style="background: var(--f-green); box-shadow: 0 10px 20px -12px rgba(101, 163, 13, .75);">
                                    <i class="bi bi-bell"></i> Send reminders
                                </button>
                            </div>
                        </form>
                    </section>
                @endif
            </div>
        </div>
    </div>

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
                            // Handle required attribute to prevent HTML5 validation errors on hidden fields
                            if (!visible && field.hasAttribute('required')) {
                                field.removeAttribute('required');
                                field.dataset.wasRequired = 'true';
                            } else if (visible && field.dataset.wasRequired === 'true') {
                                field.setAttribute('required', 'required');
                                field.removeAttribute('data-was-required');
                            }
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
                        const field = document.getElementById('field-' + target);
                        if (!field) return;
                        const token = '{' + button.dataset.tokenInsert + '}';
                        field.value = field.value.trimEnd() + (field.value.trimEnd() ? ' ' : '') + token;
                        field.focus();
                    });
                });

                syncAudience();
                applyTemplate(false);
            })();
        </script>
    @endpush
@endsection