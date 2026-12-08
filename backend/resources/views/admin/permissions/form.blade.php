@extends('admin.layouts.master')

@section('title', $mode === 'create' ? 'New Permission' : 'Edit Permission')
@section('heading', $mode === 'create' ? 'New Permission' : 'Edit Permission')
@section('subheading', 'Register or rename a granular access permission')

@section('content')
    @php
        $isCreate = $mode === 'create';
        $nameValue = old('name', $permission->name);
        $examples = ['jobs.publish', 'applications.shortlist', 'candidates.import', 'reports.view'];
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

        /* ---------- Panels ---------- */
        .pf .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .pf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .pf .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
        .pf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .pf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .pf .panel-body { padding: 1.35rem; }

        /* ---------- Field ---------- */
        .pf .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); }
        .pf .req { margin-left: .15rem; color: var(--f-danger); }
        .pf .err { margin-top: .4rem; font-size: .8rem; font-weight: 500; color: var(--f-danger); }

        .pf .addon { position: relative; }
        .pf .addon > .bi { position: absolute; left: .95rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
        .pf .form-control { min-height: 3rem; padding-left: 2.7rem; border-radius: .7rem; border-color: var(--f-line); background-color: var(--f-soft); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .95rem; font-weight: 600; color: var(--f-ink); transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .pf .form-control::placeholder { font-weight: 500; color: #a8b3c4; }
        .pf .form-control:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); }
        .pf .form-control.is-invalid { border-color: var(--f-danger); background-image: none; }

        .pf .check-line { display: flex; align-items: center; gap: .5rem; margin-top: .6rem; font-size: .82rem; color: var(--f-muted); }
        .pf .check-line.ok { color: #3f6212; font-weight: 600; }
        .pf .check-line.bad { color: #b45309; font-weight: 600; }

        /* ---------- Preview ---------- */
        .pf .preview { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin-top: 1.1rem; padding: .9rem 1rem; border: 1px dashed #cbd5e1; border-radius: .8rem; background: #fcfdfe; min-height: 3.4rem; }
        .pf .preview .lbl { margin-right: .35rem; font-size: .74rem; font-weight: 700; color: var(--f-muted); }
        .pf .seg-tag { display: inline-flex; align-items: center; gap: .4rem; padding: .22rem .65rem; border-radius: .5rem; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .82rem; font-weight: 700; }
        .pf .seg-tag small { font-family: inherit; font-size: .66rem; font-weight: 600; opacity: .7; }
        .pf .seg-tag.module { background: #e3ebff; color: var(--f-blue-dark); }
        .pf .seg-tag.action { background: #ecfccb; color: #3f6212; }
        .pf .seg-tag.extra { background: #eef2f7; color: #475569; }
        .pf .preview .dot { color: #94a3b8; font-weight: 700; }
        .pf .preview .empty { font-size: .84rem; color: #94a3b8; }

        /* ---------- Guide ---------- */
        .pf .rules { list-style: none; margin: 0; padding: 0; }
        .pf .rules li { display: flex; align-items: flex-start; gap: .65rem; padding: .55rem 0; font-size: .86rem; line-height: 1.5; border-top: 1px solid #f1f4f8; }
        .pf .rules li:first-child { border-top: 0; padding-top: 0; }
        .pf .rules .bi { margin-top: .2rem; color: var(--f-green); }
        .pf .rules code { padding: .05rem .4rem; border-radius: .35rem; background: var(--f-soft); font-size: .8rem; color: #1e293b; }

        .pf .examples { display: flex; flex-wrap: wrap; gap: .4rem; }
        .pf .example { padding: .25rem .65rem; border: 1px solid var(--f-line); border-radius: .5rem; background: #fff; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .76rem; font-weight: 600; color: #334155; transition: border-color .15s, background-color .15s, color .15s; }
        .pf .example:hover { border-color: #b7c9f5; background: #eff4ff; color: var(--f-blue-dark); }
        .pf .ex-label { margin: 1.1rem 0 .55rem; font-size: .78rem; font-weight: 700; color: var(--f-muted); }

        .pf .current { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .85rem 1rem; border-radius: .75rem; background: #fffbeb; color: #92400e; font-size: .84rem; margin-bottom: 1rem; }
        .pf .current code { padding: .1rem .5rem; border-radius: .4rem; background: #fff; font-weight: 700; color: #92400e; }

        /* ---------- Actions ---------- */
        .pf .actions { display: flex; flex-wrap: wrap; gap: .6rem; padding: 1.1rem 1.35rem; border-top: 1px solid #eef1f6; background: #fcfdfe; border-radius: 0 0 .9rem .9rem; }
        .pf .btn-primary-x,
        .pf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.3rem; border-radius: .65rem; font-size: .9rem; font-weight: 700; transition: background-color .15s, border-color .15s, opacity .15s; }
        .pf .btn-primary-x { border: 0; background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .pf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .pf .btn-primary-x:disabled { opacity: .6; cursor: not-allowed; }
        .pf .btn-ghost-x { border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .pf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }

        .pf .back:focus-visible,
        .pf .btn-primary-x:focus-visible,
        .pf .btn-ghost-x:focus-visible,
        .pf .example:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        @media (prefers-reduced-motion: reduce) { .pf * { transition: none !important; } }
    </style>

    <div class="pf">
        <a class="back" href="{{ route('admin.permissions.index') }}"><i class="bi bi-arrow-left"></i> Back to permissions</a>

        <form method="POST" id="permissionForm" action="{{ $isCreate ? route('admin.permissions.store') : route('admin.permissions.update', $permission) }}">
            @csrf
            @if (! $isCreate)
                @method('PUT')
            @endif

            <div class="row g-3">
                {{-- =================== Form =================== --}}
                <div class="col-lg-8">
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-key"></i></span>
                            <div>
                                <h2 class="panel-title">Permission name</h2>
                                <p class="panel-sub">Use lowercase letters, numbers, underscores and dot separators</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            @if (! $isCreate)
                                <div class="current">
                                    <span>Current name</span>
                                    <code>{{ $permission->name }}</code>
                                </div>
                            @endif

                            <label class="form-label" for="name">Permission<span class="req" aria-hidden="true">*</span></label>
                            <div class="addon">
                                <i class="bi bi-key"></i>
                                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" value="{{ $nameValue }}" placeholder="module.action" autocomplete="off" spellcheck="false" required>
                            </div>
                            <div class="check-line" id="checkLine"><i class="bi bi-circle"></i><span>For example: jobs.publish or applications.shortlist.</span></div>
                            @error('name')<div class="err">{{ $message }}</div>@enderror

                            <div class="preview" aria-live="polite" id="preview"></div>
                        </div>

                        <div class="actions">
                            <button class="btn-primary-x" id="savePermission" type="submit"><i class="bi bi-check-lg"></i> <span id="saveLabel">Save permission</span></button>
                            <a class="btn-ghost-x" href="{{ route('admin.permissions.index') }}">Cancel</a>
                        </div>
                    </section>
                </div>

                {{-- =================== Guide =================== --}}
                <div class="col-lg-4">
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-lightbulb"></i></span>
                            <h2 class="panel-title">Naming guide</h2>
                        </header>

                        <div class="panel-body">
                            <ul class="rules">
                                <li><i class="bi bi-check-circle-fill"></i><span>Write it as <code>module.action</code>, for example <code>jobs.publish</code>.</span></li>
                                <li><i class="bi bi-check-circle-fill"></i><span>Use only lowercase letters, numbers and underscores.</span></li>
                                <li><i class="bi bi-check-circle-fill"></i><span>Separate parts with a dot. Keep the module name the same across related permissions.</span></li>
                            </ul>

                            <div class="ex-label">Try an example</div>
                            <div class="examples">
                                @foreach ($examples as $example)
                                    <button class="example" type="button" data-example="{{ $example }}">{{ $example }}</button>
                                @endforeach
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var input = document.getElementById('name');
            var line = document.getElementById('checkLine');
            var preview = document.getElementById('preview');
            var pattern = /^[a-z0-9_]+(\.[a-z0-9_]+)+$/;
            var defaultText = line.querySelector('span').textContent;

            function chip(cls, text, hint) {
                var el = document.createElement('span');
                el.className = 'seg-tag ' + cls;
                el.appendChild(document.createTextNode(text));
                if (hint) {
                    var small = document.createElement('small');
                    small.textContent = hint;
                    el.appendChild(small);
                }
                return el;
            }

            function render() {
                var value = input.value.trim();
                preview.textContent = '';

                var label = document.createElement('span');
                label.className = 'lbl';
                label.textContent = 'Preview';
                preview.appendChild(label);

                if (!value) {
                    var empty = document.createElement('span');
                    empty.className = 'empty';
                    empty.textContent = 'Type a name to see how it breaks down.';
                    preview.appendChild(empty);

                    line.className = 'check-line';
                    line.querySelector('i').className = 'bi bi-circle';
                    line.querySelector('span').textContent = defaultText;
                    return;
                }

                var parts = value.split('.');
                parts.forEach(function (part, i) {
                    if (i > 0) {
                        var dot = document.createElement('span');
                        dot.className = 'dot';
                        dot.textContent = '.';
                        preview.appendChild(dot);
                    }
                    if (i === 0) preview.appendChild(chip('module', part || '…', 'module'));
                    else if (i === 1) preview.appendChild(chip('action', part || '…', 'action'));
                    else preview.appendChild(chip('extra', part || '…'));
                });

                var ok = pattern.test(value);
                line.className = 'check-line ' + (ok ? 'ok' : 'bad');
                line.querySelector('i').className = ok ? 'bi bi-check-circle-fill' : 'bi bi-exclamation-circle';
                line.querySelector('span').textContent = ok
                    ? 'Looks good.'
                    : 'Use lowercase letters, numbers and underscores, with at least one dot (module.action).';
            }

            input.addEventListener('input', render);

            document.querySelectorAll('[data-example]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    input.value = btn.dataset.example;
                    input.focus();
                    render();
                });
            });

            render();

            var form = document.getElementById('permissionForm');
            var save = document.getElementById('savePermission');
            form.addEventListener('submit', function () {
                setTimeout(function () {
                    save.disabled = true;
                    document.getElementById('saveLabel').textContent = 'Saving…';
                }, 0);
            });
        })();
    </script>
@endpush