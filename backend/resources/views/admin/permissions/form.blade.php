@extends('admin.layouts.master')

@section('title', $mode === 'create' ? 'New Permission' : 'Edit Permission')
@section('heading', $mode === 'create' ? 'New Permission' : 'Edit Permission')
@section('subheading', 'Register or rename a granular access permission')

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <form method="POST" action="{{ $mode === 'create' ? route('admin.permissions.store') : route('admin.permissions.update', $permission) }}">
                @csrf
                @if ($mode === 'edit')
                    @method('PUT')
                @endif

                <x-admin.card title="Permission name" subtitle="Use lowercase letters, numbers, underscores and dot separators">
                    <x-admin.field label="Permission" name="name" :value="$permission->name" placeholder="module.action" required help="For example: jobs.publish or applications.shortlist." />
                </x-admin.card>

                <div class="d-flex gap-2">
                    <x-admin.button type="submit" icon="bi-check-lg">Save permission</x-admin.button>
                    <x-admin.button :href="route('admin.permissions.index')" variant="outline-secondary">Cancel</x-admin.button>
                </div>
            </form>
        </div>
    </div>
@endsection
