@extends('admin.layouts.master')

@section('title', 'Roles')
@section('heading', 'Roles')
@section('subheading', 'Role definitions and permission assignments')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="small text-secondary">{{ count($roles) }} {{ \Illuminate\Support\Str::plural('role', count($roles)) }} shown. System roles cannot be deleted or renamed.</div>
        @if (auth()->user()?->can('roles.create'))
            <x-admin.button :href="route('admin.roles.create')" icon="bi-plus-lg">New role</x-admin.button>
        @endif
    </div>

    <x-admin.card title="Find roles" class="mb-4">
        <x-admin.filter :action="route('admin.roles.index')">
            <div class="col-md-4">
                <label class="form-label small fw-semibold" for="filter-search">Role name</label>
                <input class="form-control form-control-sm" id="filter-search" name="search" placeholder="Search by role name" value="{{ $filters['search'] ?? '' }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold" for="filter-type">Type</label>
                <select class="form-select form-select-sm" id="filter-type" name="type">
                    <option value="all" @selected(($filters['type'] ?? 'all') === 'all')>All roles</option>
                    <option value="system" @selected(($filters['type'] ?? '') === 'system')>System</option>
                    <option value="custom" @selected(($filters['type'] ?? '') === 'custom')>Custom</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold" for="filter-permission">Permission name</label>
                <input class="form-control form-control-sm" id="filter-permission" name="permission" placeholder="e.g. jobs.publish" value="{{ $filters['permission'] ?? '' }}">
            </div>
            <div class="col-2 d-flex align-items-end gap-2">
                <x-admin.button type="submit" size="sm" icon="bi-search">Filter</x-admin.button>
                <x-admin.button :href="route('admin.roles.index')" variant="outline-secondary" size="sm">Reset</x-admin.button>
            </div>
        </x-admin.filter>
    </x-admin.card>

    <div class="card">
        <x-admin.table :headers="['Role', 'Permissions', 'Users', 'Type', 'Actions']">
            @forelse ($roles as $role)
                <tr>
                    <td class="fw-semibold">{{ $role['name'] }}</td>
                    <td>
                        <x-admin.badge :value="(string) $role['permissions_count']" tone="light" />
                        @if (! empty($role['permissions']))
                            <div class="small text-secondary mt-1">{{ \Illuminate\Support\Str::limit(implode(', ', array_slice($role['permissions'], 0, 3)), 80) }}</div>
                        @endif
                    </td>
                    <td>{{ number_format($role['users_count']) }}</td>
                    <td>
                        @if ($role['is_system'])
                            <x-admin.badge value="System" tone="primary" />
                        @else
                            <x-admin.badge value="Custom" tone="light" />
                        @endif
                    </td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            @if (auth()->user()?->can('roles.edit'))
                                <x-admin.button :href="route('admin.roles.edit', $role['id'])" variant="outline-primary" size="sm">Edit</x-admin.button>
                            @endif
                            @if (! $role['is_system'] && auth()->user()?->can('roles.delete'))
                                <form method="POST" action="{{ route('admin.roles.destroy', $role['id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-admin.button type="submit" variant="outline-danger" size="sm" :confirm="'Delete '.$role['name'].'?'">Delete</x-admin.button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5"><x-admin.empty message="No roles match the current filters." icon="bi-shield-lock" /></td>
                </tr>
            @endforelse
        </x-admin.table>
    </div>
@endsection
