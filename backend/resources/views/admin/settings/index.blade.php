@extends('admin.layouts.master')

@section('title', 'Settings')
@section('heading', 'Settings')
@section('subheading', 'Manage site details, branding, email defaults, SEO and security')

@section('content')
    @php
        $canEdit = auth()->user()?->can('settings.edit') || auth()->user()?->can('settings.manage');
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
            <div class="text-secondary">@yield('subheading')</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <x-admin.button href="{{ route('admin.audit-logs.index') }}" variant="outline-secondary" icon="bi-clock-history">Audit logs</x-admin.button>
            @if ($canEdit)
                <x-admin.button type="submit" form="settings-form" icon="bi-check-lg">Save settings</x-admin.button>
            @endif
        </div>
    </div>

    <ul class="nav nav-tabs flex-wrap mb-3" role="tablist">
        @foreach ($groups as $group)
            <li class="nav-item" role="presentation">
                <button
                    class="nav-link {{ $loop->first ? 'active' : '' }}"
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

    <form id="settings-form" method="POST" action="{{ route('admin.settings.update') }}">
        @csrf
        @method('PUT')

        <div class="tab-content">
            @foreach ($groups as $group)
                <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="group-{{ $group['key'] }}" role="tabpanel" aria-labelledby="tab-{{ $group['key'] }}">
                    <x-admin.card :title="$group['label']" subtitle="Configure {{ strtolower($group['label']) }} settings for the portal">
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
                                        <x-admin.field
                                            name="settings[{{ $key }}]"
                                            type="checkbox"
                                            :label="$setting['label']"
                                            :placeholder="$setting['label']"
                                            :value="old('settings.'.$key, $value)"
                                            :disabled="! $canEdit"
                                        />
                                    @elseif ($setting['type'] === 'image')
                                        <label class="form-label fw-semibold">{{ $setting['label'] }}</label>
                                        <div class="d-flex flex-wrap align-items-center gap-3">
                                            @if ($value)
                                                <img alt="{{ $setting['label'] }}" class="rounded border bg-light p-1" height="64" src="{{ asset('storage/'.ltrim((string) $value, '/')) }}" style="object-fit: contain" width="96">
                                            @else
                                                <div class="rounded border bg-light d-flex align-items-center justify-content-center text-secondary small" style="height: 64px; width: 96px">No image</div>
                                            @endif
                                            @if ($canEdit)
                                                <div class="d-flex flex-wrap align-items-center gap-2">
                                                    <input class="form-control form-control-sm" type="file" name="file" form="upload-{{ $key }}" accept="image/jpeg,image/png,image/svg+xml,image/webp" required>
                                                    <x-admin.button type="submit" form="upload-{{ $key }}" size="sm" variant="outline-secondary" icon="bi-upload">Upload</x-admin.button>
                                                </div>
                                            @endif
                                        </div>
                                        @error('file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    @elseif ($setting['type'] === 'text')
                                        <x-admin.field
                                            name="settings[{{ $key }}]"
                                            type="textarea"
                                            :label="$setting['label']"
                                            :value="old('settings.'.$key, $value)"
                                            :rows="3"
                                            :disabled="! $canEdit"
                                        />
                                    @else
                                        <x-admin.field
                                            name="settings[{{ $key }}]"
                                            :type="$inputType"
                                            :label="$setting['label']"
                                            :value="old('settings.'.$key, $value)"
                                            :disabled="! $canEdit"
                                        />
                                    @endif
                                    @if ($setting['updated_at'])
                                        <div class="form-text">Last saved {{ \Illuminate\Support\Carbon::parse($setting['updated_at'])->format('M j, Y H:i') }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </x-admin.card>
                </div>
            @endforeach
        </div>
    </form>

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
            <x-admin.button type="submit" form="settings-form" icon="bi-check-lg">Save settings</x-admin.button>
        </div>
    @endif
@endsection
