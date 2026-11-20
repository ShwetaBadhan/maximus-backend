@extends('emails.layouts.branded')

@section('title', 'Verify your email address')

@section('content')
    <h1 style="margin:0 0 16px;font-size:22px;color:#0f172a;">Verify your email address</h1>
    <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#334155;">Hello {{ $data['name'] }},</p>
    <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#334155;">
        Thanks for joining Maximus. Please confirm your email address to activate your account and start
        applying for jobs.
    </p>
    @include('emails.partials.button', ['url' => $data['url'], 'label' => 'Verify email'])
    <p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#64748b;">
        This link expires in {{ $data['expires_minutes'] }} minutes. If you did not create an account, no
        further action is required.
    </p>
    <p style="margin:0;font-size:12px;line-height:1.6;color:#94a3b8;word-break:break-all;">
        If the button does not work, copy this link:<br>{{ $data['url'] }}
    </p>
@endsection
