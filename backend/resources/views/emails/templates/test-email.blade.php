@extends('emails.layouts.branded')

@section('title', 'Maximus test email')

@section('content')
    <h1 style="margin:0 0 16px;font-size:22px;color:#0f172a;">Test email</h1>
    <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#334155;">Hello {{ $data['name'] }},</p>
    <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#334155;">
        This is a test email from Maximus. If you received it, your mail transport is configured correctly.
    </p>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 24px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
        <tr>
            <td style="padding:16px 20px;font-size:14px;line-height:1.8;color:#334155;">
                <strong>Sent at:</strong> {{ $data['sent_at'] }}<br>
                <strong>Environment:</strong> {{ $data['environment'] }}
            </td>
        </tr>
    </table>
    <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
        No further action is required.
    </p>
@endsection
