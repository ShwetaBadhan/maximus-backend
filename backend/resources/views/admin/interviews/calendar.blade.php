@extends('admin.layouts.master')

@section('title', 'Interview Calendar')
@section('heading', 'Interview Calendar')
@section('subheading', $month->format('F Y'))

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap gap-2">
            <x-admin.button :href="route('admin.interviews.calendar', ['month' => $prevMonth])" variant="outline-secondary" icon="bi-chevron-left">Previous</x-admin.button>
            <x-admin.button :href="route('admin.interviews.calendar', ['month' => now()->format('Y-m')])" variant="outline-secondary">Today</x-admin.button>
            <x-admin.button :href="route('admin.interviews.calendar', ['month' => $nextMonth])" variant="outline-secondary" icon="bi-chevron-right">Next</x-admin.button>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <form method="GET" action="{{ route('admin.interviews.calendar') }}" class="d-flex gap-2 align-items-center">
                <input type="month" name="month" class="form-control form-control-sm" value="{{ $month->format('Y-m') }}">
                <button type="submit" class="btn btn-sm btn-primary">Go</button>
            </form>
            <x-admin.button :href="route('admin.interviews.index')" variant="outline-secondary" icon="bi-list-ul">List view</x-admin.button>
            <x-admin.button :href="route('admin.interviews.create')" variant="primary" icon="bi-plus-lg">Schedule</x-admin.button>
        </div>
    </div>

    <x-admin.card>
        <div class="table-responsive">
            <table class="table table-bordered align-top mb-0">
                <thead>
                    <tr>
                        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dayName)
                            <th class="text-center" style="width:14.28%">{{ $dayName }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @php($cursor = $start->copy())
                    @while ($cursor <= $end)
                        <tr>
                            @for ($i = 0; $i < 7; $i++)
                                @php($dateKey = $cursor->toDateString())
                                @php($dayEvents = $grouped->get($dateKey, collect()))
                                @php($inMonth = $cursor->month === $month->month)
                                <td class="{{ $inMonth ? '' : 'bg-light text-secondary' }} {{ $cursor->isToday() ? 'border-primary' : '' }}" style="height: 140px; vertical-align: top;">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="small fw-semibold">{{ $cursor->day }}</span>
                                        @if ($dayEvents->count() > 0)
                                            <span class="badge text-bg-secondary">{{ $dayEvents->count() }}</span>
                                        @endif
                                    </div>
                                    <div class="d-grid gap-1">
                                        @foreach ($dayEvents->sortBy('time')->take(4) as $event)
                                            <div class="border rounded p-1 bg-white">
                                                <div class="small fw-semibold text-truncate" title="{{ $event['title'] }}">{{ $event['time'] }} {{ $event['interview_id'] }}</div>
                                                <div class="small text-truncate" title="{{ $event['title'] }}">{{ $event['title'] }}</div>
                                                <div class="d-flex flex-wrap gap-1 mt-1">
                                                    <x-admin.badge :status="$event['status'] ?? ''" :value="ucfirst(str_replace('_', ' ', $event['status'] ?? ''))" />
                                                    <a class="small" href="{{ route('admin.interviews.show', $event['id']) }}">Show</a>
                                                    <a class="small" href="{{ route('admin.interviews.history', $event['id']) }}">History</a>
                                                </div>
                                            </div>
                                        @endforeach
                                        @if ($dayEvents->count() > 4)
                                            <div class="small text-secondary">+{{ $dayEvents->count() - 4 }} more</div>
                                        @endif
                                    </div>
                                </td>
                                @php($cursor->addDay())
                            @endfor
                        </tr>
                    @endwhile
                </tbody>
            </table>
        </div>
    </x-admin.card>

    <x-admin.card title="Events in range" subtitle="{{ $start->format('M j, Y') }} — {{ $end->format('M j, Y') }}">
        <x-admin.table :headers="['Date', 'Time', 'Interview', 'Title', 'Type', 'Status', 'Interviewer', 'Actions']">
            @forelse (collect($events)->sortBy([['date','asc'],['time','asc']]) as $event)
                <tr>
                    <td>{{ $event['date'] }}</td>
                    <td>{{ $event['time'] }}</td>
                    <td><a href="{{ route('admin.interviews.show', $event['id']) }}">{{ $event['interview_id'] }}</a></td>
                    <td>{{ $event['title'] }}</td>
                    <td><x-admin.badge :status="$event['type'] ?? ''" :value="ucfirst(str_replace('_', ' ', $event['type'] ?? ''))" tone="info" /></td>
                    <td><x-admin.badge :status="$event['status'] ?? ''" :value="ucfirst(str_replace('_', ' ', $event['status'] ?? ''))" /></td>
                    <td class="small">{{ $event['interviewer_email'] ?? '—' }}</td>
                    <td>
                        <div class="d-flex gap-1">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.interviews.show', $event['id']) }}">Show</a>
                            <a class="btn btn-sm btn-outline-info" href="{{ route('admin.interviews.history', $event['id']) }}">History</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><x-admin.empty message="No interviews in this period." /></td></tr>
            @endforelse
        </x-admin.table>
    </x-admin.card>
@endsection
