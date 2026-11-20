@extends('admin.layouts.master')

@section('title', 'CMS')
@section('heading', 'CMS')
@section('subheading', 'Manage website content')

@section('content')
    <ul class="nav nav-pills flex-wrap gap-1 mb-4">
        <li class="nav-item">
            <a class="nav-link active" href="{{ route('admin.cms.index') }}"><i class="bi bi-grid"></i> Overview</a>
        </li>
        @foreach ($sections as $key => $meta)
            <li class="nav-item">
                <a class="nav-link" href="{{ route('admin.cms.section', $key) }}">
                    <i class="bi {{ $meta['icon'] }}"></i> {{ $meta['label'] }}
                </a>
            </li>
        @endforeach
    </ul>

    <div class="row g-3 mb-4">
        @foreach ($sections as $key => $meta)
            <div class="col-6 col-xl-3">
                <x-admin.stat
                    :label="$meta['label']"
                    :value="$counts[$key]"
                    :icon="$meta['icon']"
                    :href="route('admin.cms.section', $key)"
                />
            </div>
        @endforeach
    </div>

    <x-admin.card title="Content areas" subtitle="Select an area to manage its content">
        <div class="row g-3">
            @foreach ($sections as $key => $meta)
                <div class="col-md-6 col-xl-4">
                    <a class="text-decoration-none text-reset" href="{{ route('admin.cms.section', $key) }}">
                        <div class="border rounded p-3 h-100 hover-shadow">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <i class="bi {{ $meta['icon'] }} fs-4 text-primary"></i>
                                <x-admin.badge :value="$counts[$key]" tone="light" />
                            </div>
                            <div class="fw-semibold">{{ $meta['label'] }}</div>
                            <div class="small text-secondary">{{ $meta['description'] }}</div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </x-admin.card>
@endsection
