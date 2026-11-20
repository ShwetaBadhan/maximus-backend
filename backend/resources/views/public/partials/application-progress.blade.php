@php
    $compact = $compact ?? false;
    $statusValue = $status instanceof \App\Enums\ApplicationStatus ? $status->value : (string) $status;
@endphp

<ol class="application-progress {{ $compact ? 'application-progress-compact' : '' }}">
    @foreach (\App\Support\ApplicationView::steps() as $index => $step)
        @php($state = \App\Support\ApplicationView::progressState($statusValue, $index))
        <li class="application-progress-step is-{{ $state }}">
            <span class="application-progress-marker" aria-hidden="true"></span>
            <span class="application-progress-label">{{ $step['label'] }}</span>
        </li>
    @endforeach
</ol>
