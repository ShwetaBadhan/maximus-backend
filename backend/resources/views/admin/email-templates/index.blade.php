@extends('admin.layouts.master')

@section('title', 'Email Templates')
@section('heading', 'Email Templates')
@section('subheading', 'Manage reusable subjects and message bodies for communications')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
            <div class="text-secondary">@yield('subheading')</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (auth()->user()?->can('email_templates.create') || auth()->user()?->can('email_templates.manage'))
                <x-admin.button href="{{ route('admin.email-templates.create') }}" icon="bi-plus-lg">New template</x-admin.button>
            @endif
        </div>
    </div>

    <x-admin.filter action="{{ route('admin.email-templates.index') }}" class="mb-4">
        <div class="col-md-8">
            <label class="form-label small fw-semibold" for="filter-search">Search</label>
            <input class="form-control form-control-sm" id="filter-search" name="search" placeholder="Label, key or subject" value="{{ $filters['search'] ?? '' }}">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold" for="filter-status">Status</label>
            <select class="form-select form-select-sm" id="filter-status" name="status">
                @foreach (['all' => 'All statuses', 'active' => 'Active', 'inactive' => 'Inactive'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? 'all') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <x-admin.button type="submit" size="sm" icon="bi-search">Filter</x-admin.button>
            <x-admin.button href="{{ route('admin.email-templates.index') }}" size="sm" variant="outline-secondary">Reset</x-admin.button>
        </div>
    </x-admin.filter>

    <x-admin.card title="Templates" subtitle="{{ $templates->total() }} matching templates">
        <x-admin.table :headers="['Template', 'Subject', 'Variables', 'Status', 'Updated', '']">
            @forelse ($templates as $template)
                <tr>
                    <td>
                        <div class="fw-semibold">
                            <a class="text-decoration-none" href="{{ route('admin.email-templates.show', $template) }}">{{ $template->label }}</a>
                        </div>
                        <div><code class="small">{{ $template->template_key }}</code></div>
                    </td>
                    <td class="small">{{ \Illuminate\Support\Str::limit($template->subject, 80) }}</td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            @forelse ($template->variables ?? [] as $variable)
                                <span class="badge text-bg-light border">{{ '{'.$variable.'}' }}</span>
                            @empty
                                <span class="small text-secondary">None</span>
                            @endforelse
                        </div>
                    </td>
                    <td><x-admin.badge :status="$template->is_active ? 'active' : 'inactive'" /></td>
                    <td class="small text-secondary">{{ $template->updated_at?->format('M j, Y') }}</td>
                    <td class="text-end">
                        <div class="d-flex flex-wrap justify-content-end gap-1">
                            <x-admin.button href="{{ route('admin.email-templates.show', $template) }}" size="sm" variant="outline-secondary">View</x-admin.button>
                            @if (auth()->user()?->can('email_templates.edit') || auth()->user()?->can('email_templates.manage'))
                                <x-admin.button href="{{ route('admin.email-templates.edit', $template) }}" size="sm" variant="outline-primary">Edit</x-admin.button>
                            @endif
                            @if (auth()->user()?->can('email_templates.create') || auth()->user()?->can('email_templates.manage'))
                                <form method="POST" action="{{ route('admin.email-templates.duplicate', $template) }}">
                                    @csrf
                                    <x-admin.button type="submit" size="sm" variant="outline-secondary">Duplicate</x-admin.button>
                                </form>
                            @endif
                            @if (auth()->user()?->can('email_templates.delete') || auth()->user()?->can('email_templates.manage'))
                                <form method="POST" action="{{ route('admin.email-templates.destroy', $template) }}" data-confirm="Delete this email template?">
                                    @csrf
                                    @method('DELETE')
                                    <x-admin.button type="submit" size="sm" variant="outline-danger" confirm="Delete this email template?">Delete</x-admin.button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <x-admin.empty message="No email templates match the selected filters." icon="bi-envelope-gear" />
                    </td>
                </tr>
            @endforelse
        </x-admin.table>
    </x-admin.card>

    <x-admin.pagination :paginator="$templates" />
@endsection
