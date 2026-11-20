@extends('emails.layouts.branded')

@section('title', 'Application received')

@section('content')
    <h1 style="margin:0 0 16px;font-size:22px;color:#0f172a;">Application received</h1>
    <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#334155;">Hello {{ $data['name'] }},</p>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#334155;">
        Thank you for applying for <strong>{{ $data['job_title'] }}</strong>. Your application has been
        received and our recruitment team will review it shortly.
    </p>
    @if (! empty($data['job_reference']))
        <p style="margin:0 0 8px;font-size:14px;line-height:1.6;color:#475569;">
            Reference: <strong>{{ $data['job_reference'] }}</strong>
        </p>
    @endif
    @if (! empty($data['applied_at']))
        <p style="margin:0 0 24px;font-size:14px;line-height:1.6;color:#475569;">
            Submitted: {{ $data['applied_at'] }}
        </p>
    @endif
    @if (! empty($data['portal_url']))
        @include('emails.partials.button', ['url' => $data['portal_url'], 'label' => 'View your applications'])
    @endif
    <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
        We will contact you by email if your application progresses to the next stage.
    </p>
@endsection
