@extends('admin.layouts.master')

@section('title', 'Email Log #'.$log->id)
@section('heading', 'Email Log #'.$log->id)
@section('subheading', 'Complete delivery details for this email')

@section('content')
    @php
        $application = $log->application ?? ($log->related instanceof \App\Models\Application ? $log->related : null);
        $interview = $log->related instanceof \App\Models\Interview
            ? $log->related
            : $application?->interviews->sortByDesc('interview_date')->first();
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
            <div class="text-secondary">@yield('subheading')</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <x-admin.button href="{{ route('admin.email-logs.index') }}" variant="outline-secondary" icon="bi-arrow-left">Back to logs</x-admin.button>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <x-admin.card title="Message" subtitle="Subject, template and rendered content">
                <dl class="row mb-0">
                    <dt class="col-sm-3 text-secondary fw-medium">Subject</dt>
                    <dd class="col-sm-9 fw-semibold">{{ $log->subject ?: 'No subject' }}</dd>
                    <dt class="col-sm-3 text-secondary fw-medium">Template</dt>
                    <dd class="col-sm-9"><code>{{ $log->template_key }}</code></dd>
                    <dt class="col-sm-3 text-secondary fw-medium">Email type</dt>
                    <dd class="col-sm-9">{{ $log->email_type ?: '—' }}</dd>
                    <dt class="col-sm-3 text-secondary fw-medium">Status</dt>
                    <dd class="col-sm-9"><x-admin.badge :status="$log->status" /></dd>
                </dl>
                <hr>
                <div class="small text-secondary mb-2">Message</div>
                <div class="border rounded bg-light p-3" style="white-space: pre-wrap; word-break: break-word">{{ $log->message ?: 'No message recorded.' }}</div>
            </x-admin.card>

            @if ($log->error_message)
                <x-admin.card title="Delivery error">
                    <x-admin.alert type="error" :message="$log->error_message" :dismissible="false" />
                </x-admin.card>
            @endif

            <x-admin.card title="Related records" subtitle="Candidate, application and interview context">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="small text-secondary">Candidate</div>
                        @if ($log->candidate)
                            <div class="fw-semibold">
                                <a href="{{ route('admin.candidates.show', $log->candidate) }}">{{ $log->candidate->user?->name ?? $log->candidate->candidate_id }}</a>
                            </div>
                            <div class="small text-secondary">{{ $log->candidate->candidate_id }} &middot; {{ $log->candidate->user?->email }}</div>
                        @else
                            <div class="text-secondary">—</div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <div class="small text-secondary">Application</div>
                        @if ($application)
                            <div class="fw-semibold">
                                <a href="{{ route('admin.applications.show', $application) }}">{{ $application->application_id }}</a>
                            </div>
                            <div class="small text-secondary">{{ $application->job?->title ?? 'Unknown job' }}</div>
                        @else
                            <div class="text-secondary">—</div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <div class="small text-secondary">Related record</div>
                        <div>{{ filled($log->related_type) ? class_basename((string) $log->related_type).' #'.$log->related_id : '—' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-secondary">Interview</div>
                        @if ($interview)
                            <div class="fw-semibold">{{ $interview->interview_id }}</div>
                            <div class="small text-secondary">
                                {{ $interview->interview_date?->format('M j, Y') ?? '—' }}
                                @if ($interview->interview_time) &middot; {{ $interview->interview_time }} @endif
                                @if ($interview->type) &middot; {{ $interview->type->label() }} @endif
                            </div>
                            @if ($interview->location || $interview->meeting_link)
                                <div class="small text-secondary">{{ $interview->location ?: $interview->meeting_link }}</div>
                            @endif
                            @if ($interview->interviewer_name)
                                <div class="small text-secondary">Interviewer: {{ $interview->interviewer_name }}</div>
                            @endif
                            @if ($interview->notes)
                                <div class="small mt-1" style="white-space: pre-wrap">{{ $interview->notes }}</div>
                            @endif
                        @else
                            <div class="text-secondary">—</div>
                        @endif
                    </div>
                </div>
            </x-admin.card>
        </div>

        <div class="col-lg-4">
            <x-admin.card title="Delivery details">
                <dl class="row mb-0 small">
                    <dt class="col-6 text-secondary fw-medium">Recipient</dt>
                    <dd class="col-6 text-break">{{ $log->to_email }}</dd>
                    <dt class="col-6 text-secondary fw-medium">User</dt>
                    <dd class="col-6">{{ $log->user?->name ?? '—' }}</dd>
                    <dt class="col-6 text-secondary fw-medium">Sender</dt>
                    <dd class="col-6">{{ $log->sender?->name ?? '—' }}</dd>
                    <dt class="col-6 text-secondary fw-medium">Attempts</dt>
                    <dd class="col-6">{{ $log->attempts }}</dd>
                    <dt class="col-6 text-secondary fw-medium">Queued</dt>
                    <dd class="col-6">{{ $log->created_at?->format('M j, Y H:i') ?? '—' }}</dd>
                    <dt class="col-6 text-secondary fw-medium">Sent</dt>
                    <dd class="col-6">{{ $log->sent_at?->format('M j, Y H:i') ?? '—' }}</dd>
                </dl>
            </x-admin.card>

            @if (auth()->user()?->can('email_logs.send'))
                <x-admin.card title="Resend email" subtitle="Creates a new queued email; the original schedule is unchanged">
                    <form method="POST" action="{{ route('admin.email-logs.resend', $log) }}" data-confirm="Queue a resend of this email?">
                        @csrf
                        <x-admin.field
                            name="email"
                            type="email"
                            label="Recipient email"
                            :value="old('email', $log->to_email)"
                            help="Change this address to resend to someone else."
                        />
                        <x-admin.button type="submit" variant="warning" icon="bi-send" confirm="Queue a resend of this email?">Resend email</x-admin.button>
                    </form>
                </x-admin.card>
            @endif
        </div>
    </div>
@endsection
