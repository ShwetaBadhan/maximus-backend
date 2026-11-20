@extends('emails.layouts.branded')

@section('title', 'Your job alert digest')

@section('content')
    <h1 style="margin:0 0 16px;font-size:22px;color:#0f172a;">Your job alert digest</h1>
    <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#334155;">Hello {{ $data['name'] }},</p>
    <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#334155;">
        Here are the latest jobs that match your alert preferences.
    </p>
    @forelse ($data['jobs'] as $job)
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 12px;border:1px solid #e2e8f0;border-radius:8px;">
            <tr>
                <td style="padding:14px 18px;">
                    <a href="{{ $job['url'] }}" style="font-size:16px;font-weight:600;color:#1D4ED8;text-decoration:none;">
                        {{ $job['title'] }}
                    </a>
                    <div style="margin-top:4px;font-size:13px;line-height:1.6;color:#64748b;">
                        {{ $job['location'] ?? 'Location not specified' }}
                        @if (! empty($job['employment_type']))
                            &middot; {{ $job['employment_type'] }}
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    @empty
        <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#64748b;">
            There are no new matches right now. We will keep looking.
        </p>
    @endforelse
    <p style="margin:20px 0 0;font-size:12px;line-height:1.6;color:#94a3b8;">
        <a href="{{ $data['unsubscribe_url'] }}" style="color:#64748b;">Manage your job alerts</a>
    </p>
@endsection
