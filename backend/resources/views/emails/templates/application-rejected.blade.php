@extends('emails.layouts.branded')

@section('title', 'Application update')

@section('content')
    <h1 style="margin:0 0 16px;font-size:22px;color:#0f172a;">Update on your application</h1>
    <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#334155;">Hello {{ $data['name'] }},</p>
    <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#334155;">
        Thank you for your interest in <strong>{{ $data['job_title'] }}</strong> and for taking the time to
        apply. After careful consideration, we will not be progressing your application on this occasion.
    </p>
    <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
        We appreciate your interest in Maximus and encourage you to apply for roles that match your
        experience in the future.
    </p>
@endsection
