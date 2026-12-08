@extends('admin.layouts.master')

@section('title', $mode === 'create' ? 'New Company' : 'Edit Company')
@section('heading', $mode === 'create' ? 'New Company' : 'Edit Company')
@section('subheading', 'Company identity, industries, contact details and public profile')

@section('content')
    @php
        $chosenIndustries = array_map('intval', old('industry_ids', $selectedIndustries));
        $statusValue = old('status', $company->status?->value ?? 'active');
        $introValue = old('short_introduction', $company->short_introduction);
        $backUrl = $mode === 'edit' ? route('admin.companies.show', $company) : route('admin.companies.index');
        $showIndustrySearch = $industries->count() > 8;
    @endphp

    <style>
        .cf {
            --f-blue: #1d4ed8;
            --f-blue-dark: #1e3a8a;
            --f-ink: #0f172a;
            --f-text: #334155;
            --f-muted: #64748b;
            --f-line: #e5e9f0;
            --f-soft: #f6f8fb;
            --f-danger: #dc2626;
            color: var(--f-text);
        }

        .cf a { text-decoration: none; }

        .cf .back { display: inline-flex; align-items: center; gap: .4rem; margin-bottom: 1rem; font-size: .85rem; font-weight: 600; color: var(--f-muted); }
        .cf .back:hover { color: var(--f-blue); }

        /* ---------- Panels ---------- */
        .cf .panel {
            margin-bottom: 1rem;
            background: #fff;
            border: 1px solid var(--f-line);
            border-radius: .9rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
        }

        .cf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }

        .cf .panel-icon {
            flex: none;
            width: 2.3rem;
            height: 2.3rem;
            display: grid;
            place-items: center;
            border-radius: .65rem;
            background: #e3ebff;
            color: var(--f-blue);
            font-size: 1.05rem;
        }

        .cf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; color: var(--f-ink); letter-spacing: -.01em; }
        .cf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .cf .panel-body { padding: 1.35rem; }

        /* ---------- Fields ---------- */
        .cf .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); }
        .cf .req { margin-left: .15rem; color: var(--f-danger); }
        .cf .hint { margin-top: .4rem; font-size: .78rem; color: var(--f-muted); }
        .cf .err { margin-top: .4rem; font-size: .8rem; font-weight: 500; color: var(--f-danger); }

        .cf .form-control,
        .cf .form-select {
            min-height: 2.75rem;
            border-radius: .65rem;
            border-color: var(--f-line);
            background-color: var(--f-soft);
            font-size: .92rem;
            transition: border-color .15s, box-shadow .15s, background-color .15s;
        }

        .cf textarea.form-control { padding-top: .7rem; padding-bottom: .7rem; line-height: 1.55; }
        .cf .form-control::placeholder { color: #a8b3c4; }

        .cf .form-control:focus,
        .cf .form-select:focus {
            background-color: #fff;
            border-color: var(--f-blue);
            box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14);
        }

        .cf .form-control.is-invalid { background-image: none; border-color: var(--f-danger); }
        .cf .form-control.is-invalid:focus { box-shadow: 0 0 0 .25rem rgba(220, 38, 38, .14); }

        .cf .icon-field { position: relative; }
        .cf .icon-field > .bi { position: absolute; left: .9rem; top: 1.375rem; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
        .cf .icon-field .form-control { padding-left: 2.6rem; }

        /* ---------- Segmented status ---------- */
        .cf .seg { display: grid; grid-template-columns: 1fr 1fr; gap: .25rem; padding: .25rem; border: 1px solid var(--f-line); border-radius: .75rem; background: var(--f-soft); }
        .cf .seg input { position: absolute; opacity: 0; pointer-events: none; }

        .cf .seg label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .4rem;
            min-height: 2.25rem;
            margin: 0;
            border-radius: .55rem;
            font-size: .86rem;
            font-weight: 600;
            color: var(--f-muted);
            cursor: pointer;
            transition: background-color .15s, color .15s, box-shadow .15s;
        }

        .cf .seg input:checked + label { background: #fff; color: var(--f-ink); box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
        .cf .seg input[value="active"]:checked + label .bi { color: #65a30d; }
        .cf .seg input[value="inactive"]:checked + label .bi { color: #94a3b8; }
        .cf .seg input:focus-visible + label { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 1px; }

        /* ---------- Company ID ---------- */
        .cf .id-note {
            display: flex;
            align-items: flex-start;
            gap: .75rem;
            padding: .85rem 1rem;
            border: 1px dashed #cbd5e1;
            border-radius: .75rem;
            background: var(--f-soft);
            font-size: .84rem;
            line-height: 1.5;
        }

        .cf .id-note .bi { margin-top: .15rem; color: var(--f-muted); }
        .cf .id-note code { padding: .1rem .45rem; border-radius: .4rem; background: #e3ebff; color: var(--f-blue-dark); font-weight: 700; font-size: .84rem; }

        /* ---------- Industry pills ---------- */
        .cf .industry-top { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .6rem; margin-bottom: .75rem; }
        .cf .industry-top .form-control { max-width: 16rem; min-height: 2.25rem; font-size: .84rem; }
        .cf .selected-count { font-size: .8rem; font-weight: 600; color: var(--f-blue-dark); }

        .cf .pills { display: flex; flex-wrap: wrap; gap: .5rem; padding: 1rem; max-height: 14rem; overflow-y: auto; border: 1px solid var(--f-line); border-radius: .75rem; background: var(--f-soft); }
        .cf .pill-wrap { position: relative; }
        .cf .pill-wrap input { position: absolute; opacity: 0; pointer-events: none; }

        .cf .pill {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            margin: 0;
            padding: .4rem .85rem;
            border: 1px solid var(--f-line);
            border-radius: 999px;
            background: #fff;
            font-size: .83rem;
            font-weight: 600;
            color: var(--f-text);
            cursor: pointer;
            transition: background-color .15s, border-color .15s, color .15s;
        }

        .cf .pill:hover { border-color: #b7c9f5; }
        .cf .pill .bi { display: none; font-size: .8rem; }
        .cf .pill-wrap input:checked + .pill { background: var(--f-blue); border-color: var(--f-blue); color: #fff; }
        .cf .pill-wrap input:checked + .pill .bi { display: inline; }
        .cf .pill-wrap input:focus-visible + .pill { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; }

        /* ---------- Intro counter ---------- */
        .cf .counter { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-top: .6rem; font-size: .8rem; color: var(--f-muted); }
        .cf .counter strong { color: var(--f-ink); white-space: nowrap; }
        .cf .counter strong.over { color: var(--f-danger); }
        .cf .meter { height: 4px; margin-top: .5rem; border-radius: 999px; background: #e3e8f0; overflow: hidden; }
        .cf .meter span { display: block; height: 100%; width: 0; border-radius: 999px; background: var(--f-blue); transition: width .15s, background-color .15s; }
        .cf .meter span.over { background: var(--f-danger); }

        /* ---------- Logo ---------- */
        .cf .logo-preview {
            display: grid;
            place-items: center;
            height: 9.5rem;
            margin-bottom: .85rem;
            border: 1px solid var(--f-line);
            border-radius: .8rem;
            background:
                repeating-conic-gradient(#f1f4f8 0% 25%, #fff 0% 50%) 50% / 16px 16px;
            overflow: hidden;
        }

        .cf .logo-preview img { max-width: 80%; max-height: 80%; object-fit: contain; }
        .cf .logo-preview .placeholder { display: grid; justify-items: center; gap: .25rem; color: #94a3b8; font-size: .8rem; }
        .cf .logo-preview .placeholder .bi { font-size: 1.8rem; }

        .cf .drop {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .85rem 1rem;
            border: 1.5px dashed #bcc9de;
            border-radius: .75rem;
            background: var(--f-soft);
            cursor: pointer;
            transition: border-color .15s, background-color .15s;
        }

        .cf .drop:hover,
        .cf .drop.is-over { border-color: var(--f-blue); background: #eff4ff; }
        .cf .drop:focus-within { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; }
        .cf .drop .bi { font-size: 1.25rem; color: var(--f-blue); }
        .cf .drop .t { font-size: .85rem; font-weight: 700; color: var(--f-ink); }
        .cf .drop .s { font-size: .76rem; color: var(--f-muted); word-break: break-all; }
        .cf .drop input { position: absolute; width: 1px; height: 1px; opacity: 0; }
        .cf .drop-warn { margin-top: .5rem; font-size: .8rem; font-weight: 600; color: var(--f-danger); }

        /* ---------- Actions ---------- */
        .cf .sticky-col { position: sticky; top: 5rem; }

        .cf .btn-primary-x,
        .cf .btn-ghost-x {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .5rem;
            width: 100%;
            height: 2.9rem;
            border-radius: .7rem;
            font-size: .92rem;
            font-weight: 700;
            transition: background-color .15s, border-color .15s, opacity .15s;
        }

        .cf .btn-primary-x { border: 0; background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .cf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .cf .btn-primary-x:disabled { opacity: .55; box-shadow: none; cursor: not-allowed; }
        .cf .btn-ghost-x { margin-top: .6rem; border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .cf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }
        .cf .btn-primary-x:focus-visible,
        .cf .btn-ghost-x:focus-visible,
        .cf .back:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; }

        .cf .save-note { margin: .85rem 0 0; font-size: .78rem; color: var(--f-muted); text-align: center; }

        @media (prefers-reduced-motion: reduce) {
            .cf * { transition: none !important; }
        }
    </style>

    <div class="cf">
        <a class="back" href="{{ $backUrl }}">
            <i class="bi bi-arrow-left"></i> {{ $mode === 'edit' ? 'Back to company' : 'Back to companies' }}
        </a>

        @if ($errors->any())
            <x-admin.alert type="danger" :dismissible="false" class="mb-3">
                <div class="fw-semibold mb-1">Please fix the following before saving.</div>
                <ul class="mb-0 small ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-admin.alert>
        @endif

        <form method="POST" enctype="multipart/form-data" novalidate action="{{ $mode === 'create' ? route('admin.companies.store') : route('admin.companies.update', $company) }}" id="companyForm">
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif

            <div class="row g-3">
                <div class="col-xl-8">
                    {{-- ============ Details ============ --}}
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-building"></i></span>
                            <div>
                                <h2 class="panel-title">Company details</h2>
                                <p class="panel-sub">The name and identity shown across the portal</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label" for="name">Company name<span class="req" aria-hidden="true">*</span></label>
                                    <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" value="{{ old('name', $company->name) }}" placeholder="e.g. Northstar Technologies" required>
                                    @error('name')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-4">
                                    <span class="form-label d-block" id="statusLabel">Status<span class="req" aria-hidden="true">*</span></span>
                                    <div class="seg" role="radiogroup" aria-labelledby="statusLabel">
                                        <input id="status-active" name="status" type="radio" value="active" @checked($statusValue === 'active')>
                                        <label for="status-active"><i class="bi bi-circle-fill" style="font-size:.5rem"></i> Active</label>
                                        <input id="status-inactive" name="status" type="radio" value="inactive" @checked($statusValue === 'inactive')>
                                        <label for="status-inactive"><i class="bi bi-circle-fill" style="font-size:.5rem"></i> Inactive</label>
                                    </div>
                                    @error('status')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                @if ($mode === 'edit')
                                    <div class="col-12">
                                        <div class="id-note">
                                            <i class="bi bi-lock"></i>
                                            <div>Company ID <code>{{ $company->company_id }}</code>. It is generated automatically and cannot be changed.</div>
                                        </div>
                                    </div>
                                @endif

                                <div class="col-12">
                                    <div class="industry-top">
                                        <span class="form-label mb-0" id="industryLabel">Industries</span>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="selected-count" id="industryCount" aria-live="polite"></span>
                                            @if ($showIndustrySearch)
                                                <input class="form-control" id="industrySearch" type="search" placeholder="Filter industries" aria-label="Filter industries">
                                            @endif
                                        </div>
                                    </div>

                                    <input name="industry_ids_present" type="hidden" value="1">

                                    <div class="pills" role="group" aria-labelledby="industryLabel" id="industryPills">
                                        @forelse ($industries as $industry)
                                            <div class="pill-wrap" data-name="{{ mb_strtolower($industry->name) }}">
                                                <input id="industry-{{ $industry->id }}" name="industry_ids[]" type="checkbox" value="{{ $industry->id }}" @checked(in_array($industry->id, $chosenIndustries, true))>
                                                <label class="pill" for="industry-{{ $industry->id }}"><i class="bi bi-check-lg"></i>{{ $industry->name }}</label>
                                            </div>
                                        @empty
                                            <div class="small text-secondary">No industries are configured. Add them from Lookups first.</div>
                                        @endforelse
                                    </div>

                                    <div class="hint">Select every industry that describes this company. You can choose more than one.</div>
                                    @error('industry_ids')<div class="err">{{ $message }}</div>@enderror
                                    @error('industry_ids.*')<div class="err">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- ============ Contact ============ --}}
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-telephone"></i></span>
                            <div>
                                <h2 class="panel-title">Contact details</h2>
                                <p class="panel-sub">How candidates and recruiters can reach the company</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="email">Contact email</label>
                                    <div class="icon-field">
                                        <i class="bi bi-envelope"></i>
                                        <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $company->email) }}" placeholder="hr@example.com" autocomplete="off">
                                    </div>
                                    @error('email')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label" for="contact_number">Contact number</label>
                                    <div class="icon-field">
                                        <i class="bi bi-telephone"></i>
                                        <input class="form-control @error('contact_number') is-invalid @enderror" id="contact_number" name="contact_number" type="text" value="{{ old('contact_number', $company->contact_number) }}" placeholder="+971 4 000 0000" autocomplete="off">
                                    </div>
                                    @error('contact_number')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="website">Website</label>
                                    <div class="icon-field">
                                        <i class="bi bi-globe2"></i>
                                        <input class="form-control @error('website') is-invalid @enderror" id="website" name="website" type="text" value="{{ old('website', $company->website) }}" placeholder="https://example.com" autocomplete="off">
                                    </div>
                                    @error('website')<div class="err">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="address">Address</label>
                                    <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="2" placeholder="Office address">{{ old('address', $company->address) }}</textarea>
                                    @error('address')<div class="err">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- ============ Introduction ============ --}}
                    <section class="panel">
                        <header class="panel-head">
                            <span class="panel-icon"><i class="bi bi-card-text"></i></span>
                            <div>
                                <h2 class="panel-title">Public introduction</h2>
                                <p class="panel-sub">A short profile shown with the company's job listings</p>
                            </div>
                        </header>

                        <div class="panel-body">
                            <label class="form-label" for="short_introduction">Short introduction</label>
                            <textarea class="form-control @error('short_introduction') is-invalid @enderror" id="short_introduction" name="short_introduction" rows="6" maxlength="5000" aria-describedby="introHelp">{{ $introValue }}</textarea>
                            <div class="meter" aria-hidden="true"><span id="wordMeter"></span></div>
                            <div class="counter">
                                <span id="introHelp">Use up to 250 words to describe the organisation and its culture.</span>
                                <strong id="wordCount" aria-live="polite">0 / 250 words</strong>
                            </div>
                            @error('short_introduction')<div class="err">{{ $message }}</div>@enderror
                        </div>
                    </section>
                </div>

                <div class="col-xl-4">
                    <div class="sticky-col">
                        {{-- ============ Logo ============ --}}
                        <section class="panel">
                            <header class="panel-head">
                                <span class="panel-icon"><i class="bi bi-image"></i></span>
                                <div>
                                    <h2 class="panel-title">Company logo</h2>
                                    <p class="panel-sub">JPG, PNG or WEBP up to 2 MB</p>
                                </div>
                            </header>

                            <div class="panel-body">
                                <div class="logo-preview" id="logoPreview">
                                    @if ($company->logoUrl())
                                        <img alt="Current company logo" src="{{ $company->logoUrl() }}" id="logoImg">
                                    @else
                                        <div class="placeholder" id="logoEmpty"><i class="bi bi-image"></i><span>No logo yet</span></div>
                                    @endif
                                </div>

                                <label class="drop" id="logoDrop">
                                    <i class="bi bi-cloud-arrow-up"></i>
                                    <span>
                                        <span class="t d-block" id="logoTitle">{{ $company->logoUrl() ? 'Replace logo' : 'Upload logo' }}</span>
                                        <span class="s d-block" id="logoName">Click to browse or drop an image here</span>
                                    </span>
                                    <input class="@error('logo') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" name="logo" type="file" id="logoInput">
                                </label>

                                <div class="drop-warn d-none" id="logoWarn" role="alert">This file is larger than 2 MB and may be rejected.</div>
                                @error('logo')<div class="err">{{ $message }}</div>@enderror
                                @if ($company->logoUrl())
                                    <div class="hint">Leave empty to keep the current logo.</div>
                                @endif
                            </div>
                        </section>

                        {{-- ============ Save ============ --}}
                        <section class="panel">
                            <div class="panel-body">
                                <button class="btn-primary-x" id="saveCompany" type="submit">
                                    <i class="bi bi-check-lg"></i>
                                    <span id="saveLabel">{{ $mode === 'create' ? 'Create company' : 'Save changes' }}</span>
                                </button>
                                <a class="btn-ghost-x" href="{{ $backUrl }}">Cancel</a>
                                <p class="save-note" id="saveNote" hidden>Shorten the introduction to 250 words or fewer to save.</p>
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
        (() => {
            /* ---- Introduction word count ---- */
            const field = document.getElementById('short_introduction');
            const counter = document.getElementById('wordCount');
            const meter = document.getElementById('wordMeter');
            const submit = document.getElementById('saveCompany');
            const note = document.getElementById('saveNote');
            const limit = 250;
            let tooLong = false;

            if (field && counter) {
                const update = () => {
                    const text = field.value.trim();
                    const words = text === '' ? 0 : text.split(/\s+/).length;
                    tooLong = words > limit;
                    counter.textContent = `${words} / ${limit} words`;
                    counter.classList.toggle('over', tooLong);
                    if (meter) {
                        meter.style.width = Math.min(100, (words / limit) * 100) + '%';
                        meter.classList.toggle('over', tooLong);
                    }
                    if (submit) submit.disabled = tooLong;
                    if (note) note.hidden = !tooLong;
                };
                field.addEventListener('input', update);
                update();
            }

            /* ---- Industries: count + filter ---- */
            const pills = document.getElementById('industryPills');
            const count = document.getElementById('industryCount');
            const search = document.getElementById('industrySearch');

            if (pills && count) {
                const boxes = () => pills.querySelectorAll('input[type="checkbox"]');
                const refresh = () => {
                    const n = Array.from(boxes()).filter((b) => b.checked).length;
                    count.textContent = n === 0 ? '' : `${n} selected`;
                };
                pills.addEventListener('change', refresh);
                refresh();

                if (search) {
                    search.addEventListener('input', () => {
                        const q = search.value.trim().toLowerCase();
                        pills.querySelectorAll('.pill-wrap').forEach((el) => {
                            el.classList.toggle('d-none', q !== '' && !el.dataset.name.includes(q));
                        });
                    });
                }
            }

            /* ---- Logo preview ---- */
            const input = document.getElementById('logoInput');
            const preview = document.getElementById('logoPreview');
            const drop = document.getElementById('logoDrop');
            const nameEl = document.getElementById('logoName');
            const titleEl = document.getElementById('logoTitle');
            const warn = document.getElementById('logoWarn');

            if (input && preview) {
                const show = () => {
                    const file = input.files && input.files[0];
                    if (!file) return;

                    let img = document.getElementById('logoImg');
                    const empty = document.getElementById('logoEmpty');
                    if (empty) empty.remove();
                    if (!img) {
                        img = document.createElement('img');
                        img.id = 'logoImg';
                        img.alt = 'Selected logo preview';
                        preview.appendChild(img);
                    }
                    img.src = URL.createObjectURL(file);

                    const mb = (file.size / 1048576).toFixed(2);
                    nameEl.textContent = `${file.name} (${mb} MB)`;
                    titleEl.textContent = 'Change selection';
                    warn.classList.toggle('d-none', file.size <= 2 * 1048576);
                };

                input.addEventListener('change', show);

                ['dragenter', 'dragover'].forEach((evt) => drop.addEventListener(evt, (e) => {
                    e.preventDefault();
                    drop.classList.add('is-over');
                }));
                ['dragleave', 'drop'].forEach((evt) => drop.addEventListener(evt, (e) => {
                    e.preventDefault();
                    drop.classList.remove('is-over');
                }));
                drop.addEventListener('drop', (e) => {
                    if (e.dataTransfer && e.dataTransfer.files.length) {
                        input.files = e.dataTransfer.files;
                        show();
                    }
                });
            }

            /* ---- Prevent double submit ---- */
            const form = document.getElementById('companyForm');
            if (form && submit) {
                form.addEventListener('submit', () => {
                    if (tooLong) return;
                    setTimeout(() => {
                        submit.disabled = true;
                        const label = document.getElementById('saveLabel');
                        if (label) label.textContent = 'Saving…';
                    }, 0);
                });
            }
        })();
    </script>
@endpush