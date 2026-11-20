@extends('admin.layouts.master')

@section('title', 'Permissions')
@section('heading', 'Permissions')
@section('subheading', 'Permission registry and the catalog used to build roles')

@section('content')
    @php $moduleOptions = collect($catalog['groups'])->pluck('label', 'module')->all(); @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="small text-secondary">{{ count($permissions) }} {{ \Illuminate\Support\Str::plural('permission', count($permissions)) }} shown</div>
        @if (auth()->user()?->can('permissions.create'))
            <x-admin.button :href="route('admin.permissions.create')" icon="bi-plus-lg">New permission</x-admin.button>
        @endif
    </div>

    <x-admin.card title="Find permissions" class="mb-4">
        <x-admin.filter :action="route('admin.permissions.index')">
            <div class="col-md-5">
                <label class="form-label small fw-semibold" for="filter-search">Search</label>
                <input class="form-control form-control-sm" id="filter-search" name="search" placeholder="Name or label" value="{{ $filters['search'] ?? '' }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold" for="filter-type">Type</label>
                <select class="form-select form-select-sm" id="filter-type" name="type">
                    <option value="all" @selected(($filters['type'] ?? 'all') === 'all')>All permissions</option>
                    <option value="standard" @selected(($filters['type'] ?? '') === 'standard')>Standard</option>
                    <option value="legacy" @selected(($filters['type'] ?? '') === 'legacy')>Legacy</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold" for="filter-module">Module</label>
                <select class="form-select form-select-sm" id="filter-module" name="module" data-searchable>
                    <option value="">All modules</option>
                    @foreach ($moduleOptions as $module => $label)
                        <option value="{{ $module }}" @selected(($filters['module'] ?? '') === $module)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-2 d-flex align-items-end gap-2">
                <x-admin.button type="submit" size="sm" icon="bi-search">Filter</x-admin.button>
                <x-admin.button :href="route('admin.permissions.index')" variant="outline-secondary" size="sm">Reset</x-admin.button>
            </div>
        </x-admin.filter>
    </x-admin.card>

    <x-admin.card title="Registered permissions" subtitle="Permissions currently available to roles" class="mb-4">
        <x-admin.table :headers="['Permission', 'Label', 'Roles', 'Type', 'Actions']">
            @forelse ($permissions as $permission)
                <tr>
                    <td><code>{{ $permission['name'] }}</code></td>
                    <td>{{ $permission['label'] }}</td>
                    <td><x-admin.badge :value="(string) $permission['roles_count']" tone="light" /></td>
                    <td>
                        @if ($permission['is_legacy'])
                            <x-admin.badge value="Legacy" tone="warning" />
                        @else
                            <x-admin.badge value="Standard" tone="light" />
                        @endif
                    </td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            @if (auth()->user()?->can('permissions.edit'))
                                <x-admin.button :href="route('admin.permissions.edit', $permission['id'])" variant="outline-primary" size="sm">Edit</x-admin.button>
                            @endif
                            @if (auth()->user()?->can('permissions.delete'))
                                <form method="POST" action="{{ route('admin.permissions.destroy', $permission['id']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-admin.button type="submit" variant="outline-danger" size="sm" :confirm="'Delete '.$permission['name'].'?'">Delete</x-admin.button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5"><x-admin.empty message="No permissions match the current filters." icon="bi-key" /></td>
                </tr>
            @endforelse
        </x-admin.table>
    </x-admin.card>

    <x-admin.card title="Permission catalog" subtitle="Grouped definitions used when configuring roles">
        <div class="row g-3">
            @foreach ($catalog['groups'] as $group)
                <div class="col-lg-6">
                    <div class="border rounded h-100 p-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold">{{ $group['label'] }}</span>
                            <x-admin.badge :value="count($group['permissions']).' items'" tone="light" />
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach ($group['permissions'] as $permission)
                                <x-admin.badge :value="$permission['name']" :tone="$permission['exists'] ? 'primary' : 'secondary'" />
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if (! empty($catalog['legacy']))
            <div class="border-top mt-3 pt-3">
                <div class="fw-semibold mb-2">Legacy permissions</div>
                <div class="d-flex flex-wrap gap-1">
                    @foreach ($catalog['legacy'] as $permission)
                        <x-admin.badge :value="$permission['name']" :tone="$permission['exists'] ? 'warning' : 'secondary'" />
                    @endforeach
                </div>
            </div>
        @endif
    </x-admin.card>
@endsection
