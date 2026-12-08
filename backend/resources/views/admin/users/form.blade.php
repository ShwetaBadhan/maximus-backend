@extends('admin.layouts.master')

@section('title', $mode === 'create' ? 'New Admin User' : 'Edit Admin User')
@section('heading', $mode === 'create' ? 'New Admin User' : 'Edit Admin User')
@section('subheading', 'Administrator identity, account status and role assignments')

@section('content')
    @php
        $isCreate = $mode === 'create';
        $statusValue = old('account_status', $user->account_status?->value ?? 'active');
        $chosenRoles = (array) old('roles', $selectedRoles);
        $cancelUrl = $isCreate ? route('admin.users.index') : route('admin.users.show', $user);
    @endphp

    <style>
        .uf {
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

        .uf a { text-decoration: none; }

        .uf .back { display: inline-flex; align-items: center; gap: .4rem; margin-bottom: 1rem; font-size: .85rem; font-weight: 600; color: var(--f-muted); }
        .uf .back:hover { color: var(--f-blue); }

        /* ---------- Panels ---------- */
        .uf .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .uf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .uf .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
        .uf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .uf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .uf .panel-body { padding: 1.35rem; }
        .uf .panel-head .grow { flex: 1; min-width: 0; }

        /* ---------- Fields ---------- */
        .uf .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); }
        .uf .req { margin-left: .15rem; color: var(--f-danger); }
        .uf .hint { margin-top: .4rem; font-size: .78rem; color: var(--f-muted); }
        .uf .err { margin-top: .4rem; font-size: .8rem; font-weight: 500; color: var(--f-danger); }

        .uf .form-control { min-height: 2.75rem; border-radius: .65rem; border-color: var(--f-line); background-color: var(--f-soft); font-size: .92rem; transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .uf .form-control::placeholder { color: #a8b3c4; }
        .uf .form-control:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); }
        .uf .form-control.is-invalid { border-color: var(--f-danger); background-image: none; }

        .uf .addon { position: relative; }
        .uf .addon > .bi { position: absolute; left: .9rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
        .uf .addon .form-control { padding-left: 2.6rem; }
        .uf .addon.has-toggle .form-control { padding-right: 3rem; }
        .uf .toggle-pass { position: absolute; right: .35rem; top: 50%; transform: translateY(-50%); width: 2.3rem; height: 2.3rem; display: inline-grid; place-items: center; border: 0; border-radius: .55rem; background: transparent; color: var(--f-muted); }
        .uf .toggle-pass:hover { background: #eef2f7; color: var(--f-ink); }

        .uf .strength { display: flex; gap: .3rem; margin-top: .6rem; }
        .uf .strength span { flex: 1; height: 4px; border-radius: 999px; background: #e3e8f0; transition: background-color .15s; }
        .uf .strength[data-level="1"] span:nth-child(-n+1) { background: #ef4444; }
        .uf .strength[data-level="2"] span:nth-child(-n+2) { background: #f59e0b; }
        .uf .strength[data-level="3"] span:nth-child(-n+3) { background: #84cc16; }
        .uf .strength[data-level="4"] span:nth-child(-n+4) { background: var(--f-green); }
        .uf .rule { display: inline-flex; align-items: center; gap: .35rem; margin-top: .5rem; font-size: .78rem; color: var(--f-muted); }
        .uf .rule.ok { color: #3f6212; font-weight: 600; }

        /* ---------- Segmented status ---------- */
        .uf .seg { display: grid; grid-template-columns: 1fr 1fr; gap: .25rem; padding: .25rem; border: 1px solid var(--f-line); border-radius: .75rem; background: var(--f-soft); }
        .uf .seg input { position: absolute; opacity: 0; pointer-events: none; }
        .uf .seg label { display: flex; align-items: center; justify-content: center; gap: .45rem; min-height: 2.25rem; margin: 0; border-radius: .55rem; font-size: .86rem; font-weight: 600; color: var(--f-muted); cursor: pointer; transition: background-color .15s, color .15s, box-shadow .15s; }
        .uf .seg input:checked + label { background: #fff; color: var(--f-ink); box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
        .uf .seg input[value="active"]:checked + label .bi { color: var(--f-green); }
        .uf .seg input[value="suspended"]:checked + label .bi { color: #f59e0b; }
        .uf .seg input:focus-visible + label { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 1px; }

        /* ---------- Roles ---------- */
        .uf .roles-top { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; margin-bottom: .9rem; }
        .uf .roles-top .count { font-size: .82rem; font-weight: 700; color: var(--f-blue-dark); }
        .uf .roles-top .tools { display: flex; align-items: center; gap: .6rem; margin-left: auto; }
        .uf .roles-top .link-btn { border: 0; background: transparent; padding: 0; font-size: .8rem; font-weight: 700; color: var(--f-blue); }
        .uf .roles-top .link-btn:hover { text-decoration: underline; }
        .uf .roles-top .form-control { width: 13rem; min-height: 2.25rem; font-size: .84rem; }

        .uf .role-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .6rem; }
        .uf .role input { position: absolute; opacity: 0; pointer-events: none; }
        .uf .role label { display: flex; align-items: center; gap: .65rem; height: 100%; margin: 0; padding: .7rem .85rem; border: 1px solid var(--f-line); border-radius: .75rem; background: #fff; cursor: pointer; transition: border-color .15s, background-color .15s, box-shadow .15s; }
        .uf .role label:hover { border-color: #b7c9f5; }
        .uf .role .box { flex: none; width: 1.15rem; height: 1.15rem; display: grid; place-items: center; border: 2px solid #b6c2d4; border-radius: .35rem; background: #fff; color: transparent; font-size: .7rem; transition: background-color .15s, border-color .15s, color .15s; }
        .uf .role .rname { font-size: .86rem; font-weight: 700; color: var(--f-ink); word-break: break-word; }
        .uf .role input:checked + label { border-color: var(--f-blue); background: #f5f8ff; box-shadow: 0 0 0 3px rgba(29, 78, 216, .1); }
        .uf .role input:checked + label .box { border-color: var(--f-blue); background: var(--f-blue); color: #fff; }
        .uf .role input:focus-visible + label { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; }

        @media (max-width: 991.98px) { .uf .role-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 575.98px) { .uf .role-grid { grid-template-columns: 1fr; } .uf .roles-top .tools { margin-left: 0; width: 100%; } .uf .roles-top .form-control { flex: 1; width: auto; } }

        /* ---------- Preview ---------- */
        .uf .sticky-col { position: sticky; top: 5rem; }
        .uf .preview { padding: 1.5rem 1.35rem 1.25rem; text-align: center; }
        .uf .preview-avatar { display: grid; place-items: center; width: 4.5rem; height: 4.5rem; margin: 0 auto .8rem; border-radius: 50%; background: linear-gradient(135deg, #1e3a8a, #1d4ed8); color: #fff; font-size: 1.35rem; font-weight: 800; }
        .uf .preview-name { font-size: 1.05rem; font-weight: 800; letter-spacing: -.02em; color: var(--f-ink); word-break: break-word; }
        .uf .preview-email { font-size: .84rem; color: var(--f-muted); word-break: break-word; }
        .uf .preview-state { display: inline-flex; align-items: center; gap: .4rem; margin-top: .75rem; padding: .15rem .7rem; border-radius: 999px; font-size: .78rem; font-weight: 700; }
        .uf .preview-state::before { content: ""; width: .45rem; height: .45rem; border-radius: 50%; background: currentColor; }
        .uf .preview-state.active { background: #ecfccb; color: #3f6212; }
        .uf .preview-state.suspended { background: #fef3c7; color: #92400e; }
        .uf .preview-roles { display: flex; flex-wrap: wrap; justify-content: center; gap: .35rem; margin-top: .9rem; min-height: 1.6rem; }
        .uf .preview-roles .r { padding: .15rem .6rem; border: 1px solid var(--f-line); border-radius: 999px; background: var(--f-soft); font-size: .76rem; font-weight: 600; color: var(--f-text); }
        .uf .preview-roles .none { font-size: .78rem; color: #94a3b8; }
        .uf .preview-foot { padding: .85rem 1.35rem; border-top: 1px solid #eef1f6; font-size: .82rem; color: var(--f-muted); display: flex; justify-content: space-between; gap: 1rem; }
        .uf .preview-foot b { color: var(--f-ink); font-weight: 600; text-align: right; }

        .uf .btn-primary-x,
        .uf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; width: 100%; height: 2.9rem; border-radius: .7rem; font-size: .92rem; font-weight: 700; transition: background-color .15s, border-color .15s, opacity .15s; }
        .uf .btn-primary-x { border: 0; background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .uf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .uf .btn-primary-x:disabled { opacity: .6; cursor: not-allowed; }
        .uf .btn-ghost-x { margin-top: .6rem; border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .uf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }

        .uf .back:focus-visible,
        .uf .btn-primary-x:focus-visible,
        .uf .btn-ghost-x:focus-visible,
        .uf .toggle-pass:focus-visible,
        .uf .link-btn:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        @media (prefers-reduced-motion: reduce) { .uf * { transition: none !important; } }
    </style>

    <div class="uf">
        <a class="back" href="{{ $cancelUrl }}"><i class="bi bi-arrow-left"></i> {{ $isCreate ? 'Back to administrators' : 'Back to administrator' }}</a>

        <form method="POST" id="userForm" action="{{ $isCreate ? route('admin.users.store') : route('admin.users.update', $user) }}">
            @csrf
            @if (! $isCreate)
                @method('PUT')
            @endif

            <div class="row g-3">
                {{-- =================== Main column =================== --}}
                <div class="col-xl-8">
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-person-gear"></i></span>
                            <div>
                                <h2 class="panel-title">Account details</h2>
                                <p class="panel-sub">Basic information for this administrator</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="name">Name<span class="req" aria-hidden="true">*</span></label>
                                    <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required>
                                    @error('name')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="email">Email<span class="req" aria-hidden="true">*</span></label>
                                    <div class="addon">
                                        <i class="bi bi-envelope"></i>
                                        <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="off" required>
                                    </div>
                                    @error('email')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="phone">Phone</label>
                                    <div class="addon">
                                        <i class="bi bi-telephone"></i>
                                        <input class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}">
                                    </div>
                                    @error('phone')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <span class="form-label d-block" id="statusLabel">Status</span>
                                    <div class="seg" role="radiogroup" aria-labelledby="statusLabel">
                                        <input id="status-active" name="account_status" type="radio" value="active" @checked($statusValue === 'active')>
                                        <label for="status-active"><i class="bi bi-check-circle-fill"></i> Active</label>
                                        <input id="status-suspended" name="account_status" type="radio" value="suspended" @checked($statusValue === 'suspended')>
                                        <label for="status-suspended"><i class="bi bi-pause-circle-fill"></i> Suspended</label>
                                    </div>
                                    @error('account_status')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
    <label class="form-label" for="password">
        Password
        @if ($isCreate)
            <span class="req" aria-hidden="true">*</span>
        @endif
    </label>

    <div class="addon has-toggle">
        <i class="bi bi-key"></i>

        <input
            class="form-control @error('password') is-invalid @enderror"
            id="password"
            name="password"
            type="password"
            autocomplete="new-password"
            @if ($isCreate) required @endif
        >

        <button
            class="toggle-pass"
            type="button"
            id="togglePass"
            aria-label="Show password"
            aria-pressed="false"
        >
            <i class="bi bi-eye" id="togglePassIcon"></i>
        </button>
    </div>

    <div class="strength" id="strength" data-level="0" aria-hidden="true">
        <span></span><span></span><span></span><span></span>
    </div>

    <div class="rule" id="lengthRule">
        <i class="bi bi-circle"></i>
        {{ $isCreate ? 'Use at least 8 characters.' : 'Leave blank to keep the current password.' }}
    </div>

    @error('password')
        <div class="err">{{ $message }}</div>
    @enderror
</div>
                            </div>
                        </div>
                    </section>

                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-shield-check"></i></span>
                            <div>
                                <h2 class="panel-title">Role assignments</h2>
                                <p class="panel-sub">Roles determine which admin areas this user can access</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            @error('roles')<div class="err mb-3 mt-0">{{ $message }}</div>@enderror

                            @if (count($roles))
                                <div class="roles-top">
                                    <span class="count" id="roleCount" aria-live="polite"></span>
                                    <div class="tools">
                                        <button class="link-btn" type="button" id="rolesClear">Clear</button>
                                        @if (count($roles) > 8)
                                            <input class="form-control" id="roleSearch" type="search" placeholder="Filter roles" aria-label="Filter roles">
                                        @endif
                                    </div>
                                </div>

                                <div class="role-grid" id="roleGrid">
                                    @foreach ($roles as $role)
                                        <div class="role" data-name="{{ \Illuminate\Support\Str::lower($role) }}">
                                            <input id="role-{{ $loop->index }}" name="roles[]" type="checkbox" value="{{ $role }}" @checked(in_array($role, $chosenRoles, true))>
                                            <label for="role-{{ $loop->index }}"><span class="box"><i class="bi bi-check-lg"></i></span><span class="rname">{{ $role }}</span></label>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="hint mt-0">No roles are configured. Create a role first.</div>
                            @endif
                        </div>
                    </section>
                </div>

                {{-- =================== Side column =================== --}}
                <div class="col-xl-4">
                    <div class="sticky-col">
                        <section class="panel">
                            <div class="preview">
                                <div class="preview-avatar" id="pvAvatar" aria-hidden="true">?</div>
                                <div class="preview-name" id="pvName">New administrator</div>
                                <div class="preview-email" id="pvEmail">No email yet</div>
                                <span class="preview-state {{ $statusValue === 'suspended' ? 'suspended' : 'active' }}" id="pvState">{{ $statusValue === 'suspended' ? 'Suspended' : 'Active' }}</span>
                                <div class="preview-roles" id="pvRoles"></div>
                            </div>

                            @if (! $isCreate)
                                <div class="preview-foot">
                                    <span>Last login</span>
                                    <b>{{ $user->last_login_at?->format('M j, Y g:i A') ?: 'Never' }}</b>
                                </div>
                            @endif
                        </section>

                        <section class="panel">
                            <div class="panel-body">
                                <button class="btn-primary-x" id="saveUser" type="submit">
                                    <i class="bi bi-check-lg"></i>
                                    <span id="saveLabel">{{ $isCreate ? 'Create administrator' : 'Save changes' }}</span>
                                </button>
                                <a class="btn-ghost-x" href="{{ $cancelUrl }}">Cancel</a>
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
            var nameInput = $('name');
            var emailInput = $('email');
            var grid = $('roleGrid');

            /* ---- Live preview ---- */
            function initials(value) {
                var parts = value.trim().split(/\s+/).filter(Boolean).slice(0, 2);
                return parts.length ? parts.map(function (p) { return p.charAt(0).toUpperCase(); }).join('') : '?';
            }

            function checkedRoles() {
                if (!grid) return [];
                return Array.prototype.slice.call(grid.querySelectorAll('input:checked')).map(function (i) { return i.value; });
            }

            function renderPreview() {
                var name = nameInput ? nameInput.value.trim() : '';
                var email = emailInput ? emailInput.value.trim() : '';
                $('pvAvatar').textContent = initials(name);
                $('pvName').textContent = name || 'New administrator';
                $('pvEmail').textContent = email || 'No email yet';

                var suspended = document.getElementById('status-suspended');
                var isSuspended = suspended && suspended.checked;
                var state = $('pvState');
                state.className = 'preview-state ' + (isSuspended ? 'suspended' : 'active');
                state.textContent = isSuspended ? 'Suspended' : 'Active';

                var roles = checkedRoles();
                var box = $('pvRoles');
                box.textContent = '';
                if (!roles.length) {
                    var none = document.createElement('span');
                    none.className = 'none';
                    none.textContent = 'No roles selected';
                    box.appendChild(none);
                } else {
                    roles.forEach(function (role) {
                        var chip = document.createElement('span');
                        chip.className = 'r';
                        chip.textContent = role;
                        box.appendChild(chip);
                    });
                }

                var count = $('roleCount');
                if (count) count.textContent = roles.length + ' of ' + (grid ? grid.querySelectorAll('input').length : 0) + ' selected';
            }

            [nameInput, emailInput].forEach(function (el) { if (el) el.addEventListener('input', renderPreview); });
            document.querySelectorAll('input[name="account_status"]').forEach(function (el) { el.addEventListener('change', renderPreview); });
            if (grid) grid.addEventListener('change', renderPreview);

            var clear = $('rolesClear');
            if (clear && grid) {
                clear.addEventListener('click', function () {
                    grid.querySelectorAll('input').forEach(function (i) { i.checked = false; });
                    renderPreview();
                });
            }

            var search = $('roleSearch');
            if (search && grid) {
                search.addEventListener('input', function () {
                    var q = search.value.trim().toLowerCase();
                    grid.querySelectorAll('.role').forEach(function (el) {
                        el.hidden = q !== '' && el.dataset.name.indexOf(q) === -1;
                    });
                });
            }

            renderPreview();

            /* ---- Password: visibility + strength ---- */
            var pass = $('password');
            var toggle = $('togglePass');
            var icon = $('togglePassIcon');
            var meter = $('strength');
            var rule = $('lengthRule');
            var isCreate = {{ $isCreate ? 'true' : 'false' }};
            var defaultRule = rule ? rule.lastChild.textContent.trim() : '';

            if (pass && toggle) {
                toggle.addEventListener('click', function () {
                    var show = pass.type === 'password';
                    pass.type = show ? 'text' : 'password';
                    icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
                    toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                    toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                });
            }

            function score(value) {
                var s = 0;
                if (value.length >= 8) s++;
                if (/[a-z]/.test(value) && /[A-Z]/.test(value)) s++;
                if (/\d/.test(value)) s++;
                if (/[^A-Za-z0-9]/.test(value) || value.length >= 14) s++;
                return s;
            }

            if (pass && meter && rule) {
                pass.addEventListener('input', function () {
                    var v = pass.value;
                    meter.dataset.level = v ? String(Math.max(1, score(v))) : '0';
                    var ok = v.length >= 8;
                    rule.classList.toggle('ok', ok);
                    rule.querySelector('i').className = ok ? 'bi bi-check-circle-fill' : 'bi bi-circle';
                    rule.lastChild.textContent = ' ' + (ok ? 'Looks good — 8 or more characters.' : (v ? 'Use at least 8 characters.' : defaultRule));
                });
            }

            /* ---- Prevent double submit ---- */
            var form = $('userForm');
            var save = $('saveUser');
            if (form && save) {
                form.addEventListener('submit', function () {
                    setTimeout(function () {
                        save.disabled = true;
                        $('saveLabel').textContent = 'Saving…';
                    }, 0);
                });
            }
        })();
    </script>
@endpush