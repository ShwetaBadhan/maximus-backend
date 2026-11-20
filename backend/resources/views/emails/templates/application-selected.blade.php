@extends('emails.layouts.branded')

@section('title', 'Application selected')

@section('content')
    <h1 style="margin:0 0 16px;font-size:22px;color:#0f172a;">Congratulations</h1>
    <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#334155;">Hello {{ $data['name'] }},</p>
    <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#334155;">
        We are delighted to let you know that you have been selected for
        <strong>{{ $data['job_title'] }}</strong>. Our recruitment team will contact you with the next steps.
    </p>
    @if (! empty($data['portal_url']))
        @include('emails.partials.button', ['url' => $data['portal_url'], 'label' => 'View your application'])
    @endif
    <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
        Thank you for choosing Maximus. We wish you every success.
    </p>
@endsection
