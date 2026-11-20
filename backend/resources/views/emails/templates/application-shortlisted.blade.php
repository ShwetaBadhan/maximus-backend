@extends('emails.layouts.branded')

@section('title', 'Application shortlisted')

@section('content')
    <h1 style="margin:0 0 16px;font-size:22px;color:#0f172a;">You have been shortlisted</h1>
    <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#334155;">Hello {{ $data['name'] }},</p>
    <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#334155;">
        Good news: your application for <strong>{{ $data['job_title'] }}</strong> has been shortlisted. Our
        team may contact you soon to discuss the next steps.
    </p>
    @if (! empty($data['portal_url']))
        @include('emails.partials.button', ['url' => $data['portal_url'], 'label' => 'Track your application'])
    @endif
    <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
        Keep an eye on your inbox so you do not miss any updates.
    </p>
@endsection
