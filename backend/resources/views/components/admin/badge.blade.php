@props(['value' => null, 'status' => null, 'tone' => 'secondary'])

@php
    $statusTones = [
        'scheduled' => 'primary',
        'active' => 'success',
        'published' => 'success',
        'sent' => 'success',
        'completed' => 'success',
        'selected' => 'success',
        'shortlisted' => 'warning',
        'interview' => 'warning',
        'rescheduled' => 'warning',
        'queued' => 'info',
        'under_review' => 'info',
        'draft' => 'secondary',
        'cancelled' => 'danger',
        'failed' => 'danger',
        'rejected' => 'danger',
        'no_show' => 'danger',
        'inactive' => 'secondary',
        'closed' => 'secondary',
        'withdrawn' => 'secondary',
        'archived' => 'secondary',
        'invalid' => 'danger',
        'duplicate' => 'warning',
        'conflict' => 'danger',
        'email' => 'info',
        'skipped' => 'secondary',
    ];
    $badgeTone = $status ? ($statusTones[$status] ?? $tone) : $tone;
    $label = $value ?? ($status ? ucfirst(str_replace('_', ' ', $status)) : '');
@endphp

<span class="badge text-bg-{{ $badgeTone }}">{{ $label }}</span>
