@extends('admin.layouts.master')

@section('title', 'Edit Interview '.$interview->interview_id)
@section('heading', 'Edit Interview')
@section('subheading', $interview->interview_id)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap gap-2">
            <x-admin.button :href="route('admin.interviews.show', $interview)" variant="outline-secondary" icon="bi-arrow-left">Back to interview</x-admin.button>
            <x-admin.button :href="route('admin.interviews.reschedule', $interview)" variant="outline-warning" icon="bi-calendar-event">Reschedule</x-admin.button>
            <x-admin.button :href="route('admin.interviews.history', $interview)" variant="outline-info" icon="bi-clock-history">History</x-admin.button>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            @foreach ($statuses as $status)
                @if ($status->value !== $interview->status?->value)
                    <form method="POST" action="{{ route('admin.interviews.status', $interview) }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="status" value="{{ $status->value }}">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Mark {{ $status->label() }}</button>
                    </form>
                @endif
            @endforeach
        </div>
    </div>

    <form method="POST" action="{{ route('admin.interviews.update', $interview) }}">
        @csrf
        @method('PUT')
        @include('admin.interviews._form', ['interview' => $interview, 'applications' => $applications, 'users' => $users, 'statuses' => $statuses, 'types' => $types, 'mode' => 'edit'])
    </form>

    <x-admin.card title="Quick actions" class="mt-3">
        <div class="d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.interviews.resend', $interview) }}">
                @csrf
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-send"></i> Resend invitation</button>
            </form>
            <form method="POST" action="{{ route('admin.interviews.destroy', $interview) }}" data-confirm="Delete this interview?">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash"></i> Delete interview</button>
            </form>
        </div>
    </x-admin.card>
@endsection
