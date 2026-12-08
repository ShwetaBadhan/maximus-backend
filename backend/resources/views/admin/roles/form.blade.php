@extends('admin.layouts.master')

@section('title', $mode === 'create' ? 'New Role' : 'Edit Role')
@section('heading', $mode === 'create' ? 'New Role' : 'Edit Role')
@section('subheading', 'Role name and grouped permission assignments')

@section('content')
    @php
        $system = in_array($role->name, ['Super Admin', 'Recruitment Admin', 'Content Admin'], true);
        $isCreate = $mode === 'create';
        $chosen = array_map('strval', (array) old('permissions', $selected));
        $totalPermissions = collect($groups)->sum(fn ($g) => count($g['permissions']));
    @endphp

    <style>
        .rl {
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
            font-variant-numeric: tabular-nums;
        }

        .rl a { text-decoration: none; }

        .rl .back { display: inline-flex; align-items: center; gap: .4rem; margin-bottom: 1rem; font-size: .85rem; font-weight: 600; color: var(--f-muted); }
        .rl .back:hover { color: var(--f-blue); }

        /* ---------- Panels ---------- */
        .rl .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .rl .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .rl .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
        .rl .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .rl .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .rl .panel-body { padding: 1.35rem; }
        .rl .panel-head .grow { flex: 1; min-width: 0; }

        /* ---------- Name field ---------- */
        .rl .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); }
        .rl .req { margin-left: .15rem; color: var(--f-danger); }
        .rl .hint { margin-top: .4rem; font-size: .78rem; color: var(--f-muted); }
        .rl .err { margin-top: .4rem; font-size: .8rem; font-weight: 500; color: var(--f-danger); }

        .rl .form-control { min-height: 2.75rem; border-radius: .65rem; border-color: var(--f-line); background-color: var(--f-soft); font-size: .92rem; transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .rl .form-control::placeholder { color: #a8b3c4; }
        .rl .form-control:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); }
        .rl .form-control:disabled { background-color: #eef1f6; color: #64748b; cursor: not-allowed; }
        .rl .form-control.is-invalid { border-color: var(--f-danger); background-image: none; }

        .rl .addon { position: relative; }
        .rl .addon > .bi { position: absolute; left: .9rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
        .rl .addon .form-control { padding-left: 2.6rem; }

        .rl .lock-note { display: flex; align-items: flex-start; gap: .6rem; margin-top: .75rem; padding: .75rem .95rem; border-radius: .75rem; background: #eff4ff; color: var(--f-blue-dark); font-size: .84rem; line-height: 1.5; }
        .rl .lock-note .bi { margin-top: .15rem; }

        /* ---------- Permissions toolbar ---------- */
        .rl .perm-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; margin-bottom: 1rem; padding: .75rem .9rem; border: 1px solid var(--f-line); border-radius: .9rem; background: rgba(255, 255, 255, .94); -webkit-backdrop-filter: saturate(180%) blur(10px); backdrop-filter: saturate(180%) blur(10px); position: sticky; top: 4rem; z-index: 12; }
        .rl .perm-toolbar .title { font-size: .92rem; font-weight: 700; color: var(--f-ink); }
        .rl .perm-toolbar .search { position: relative; flex: 1; min-width: 12rem; max-width: 22rem; margin-left: auto; }
        .rl .perm-toolbar .search .bi { position: absolute; left: .8rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
        .rl .perm-toolbar .search .form-control { min-height: 2.3rem; padding-left: 2.3rem; font-size: .86rem; }
        .rl .link-btn { border: 0; background: transparent; padding: 0; font-size: .8rem; font-weight: 700; color: var(--f-blue); }
        .rl .link-btn:hover { text-decoration: underline; }

        /* ---------- Groups ---------- */
        .rl .group-head { display: flex; align-items: center; gap: .85rem; padding: 1rem 1.25rem; }
        .rl .group.is-collapsed .group-head { border-bottom: 0; }
        .rl .group:not(.is-collapsed) .group-head { border-bottom: 1px solid #eef1f6; }
        .rl .group-head .info { flex: 1; min-width: 0; }
        .rl .group-name { margin: 0; font-size: .98rem; font-weight: 700; color: var(--f-ink); }
        .rl .group-count { font-size: .8rem; color: var(--f-muted); }
        .rl .group-count b { color: var(--f-blue-dark); }

        .rl .collapse-btn { width: 2.1rem; height: 2.1rem; display: inline-grid; place-items: center; border: 1px solid transparent; border-radius: .55rem; background: transparent; color: var(--f-muted); font-size: .9rem; transition: background-color .15s, transform .15s; }
        .rl .collapse-btn:hover { background: var(--f-soft); }
        .rl .group.is-collapsed .collapse-btn .bi { transform: rotate(-90deg); }

        .rl .select-all { display: inline-flex; align-items: center; gap: .5rem; margin: 0; font-size: .8rem; font-weight: 700; color: var(--f-text); cursor: pointer; }

        .rl .form-check-input { width: 1.05rem; height: 1.05rem; margin: 0; cursor: pointer; border-color: #b6c2d4; }
        .rl .form-check-input:checked,
        .rl .form-check-input:indeterminate { background-color: var(--f-blue); border-color: var(--f-blue); }
        .rl .form-check-input:focus { box-shadow: 0 0 0 .22rem rgba(29, 78, 216, .18); border-color: var(--f-blue); }

        .rl .perm-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .55rem; padding: 1.15rem 1.25rem 1.25rem; }
        .rl .perm input { position: absolute; opacity: 0; pointer-events: none; }
        .rl .perm label { display: flex; align-items: center; gap: .6rem; height: 100%; margin: 0; padding: .6rem .8rem; border: 1px solid var(--f-line); border-radius: .7rem; background: #fff; font-size: .84rem; font-weight: 600; color: var(--f-text); line-height: 1.35; cursor: pointer; transition: border-color .15s, background-color .15s, box-shadow .15s; }
        .rl .perm label:hover { border-color: #b7c9f5; }
        .rl .perm .box { flex: none; width: 1.05rem; height: 1.05rem; display: grid; place-items: center; border: 2px solid #b6c2d4; border-radius: .3rem; background: #fff; color: transparent; font-size: .62rem; transition: background-color .15s, border-color .15s, color .15s; }
        .rl .perm input:checked + label { border-color: var(--f-blue); background: #f5f8ff; color: var(--f-ink); box-shadow: 0 0 0 3px rgba(29, 78, 216, .08); }
        .rl .perm input:checked + label .box { border-color: var(--f-blue); background: var(--f-blue); color: #fff; }
        .rl .perm input:focus-visible + label { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; }

        .rl .no-match { display: none; padding: 1.5rem; text-align: center; font-size: .88rem; color: var(--f-muted); }

        @media (max-width: 1199.98px) { .rl .perm-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 575.98px) { .rl .perm-grid { grid-template-columns: 1fr; } }

        /* ---------- Summary ---------- */
        .rl .sticky-col { position: sticky; top: 5rem; }
        .rl .sum-top { padding: 1.35rem; border-bottom: 1px solid #eef1f6; }
        .rl .sum-name { font-size: 1.05rem; font-weight: 800; letter-spacing: -.02em; color: var(--f-ink); word-break: break-word; }
        .rl .sum-sub { font-size: .8rem; color: var(--f-muted); }
        .rl .sum-total { display: flex; align-items: baseline; justify-content: space-between; margin: 1rem 0 .45rem; }
        .rl .sum-total .big { font-size: 1.7rem; font-weight: 800; letter-spacing: -.03em; color: var(--f-ink); }
        .rl .sum-total .big small { font-size: .9rem; font-weight: 600; color: var(--f-muted); }
        .rl .meter { height: 8px; border-radius: 999px; background: #e3e8f0; overflow: hidden; }
        .rl .meter span { display: block; height: 100%; width: 0; border-radius: 999px; background: var(--f-blue); transition: width .2s; }
        .rl .meter.small { height: 5px; margin-top: .3rem; }

        .rl .sum-list { max-height: 18rem; overflow-y: auto; padding: .35rem 1.35rem .5rem; }
        .rl .sum-row { padding: .6rem 0; border-top: 1px solid #f1f4f8; font-size: .82rem; }
        .rl .sum-row:first-child { border-top: 0; }
        .rl .sum-row .line { display: flex; justify-content: space-between; gap: .75rem; }
        .rl .sum-row .line span:first-child { font-weight: 600; color: var(--f-text); }
        .rl .sum-row .line span:last-child { font-weight: 700; color: var(--f-ink); }

        .rl .actions { padding: 1.15rem 1.35rem; border-top: 1px solid #eef1f6; }

        .rl .btn-primary-x,
        .rl .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; width: 100%; height: 2.9rem; border-radius: .7rem; font-size: .92rem; font-weight: 700; transition: background-color .15s, border-color .15s, opacity .15s; }
        .rl .btn-primary-x { border: 0; background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .rl .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .rl .btn-primary-x:disabled { opacity: .6; cursor: not-allowed; }
        .rl .btn-ghost-x { margin-top: .6rem; border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .rl .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }
        .rl .note { margin: .85rem 0 0; font-size: .78rem; text-align: center; color: var(--f-muted); }

        .rl .back:focus-visible,
        .rl .btn-primary-x:focus-visible,
        .rl .btn-ghost-x:focus-visible,
        .rl .collapse-btn:focus-visible,
        .rl .link-btn:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        @media (prefers-reduced-motion: reduce) { .rl * { transition: none !important; } }
    </style>

    <div class="rl">
        <a class="back" href="{{ route('admin.roles.index') }}"><i class="bi bi-arrow-left"></i> Back to roles</a>

        <form method="POST" id="roleForm" action="{{ $isCreate ? route('admin.roles.store') : route('admin.roles.update', $role) }}">
            @csrf
            @if (! $isCreate)
                @method('PUT')
            @endif

            <div class="row g-3">
                {{-- =================== Main column =================== --}}
                <div class="col-xl-8">
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-shield-lock"></i></span>
                            <div>
                                <h2 class="panel-title">Role details</h2>
                                <p class="panel-sub">Use a clear, descriptive name for this access group</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <label class="form-label" for="name">Role name<span class="req" aria-hidden="true">*</span></label>
                            <div class="addon">
                                <i class="bi bi-shield"></i>
                                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" value="{{ old('name', $role->name) }}" placeholder="e.g. Hiring Manager" @disabled($system) required>
                            </div>
                            @if ($system)
                                <input name="name" type="hidden" value="{{ $role->name }}">
                                <div class="lock-note"><i class="bi bi-lock"></i><span>System role names cannot be changed. You can still adjust its permissions below.</span></div>
                            @endif
                            @error('name')<div class="err">{{ $message }}</div>@enderror
                        </div>
                    </section>

                    <div class="perm-toolbar">
                        <span class="title">Permissions</span>
                        <button class="link-btn" type="button" id="selectEverything">Select all</button>
                        <button class="link-btn" type="button" id="clearEverything">Clear all</button>
                        <div class="search">
                            <i class="bi bi-search"></i>
                            <input class="form-control" id="permSearch" type="search" placeholder="Filter permissions" aria-label="Filter permissions">
                        </div>
                    </div>

                    @foreach ($groups as $group)
                        @php $groupTotal = count($group['permissions']); @endphp
                        <section class="panel group" data-group-panel="{{ $group['module'] }}">
                            <header class="group-head">
                                <span class="panel-icon"><i class="bi bi-grid"></i></span>
                                <div class="info">
                                    <h3 class="group-name">{{ $group['label'] }}</h3>
                                    <div class="group-count"><b data-group-count="{{ $group['module'] }}">0</b> of {{ $groupTotal }} selected</div>
                                </div>

                                <label class="select-all" for="group-{{ $group['module'] }}">
                                    <input class="form-check-input group-toggle" id="group-{{ $group['module'] }}" type="checkbox" data-group="{{ $group['module'] }}">
                                    Select all
                                </label>

                                <button class="collapse-btn" type="button" data-collapse="{{ $group['module'] }}" aria-expanded="true" aria-label="Collapse {{ $group['label'] }}"><i class="bi bi-chevron-down"></i></button>
                            </header>

                            <div class="group-body" data-group-body="{{ $group['module'] }}">
                                <div class="perm-grid">
                                    @foreach ($group['permissions'] as $permission)
                                        <div class="perm" data-search="{{ \Illuminate\Support\Str::lower($permission['label'].' '.$permission['name']) }}">
                                            <input class="permission-checkbox group-{{ $group['module'] }}" id="perm-{{ $permission['name'] }}" name="permissions[]" type="checkbox" value="{{ $permission['name'] }}" @checked(in_array((string) $permission['name'], $chosen, true))>
                                            <label for="perm-{{ $permission['name'] }}" title="{{ $permission['name'] }}"><span class="box"><i class="bi bi-check-lg"></i></span>{{ $permission['label'] }}</label>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="no-match">No permissions in this group match your filter.</div>
                            </div>
                        </section>
                    @endforeach
                </div>

                {{-- =================== Side column =================== --}}
                <div class="col-xl-4">
                    <div class="sticky-col">
                        <section class="panel">
                            <div class="sum-top">
                                <div class="sum-name" id="sumName">{{ old('name', $role->name) ?: 'New role' }}</div>
                                <div class="sum-sub">Access summary</div>

                                <div class="sum-total">
                                    <div class="big"><span id="sumSelected">0</span><small> / {{ $totalPermissions }} permissions</small></div>
                                </div>
                                <div class="meter" aria-hidden="true"><span id="sumMeter"></span></div>
                            </div>

                            <div class="sum-list">
                                @foreach ($groups as $group)
                                    <div class="sum-row">
                                        <div class="line"><span>{{ $group['label'] }}</span><span data-sum="{{ $group['module'] }}">0/{{ count($group['permissions']) }}</span></div>
                                        <div class="meter small" aria-hidden="true"><span data-sum-meter="{{ $group['module'] }}"></span></div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="actions">
                                <button class="btn-primary-x" id="saveRole" type="submit">
                                    <i class="bi bi-check-lg"></i>
                                    <span id="saveLabel">Save role</span>
                                </button>
                                <a class="btn-ghost-x" href="{{ route('admin.roles.index') }}">Cancel</a>
                                <p class="note">Permissions apply immediately after saving.</p>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var $ = function (id) { return document.getElementById(id); };
            var toggles = Array.prototype.slice.call(document.querySelectorAll('.group-toggle'));
            var allBoxes = function () { return Array.prototype.slice.call(document.querySelectorAll('.permission-checkbox')); };
            var groupBoxes = function (g) { return Array.prototype.slice.call(document.querySelectorAll('.group-' + g)); };

            /* Group "Select all" (same contract as before: .group-toggle[data-group] controls .group-{module}) */
            toggles.forEach(function (toggle) {
                toggle.addEventListener('change', function () {
                    groupBoxes(toggle.dataset.group).forEach(function (checkbox) {
                        checkbox.checked = toggle.checked;
                    });
                    refresh();
                });
            });

            function refresh() {
                var all = allBoxes();
                var selected = all.filter(function (b) { return b.checked; }).length;
                var total = all.length;

                $('sumSelected').textContent = selected;
                $('sumMeter').style.width = (total ? (selected / total) * 100 : 0) + '%';

                toggles.forEach(function (toggle) {
                    var g = toggle.dataset.group;
                    var boxes = groupBoxes(g);
                    var n = boxes.filter(function (b) { return b.checked; }).length;

                    toggle.checked = boxes.length > 0 && n === boxes.length;
                    toggle.indeterminate = n > 0 && n < boxes.length;

                    var count = document.querySelector('[data-group-count="' + g + '"]');
                    if (count) count.textContent = n;
                    var sum = document.querySelector('[data-sum="' + g + '"]');
                    if (sum) sum.textContent = n + '/' + boxes.length;
                    var bar = document.querySelector('[data-sum-meter="' + g + '"]');
                    if (bar) bar.style.width = (boxes.length ? (n / boxes.length) * 100 : 0) + '%';
                });
            }

            allBoxes().forEach(function (b) { b.addEventListener('change', refresh); });

            /* Global select / clear */
            $('selectEverything').addEventListener('click', function () {
                allBoxes().forEach(function (b) { b.checked = true; });
                refresh();
            });
            $('clearEverything').addEventListener('click', function () {
                allBoxes().forEach(function (b) { b.checked = false; });
                refresh();
            });

            /* Collapse groups */
            document.querySelectorAll('[data-collapse]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var g = btn.dataset.collapse;
                    var panel = document.querySelector('[data-group-panel="' + g + '"]');
                    var body = document.querySelector('[data-group-body="' + g + '"]');
                    var collapsed = !panel.classList.contains('is-collapsed');
                    panel.classList.toggle('is-collapsed', collapsed);
                    body.hidden = collapsed;
                    btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                });
            });

            /* Filter permissions */
            var search = $('permSearch');
            search.addEventListener('input', function () {
                var q = search.value.trim().toLowerCase();
                document.querySelectorAll('[data-group-body]').forEach(function (body) {
                    var visible = 0;
                    body.querySelectorAll('.perm').forEach(function (el) {
                        var show = q === '' || el.dataset.search.indexOf(q) !== -1;
                        el.hidden = !show;
                        if (show) visible++;
                    });
                    body.querySelector('.perm-grid').hidden = visible === 0;
                    body.querySelector('.no-match').style.display = visible === 0 ? 'block' : 'none';
                });
            });

            /* Live role name in the summary */
            var name = $('name');
            if (name) {
                name.addEventListener('input', function () {
                    $('sumName').textContent = name.value.trim() || 'New role';
                });
            }

            /* Prevent double submit */
            var form = $('roleForm');
            var save = $('saveRole');
            form.addEventListener('submit', function () {
                setTimeout(function () {
                    save.disabled = true;
                    $('saveLabel').textContent = 'Saving…';
                }, 0);
            });

            refresh();
        })();
    </script>
@endpush