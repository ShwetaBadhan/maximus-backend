@extends('admin.layouts.master')

@section('title', $mode === 'create' ? 'New Admin User' : 'Edit Admin User')
@section('heading', $mode === 'create' ? 'New Admin User' : 'Edit Admin User')
@section('subheading', 'Administrator identity, account status and role assignments')

@section('content')
    <form method="POST" action="{{ $mode === 'create' ? route('admin.users.store') : route('admin.users.update', $user) }}">
        @csrf
        @if ($mode === 'edit')
            @method('PUT')
        @endif

        <div class="row g-3">
            <div class="col-xl-8">
                <x-admin.card title="Account details" subtitle="Basic information for this administrator">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <x-admin.field label="Name" name="name" :value="$user->name" required />
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Email" name="email" type="email" :value="$user->email" required />
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Phone" name="phone" :value="$user->phone" />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="account_status">Status</label>
                            <select class="form-select @error('account_status') is-invalid @enderror" id="account_status" name="account_status">
                                <option value="active" @selected(old('account_status', $user->account_status?->value ?? 'active') === 'active')>Active</option>
                                <option value="suspended" @selected(old('account_status', $user->account_status?->value ?? 'active') === 'suspended')>Suspended</option>
                            </select>
                            @error('account_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold {{ $mode === 'create' ? 'required' : '' }}" for="password">Password</label>
                            <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="new-password" @if ($mode === 'create') required @endif>
                            <div class="form-text">{{ $mode === 'create' ? 'Use at least 8 characters.' : 'Leave blank to keep the current password.' }}</div>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </x-admin.card>

                <x-admin.card title="Role assignments" subtitle="Roles determine which admin areas this user can access">
                    @error('roles')<div class="text-danger small mb-3">{{ $message }}</div>@enderror
                    <div class="row g-2">
                        @forelse ($roles as $role)
                            <div class="col-md-4">
                                <div class="form-check border rounded p-2 h-100">
                                    <input class="form-check-input" id="role-{{ $loop->index }}" name="roles[]" type="checkbox" value="{{ $role }}" @checked(in_array($role, old('roles', $selectedRoles), true))>
                                    <label class="form-check-label small fw-semibold" for="role-{{ $loop->index }}">{{ $role }}</label>
                                </div>
                            </div>
                        @empty
                            <div class="col-12 small text-secondary">No roles are configured. Create a role first.</div>
                        @endforelse
                    </div>
                </x-admin.card>
            </div>

            <div class="col-xl-4">
                <x-admin.card title="Save administrator">
                    @if ($mode === 'edit')
                        <div class="small text-secondary mb-3">
                            Last login: {{ $user->last_login_at?->format('M j, Y g:i A') ?: 'Never' }}
                        </div>
                    @endif
                    <div class="d-grid gap-2">
                        <x-admin.button type="submit" icon="bi-check-lg">{{ $mode === 'create' ? 'Create administrator' : 'Save changes' }}</x-admin.button>
                        <x-admin.button :href="$mode === 'edit' ? route('admin.users.show', $user) : route('admin.users.index')" variant="outline-secondary">Cancel</x-admin.button>
                    </div>
                </x-admin.card>
            </div>
        </div>
    </form>
@endsection
