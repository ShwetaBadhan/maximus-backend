@php
    $isEdit = ($mode ?? 'create') === 'edit';
    $candidateOptions = collect($candidates)->mapWithKeys(fn (array $candidate) => [
        $candidate['id'] => trim(
            ($candidate['candidate_id'] ?? 'Candidate').' - '.($candidate['name'] ?? 'Unknown candidate').
            (! empty($candidate['email']) ? ' ('.$candidate['email'].')' : '')
        ),
    ])->all();
    $jobOptions = collect($jobs)->mapWithKeys(fn (array $job) => [
        $job['id'] => trim(
            ($job['job_id'] ?? 'Job').' - '.($job['title'] ?? 'Untitled job').
            (! empty($job['company']) ? ' ('.$job['company'].')' : '')
        ),
    ])->all();
    $statusOptions = collect($statuses)->mapWithKeys(
        fn ($status) => [$status->value => $status->label()]
    )->all();
    $selectedStatus = old('status', $application->status?->value ?? $application->status ?? 'applied');
    $selectedSource = old('source', $source ?? null);
    $additionalText = old('additional_information', $additionalInformation ?? $application->additional_information);
    $coverLetter = old('cover_letter', $application->cover_letter);
    $cancelUrl = $isEdit ? route('admin.applications.show', $application) : route('admin.applications.index');

    $statusTone = fn (string $s): string => match ($s) {
        'rejected' => 'danger',
        'shortlisted', 'interview' => 'warning',
        'selected', 'hired', 'offered' => 'success',
        'applied', 'pending' => 'neutral',
        default => 'primary',
    };
@endphp

<style>
    .app-form {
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

    .app-form a { text-decoration: none; }

    /* ---------- Panels ---------- */
    .app-form .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
    .app-form .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
    .app-form .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
    .app-form .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
    .app-form .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
    .app-form .panel-body { padding: 1.35rem; }

    /* ---------- Summary strip (edit mode) ---------- */
    .app-form .summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); overflow: hidden; }
    .app-form .summary-item { display: flex; align-items: center; gap: .8rem; min-width: 0; padding: .95rem 1.2rem; }
    .app-form .summary-item + .summary-item { border-left: 1px solid #eef1f6; }
    .app-form .summary-icon { flex: none; width: 2.1rem; height: 2.1rem; display: grid; place-items: center; border-radius: .6rem; background: var(--f-soft); color: #64748b; font-size: .95rem; }
    .app-form .summary-label { font-size: .74rem; color: var(--f-muted); }
    .app-form .summary-value { font-size: .86rem; font-weight: 700; color: var(--f-ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .app-form .summary-value a { color: var(--f-blue); }
    .app-form .summary-value a:hover { text-decoration: underline !important; }

    @media (max-width: 991.98px) {
        .app-form .summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .app-form .summary-item:nth-child(3) { border-left: 0; }
        .app-form .summary-item:nth-child(n+3) { border-top: 1px solid #eef1f6; }
    }

    @media (max-width: 575.98px) {
        .app-form .summary { grid-template-columns: 1fr; }
        .app-form .summary-item + .summary-item { border-left: 0; border-top: 1px solid #eef1f6; }
    }

    /* ---------- Fields (also styles x-admin.field output) ---------- */
    .app-form .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); }
    .app-form .form-control,
    .app-form .form-select { min-height: 2.75rem; border-radius: .65rem; border-color: var(--f-line); background-color: var(--f-soft); font-size: .92rem; transition: border-color .15s, box-shadow .15s, background-color .15s; }
    .app-form textarea.form-control { padding-top: .7rem; padding-bottom: .7rem; line-height: 1.6; }
    .app-form .form-control:focus,
    .app-form .form-select:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); }
    .app-form .form-text { font-size: .78rem; color: var(--f-muted); }
    .app-form .hint { margin-top: .4rem; font-size: .78rem; color: var(--f-muted); }
    .app-form .err { margin-top: .4rem; font-size: .8rem; font-weight: 500; color: var(--f-danger); }
    .app-form .req { margin-left: .15rem; color: var(--f-danger); }

    .app-form .counter { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-top: .5rem; font-size: .78rem; color: var(--f-muted); }
    .app-form .counter strong { color: var(--f-ink); font-weight: 700; }

    /* ---------- Status pills ---------- */
    .app-form .status-list { display: flex; flex-wrap: wrap; gap: .5rem; }
    .app-form .status-list input { position: absolute; opacity: 0; pointer-events: none; }

    .app-form .status-pill {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        margin: 0;
        padding: .42rem .9rem .42rem .75rem;
        border: 1px solid var(--f-line);
        border-radius: 999px;
        background: #fff;
        font-size: .84rem;
        font-weight: 600;
        color: var(--f-text);
        cursor: pointer;
        transition: background-color .15s, border-color .15s, color .15s, box-shadow .15s;
    }

    .app-form .status-pill:hover { border-color: #b7c9f5; }
    .app-form .status-pill .dot { width: .55rem; height: .55rem; border-radius: 50%; }
    .app-form .dot.danger { background: #dc2626; }
    .app-form .dot.warning { background: #f59e0b; }
    .app-form .dot.success { background: #65a30d; }
    .app-form .dot.neutral { background: #94a3b8; }
    .app-form .dot.primary { background: #1d4ed8; }

    .app-form .status-list input:checked + .status-pill { border-color: var(--f-blue); background: #eff4ff; color: var(--f-blue-dark); box-shadow: 0 0 0 3px rgba(29, 78, 216, .12); }
    .app-form .status-list input:focus-visible + .status-pill { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; }

    .app-form .divider { height: 1px; margin: 1.35rem 0; background: #eef1f6; }

    /* ---------- Actions ---------- */
    .app-form .btn-primary-x,
    .app-form .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; width: 100%; height: 2.9rem; border-radius: .7rem; font-size: .92rem; font-weight: 700; transition: background-color .15s, border-color .15s, opacity .15s; }
    .app-form .btn-primary-x { border: 0; background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
    .app-form .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
    .app-form .btn-primary-x:disabled { opacity: .6; cursor: not-allowed; }
    .app-form .btn-ghost-x { margin-top: .6rem; border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
    .app-form .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }
    .app-form .btn-primary-x:focus-visible,
    .app-form .btn-ghost-x:focus-visible,
    .app-form .summary-value a:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }

    @media (min-width: 1200px) { .app-form .sticky-side { position: sticky; top: 5rem; } }
    @media (prefers-reduced-motion: reduce) { .app-form * { transition: none !important; } }
</style>

<form method="POST" class="app-form" id="applicationForm" action="{{ $isEdit ? route('admin.applications.update', $application) : route('admin.applications.store') }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    @if ($isEdit)
        <div class="summary">
            <div class="summary-item">
                <span class="summary-icon"><i class="bi bi-hash"></i></span>
                <div class="min-w-0" style="min-width:0">
                    <div class="summary-label">Application ID</div>
                    <div class="summary-value">{{ $application->application_id }}</div>
                </div>
            </div>
            <div class="summary-item">
                <span class="summary-icon"><i class="bi bi-calendar-check"></i></span>
                <div style="min-width:0">
                    <div class="summary-label">Applied</div>
                    <div class="summary-value">{{ $application->created_at?->format('M j, Y g:i A') ?? 'Not set' }}</div>
                </div>
            </div>
            <div class="summary-item">
                <span class="summary-icon"><i class="bi bi-arrow-repeat"></i></span>
                <div style="min-width:0">
                    <div class="summary-label">Status changed</div>
                    <div class="summary-value">{{ $application->status_updated_at?->format('M j, Y g:i A') ?? 'Not set' }}</div>
                </div>
            </div>
            <div class="summary-item">
                <span class="summary-icon"><i class="bi bi-paperclip"></i></span>
                <div style="min-width:0">
                    <div class="summary-label">CV snapshot</div>
                    <div class="summary-value">
                        @if ($application->cv_snapshot_path)
                            <a href="{{ route('admin.applications.cv', $application) }}"><i class="bi bi-download me-1"></i>Download</a>
                        @else
                            <span style="color:#94a3b8;font-weight:500">None attached</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-xl-8">
            {{-- Candidate and job --}}
            <section class="panel">
                <header class="panel-head">
                    <span class="panel-icon"><i class="bi bi-person-badge"></i></span>
                    <div>
                        <h2 class="panel-title">Candidate and job</h2>
                        <p class="panel-sub">Search by ID, name, or job title</p>
                    </div>
                </header>

                <div class="panel-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <x-admin.field label="Candidate" name="candidate_id" type="select" searchable :options="$candidateOptions" :value="old('candidate_id', $application->candidate_id)" required />
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Job" name="job_id" type="select" searchable :options="$jobOptions" :value="old('job_id', $application->job_id)" required />
                        </div>
                    </div>
                </div>
            </section>

            {{-- Cover letter --}}
            <section class="panel">
                <header class="panel-head">
                    <span class="panel-icon"><i class="bi bi-file-earmark-text"></i></span>
                    <div>
                        <h2 class="panel-title">Cover letter</h2>
                        <p class="panel-sub">As submitted by the candidate</p>
                    </div>
                </header>

                <div class="panel-body">
                    <label class="visually-hidden" for="cover_letter">Cover letter</label>
                    <textarea class="form-control @error('cover_letter') is-invalid @enderror" id="cover_letter" name="cover_letter" rows="10">{{ $coverLetter }}</textarea>
                    <div class="counter"><span>Plain text, as the candidate wrote it.</span><strong id="coverCount">0 words</strong></div>
                    @error('cover_letter')<div class="err">{{ $message }}</div>@enderror
                </div>
            </section>

            {{-- Additional information --}}
            <section class="panel">
                <header class="panel-head">
                    <span class="panel-icon"><i class="bi bi-info-circle"></i></span>
                    <div>
                        <h2 class="panel-title">Additional information</h2>
                        <p class="panel-sub">Notes that came with the application</p>
                    </div>
                </header>

                <div class="panel-body">
                    <label class="visually-hidden" for="additional_information">Additional information</label>
                    <textarea class="form-control @error('additional_information') is-invalid @enderror" id="additional_information" name="additional_information" rows="5">{{ $additionalText }}</textarea>
                    @error('additional_information')<div class="err">{{ $message }}</div>@enderror
                </div>
            </section>
        </div>

        <div class="col-xl-4">
            <div class="sticky-side">
                {{-- Status + source --}}
                <section class="panel">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-flag"></i></span>
                        <div>
                            <h2 class="panel-title">Status</h2>
                            <p class="panel-sub">Where this application stands</p>
                        </div>
                    </header>

                    <div class="panel-body">
                        <div class="status-list" role="radiogroup" aria-label="Application status">
                            @foreach ($statusOptions as $value => $label)
                                <input type="radio" name="status" id="status-{{ $value }}" value="{{ $value }}" @checked((string) $selectedStatus === (string) $value) required>
                                <label class="status-pill" for="status-{{ $value }}"><span class="dot {{ $statusTone((string) $value) }}"></span>{{ $label }}</label>
                            @endforeach
                        </div>
                        @error('status')<div class="err">{{ $message }}</div>@enderror

                        <div class="divider"></div>

                        <x-admin.field label="Source" name="source" type="select" :options="$sources" :value="$selectedSource" help="Saved with the additional information." />
                    </div>
                </section>

                {{-- Save --}}
                <section class="panel">
                    <div class="panel-body">
                        <button class="btn-primary-x" id="saveApplication" type="submit">
                            <i class="bi bi-check-lg"></i>
                            <span id="saveLabel">{{ $isEdit ? 'Save changes' : 'Create application' }}</span>
                        </button>
                        <a class="btn-ghost-x" href="{{ $cancelUrl }}">Cancel</a>
                    </div>
                </section>
            </div>
        </div>
    </div>
</form>

@push('scripts')
    <script>
        (() => {
            const cover = document.getElementById('cover_letter');
            const count = document.getElementById('coverCount');
            if (cover && count) {
                const update = () => {
                    const text = cover.value.trim();
                    const words = text === '' ? 0 : text.split(/\s+/).length;
                    count.textContent = `${words.toLocaleString()} ${words === 1 ? 'word' : 'words'}`;
                };
                cover.addEventListener('input', update);
                update();
            }

            const form = document.getElementById('applicationForm');
            const submit = document.getElementById('saveApplication');
            if (form && submit) {
                form.addEventListener('submit', () => {
                    setTimeout(() => {
                        submit.disabled = true;
                        document.getElementById('saveLabel').textContent = 'Saving…';
                    }, 0);
                });
            }
        })();
    </script>
@endpush