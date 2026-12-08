@extends('admin.layouts.master')

@section('title', 'Settings')
@section('heading', 'Settings')
@section('subheading', 'Manage site details, branding, email defaults, SEO and security')

@section('content')
    @php
        $canEdit = auth()->user()?->can('settings.edit') || auth()->user()?->can('settings.manage');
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

        /* Panels */
        .pf .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .pf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .pf .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
        .pf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .pf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .pf .panel-body { padding: 1.35rem; }

        /* Nav Tabs — FIX: list-style reset to remove bullets */
        .pf .nav-tabs { display: flex; flex-wrap: wrap; gap: .35rem; margin: 0 0 1.5rem; padding: .5rem; list-style: none; background: var(--f-soft); border: 1px solid var(--f-line); border-radius: .8rem; }
        .pf .nav-tabs > li { display: contents; }
        .pf .nav-tab { display: inline-flex; align-items: center; gap: .45rem; padding: .55rem 1.1rem; border: 0; border-radius: .6rem; background: transparent; font-size: .86rem; font-weight: 600; color: var(--f-muted); cursor: pointer; transition: background-color .15s, color .15s; }
        .pf .nav-tab:hover { background: #fff; color: var(--f-ink); }
        .pf .nav-tab.active { background: #fff; color: var(--f-blue); box-shadow: 0 1px 2px rgba(15, 23, 42, .06); }

        /* Forms */
        .pf .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); display: block; }
        .pf .form-control, .pf .form-select { width: 100%; min-height: 2.8rem; padding: .5rem .9rem; border-radius: .7rem; border: 1px solid var(--f-line); background-color: var(--f-soft); font-size: .9rem; color: var(--f-ink); transition: border-color .15s, box-shadow .15s, background-color .15s; }
        .pf .form-control:focus, .pf .form-select:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); outline: none; }
        .pf .form-control::placeholder { color: #a8b3c4; }
        .pf .form-control:disabled, .pf .form-select:disabled { background-color: #eef1f6; color: var(--f-muted); cursor: not-allowed; opacity: .75; }
        .pf textarea.form-control { min-height: auto; padding-top: .6rem; }
        .pf .form-text { font-size: .78rem; color: var(--f-muted); margin-top: .4rem; }
        .pf .invalid-feedback { font-size: .8rem; color: var(--f-danger); margin-top: .4rem; }

        /* Toggle switch */
        .pf .switch { display: flex; align-items: center; gap: .75rem; padding: .65rem .9rem; border: 1px solid var(--f-line); border-radius: .7rem; background: var(--f-soft); min-height: 2.8rem; }
        .pf .switch:has(input:disabled) { opacity: .75; }
        .pf .switch-input { position: relative; flex: none; width: 2.4rem; height: 1.35rem; appearance: none; border-radius: 999px; background: #cbd5e1; cursor: pointer; transition: background-color .15s; }
        .pf .switch-input:checked { background: var(--f-blue); }
        .pf .switch-input::after { content: ''; position: absolute; top: .18rem; left: .18rem; width: 1rem; height: 1rem; border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, .25); transition: transform .15s; }
        .pf .switch-input:checked::after { transform: translateX(1.05rem); }
        .pf .switch-input:disabled { cursor: not-allowed; }
        .pf .switch-label { font-size: .88rem; font-weight: 500; color: var(--f-ink); cursor: pointer; }

        /* Image preview */
        .pf .img-box { display: flex; flex-wrap: wrap; align-items: center; gap: 1rem; padding: .9rem; border: 1px dashed #cbd5e1; border-radius: .8rem; background: #fcfdfe; }
        .pf .img-thumb { flex: none; width: 96px; height: 64px; display: grid; place-items: center; border: 1px solid var(--f-line); border-radius: .55rem; background: var(--f-soft); overflow: hidden; color: var(--f-muted); font-size: .78rem; }
        .pf .img-thumb img { width: 100%; height: 100%; object-fit: contain; }
        .pf .img-controls { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; }
        .pf .img-controls input[type="file"] { max-width: 200px; font-size: .82rem; }

        /* Buttons */
        .pf .btn-primary-x, .pf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.3rem; border-radius: .65rem; font-size: .9rem; font-weight: 700; transition: all .15s; border: 0; cursor: pointer; }
        .pf .btn-primary-x { background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .pf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .pf .btn-ghost-x { border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .pf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }
        .pf .btn-sm { height: 2.2rem; padding: 0 .8rem; font-size: .82rem; }

        .pf .nav-tab:focus-visible, .pf .btn-primary-x:focus-visible, .pf .btn-ghost-x:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

        @media (prefers-reduced-motion: reduce) { .pf * { transition: none !important; } }
    </style>

    <div class="pf">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
                <div class="text-secondary">@yield('subheading')</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn-ghost-x" href="{{ route('admin.audit-logs.index') }}"><i class="bi bi-clock-history"></i> Audit logs</a>
                @if ($canEdit)
                    <button class="btn-primary-x" type="submit" form="settings-form"><i class="bi bi-check-lg"></i> Save settings</button>
                @endif
            </div>
        </div>

        @if (! $canEdit)
            <div class="panel" style="background: #fffbeb; border-color: #fde68a;">
                <div class="panel-body py-3" style="color: #92400e; font-size: .88rem;">
                    <i class="bi bi-lock-fill me-2"></i> You have view-only access. Fields are disabled because you don't have permission to edit settings.
                </div>
            </div>
        @endif

        {{-- =================== Tabs =================== --}}
        <ul class="nav-tabs" role="tablist">
            @foreach ($groups as $group)
                <li role="presentation">
                    <button
                        class="nav-tab {{ $loop->first ? 'active' : '' }}"
                        id="tab-{{ $group['key'] }}"
                        type="button"
                        role="tab"
                        data-bs-toggle="tab"
                        data-bs-target="#group-{{ $group['key'] }}"
                        aria-controls="group-{{ $group['key'] }}"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                    >{{ $group['label'] }}</button>
                </li>
            @endforeach
        </ul>

        {{-- =================== Form =================== --}}
        <form id="settings-form" method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')

            <div class="tab-content">
                @foreach ($groups as $group)
                    <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="group-{{ $group['key'] }}" role="tabpanel" aria-labelledby="tab-{{ $group['key'] }}">
                        <section class="panel">
                            <header class="panel-head">
                                <span class="panel-icon"><i class="bi bi-gear"></i></span>
                                <div>
                                    <h2 class="panel-title">{{ $group['label'] }}</h2>
                                    <p class="panel-sub">Configure {{ strtolower($group['label']) }} settings for the portal</p>
                                </div>
                            </header>

                            <div class="panel-body">
                                <div class="row g-4">
                                    @foreach ($group['settings'] as $setting)
                                        @php
                                            $key = $setting['key'];
                                            $value = $setting['value'];
                                            $inputType = 'text';
                                            if (str_contains($key, 'email')) {
                                                $inputType = 'email';
                                            } elseif (str_contains($key, 'url')) {
                                                $inputType = 'url';
                                            } elseif (str_contains($key, 'minutes') || str_contains($key, 'length') || str_contains($key, 'size') || str_contains($key, 'hours')) {
                                                $inputType = 'number';
                                            }
                                        @endphp

                                        <div class="{{ $setting['type'] === 'text' || $setting['type'] === 'image' ? 'col-12' : 'col-md-6' }}">
                                            @if ($setting['type'] === 'boolean')
                                                <input name="settings[{{ $key }}]" type="hidden" value="0" @disabled(! $canEdit)>
                                                <label class="form-label">{{ $setting['label'] }}</label>
                                                <div class="switch">
                                                    <input class="switch-input" type="checkbox" name="settings[{{ $key }}]" value="1" id="set-{{ $key }}" @checked((bool) old('settings.'.$key, $value)) @disabled(! $canEdit)>
                                                    <label class="switch-label" for="set-{{ $key }}">{{ $setting['label'] }}</label>
                                                </div>
                                            @elseif ($setting['type'] === 'image')
                                                <label class="form-label">{{ $setting['label'] }}</label>
                                                <div class="img-box">
                                                    <div class="img-thumb">
                                                        @if ($value)
                                                            <img alt="{{ $setting['label'] }}" src="{{ asset('storage/'.ltrim((string) $value, '/')) }}">
                                                        @else
                                                            No image
                                                        @endif
                                                    </div>
                                                    @if ($canEdit)
                                                        <div class="img-controls">
                                                            <input class="form-control" type="file" name="file" form="upload-{{ $key }}" accept="image/jpeg,image/png,image/svg+xml,image/webp" required>
                                                            <button class="btn-ghost-x btn-sm" type="submit" form="upload-{{ $key }}"><i class="bi bi-upload"></i> Upload</button>
                                                        </div>
                                                    @endif
                                                </div>
                                                @error('file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                            @elseif ($setting['type'] === 'text')
                                                <label class="form-label" for="set-{{ $key }}">{{ $setting['label'] }}</label>
                                                <textarea class="form-control @error('settings.'.$key) is-invalid @enderror" id="set-{{ $key }}" name="settings[{{ $key }}]" rows="3" @disabled(! $canEdit)>{{ old('settings.'.$key, $value) }}</textarea>
                                                @error('settings.'.$key)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            @else
                                                <label class="form-label" for="set-{{ $key }}">{{ $setting['label'] }}</label>
                                                <input class="form-control @error('settings.'.$key) is-invalid @enderror" id="set-{{ $key }}" name="settings[{{ $key }}]" type="{{ $inputType }}" value="{{ old('settings.'.$key, $value) }}" @disabled(! $canEdit)>
                                                @error('settings.'.$key)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            @endif

                                            @if ($setting['updated_at'])
                                                <div class="form-text"><i class="bi bi-clock-history me-1"></i>Last saved {{ \Illuminate\Support\Carbon::parse($setting['updated_at'])->format('M j, Y H:i') }}</div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </section>
                    </div>
                @endforeach
            </div>
        </form>

        {{-- =================== Image upload forms =================== --}}
        @if ($canEdit)
            @foreach ($groups as $group)
                @foreach ($group['settings'] as $setting)
                    @if ($setting['type'] === 'image')
                        <form id="upload-{{ $setting['key'] }}" method="POST" action="{{ route('admin.settings.upload', $setting['key']) }}" enctype="multipart/form-data">
                            @csrf
                        </form>
                    @endif
                @endforeach
            @endforeach

            <div class="d-flex justify-content-end">
                <button class="btn-primary-x" type="submit" form="settings-form"><i class="bi bi-check-lg"></i> Save settings</button>
            </div>
        @endif
    </div>
@endsection