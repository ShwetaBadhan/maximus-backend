@extends('emails.layouts.branded')

@section('title', 'We received your message')

@section('content')
    <h1 style="margin:0 0 16px;font-size:22px;color:#0f172a;">We received your message</h1>
    <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#334155;">Hello {{ $data['name'] }},</p>
    <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#334155;">
        Thank you for contacting Maximus. Our team has received your message and will get back to you as soon
        as possible.
    </p>
    @if (! empty($data['enquiry_subject']))
        <p style="margin:0 0 8px;font-size:14px;line-height:1.6;color:#475569;">
            <strong>Subject:</strong> {{ $data['enquiry_subject'] }}
        </p>
    @endif
    <p style="margin:0 0 8px;font-size:14px;line-height:1.6;color:#475569;">
        <strong>Your message:</strong>
    </p>
    <p style="margin:0 0 24px;font-size:14px;line-height:1.6;color:#64748b;">
        {!! nl2br(e($data['message'])) !!}
    </p>
    <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
        If you need to add anything, simply reply to this email.
    </p>
@endsection
