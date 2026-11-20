@extends('admin.layouts.master')

@section('title', $mode === 'create' ? 'New Role' : 'Edit Role')
@section('heading', $mode === 'create' ? 'New Role' : 'Edit Role')
@section('subheading', 'Role name and grouped permission assignments')

@section('content')
    @php $system = in_array($role->name, ['Super Admin', 'Recruitment Admin', 'Content Admin'], true); @endphp

    <form method="POST" action="{{ $mode === 'create' ? route('admin.roles.store') : route('admin.roles.update', $role) }}">
        @csrf
        @if ($mode === 'edit')
            @method('PUT')
        @endif

        <div class="row g-3">
            <div class="col-xl-8">
                <x-admin.card title="Role details">
                    <x-admin.field label="Role name" name="name" :value="$role->name" :disabled="$system" required help="Use a clear, descriptive name for this access group." />
                    @if ($system)
                        <input name="name" type="hidden" value="{{ $role->name }}">
                        <div class="small text-secondary">System role names cannot be changed.</div>
                    @endif
                </x-admin.card>

                @foreach ($groups as $group)
                    <x-admin.card title="{{ $group['label'] }}" subtitle="{{ count($group['permissions']).' permissions in this group' }}">
                        <div class="d-flex justify-content-end mb-2">
                            <div class="form-check small">
                                <input class="form-check-input group-toggle" id="group-{{ $group['module'] }}" type="checkbox" data-group="{{ $group['module'] }}">
                                <label class="form-check-label" for="group-{{ $group['module'] }}">Select all</label>
                            </div>
                        </div>
                        <div class="row g-2">
                            @foreach ($group['permissions'] as $permission)
                                <div class="col-md-6 col-xl-4">
                                    <div class="form-check">
                                        <input class="form-check-input permission-checkbox group-{{ $group['module'] }}" id="perm-{{ $permission['name'] }}" name="permissions[]" type="checkbox" value="{{ $permission['name'] }}" @checked(in_array($permission['name'], old('permissions', $selected), true))>
                                        <label class="form-check-label small" for="perm-{{ $permission['name'] }}">{{ $permission['label'] }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </x-admin.card>
                @endforeach
            </div>

            <div class="col-xl-4">
                <x-admin.card title="Save role" subtitle="Permissions apply immediately after saving">
                    <div class="d-grid gap-2">
                        <x-admin.button type="submit" icon="bi-check-lg">Save role</x-admin.button>
                        <x-admin.button :href="route('admin.roles.index')" variant="outline-secondary">Cancel</x-admin.button>
                    </div>
                </x-admin.card>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.group-toggle').forEach(function (toggle) {
            toggle.addEventListener('change', function () {
                document.querySelectorAll('.group-' + toggle.dataset.group).forEach(function (checkbox) {
                    checkbox.checked = toggle.checked;
                });
            });
        });
    </script>
@endpush
