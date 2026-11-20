@props(['action' => null, 'method' => 'get'])

<form method="{{ strtolower($method) === 'get' ? 'get' : $method }}" @if ($action) action="{{ $action }}" @endif {{ $attributes->merge(['class' => 'row g-2 align-items-end']) }}>
    @if (strtolower($method) !== 'get')@csrf @endif
    @if (! in_array(strtoupper($method), ['GET', 'POST'], true)) @method($method) @endif
    {{ $slot }}
</form>
