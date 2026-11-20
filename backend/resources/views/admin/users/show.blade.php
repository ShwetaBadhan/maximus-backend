@extends('admin.layouts.master')

@section('title', $user->name)
@section('heading', $user->name)
@section('subheading', 'Administrator profile and access summary')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div class="d-flex align-items-center gap-3">
            <span class="badge text-bg-primary rounded-circle fs-4 p-3">{{ mb_substr($user->name, 0, 1) }}</span>
            <div>
                <div class="fs-5 fw-semibold">{{ $user->name }}</div>
                <div class="small text-secondary">{{ $user->email }} · {{ $user->phone ?: 'No phone' }}</div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <x-admin.button :href="route('admin.users.index')" variant="outline-secondary">Back to users</x-admin.button>
            @if (auth()->user()?->can('users.edit'))
                <x-admin.button :href="route('admin.users.edit', $user)" icon="bi-pencil">Edit administrator</x-admin.button>
            @endif
            @if (auth()->user()?->can('users.delete'))
                <form method="POST" action="{{ route('admin.users.destroy', $user) }}">
                    @csrf
                    @method('DELETE')
                    <x-admin.button type="submit" variant="outline-danger" :confirm="'Delete '.$user->name.'?'">Delete</x-admin.button>
                </form>
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <x-admin.card title="Account details">
                <dl class="row small mb-0">
                    <dt class="col-4 text-secondary fw-medium">Status</dt>
                    <dd class="col-8"><x-admin.badge :status="$user->account_status?->value" :value="ucfirst($user->account_status?->value ?: 'unknown')" /></dd>
                    <dt class="col-4 text-secondary fw-medium">Email</dt>
                    <dd class="col-8">{{ $user->email }}</dd>
                    <dt class="col-4 text-secondary fw-medium">Phone</dt>
                    <dd class="col-8">{{ $user->phone ?: 'Not set' }}</dd>
                    <dt class="col-4 text-secondary fw-medium">Last login</dt>
                    <dd class="col-8">{{ $user->last_login_at?->format('M j, Y g:i A') ?: 'Never' }}</dd>
                    <dt class="col-4 text-secondary fw-medium">Created</dt>
                    <dd class="col-8">{{ $user->created_at?->format('M j, Y') }}</dd>
                    <dt class="col-4 text-secondary fw-medium">Deleted</dt>
                    <dd class="col-8">{{ $user->deleted_at?->format('M j, Y') ?: 'No' }}</dd>
                </dl>
            </x-admin.card>

            <x-admin.card title="Assigned roles" subtitle="Permissions are inherited from these roles">
                <div class="d-flex flex-wrap gap-2">
                    @forelse ($user->roles as $role)
                        <x-admin.badge :value="$role->name" tone="primary" />
                    @empty
                        <x-admin.empty message="This administrator has no assigned roles." icon="bi-shield" />
                    @endforelse
                </div>
            </x-admin.card>
        </div>

        <div class="col-lg-5">
            <x-admin.card title="Activity summary">
                <div class="row g-3 text-center">
                    <div class="col-6">
                        <div class="border rounded p-3">
                            <div class="fs-4 fw-bold">{{ number_format($user->jobsCreated_count ?? 0) }}</div>
                            <div class="small text-secondary">Jobs created</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border rounded p-3">
                            <div class="fs-4 fw-bold">{{ number_format($user->reviews_count ?? 0) }}</div>
                            <div class="small text-secondary">Applications reviewed</div>
                        </div>
                    </div>
                </div>
            </x-admin.card>

            @if (auth()->user()?->can('users.edit'))
                <x-admin.card title="Quick actions">
                    <form method="POST" action="{{ route('admin.users.status', $user) }}">
                        @csrf
                        <input name="status" type="hidden" value="{{ $user->account_status?->value === 'active' ? 'suspended' : 'active' }}">
                        <div class="d-grid">
                            <x-admin.button type="submit" :variant="$user->account_status?->value === 'active' ? 'outline-secondary' : 'outline-success'">
                                {{ $user->account_status?->value === 'active' ? 'Suspend this account' : 'Activate this account' }}
                            </x-admin.button>
                        </div>
                    </form>
                </x-admin.card>
            @endif
        </div>
    </div>
@endsection
