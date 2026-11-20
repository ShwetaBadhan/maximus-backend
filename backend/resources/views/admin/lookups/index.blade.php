@extends('admin.layouts.master')

@section('title', 'Lookups')
@section('heading', 'Lookups')
@section('subheading', 'Manage the reference data used by jobs and candidate profiles')

@section('content')
    @php
        $canManage = auth()->user()?->can('jobs.edit');
        $item = $editingItem;
        $isEditing = $item !== null;
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="small text-secondary">{{ $config['label'] }} · {{ $items->count() }} {{ \Illuminate\Support\Str::plural('entry', $items->count()) }}</div>
        @if ($canManage)
            <x-admin.button :href="route('admin.lookups.index', ['type' => $type, 'create' => 1])" icon="bi-plus-lg">New entry</x-admin.button>
        @endif
    </div>

    <ul class="nav nav-pills flex-wrap gap-1 mb-3">
        @foreach ($types as $key => $option)
            <li class="nav-item">
                <a class="nav-link {{ $type === $key ? 'active' : '' }}" href="{{ route('admin.lookups.index', ['type' => $key]) }}">{{ $option['label'] }}</a>
            </li>
        @endforeach
    </ul>

    @if ($isEditing)
        <x-admin.card title="{{ $editing === 'new' ? 'New '.$config['label'].' entry' : 'Edit '.$config['label'].' entry' }}" class="mb-4">
            <form method="POST" action="{{ $editing === 'new' ? route('admin.lookups.store', $type) : route('admin.lookups.update', [$type, $item->id]) }}">
                @csrf
                @if ($editing !== 'new')
                    @method('PUT')
                @endif
                <input name="_editing" type="hidden" value="{{ $editing }}">

                <div class="row g-3">
                    <div class="col-md-4">
                        <x-admin.field label="Name" name="name" :value="$item->name" required />
                    </div>
                    <div class="col-md-4">
                        <x-admin.field label="Slug" name="slug" :value="$item->slug" placeholder="auto-generated from name" help="Leave empty to generate a slug automatically." />
                    </div>

                    @if ($config['has_industry'])
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="lookup-industry">Industry</label>
                            <select class="form-select @error('industry_id') is-invalid @enderror" id="lookup-industry" name="industry_id" data-searchable>
                                <option value="">No industry</option>
                                @foreach ($industries as $industry)
                                    <option value="{{ $industry->id }}" @selected((int) old('industry_id', $item->industry_id) === $industry->id)>{{ $industry->name }}</option>
                                @endforeach
                            </select>
                            @error('industry_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endif

                    @if ($config['has_years'])
                        <div class="col-md-2">
                            <x-admin.field label="Min years" name="min_years" type="number" min="0" :value="$item->min_years ?? 0" />
                        </div>
                        <div class="col-md-2">
                            <x-admin.field label="Max years" name="max_years" type="number" min="0" :value="$item->max_years" />
                        </div>
                    @endif

                    @if ($config['has_sort'])
                        <div class="col-md-2">
                            <x-admin.field label="Sort order" name="sort_order" type="number" min="0" :value="$item->sort_order ?? 0" />
                        </div>
                    @endif

                    @if ($config['has_active'])
                        <div class="col-md-auto d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input name="is_active" type="hidden" value="0">
                                <input class="form-check-input" id="lookup-active" name="is_active" type="checkbox" value="1" @checked((bool) old('is_active', $item->is_active ?? true))>
                                <label class="form-check-label" for="lookup-active">Active</label>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="d-flex gap-2 mt-4">
                    <x-admin.button type="submit">{{ $editing === 'new' ? 'Create entry' : 'Save changes' }}</x-admin.button>
                    <x-admin.button :href="route('admin.lookups.index', ['type' => $type])" variant="outline-secondary">Cancel</x-admin.button>
                </div>
            </form>
        </x-admin.card>
    @endif

    <x-admin.card title="{{ $config['label'] }}" subtitle="Search, edit or toggle any reference entry">
        <div class="mb-3">
            <input class="form-control form-control-sm" id="lookupSearch" type="search" placeholder="Search by name or slug" aria-label="Search lookup entries">
        </div>

        <x-admin.table :headers="array_filter(['Name', $config['has_industry'] ? 'Industry' : null, $config['has_years'] ? 'Years' : null, $config['has_active'] ? 'Status' : null, $config['has_sort'] ? 'Sort' : null, 'Actions'])">
            @forelse ($items as $entry)
                <tr class="lookup-row" data-search="{{ mb_strtolower($entry->name.' '.$entry->slug) }}">
                    <td>
                        <div class="fw-semibold">{{ $entry->name }}</div>
                        <div class="small text-secondary">{{ $entry->slug }}</div>
                    </td>
                    @if ($config['has_industry'])
                        <td class="small">{{ $entry->industry?->name ?: '—' }}</td>
                    @endif
                    @if ($config['has_years'])
                        <td class="small">
                            @if ($entry->max_years === null)
                                {{ $entry->min_years }}+ yrs
                            @elseif ($entry->max_years === $entry->min_years)
                                {{ $entry->max_years }} yrs
                            @else
                                {{ $entry->min_years }}-{{ $entry->max_years }} yrs
                            @endif
                        </td>
                    @endif
                    @if ($config['has_active'])
                        <td><x-admin.badge :status="$entry->is_active ? 'active' : 'inactive'" /></td>
                    @endif
                    @if ($config['has_sort'])
                        <td class="small">{{ $entry->sort_order }}</td>
                    @endif
                    <td>
                        @if ($canManage)
                            <div class="d-flex flex-wrap gap-1">
                                <x-admin.button :href="route('admin.lookups.index', ['type' => $type, 'edit' => $entry->id])" variant="outline-primary" size="sm">Edit</x-admin.button>
                                @if ($config['has_active'])
                                    <form method="POST" action="{{ route('admin.lookups.toggle', [$type, $entry->id]) }}">
                                        @csrf
                                        <input name="is_active" type="hidden" value="{{ $entry->is_active ? 0 : 1 }}">
                                        <x-admin.button type="submit" variant="outline-secondary" size="sm">{{ $entry->is_active ? 'Deactivate' : 'Activate' }}</x-admin.button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.lookups.destroy', [$type, $entry->id]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-admin.button type="submit" variant="outline-danger" size="sm" :confirm="'Delete '.$entry->name.'? Linked records will lose this reference.'">Delete</x-admin.button>
                                </form>
                            </div>
                        @else
                            <span class="small text-secondary">View only</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 2 + ($config['has_industry'] ? 1 : 0) + ($config['has_years'] ? 1 : 0) + ($config['has_active'] ? 1 : 0) + ($config['has_sort'] ? 1 : 0) }}">
                        <x-admin.empty message="No entries yet. Add the first one to get started." icon="bi-list-check" />
                    </td>
                </tr>
            @endforelse
        </x-admin.table>
    </x-admin.card>
@endsection

@push('scripts')
    <script>
        const lookupSearch = document.getElementById('lookupSearch');
        if (lookupSearch) {
            lookupSearch.addEventListener('input', () => {
                const term = lookupSearch.value.trim().toLowerCase();
                document.querySelectorAll('.lookup-row').forEach((row) => {
                    row.style.display = (row.dataset.search || '').includes(term) ? '' : 'none';
                });
            });
        }
    </script>
@endpush
