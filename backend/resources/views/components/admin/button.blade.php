@props(['href' => null, 'type' => 'button', 'variant' => 'primary', 'size' => null, 'icon' => null, 'confirm' => null])

@php
    $classes = trim('btn btn-'.$variant.($size ? ' btn-'.$size : '').' '.$attributes->get('class'));
    $attributes = $attributes->except('class');
@endphp

@if ($href)
    <a href="{{ $href }}" class="{{ $classes }}" {{ $attributes }}>
        @if ($icon)<i class="bi {{ $icon }}"></i>@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" class="{{ $classes }}" @if ($confirm) data-confirm="{{ $confirm }}" @endif {{ $attributes }}>
        @if ($icon)<i class="bi {{ $icon }}"></i>@endif
        {{ $slot }}
    </button>
@endif
