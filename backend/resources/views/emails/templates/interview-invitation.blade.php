@extends('emails.layouts.branded')

@section('title', 'Interview invitation')

@section('content')
    <h1 style="margin:0 0 16px;font-size:22px;color:#0f172a;">Interview invitation</h1>
    <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#334155;">Hello {{ $data['name'] }},</p>
    <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#334155;">
        We would like to invite you to an interview for <strong>{{ $data['job_title'] }}</strong>@if (! empty($data['company_name'])) at <strong>{{ $data['company_name'] }}</strong>@endif.
    </p>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 24px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
        <tr>
            <td style="padding:16px 20px;font-size:14px;line-height:1.8;color:#334155;">
                @if (! empty($data['interview_id']))
                    <strong>Interview ID:</strong> {{ $data['interview_id'] }}<br>
                @endif
                <strong>Date:</strong> {{ $data['interview_date'] }}<br>
                <strong>Time:</strong> {{ $data['interview_time'] }}<br>
                <strong>Format:</strong> {{ $data['interview_type'] }}
                @if (! empty($data['meeting_link']))
                    <br><strong>Meeting link:</strong> <a href="{{ $data['meeting_link'] }}" style="color:#2563eb;">{{ $data['meeting_link'] }}</a>
                @elseif (! empty($data['interview_location']))
                    <br><strong>Location:</strong> {{ $data['interview_location'] }}
                @endif
                @if (! empty($data['interviewer']))
                    <br><strong>Interviewer:</strong> {{ $data['interviewer'] }}
                    @if (! empty($data['interviewer_email']))
                        ({{ $data['interviewer_email'] }})
                    @endif
                @endif
            </td>
        </tr>
    </table>
    @if (! empty($data['notes']))
        <p style="margin:0 0 24px;font-size:14px;line-height:1.6;color:#475569;">{{ $data['notes'] }}</p>
    @endif
    @if (! empty($data['portal_url']))
        @include('emails.partials.button', ['url' => $data['portal_url'], 'label' => 'View interview details'])
    @endif
    <p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">
        If you are unable to attend, please contact our recruitment team as soon as possible.
    </p>
@endsection
