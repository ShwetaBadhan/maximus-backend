@extends('admin.layouts.master')

@section('title', 'Audit Logs')
@section('heading', 'Audit Logs')
@section('subheading', 'A chronological record of administrator actions across the portal')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
            <div class="text-secondary">@yield('subheading')</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <x-admin.button href="{{ route('admin.settings.index') }}" variant="outline-secondary" icon="bi-gear">Settings</x-admin.button>
        </div>
    </div>

    <x-admin.filter action="{{ route('admin.audit-logs.index') }}" class="mb-4">
        <div class="col-md-3">
            <label class="form-label small fw-semibold" for="filter-search">Search</label>
            <input class="form-control form-control-sm" id="filter-search" name="search" placeholder="Action, description or IP" value="{{ $filters['search'] ?? '' }}">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold" for="filter-action">Action</label>
            <input class="form-control form-control-sm" id="filter-action" name="action" list="audit-actions" placeholder="e.g. settings.updated" value="{{ $filters['action'] ?? '' }}">
            <datalist id="audit-actions">
                @foreach ($actions as $action)
                    <option value="{{ $action }}"></option>
                @endforeach
            </datalist>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold" for="filter-user">User ID</label>
            <input class="form-control form-control-sm" id="filter-user" name="user_id" type="number" min="1" value="{{ $filters['user_id'] ?? '' }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold" for="filter-from">From</label>
            <input class="form-control form-control-sm" id="filter-from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}">
        </div>
        <div class="col-md-1">
            <label class="form-label small fw-semibold" for="filter-to">To</label>
            <input class="form-control form-control-sm" id="filter-to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}">
        </div>
        <div class="col-md-1 d-flex gap-2">
            <x-admin.button type="submit" size="sm" icon="bi-search">Filter</x-admin.button>
        </div>
        <div class="col-md-12">
            <x-admin.button href="{{ route('admin.audit-logs.index') }}" size="sm" variant="outline-secondary">Reset filters</x-admin.button>
        </div>
    </x-admin.filter>

    <x-admin.card title="Events" subtitle="{{ $logs->total() }} matching events">
        <x-admin.table :headers="['Action', 'Administrator', 'Record', 'IP address', 'When', '']">
            @forelse ($logs as $log)
                <tr>
                    <td>
                        <div><code class="small">{{ $log->action }}</code></div>
                        <div class="small text-secondary">{{ $log->description ?: 'No description' }}</div>
                    </td>
                    <td class="small">{{ $log->user?->name ?? 'System' }}</td>
                    <td class="small">
                        @if ($log->model_type)
                            <div>{{ class_basename((string) $log->model_type) }}</div>
                            <div class="text-secondary">#{{ $log->model_id }}</div>
                        @else
                            <span class="text-secondary">—</span>
                        @endif
                    </td>
                    <td><code class="small">{{ $log->ip_address ?: '—' }}</code></td>
                    <td class="small text-secondary">{{ $log->created_at?->format('M j, Y H:i') }}</td>
                    <td class="text-end">
                        <x-admin.button href="{{ route('admin.audit-logs.show', $log) }}" size="sm" variant="outline-secondary">Details</x-admin.button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <x-admin.empty message="No audit events match the selected filters." icon="bi-clock-history" />
                    </td>
                </tr>
            @endforelse
        </x-admin.table>
    </x-admin.card>

    <x-admin.pagination :paginator="$logs" />
@endsection
