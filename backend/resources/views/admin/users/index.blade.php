@extends('admin.layouts.master')

@section('title', 'Admin Users')
@section('heading', 'User Management')
@section('subheading', 'Manage administrator accounts, access roles and account status')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="small text-secondary">{{ number_format($users->total()) }} {{ \Illuminate\Support\Str::plural('administrator', $users->total()) }} in this view</div>
        @if (auth()->user()?->can('users.create'))
            <x-admin.button :href="route('admin.users.create')" icon="bi-person-plus">New admin</x-admin.button>
        @endif
    </div>

    <x-admin.card title="Find administrators" subtitle="Filter by name, role, status or deleted records" class="mb-4">
        <x-admin.filter :action="route('admin.users.index')">
            <div class="col-md-4">
                <label class="form-label small fw-semibold" for="filter-search">Search</label>
                <input class="form-control form-control-sm" id="filter-search" name="search" placeholder="Name, email or phone" value="{{ $filters['search'] ?? '' }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold" for="filter-role">Role</label>
                <select class="form-select form-select-sm" id="filter-role" name="role" data-searchable>
                    <option value="">All roles</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>{{ $role }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold" for="filter-status">Status</label>
                <select class="form-select form-select-sm" id="filter-status" name="status">
                    <option value="">All statuses</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                    <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>Suspended</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold" for="filter-trashed">Records</label>
                <select class="form-select form-select-sm" id="filter-trashed" name="trashed">
                    <option value="">Active records</option>
                    <option value="only" @selected(($filters['trashed'] ?? '') === 'only')>Deleted only</option>
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label small fw-semibold" for="filter-sort">Sort</label>
                <select class="form-select form-select-sm" id="filter-sort" name="sort">
                    <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Newest</option>
                    <option value="name" @selected(($filters['sort'] ?? '') === 'name')>Name</option>
                    <option value="email" @selected(($filters['sort'] ?? '') === 'email')>Email</option>
                </select>
            </div>
            <div class="col-12 d-flex gap-2">
                <x-admin.button type="submit" size="sm" icon="bi-search">Apply filters</x-admin.button>
                <x-admin.button :href="route('admin.users.index')" variant="outline-secondary" size="sm">Reset</x-admin.button>
            </div>
        </x-admin.filter>
    </x-admin.card>

    <div class="card">
        <x-admin.table :headers="['Name', 'Email', 'Roles', 'Status', 'Last login', 'Actions']">
            @forelse ($users as $user)
                <tr>
                    <td>
                        @if (auth()->user()?->can('users.view'))
                            <a class="fw-semibold text-decoration-none" href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a>
                        @else
                            <span class="fw-semibold">{{ $user->name }}</span>
                        @endif
                        <div class="small text-secondary">{{ $user->phone ?: 'No phone' }}</div>
                    </td>
                    <td class="small">{{ $user->email }}</td>
                    <td>
                        @forelse ($user->roles as $role)
                            <x-admin.badge :value="$role->name" tone="light" />
                        @empty
                            <span class="small text-secondary">No roles</span>
                        @endforelse
                    </td>
                    <td>
                        @if ($user->trashed())
                            <x-admin.badge value="Deleted" tone="danger" />
                        @else
                            <x-admin.badge :status="$user->account_status?->value" :value="ucfirst($user->account_status?->value ?: 'unknown')" />
                        @endif
                    </td>
                    <td class="small text-secondary">{{ $user->last_login_at?->diffForHumans() ?: 'Never' }}</td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            @if ($user->trashed())
                                @if (auth()->user()?->can('users.delete'))
                                    <form method="POST" action="{{ route('admin.users.restore', $user->id) }}">
                                        @csrf
                                        <x-admin.button type="submit" variant="outline-success" size="sm" icon="bi-arrow-counterclockwise">Restore</x-admin.button>
                                    </form>
                                @endif
                            @else
                                @if (auth()->user()?->can('users.view'))
                                    <x-admin.button :href="route('admin.users.show', $user)" variant="outline-secondary" size="sm">View</x-admin.button>
                                @endif
                                @if (auth()->user()?->can('users.edit'))
                                    <x-admin.button :href="route('admin.users.edit', $user)" variant="outline-primary" size="sm">Edit</x-admin.button>
                                    <form method="POST" action="{{ route('admin.users.status', $user) }}">
                                        @csrf
                                        <input name="status" type="hidden" value="{{ $user->account_status?->value === 'active' ? 'suspended' : 'active' }}">
                                        <x-admin.button type="submit" variant="outline-secondary" size="sm">{{ $user->account_status?->value === 'active' ? 'Suspend' : 'Activate' }}</x-admin.button>
                                    </form>
                                @endif
                                @if (auth()->user()?->can('users.delete'))
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-admin.button type="submit" variant="outline-danger" size="sm" :confirm="'Delete '.$user->name.'?'">Delete</x-admin.button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6"><x-admin.empty message="No administrators match the current filters." icon="bi-person-gear" /></td>
                </tr>
            @endforelse
        </x-admin.table>
    </div>

    <x-admin.pagination :paginator="$users" />
@endsection
