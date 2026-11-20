@props(['title' => null, 'subtitle' => null])

<div {{ $attributes->merge(['class' => 'card mb-4']) }}>
    @if ($title || isset($actions) || $subtitle)
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 bg-white">
            <div>
                @if ($title)<h2 class="h6 fw-bold mb-0">{{ $title }}</h2>@endif
                @if ($subtitle)<div class="small text-secondary">{{ $subtitle }}</div>@endif
            </div>
            @if (isset($actions))<div class="d-flex flex-wrap gap-2">{{ $actions }}</div>@endif
        </div>
    @endif
    <div class="card-body">
        {{ $slot }}
    </div>
</div>
