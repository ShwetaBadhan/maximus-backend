@props(['message' => 'No records found.', 'icon' => 'bi-inbox'])

<div class="text-center text-secondary py-5">
    <i class="bi {{ $icon }} fs-1 d-block mb-2 opacity-50"></i>
    <div>{{ $message }}</div>
    {{ $slot }}
</div>
