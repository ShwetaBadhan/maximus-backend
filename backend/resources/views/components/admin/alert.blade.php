@props(['type' => 'info', 'message' => null, 'dismissible' => true])

@php
    $classes = [
        'success' => 'alert-success',
        'error' => 'alert-danger',
        'danger' => 'alert-danger',
        'warning' => 'alert-warning',
        'info' => 'alert-info',
    ];
@endphp

@if ($message || $slot->isNotEmpty())
    <div class="alert {{ $classes[$type] ?? 'alert-info' }}{{ $dismissible ? ' alert-dismissible fade show' : '' }}" role="alert">
        @if ($message)
            {{ $message }}
        @else
            {{ $slot }}
        @endif
        @if ($dismissible)
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        @endif
    </div>
@endif
