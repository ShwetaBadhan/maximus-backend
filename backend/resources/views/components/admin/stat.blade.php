@props(['label' => 'Total', 'value' => 0, 'icon' => 'bi-graph-up', 'tone' => 'primary', 'trend' => null, 'href' => null])

@php $content = 'stat-content'; @endphp

@if ($href)
    <a href="{{ $href }}" class="text-decoration-none">
@endif
    <div class="card stat-card mb-3" style="border-left-color: var(--admin-{{ $tone === 'primary' ? 'primary' : $tone }});">
        <div class="card-body d-flex align-items-center justify-content-between gap-3">
            <div>
                <div class="text-secondary small">{{ $label }}</div>
                <div class="fs-4 fw-bold">{{ $value }}</div>
                @if ($trend !== null)<div class="small text-secondary">{{ $trend }}</div>@endif
            </div>
            <i class="bi {{ $icon }} fs-3 text-secondary opacity-50"></i>
        </div>
    </div>
@if ($href)
    </a>
@endif
