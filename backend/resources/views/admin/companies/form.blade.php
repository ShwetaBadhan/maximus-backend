@extends('admin.layouts.master')

@section('title', $mode === 'create' ? 'New Company' : 'Edit Company')
@section('heading', $mode === 'create' ? 'New Company' : 'Edit Company')
@section('subheading', 'Company identity, industries, contact details and public profile')

@section('content')
    @php $chosenIndustries = array_map('intval', old('industry_ids', $selectedIndustries)); @endphp

    <form method="POST" enctype="multipart/form-data" action="{{ $mode === 'create' ? route('admin.companies.store') : route('admin.companies.update', $company) }}">
        @csrf
        @if ($mode === 'edit')
            @method('PUT')
        @endif

        <div class="row g-3">
            <div class="col-xl-8">
                <x-admin.card title="Company details" subtitle="The name and identity shown across the portal">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <x-admin.field label="Company name" name="name" :value="$company->name" required placeholder="e.g. Northstar Technologies" />
                        </div>
                        <div class="col-md-4">
                            <x-admin.field label="Status" name="status" type="select" :options="['active' => 'Active', 'inactive' => 'Inactive']" :value="$company->status?->value ?? 'active'" required />
                        </div>
                        @if ($mode === 'edit')
                            <div class="col-12">
                                <div class="alert alert-light border small mb-0">
                                    <i class="bi bi-hash me-1"></i> Unique company ID: <strong>{{ $company->company_id }}</strong>. This identifier is generated automatically and cannot be changed.
                                </div>
                            </div>
                        @endif
                        <div class="col-12">
                            <label class="form-label fw-semibold">Industries</label>
                            <input name="industry_ids_present" type="hidden" value="1">
                            <div class="row g-2 border rounded p-3 bg-light">
                                @forelse ($industries as $industry)
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" id="industry-{{ $industry->id }}" name="industry_ids[]" type="checkbox" value="{{ $industry->id }}" @checked(in_array($industry->id, $chosenIndustries, true))>
                                            <label class="form-check-label small" for="industry-{{ $industry->id }}">{{ $industry->name }}</label>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12 small text-secondary">No industries are configured. Add them from Lookups first.</div>
                                @endforelse
                            </div>
                            <div class="form-text">Select every industry that describes this company. You can choose more than one.</div>
                            @error('industry_ids')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            @error('industry_ids.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </x-admin.card>

                <x-admin.card title="Contact details" subtitle="How candidates and recruiters can reach the company">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <x-admin.field label="Contact email" name="email" type="email" :value="$company->email" placeholder="hr@example.com" />
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Contact number" name="contact_number" :value="$company->contact_number" placeholder="+971 4 000 0000" />
                        </div>
                        <div class="col-12">
                            <x-admin.field label="Website" name="website" :value="$company->website" placeholder="https://example.com" />
                        </div>
                        <div class="col-12">
                            <x-admin.field label="Address" name="address" type="textarea" :rows="2" :value="$company->address" placeholder="Office address" />
                        </div>
                    </div>
                </x-admin.card>

                <x-admin.card title="Public introduction" subtitle="A short profile shown with the company's job listings">
                    <label class="form-label fw-semibold" for="short_introduction">Short introduction</label>
                    <textarea class="form-control @error('short_introduction') is-invalid @enderror" id="short_introduction" name="short_introduction" rows="6" maxlength="5000">{{ old('short_introduction', $company->short_introduction) }}</textarea>
                    <div class="form-text d-flex justify-content-between gap-3">
                        <span>Use up to 250 words to describe the organisation and its culture.</span>
                        <span class="text-nowrap fw-semibold" id="wordCount">0 / 250 words</span>
                    </div>
                    @error('short_introduction')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </x-admin.card>
            </div>

            <div class="col-xl-4">
                <x-admin.card title="Company logo" subtitle="JPG, PNG or WEBP up to 2 MB">
                    @if ($company->logoUrl())
                        <div class="mb-3 text-center">
                            <img alt="Current company logo" class="img-fluid rounded border bg-white p-2" src="{{ $company->logoUrl() }}" style="max-height: 150px">
                        </div>
                    @endif
                    <input class="form-control @error('logo') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" name="logo" type="file">
                    @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Leave empty to keep the current logo.</div>
                </x-admin.card>

                <x-admin.card title="Save company">
                    <div class="d-grid gap-2">
                        <x-admin.button id="saveCompany" type="submit" icon="bi-check-lg">{{ $mode === 'create' ? 'Create company' : 'Save changes' }}</x-admin.button>
                        <x-admin.button :href="$mode === 'edit' ? route('admin.companies.show', $company) : route('admin.companies.index')" variant="outline-secondary">Cancel</x-admin.button>
                    </div>
                </x-admin.card>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (() => {
            const field = document.getElementById('short_introduction');
            const counter = document.getElementById('wordCount');
            const submit = document.getElementById('saveCompany');
            if (!field || !counter) return;
            const limit = 250;
            const update = () => {
                const words = field.value.trim() === '' ? 0 : field.value.trim().split(/\s+/).length;
                counter.textContent = `${words} / ${limit} words`;
                counter.classList.toggle('text-danger', words > limit);
                if (submit) submit.disabled = words > limit;
            };
            field.addEventListener('input', update);
            update();
        })();
    </script>
@endpush
