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
        .pf .panel-icon.green { background: #ecfccb; color: #3f6212; }
        .pf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .pf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .pf .panel-body { padding: 1.35rem; }

        /* Forms */
        .pf .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); display: block; }
        .pf .form-label .req { color: var(--f-danger); margin-left: .15rem; }
        .pf .form-control, .pf .form-select { width: 100%; min-height: 2.8rem; padding: .5rem .9rem; border-radius: .7rem; border: 1px solid var(--f-line); background-color: var(--f-soft); font-size: .9rem; color: var(--f-ink); transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .pf .form-control:focus, .pf .form-select:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); outline: none; }
        .pf .form-control:disabled { background-color: #f1f5f9; cursor: not-allowed; opacity: .7; }
        .pf .form-control.is-invalid { border-color: var(--f-danger); background-image: none; }
        .pf .invalid-feedback { font-size: .8rem; color: var(--f-danger); margin-top: .4rem; }
        .pf .form-text { font-size: .8rem; color: var(--f-muted); margin-top: .3rem; }

        /* Checkbox */
        .pf .form-check { display: flex; align-items: center; gap: .5rem; margin-top: 2rem; }
        .pf .form-check-input { width: 1.1em; height: 1.1em; margin: 0; border: 1px solid var(--f-line); border-radius: .25rem; cursor: pointer; }
        .pf .form-check-input:checked { background-color: var(--f-blue); border-color: var(--f-blue); }
        .pf .form-check-label { font-size: .88rem; color: var(--f-ink); font-weight: 600; cursor: pointer; }

        /* Tokens */
        .pf .token-target { min-height: 2.8rem; padding: .5rem .9rem; border-radius: .7rem; border: 1px solid var(--f-line); background-color: #fff; font-size: .88rem; font-weight: 600; color: var(--f-ink); width: 100%; }
        .pf .token-btn { display: inline-flex; align-items: center; padding: .3rem .7rem; border: 1px solid var(--f-line); border-radius: .45rem; background: #fff; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .8rem; font-weight: 600; color: var(--f-ink); transition: all .15s; cursor: pointer; }
        .pf .token-btn:hover { background: var(--f-soft); border-color: #b7c9f5; color: var(--f-blue); }
        .pf .token-tag { display: inline-flex; align-items: center; padding: .2rem .55rem; border-radius: .4rem; background: var(--f-soft); border: 1px solid var(--f-line); font-family: ui-monospace, monospace; font-size: .78rem; font-weight: 600; color: var(--f-blue-dark); }

        .pf .divider { border-top: 1px dashed var(--f-line); margin: 1.5rem 0; }

        /* Buttons */
        .pf .btn-primary-x, .pf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.3rem; border-radius: .65rem; font-size: .9rem; font-weight: 700; transition: all .15s; border: 0; cursor: pointer; text-decoration: none; }
        .pf .btn-primary-x { background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .pf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .pf .btn-ghost-x { border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .pf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }

        .pf .actions { display: flex; flex-wrap: wrap; gap: .6rem; padding: 1.1rem 1.35rem; border-top: 1px solid #eef1f6; background: #fcfdfe; border-radius: 0 0 .9rem .9rem; justify-content: flex-end; }

        .pf .back:focus-visible, .pf .btn-primary-x:focus-visible, .pf .btn-ghost-x:focus-visible, .pf .token-btn:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }
        @media (prefers-reduced-motion: reduce) { .pf * { transition: none !important; } }
    </style>

    <div class="pf">
        <a class="back" href="{{ route('admin.email-templates.index') }}"><i class="bi bi-arrow-left"></i> Back to templates</a>

        <form method="POST" action="{{ $isEdit ? route('admin.email-templates.update', $template) : route('admin.email-templates.store') }}">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="row g-3">
                {{-- =================== Left Column =================== --}}
                <div class="col-lg-7">
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-envelope-paper"></i></span>
                            <div>
                                <h2 class="panel-title">Template details</h2>
                                <p class="panel-sub">Keys, subject line, message body and status</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label" for="label">Label <span class="req">*</span></label>
                                    <input class="form-control @error('label') is-invalid @enderror" id="label" name="label" type="text" value="{{ old('label', $template?->label ?? '') }}" required>
                                    @error('label')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-4">
                                    <input name="is_active" type="hidden" value="0">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $template?->is_active ?? true))>
                                        <label class="form-check-label" for="is_active">Active</label>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="template_key">Template key @if (!$isEdit)<span class="req">*</span>@endif</label>
                                    <input class="form-control @error('template_key') is-invalid @enderror" id="template_key" name="template_key" type="text" value="{{ old('template_key', $template?->template_key ?? '') }}" pattern="[a-z0-9]+(?:[-_][a-z0-9]+)*" @if($isEdit) disabled @else required @endif>
                                    @error('template_key')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="form-text">Lowercase letters, numbers, hyphens and underscores. Fixed after creation.</div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="field-subject">Subject <span class="req">*</span></label>
                                    <input class="form-control @error('subject') is-invalid @enderror" id="field-subject" name="subject" type="text" value="{{ old('subject', $template?->subject ?? '') }}" placeholder="A message from {company_name}" required>
                                    @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="field-body">Body <span class="req">*</span></label>
                                    <textarea class="form-control @error('body') is-invalid @enderror" id="field-body" name="body" rows="12" required>{{ old('body', $template?->body ?? '') }}</textarea>
                                    @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="form-text">HTML is supported. Insert placeholders with the buttons beside this form.</div>
                                </div>
                            </div>
                        </div>

                        <div class="actions">
                            <a class="btn-ghost-x" href="{{ route('admin.email-templates.index') }}">Cancel</a>
                            <button class="btn-primary-x" type="submit">
                                <i class="bi bi-check-lg"></i> {{ $isEdit ? 'Save changes' : 'Create template' }}
                            </button>
                        </div>
                    </section>
                </div>

                {{-- =================== Right Column: Tokens =================== --}}
                <div class="col-lg-5">
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon green"><i class="bi bi-braces"></i></span>
                            <div>
                                <h2 class="panel-title">Tokens</h2>
                                <p class="panel-sub">Insert placeholders into the subject or body</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="mb-3">
                                <label class="form-label" for="token-target">Insert into</label>
                                <select class="token-target" id="token-target">
                                    <option value="subject">Subject</option>
                                    <option value="body" selected>Body</option>
                                </select>
                            </div>

                            <div class="d-flex flex-wrap gap-2 mb-3">
                                @foreach ($tokens as $token)
                                    <button class="token-btn" type="button" data-token="{{ $token }}">{{ '{'.$token.'}' }}</button>
                                @endforeach
                            </div>

                            <div class="divider"></div>

                            <div class="form-text mb-2" style="font-weight: 600; color: var(--f-ink);">Detected in this template</div>
                            <div class="d-flex flex-wrap gap-2">
                                @forelse ($detected as $token)
                                    <span class="token-tag">{{ '{'.$token.'}' }}</span>
                                @empty
                                    <span class="form-text" style="margin: 0;">No tokens detected yet.</span>
                                @endforelse
                            </div>

                            <div class="form-text mt-3">{message} is filled from the message field on the send page. Other tokens are replaced with recipient and job details when available.</div>
                        </div>
                    </section>
                </div>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            (() => {
                const target = document.getElementById('token-target');
                document.querySelectorAll('[data-token]').forEach((button) => {
                    button.addEventListener('click', () => {
                        const field = document.getElementById('field-' + (target?.value || 'body'));
                        if (!field) return;
                        const token = '{' + button.dataset.token + '}';
                        field.value = field.value.trimEnd() + (field.value.trimEnd() ? ' ' : '') + token;
                        field.focus();
                    });
                });
            })();
        </script>
    @endpush
@endsection