@extends('admin.layouts.master')

@section('title', 'CMS / '.$sections[$section]['label'])
@section('heading', $sections[$section]['label'])
@section('subheading', $sections[$section]['description'])

@section('content')
    @php
        $canCreate = auth()->user()?->can('cms.create') || auth()->user()?->can('cms.manage');
        $canEdit = auth()->user()?->can('cms.edit') || auth()->user()?->can('cms.manage');
        $canDelete = auth()->user()?->can('cms.delete') || auth()->user()?->can('cms.manage');
        $creatable = in_array($section, ['pages', 'posts', 'faqs', 'testimonials', 'team'], true);
        
        $badgeClass = fn($status) => match(strtolower($status)) {
            'published', 'active', 'responded' => 'success',
            'draft', 'inactive', 'new' => 'warning',
            'archived', 'pending' => 'secondary',
            default => 'secondary'
        };
    @endphp

    <style>
        .pf {
            --f-blue: #1d4ed8;
            --f-blue-dark: #1e3a8a;
            --f-green: #65a30d;
            --f-ink: #0f172a;
            --f-text: #334155;
            --f-muted: #64748b;
            --f-line: #e5e9f0;
            --f-soft: #f6f8fb;
            --f-danger: #dc2626;
            color: var(--f-text);
        }
        .pf a { text-decoration: none; }
        .pf .back { display: inline-flex; align-items: center; gap: .4rem; margin-bottom: 1rem; font-size: .85rem; font-weight: 600; color: var(--f-muted); }
        .pf .back:hover { color: var(--f-blue); }

        /* Panels */
        .pf .panel { margin-bottom: 1rem; background: #fff; border: 1px solid var(--f-line); border-radius: .9rem; box-shadow: 0 1px 2px rgba(15, 23, 42, .04); }
        .pf .panel-head { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; border-bottom: 1px solid #eef1f6; }
        .pf .panel-icon { flex: none; width: 2.3rem; height: 2.3rem; display: grid; place-items: center; border-radius: .65rem; background: #e3ebff; color: var(--f-blue); font-size: 1.05rem; }
        .pf .panel-title { margin: 0; font-size: 1rem; font-weight: 700; letter-spacing: -.01em; color: var(--f-ink); }
        .pf .panel-sub { margin: .1rem 0 0; font-size: .82rem; color: var(--f-muted); }
        .pf .panel-body { padding: 1.35rem; }

        /* Nav Tabs */
        .pf .nav-tabs { display: flex; flex-wrap: wrap; gap: .35rem; padding: .5rem; background: var(--f-soft); border: 1px solid var(--f-line); border-radius: .8rem; margin-bottom: 1.5rem; }
        .pf .nav-tab { display: inline-flex; align-items: center; gap: .45rem; padding: .55rem 1rem; border-radius: .6rem; font-size: .86rem; font-weight: 600; color: var(--f-muted); transition: background-color .15s, color .15s; }
        .pf .nav-tab:hover { background: #fff; color: var(--f-ink); }
        .pf .nav-tab.active { background: #fff; color: var(--f-blue); box-shadow: 0 1px 2px rgba(15, 23, 42, .06); }

        /* Filters */
        .pf .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
        .pf .form-label { margin-bottom: .4rem; font-size: .84rem; font-weight: 600; color: var(--f-ink); }
        .pf .form-control, .pf .form-select { min-height: 2.8rem; padding: .5rem .9rem; border-radius: .7rem; border: 1px solid var(--f-line); background-color: var(--f-soft); font-size: .9rem; color: var(--f-ink); transition: border-color .15s, box-shadow .15s, background-color .15s; width: 100%; }
        .pf .form-control:focus, .pf .form-select:focus { background-color: #fff; border-color: var(--f-blue); box-shadow: 0 0 0 .25rem rgba(29, 78, 216, .14); outline: none; }
        .pf .form-check-input { width: 1.1em; height: 1.1em; margin-top: .15em; border-color: var(--f-line); }
        .pf .form-check-input:checked { background-color: var(--f-blue); border-color: var(--f-blue); }

        /* Table */
        .pf .table-wrap { overflow-x: auto; }
        .pf table { width: 100%; border-collapse: collapse; font-size: .9rem; }
        .pf thead { background: var(--f-soft); }
        .pf th { padding: .85rem 1rem; text-align: left; font-size: .78rem; font-weight: 700; color: var(--f-muted); text-transform: uppercase; letter-spacing: .03em; border-bottom: 1px solid var(--f-line); white-space: nowrap; }
        .pf td { padding: 1rem; border-bottom: 1px solid #f1f4f8; vertical-align: middle; }
        .pf tbody tr:last-child td { border-bottom: 0; }
        .pf tbody tr:hover { background: #fafbfd; }
        .pf code { padding: .15rem .45rem; border-radius: .35rem; background: var(--f-soft); font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .82rem; color: var(--f-ink); font-weight: 600; }
        .pf .text-secondary { color: var(--f-muted); font-size: .84rem; }
        .pf .text-end { text-align: right; }
        .pf .fw-semibold { font-weight: 600; color: var(--f-ink); }

        /* Badges */
        .pf .badge-x { display: inline-flex; align-items: center; gap: .3rem; padding: .2rem .55rem; border-radius: .45rem; font-size: .76rem; font-weight: 700; }
        .pf .badge-x.success { background: #ecfccb; color: #3f6212; }
        .pf .badge-x.warning { background: #fef3c7; color: #92400e; }
        .pf .badge-x.secondary { background: #f1f5f9; color: #475569; }
        .pf .badge-x.danger { background: #fee2e2; color: #991b1b; }

        /* Buttons */
        .pf .btn-primary-x, .pf .btn-ghost-x { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; height: 2.6rem; padding: 0 1.3rem; border-radius: .65rem; font-size: .9rem; font-weight: 700; transition: all .15s; border: 0; cursor: pointer; }
        .pf .btn-primary-x { background: var(--f-blue); color: #fff; box-shadow: 0 10px 20px -12px rgba(29, 78, 216, .75); }
        .pf .btn-primary-x:hover { background: var(--f-blue-dark); color: #fff; }
        .pf .btn-ghost-x { border: 1px solid var(--f-line); background: #fff; color: var(--f-text); }
        .pf .btn-ghost-x:hover { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }
        .pf .btn-sm { height: 2.2rem; padding: 0 .8rem; font-size: .82rem; }

        /* Content Grid */
        .pf .content-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1rem; }
        .pf .content-card { position: relative; display: flex; flex-direction: column; height: 100%; padding: 1.3rem; background: #fff; border: 1px solid var(--f-line); border-radius: .85rem; transition: border-color .15s, box-shadow .15s, transform .15s; }
        .pf .content-card:hover { border-color: #b7c9f5; box-shadow: 0 10px 28px -18px rgba(29, 78, 216, .35); transform: translateY(-2px); }

        /* Empty State */
        .pf .empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 3rem 1rem; text-align: center; }
        .pf .empty-state .bi { font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem; }
        .pf .empty-state .empty-title { font-size: 1rem; font-weight: 600; color: var(--f-ink); margin-bottom: .3rem; }
        .pf .empty-state .empty-sub { font-size: .88rem; color: var(--f-muted); }

        /* Pagination */
        .pf .pagination-wrap { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; padding: 1.1rem 1.35rem; border-top: 1px solid #eef1f6; background: #fcfdfe; border-radius: 0 0 .9rem .9rem; }
        .pf .pagination-info { font-size: .84rem; color: var(--f-muted); }
        .pf .pagination-links { display: flex; gap: .4rem; }
        .pf .page-link { display: inline-flex; align-items: center; justify-content: center; min-width: 2.2rem; height: 2.2rem; padding: 0 .6rem; border: 1px solid var(--f-line); border-radius: .5rem; background: #fff; font-size: .84rem; font-weight: 600; color: var(--f-text); transition: all .15s; }
        .pf .page-link:hover:not(.disabled):not(.active) { background: var(--f-soft); border-color: #d3dbe6; color: var(--f-ink); }
        .pf .page-link.active { background: var(--f-blue); border-color: var(--f-blue); color: #fff; }
        .pf .page-link.disabled { opacity: .5; cursor: not-allowed; }

        /* Modal overrides */
        .pf .modal-content { border-radius: .9rem; border: 1px solid var(--f-line); }
        .pf .modal-header { padding: 1.35rem 1.35rem 0; border-bottom: 0; }
        .pf .modal-body { padding: 1.35rem; }
        .pf .modal-footer { padding: 0 1.35rem 1.35rem; border-top: 0; }

        .pf .back:focus-visible, .pf .nav-tab:focus-visible, .pf .btn-primary-x:focus-visible, .pf .btn-ghost-x:focus-visible, .pf .page-link:focus-visible { outline: 3px solid rgba(29, 78, 216, .35); outline-offset: 2px; border-radius: .4rem; }
        @media (prefers-reduced-motion: reduce) { .pf * { transition: none !important; } }
    </style>

    <div class="pf">
        <a class="back" href="{{ route('admin.cms.index') }}"><i class="bi bi-arrow-left"></i> Back to CMS Overview</a>

        {{-- =================== Nav Tabs =================== --}}
        <nav class="nav-tabs" aria-label="CMS sections">
            <a class="nav-tab" href="{{ route('admin.cms.index') }}"><i class="bi bi-grid"></i> Overview</a>
            @foreach ($sections as $key => $meta)
                <a class="nav-tab {{ $key === $section ? 'active' : '' }}" href="{{ route('admin.cms.section', $key) }}">
                    <i class="bi {{ $meta['icon'] }}"></i> {{ $meta['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- =================== Filters & Actions =================== --}}
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
            <form method="GET" action="{{ route('admin.cms.section', $section) }}" class="flex-grow-1">
                <section class="panel" style="margin-bottom: 0;">
                    <div class="panel-body py-3">
                        <div class="filter-grid">
                            @if (in_array($section, ['pages', 'posts', 'faqs', 'enquiries']))
                                <div>
                                    <label class="form-label" for="cms-search">Search</label>
                                    <input class="form-control" id="cms-search" name="search" placeholder="{{ $section === 'faqs' ? 'Question' : 'Title, slug or description' }}" value="{{ $filters['search'] ?? '' }}">
                                </div>
                            @endif
                            @if ($section === 'pages')
                                <div>
                                    <label class="form-label" for="cms-published">Status</label>
                                    <select class="form-select" id="cms-published" name="is_published">
                                        <option value="">All statuses</option>
                                        <option value="1" @selected(($filters['is_published'] ?? '') === '1')>Published</option>
                                        <option value="0" @selected(($filters['is_published'] ?? '') === '0')>Draft</option>
                                    </select>
                                </div>
                            @elseif ($section === 'posts')
                                <div>
                                    <label class="form-label" for="cms-status">Status</label>
                                    <select class="form-select" id="cms-status" name="status">
                                        <option value="">All statuses</option>
                                        @foreach (\App\Enums\BlogPostStatus::cases() as $statusOption)
                                            <option value="{{ $statusOption->value }}" @selected(($filters['status'] ?? '') === $statusOption->value)>{{ $statusOption->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @elseif ($section === 'faqs')
                                <div>
                                    <label class="form-label" for="cms-group">Group</label>
                                    <select class="form-select" id="cms-group" name="group_name">
                                        <option value="">All groups</option>
                                        @foreach ($groups as $group)
                                            <option value="{{ $group }}" @selected(($filters['group_name'] ?? '') === $group)>{{ $group }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @elseif ($section === 'enquiries')
                                <div>
                                    <label class="form-label" for="cms-status">Status</label>
                                    <select class="form-select" id="cms-status" name="status">
                                        <option value="">All statuses</option>
                                        @foreach (\App\Enums\EnquiryStatus::cases() as $statusOption)
                                            <option value="{{ $statusOption->value }}" @selected(($filters['status'] ?? '') === $statusOption->value)>{{ $statusOption->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            @if (in_array($section, ['pages', 'posts', 'enquiries']))
                                <div>
                                    <label class="form-label" for="cms-per-page">Per page</label>
                                    <select class="form-select" id="cms-per-page" name="per_page">
                                        @foreach ([15, 25, 50, 100] as $size)
                                            <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 15) === $size)>{{ $size }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        </div>
                        <div class="d-flex gap-2 mt-3 pt-3 border-top">
                            <button class="btn-primary-x btn-sm" type="submit"><i class="bi bi-search"></i> Apply</button>
                            <a class="btn-ghost-x btn-sm" href="{{ route('admin.cms.section', $section) }}">Reset</a>
                        </div>
                    </div>
                </section>
            </form>

            @if ($canCreate && $creatable)
                <button class="btn-primary-x" data-bs-toggle="modal" data-bs-target="#cms-create">
                    <i class="bi bi-plus-lg"></i> New {{ $sections[$section]['singular'] }}
                </button>
            @endif
        </div>

        {{-- =================== PAGES =================== --}}
        @if ($section === 'pages')
            <section class="panel">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Slug</th>
                                <th>Status</th>
                                <th>Updated</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($records as $page)
                                <tr>
                                    <td class="fw-semibold">{{ $page->title }}</td>
                                    <td><code>{{ $page->slug }}</code></td>
                                    <td><span class="badge-x {{ $badgeClass($page->is_published ? 'published' : 'draft') }}">{{ $page->is_published ? 'Published' : 'Draft' }}</span></td>
                                    <td class="text-secondary">{{ $page->updated_at?->format('M j, Y') ?: '—' }}</td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-2">
                                            @if ($canEdit)
                                                <button class="btn-ghost-x btn-sm" data-bs-toggle="modal" data-bs-target="#cms-edit-{{ $page->id }}"><i class="bi bi-pencil"></i> Edit</button>
                                            @endif
                                            @if ($canDelete)
                                                <form method="POST" action="{{ route('admin.cms.destroy', ['pages', $page->id]) }}">
                                                    @csrf @method('DELETE')
                                                    <button class="btn-ghost-x btn-sm" style="color: var(--f-danger);" type="submit" onclick="return confirm('Delete page {{ $page->title }}?')"><i class="bi bi-trash"></i> Delete</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><div class="empty-state"><i class="bi bi-file-earmark-text"></i><div class="empty-title">No pages found</div><div class="empty-sub">No pages match your current filters.</div></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($records->hasPages())
                    <div class="pagination-wrap">
                        <div class="pagination-info">Showing {{ $records->firstItem() ?? 0 }} to {{ $records->lastItem() ?? 0 }} of {{ $records->total() }}</div>
                        <div class="pagination-links">
                            {{ $records->links('pagination::bootstrap-5') }}
                        </div>
                    </div>
                @endif
            </section>

            {{-- Page Create Modal --}}
            @if ($canCreate)
                <div class="modal fade" id="cms-create" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content pf">
                            <div class="modal-header"><h5 class="modal-title panel-title">New page</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <form method="POST" action="{{ route('admin.cms.store', 'pages') }}">
                                @csrf <input type="hidden" name="_editing" value="new">
                                <div class="modal-body">
                                    <div class="row g-3">
                                        <div class="col-md-6"><label class="form-label">Title <span class="text-danger">*</span></label><input class="form-control" name="title" value="{{ old('title') }}" required></div>
                                        <div class="col-md-6"><label class="form-label">Slug</label><input class="form-control" name="slug" value="{{ old('slug') }}" placeholder="auto-generated"></div>
                                        <div class="col-12"><label class="form-label">Content <span class="text-danger">*</span></label><textarea class="form-control" name="content" rows="6" required>{{ old('content') }}</textarea></div>
                                        <div class="col-md-6"><label class="form-label">Meta title</label><input class="form-control" name="meta_title" value="{{ old('meta_title') }}"></div>
                                        <div class="col-md-6"><label class="form-label">Meta description</label><textarea class="form-control" name="meta_description" rows="3">{{ old('meta_description') }}</textarea></div>
                                        <div class="col-md-6 cms-upload">
                                            <label class="form-label">OG image</label>
                                            <input type="hidden" name="og_image" value="{{ old('og_image', '') }}" data-cms-upload-target>
                                            <input class="form-control" type="file" accept="image/*" data-cms-upload>
                                            <img class="img-thumbnail mt-2 cms-upload-preview d-none" style="max-height:110px" alt="Preview">
                                            <div class="small text-secondary cms-upload-feedback mt-1"></div>
                                        </div>
                                        <div class="col-md-6 d-flex align-items-end">
                                            <div class="mb-3">
                                                <input type="hidden" name="is_published" value="0">
                                                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_published" value="1" @checked((bool) old('is_published', true))><label class="form-check-label">Published</label></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button class="btn-ghost-x" type="button" data-bs-dismiss="modal">Cancel</button>
                                    <button class="btn-primary-x" type="submit"><i class="bi bi-check-lg"></i> Create page</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Page Edit Modals --}}
            @if ($canEdit)
                @foreach ($records as $page)
                    <div class="modal fade" id="cms-edit-{{ $page->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content pf">
                                <div class="modal-header"><h5 class="modal-title panel-title">Edit page</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <form method="POST" action="{{ route('admin.cms.update', ['pages', $page->id]) }}">
                                    @csrf @method('PUT') <input type="hidden" name="_editing" value="{{ $page->id }}">
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-md-6"><label class="form-label">Title <span class="text-danger">*</span></label><input class="form-control" name="title" value="{{ old('title', $page->title) }}" required></div>
                                            <div class="col-md-6"><label class="form-label">Slug</label><input class="form-control" name="slug" value="{{ old('slug', $page->slug) }}"></div>
                                            <div class="col-12"><label class="form-label">Content <span class="text-danger">*</span></label><textarea class="form-control" name="content" rows="6" required>{{ old('content', $page->content) }}</textarea></div>
                                            <div class="col-md-6"><label class="form-label">Meta title</label><input class="form-control" name="meta_title" value="{{ old('meta_title', $page->meta_title) }}"></div>
                                            <div class="col-md-6"><label class="form-label">Meta description</label><textarea class="form-control" name="meta_description" rows="3">{{ old('meta_description', $page->meta_description) }}</textarea></div>
                                            <div class="col-md-6 cms-upload">
                                                <label class="form-label">OG image</label>
                                                <input type="hidden" name="og_image" value="{{ old('og_image', $page->og_image) }}" data-cms-upload-target>
                                                <input class="form-control" type="file" accept="image/*" data-cms-upload>
                                                <img class="img-thumbnail mt-2 cms-upload-preview {{ $page->og_image ? '' : 'd-none' }}" style="max-height:110px" src="{{ $page->og_image ? asset('storage/'.ltrim($page->og_image, '/')) : '' }}" alt="Preview">
                                                <div class="small text-secondary cms-upload-feedback mt-1"></div>
                                            </div>
                                            <div class="col-md-6 d-flex align-items-end">
                                                <div class="mb-3">
                                                    <input type="hidden" name="is_published" value="0">
                                                    <div class="form-check"><input class="form-check-input" type="checkbox" name="is_published" value="1" @checked((bool) old('is_published', $page->is_published))><label class="form-check-label">Published</label></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button class="btn-ghost-x" type="button" data-bs-dismiss="modal">Cancel</button>
                                        <button class="btn-primary-x" type="submit"><i class="bi bi-check-lg"></i> Save changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif

        {{-- =================== POSTS =================== --}}
        @elseif ($section === 'posts')
            <section class="panel">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Thumbnail</th>
                                <th>Title</th>
                                <th>Author</th>
                                <th>Status</th>
                                <th>Published</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($records as $post)
                                <tr>
                                    <td>
                                        @if ($post->featured_image)
                                            <img class="rounded" style="width:52px;height:52px;object-fit:cover" src="{{ asset('storage/'.ltrim($post->featured_image, '/')) }}" alt="">
                                        @else
                                            <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width:52px;height:52px"><i class="bi bi-image text-secondary"></i></div>
                                        @endif
                                    </td>
                                    <td><div class="fw-semibold">{{ $post->title }}</div><div class="text-secondary">{{ $post->slug }}</div></td>
                                    <td class="text-secondary">{{ $post->author?->name ?: '—' }}</td>
                                    <td><span class="badge-x {{ $badgeClass($post->status?->value) }}">{{ $post->status?->label() }}</span></td>
                                    <td class="text-secondary">{{ $post->published_at?->format('M j, Y') ?: '—' }}</td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-2">
                                            @if ($canEdit)
                                                <button class="btn-ghost-x btn-sm" data-bs-toggle="modal" data-bs-target="#cms-edit-{{ $post->id }}"><i class="bi bi-pencil"></i> Edit</button>
                                            @endif
                                            @if ($canDelete)
                                                <form method="POST" action="{{ route('admin.cms.destroy', ['posts', $post->id]) }}">
                                                    @csrf @method('DELETE')
                                                    <button class="btn-ghost-x btn-sm" style="color: var(--f-danger);" type="submit" onclick="return confirm('Delete post {{ $post->title }}?')"><i class="bi bi-trash"></i> Delete</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-journal-text"></i><div class="empty-title">No blog posts found</div><div class="empty-sub">No posts match your current filters.</div></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($records->hasPages())
                    <div class="pagination-wrap">
                        <div class="pagination-info">Showing {{ $records->firstItem() ?? 0 }} to {{ $records->lastItem() ?? 0 }} of {{ $records->total() }}</div>
                        <div class="pagination-links">{{ $records->links('pagination::bootstrap-5') }}</div>
                    </div>
                @endif
            </section>

            @if ($canCreate)
                <div class="modal fade" id="cms-create" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-xl">
                        <div class="modal-content pf">
                            <div class="modal-header"><h5 class="modal-title panel-title">New blog post</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <form method="POST" action="{{ route('admin.cms.store', 'posts') }}">
                                @csrf <input type="hidden" name="_editing" value="new">
                                <div class="modal-body">
                                    <div class="row g-3">
                                        <div class="col-md-8"><label class="form-label">Title <span class="text-danger">*</span></label><input class="form-control" name="title" value="{{ old('title') }}" required></div>
                                        <div class="col-md-4"><label class="form-label">Slug</label><input class="form-control" name="slug" value="{{ old('slug') }}" placeholder="auto-generated"></div>
                                        <div class="col-12"><label class="form-label">Excerpt</label><textarea class="form-control" name="excerpt" rows="3">{{ old('excerpt') }}</textarea></div>
                                        <div class="col-12"><label class="form-label">Body <span class="text-danger">*</span></label><textarea class="form-control" name="body" rows="8" required>{{ old('body') }}</textarea></div>
                                        <div class="col-md-6 cms-upload">
                                            <label class="form-label">Featured image</label>
                                            <input type="hidden" name="featured_image" value="{{ old('featured_image', '') }}" data-cms-upload-target>
                                            <input class="form-control" type="file" accept="image/*" data-cms-upload>
                                            <img class="img-thumbnail mt-2 cms-upload-preview d-none" style="max-height:110px" alt="Preview">
                                            <div class="small text-secondary cms-upload-feedback mt-1"></div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Status</label>
                                            <select class="form-select" name="status">
                                                <option value="draft" @selected(old('status', 'draft') === 'draft')>Draft</option>
                                                <option value="published" @selected(old('status') === 'published')>Published</option>
                                                <option value="archived" @selected(old('status') === 'archived')>Archived</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6"><label class="form-label">Meta title</label><input class="form-control" name="meta_title" value="{{ old('meta_title') }}"></div>
                                        <div class="col-md-6"><label class="form-label">Meta description</label><textarea class="form-control" name="meta_description" rows="3">{{ old('meta_description') }}</textarea></div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button class="btn-ghost-x" type="button" data-bs-dismiss="modal">Cancel</button>
                                    <button class="btn-primary-x" type="submit"><i class="bi bi-check-lg"></i> Create post</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            @if ($canEdit)
                @foreach ($records as $post)
                    <div class="modal fade" id="cms-edit-{{ $post->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-xl">
                            <div class="modal-content pf">
                                <div class="modal-header"><h5 class="modal-title panel-title">Edit blog post</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <form method="POST" action="{{ route('admin.cms.update', ['posts', $post->id]) }}">
                                    @csrf @method('PUT') <input type="hidden" name="_editing" value="{{ $post->id }}">
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-md-8"><label class="form-label">Title <span class="text-danger">*</span></label><input class="form-control" name="title" value="{{ old('title', $post->title) }}" required></div>
                                            <div class="col-md-4"><label class="form-label">Slug</label><input class="form-control" name="slug" value="{{ old('slug', $post->slug) }}"></div>
                                            <div class="col-12"><label class="form-label">Excerpt</label><textarea class="form-control" name="excerpt" rows="3">{{ old('excerpt', $post->excerpt) }}</textarea></div>
                                            <div class="col-12"><label class="form-label">Body <span class="text-danger">*</span></label><textarea class="form-control" name="body" rows="8" required>{{ old('body', $post->body) }}</textarea></div>
                                            <div class="col-md-6 cms-upload">
                                                <label class="form-label">Featured image</label>
                                                <input type="hidden" name="featured_image" value="{{ old('featured_image', $post->featured_image) }}" data-cms-upload-target>
                                                <input class="form-control" type="file" accept="image/*" data-cms-upload>
                                                <img class="img-thumbnail mt-2 cms-upload-preview {{ $post->featured_image ? '' : 'd-none' }}" style="max-height:110px" src="{{ $post->featured_image ? asset('storage/'.ltrim($post->featured_image, '/')) : '' }}" alt="Preview">
                                                <div class="small text-secondary cms-upload-feedback mt-1"></div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Status</label>
                                                <select class="form-select" name="status">
                                                    <option value="draft" @selected(old('status', $post->status?->value) === 'draft')>Draft</option>
                                                    <option value="published" @selected(old('status', $post->status?->value) === 'published')>Published</option>
                                                    <option value="archived" @selected(old('status', $post->status?->value) === 'archived')>Archived</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6"><label class="form-label">Meta title</label><input class="form-control" name="meta_title" value="{{ old('meta_title', $post->meta_title) }}"></div>
                                            <div class="col-md-6"><label class="form-label">Meta description</label><textarea class="form-control" name="meta_description" rows="3">{{ old('meta_description', $post->meta_description) }}</textarea></div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button class="btn-ghost-x" type="button" data-bs-dismiss="modal">Cancel</button>
                                        <button class="btn-primary-x" type="submit"><i class="bi bi-check-lg"></i> Save changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif

        {{-- =================== FAQS =================== --}}
        @elseif ($section === 'faqs')
            @forelse ($records->groupBy('group_name') as $group => $items)
                <section class="panel mb-3">
                    <header class="panel-head">
                        <span class="panel-icon"><i class="bi bi-question-circle"></i></span>
                        <div>
                            <h2 class="panel-title">{{ $group ?: 'General' }}</h2>
                            <p class="panel-sub">{{ $items->count() }} {{ Str::plural('entry', $items->count()) }}</p>
                        </div>
                    </header>
                    <div class="panel-body p-0">
                        @foreach ($items as $faq)
                            <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-start gap-3">
                                <div class="flex-grow-1">
                                    <div class="fw-semibold">{{ $faq->question }}</div>
                                    <div class="text-secondary mt-1">{{ Str::limit(strip_tags($faq->answer), 240) }}</div>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                        <span class="badge-x {{ $badgeClass($faq->is_active ? 'active' : 'inactive') }}">{{ $faq->is_active ? 'Active' : 'Inactive' }}</span>
                                        <span class="text-secondary">Order: {{ $faq->sort_order }}</span>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    @if ($canEdit)
                                        <button class="btn-ghost-x btn-sm" data-bs-toggle="modal" data-bs-target="#cms-edit-{{ $faq->id }}"><i class="bi bi-pencil"></i> Edit</button>
                                    @endif
                                    @if ($canDelete)
                                        <form method="POST" action="{{ route('admin.cms.destroy', ['faqs', $faq->id]) }}">
                                            @csrf @method('DELETE')
                                            <button class="btn-ghost-x btn-sm" style="color: var(--f-danger);" type="submit" onclick="return confirm('Delete this FAQ?')"><i class="bi bi-trash"></i> Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @empty
                <section class="panel"><div class="panel-body"><div class="empty-state"><i class="bi bi-question-circle"></i><div class="empty-title">No FAQs found</div></div></div></section>
            @endforelse

            @if ($canCreate)
                <div class="modal fade" id="cms-create" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content pf">
                            <div class="modal-header"><h5 class="modal-title panel-title">New FAQ</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <form method="POST" action="{{ route('admin.cms.store', 'faqs') }}">
                                @csrf <input type="hidden" name="_editing" value="new">
                                <div class="modal-body">
                                    <div class="row g-3">
                                        <div class="col-12"><label class="form-label">Question <span class="text-danger">*</span></label><input class="form-control" name="question" value="{{ old('question') }}" required></div>
                                        <div class="col-12"><label class="form-label">Answer <span class="text-danger">*</span></label><textarea class="form-control" name="answer" rows="6" required>{{ old('answer') }}</textarea></div>
                                        <div class="col-md-6"><label class="form-label">Group</label><input class="form-control" name="group_name" value="{{ old('group_name', 'general') }}" placeholder="general"></div>
                                        <div class="col-md-6"><label class="form-label">Sort order</label><input class="form-control" type="number" name="sort_order" min="0" value="{{ old('sort_order', 0) }}"></div>
                                        <div class="col-md-6 d-flex align-items-end">
                                            <div class="mb-3">
                                                <input type="hidden" name="is_active" value="0">
                                                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', true))><label class="form-check-label">Active</label></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button class="btn-ghost-x" type="button" data-bs-dismiss="modal">Cancel</button>
                                    <button class="btn-primary-x" type="submit"><i class="bi bi-check-lg"></i> Create FAQ</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            @if ($canEdit)
                @foreach ($records as $faq)
                    <div class="modal fade" id="cms-edit-{{ $faq->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content pf">
                                <div class="modal-header"><h5 class="modal-title panel-title">Edit FAQ</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <form method="POST" action="{{ route('admin.cms.update', ['faqs', $faq->id]) }}">
                                    @csrf @method('PUT') <input type="hidden" name="_editing" value="{{ $faq->id }}">
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-12"><label class="form-label">Question <span class="text-danger">*</span></label><input class="form-control" name="question" value="{{ old('question', $faq->question) }}" required></div>
                                            <div class="col-12"><label class="form-label">Answer <span class="text-danger">*</span></label><textarea class="form-control" name="answer" rows="6" required>{{ old('answer', $faq->answer) }}</textarea></div>
                                            <div class="col-md-6"><label class="form-label">Group</label><input class="form-control" name="group_name" value="{{ old('group_name', $faq->group_name) }}" placeholder="general"></div>
                                            <div class="col-md-6"><label class="form-label">Sort order</label><input class="form-control" type="number" name="sort_order" min="0" value="{{ old('sort_order', $faq->sort_order) }}"></div>
                                            <div class="col-md-6 d-flex align-items-end">
                                                <div class="mb-3">
                                                    <input type="hidden" name="is_active" value="0">
                                                    <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $faq->is_active))><label class="form-check-label">Active</label></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button class="btn-ghost-x" type="button" data-bs-dismiss="modal">Cancel</button>
                                        <button class="btn-primary-x" type="submit"><i class="bi bi-check-lg"></i> Save changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif

        {{-- =================== SECTIONS =================== --}}
        @elseif ($section === 'sections')
            <div class="content-grid">
                @forelse ($records as $item)
                    <section class="content-card">
                        <div class="d-flex justify-content-end mb-2">
                            @if ($canEdit)
                                <button class="btn-ghost-x btn-sm" data-bs-toggle="modal" data-bs-target="#cms-edit-{{ $item->id }}"><i class="bi bi-pencil"></i> Edit</button>
                            @endif
                        </div>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            @if ($item->image)
                                <img class="rounded" style="width:64px;height:64px;object-fit:cover" src="{{ asset('storage/'.ltrim($item->image, '/')) }}" alt="">
                            @else
                                <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width:64px;height:64px"><i class="bi bi-image text-secondary fs-4"></i></div>
                            @endif
                            <div>
                                <div class="fw-semibold">{{ $item->title ?: $item->section_key }}</div>
                                <div class="text-secondary">{{ $item->section_key }}</div>
                            </div>
                        </div>
                        <div class="text-secondary mb-3">{{ $item->subtitle ?: 'No subtitle' }}</div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge-x {{ $badgeClass($item->is_active ? 'active' : 'inactive') }}">{{ $item->is_active ? 'Active' : 'Inactive' }}</span>
                            <span class="text-secondary">Order: {{ $item->sort_order }}</span>
                            @if ($item->cta_label)
                                <span class="text-secondary">CTA: {{ $item->cta_label }}</span>
                            @endif
                        </div>
                    </section>
                @empty
                    <div class="col-12"><section class="panel"><div class="panel-body"><div class="empty-state"><i class="bi bi-layout-text-window"></i><div class="empty-title">No homepage sections found</div></div></div></section></div>
                @endforelse
            </div>

            @if ($canEdit)
                @foreach ($records as $item)
                    @php $contentValue = old('content', json_encode($item->content ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); @endphp
                    <div class="modal fade" id="cms-edit-{{ $item->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-xl">
                            <div class="modal-content pf">
                                <div class="modal-header"><h5 class="modal-title panel-title">Edit {{ $item->section_key }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <form method="POST" action="{{ route('admin.cms.update', ['sections', $item->id]) }}">
                                    @csrf @method('PUT') <input type="hidden" name="_editing" value="{{ $item->id }}">
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-md-6"><label class="form-label">Title</label><input class="form-control" name="title" value="{{ old('title', $item->title) }}"></div>
                                            <div class="col-md-6"><label class="form-label">Subtitle</label><input class="form-control" name="subtitle" value="{{ old('subtitle', $item->subtitle) }}"></div>
                                            <div class="col-12">
                                                <label class="form-label">Content (JSON)</label>
                                                <textarea class="form-control font-monospace" name="content" rows="6">{{ is_array($contentValue) ? json_encode($contentValue, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : $contentValue }}</textarea>
                                                @error('content')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-6 cms-upload">
                                                <label class="form-label">Image</label>
                                                <input type="hidden" name="image" value="{{ old('image', $item->image) }}" data-cms-upload-target>
                                                <input class="form-control" type="file" accept="image/*" data-cms-upload>
                                                <img class="img-thumbnail mt-2 cms-upload-preview {{ $item->image ? '' : 'd-none' }}" style="max-height:110px" src="{{ $item->image ? asset('storage/'.ltrim($item->image, '/')) : '' }}" alt="Preview">
                                                <div class="small text-secondary cms-upload-feedback mt-1"></div>
                                            </div>
                                            <div class="col-md-6"><label class="form-label">CTA label</label><input class="form-control" name="cta_label" value="{{ old('cta_label', $item->cta_label) }}"></div>
                                            <div class="col-md-6"><label class="form-label">CTA URL</label><input class="form-control" name="cta_url" value="{{ old('cta_url', $item->cta_url) }}"></div>
                                            <div class="col-md-6"><label class="form-label">Sort order</label><input class="form-control" type="number" name="sort_order" min="0" value="{{ old('sort_order', $item->sort_order) }}"></div>
                                            <div class="col-md-6 d-flex align-items-end">
                                                <div class="mb-3">
                                                    <input type="hidden" name="is_active" value="0">
                                                    <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $item->is_active))><label class="form-check-label">Active</label></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button class="btn-ghost-x" type="button" data-bs-dismiss="modal">Cancel</button>
                                        <button class="btn-primary-x" type="submit"><i class="bi bi-check-lg"></i> Save changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif

        {{-- =================== TESTIMONIALS =================== --}}
        @elseif ($section === 'testimonials')
            <div class="content-grid">
                @forelse ($records as $testimonial)
                    <section class="content-card">
                        <div class="d-flex justify-content-end mb-2">
                            @if ($canEdit)
                                <button class="btn-ghost-x btn-sm" data-bs-toggle="modal" data-bs-target="#cms-edit-{{ $testimonial->id }}"><i class="bi bi-pencil"></i> Edit</button>
                            @endif
                            @if ($canDelete)
                                <form method="POST" action="{{ route('admin.cms.destroy', ['testimonials', $testimonial->id]) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn-ghost-x btn-sm" style="color: var(--f-danger);" type="submit" onclick="return confirm('Delete this testimonial?')"><i class="bi bi-trash"></i> Delete</button>
                                </form>
                            @endif
                        </div>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            @if ($testimonial->photo)
                                <img class="rounded-circle" style="width:52px;height:52px;object-fit:cover" src="{{ asset('storage/'.ltrim($testimonial->photo, '/')) }}" alt="">
                            @else
                                <div class="rounded-circle bg-light d-flex align-items-center justify-content-center" style="width:52px;height:52px"><i class="bi bi-person text-secondary"></i></div>
                            @endif
                            <div>
                                <div class="fw-semibold">{{ $testimonial->author_name }}</div>
                                <div class="text-secondary">{{ trim(($testimonial->author_role ?: '').' '.($testimonial->company ? '· '.$testimonial->company : '')) ?: '—' }}</div>
                            </div>
                        </div>
                        <div class="mb-3" style="font-size: .9rem;">{{ $testimonial->quote }}</div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="text-warning">
                                @for ($star = 1; $star <= 5; $star++)
                                    <i class="bi {{ $star <= (int) $testimonial->rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                                @endfor
                            </span>
                            <span class="badge-x {{ $badgeClass($testimonial->is_active ? 'active' : 'inactive') }}">{{ $testimonial->is_active ? 'Active' : 'Inactive' }}</span>
                            <span class="text-secondary">Order: {{ $testimonial->sort_order }}</span>
                        </div>
                    </section>
                @empty
                    <div class="col-12"><section class="panel"><div class="panel-body"><div class="empty-state"><i class="bi bi-chat-quote"></i><div class="empty-title">No testimonials found</div></div></div></section></div>
                @endforelse
            </div>

            @if ($canCreate)
                <div class="modal fade" id="cms-create" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content pf">
                            <div class="modal-header"><h5 class="modal-title panel-title">New testimonial</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <form method="POST" action="{{ route('admin.cms.store', 'testimonials') }}">
                                @csrf <input type="hidden" name="_editing" value="new">
                                <div class="modal-body">
                                    <div class="row g-3">
                                        <div class="col-md-6"><label class="form-label">Author <span class="text-danger">*</span></label><input class="form-control" name="author_name" value="{{ old('author_name') }}" required></div>
                                        <div class="col-md-6"><label class="form-label">Role</label><input class="form-control" name="author_role" value="{{ old('author_role') }}"></div>
                                        <div class="col-md-6"><label class="form-label">Company</label><input class="form-control" name="company" value="{{ old('company') }}"></div>
                                        <div class="col-md-6">
                                            <label class="form-label">Rating</label>
                                            <select class="form-select" name="rating">
                                                @foreach([1,2,3,4,5] as $r)
                                                    <option value="{{ $r }}" @selected(old('rating', 5) == $r)>{{ $r }} star{{ $r > 1 ? 's' : '' }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12"><label class="form-label">Quote <span class="text-danger">*</span></label><textarea class="form-control" name="quote" rows="5" required>{{ old('quote') }}</textarea></div>
                                        <div class="col-md-6 cms-upload">
                                            <label class="form-label">Photo</label>
                                            <input type="hidden" name="photo" value="{{ old('photo', '') }}" data-cms-upload-target>
                                            <input class="form-control" type="file" accept="image/*" data-cms-upload>
                                            <img class="img-thumbnail mt-2 cms-upload-preview d-none" style="max-height:110px" alt="Preview">
                                            <div class="small text-secondary cms-upload-feedback mt-1"></div>
                                        </div>
                                        <div class="col-md-6"><label class="form-label">Sort order</label><input class="form-control" type="number" name="sort_order" min="0" value="{{ old('sort_order', 0) }}"></div>
                                        <div class="col-md-6 d-flex align-items-end">
                                            <div class="mb-3">
                                                <input type="hidden" name="is_active" value="0">
                                                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', true))><label class="form-check-label">Active</label></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button class="btn-ghost-x" type="button" data-bs-dismiss="modal">Cancel</button>
                                    <button class="btn-primary-x" type="submit"><i class="bi bi-check-lg"></i> Create testimonial</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            @if ($canEdit)
                @foreach ($records as $testimonial)
                    <div class="modal fade" id="cms-edit-{{ $testimonial->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content pf">
                                <div class="modal-header"><h5 class="modal-title panel-title">Edit testimonial</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <form method="POST" action="{{ route('admin.cms.update', ['testimonials', $testimonial->id]) }}">
                                    @csrf @method('PUT') <input type="hidden" name="_editing" value="{{ $testimonial->id }}">
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-md-6"><label class="form-label">Author <span class="text-danger">*</span></label><input class="form-control" name="author_name" value="{{ old('author_name', $testimonial->author_name) }}" required></div>
                                            <div class="col-md-6"><label class="form-label">Role</label><input class="form-control" name="author_role" value="{{ old('author_role', $testimonial->author_role) }}"></div>
                                            <div class="col-md-6"><label class="form-label">Company</label><input class="form-control" name="company" value="{{ old('company', $testimonial->company) }}"></div>
                                            <div class="col-md-6">
                                                <label class="form-label">Rating</label>
                                                <select class="form-select" name="rating">
                                                    @foreach([1,2,3,4,5] as $r)
                                                        <option value="{{ $r }}" @selected(old('rating', $testimonial->rating) == $r)>{{ $r }} star{{ $r > 1 ? 's' : '' }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-12"><label class="form-label">Quote <span class="text-danger">*</span></label><textarea class="form-control" name="quote" rows="5" required>{{ old('quote', $testimonial->quote) }}</textarea></div>
                                            <div class="col-md-6 cms-upload">
                                                <label class="form-label">Photo</label>
                                                <input type="hidden" name="photo" value="{{ old('photo', $testimonial->photo) }}" data-cms-upload-target>
                                                <input class="form-control" type="file" accept="image/*" data-cms-upload>
                                                <img class="img-thumbnail mt-2 cms-upload-preview {{ $testimonial->photo ? '' : 'd-none' }}" style="max-height:110px" src="{{ $testimonial->photo ? asset('storage/'.ltrim($testimonial->photo, '/')) : '' }}" alt="Preview">
                                                <div class="small text-secondary cms-upload-feedback mt-1"></div>
                                            </div>
                                            <div class="col-md-6"><label class="form-label">Sort order</label><input class="form-control" type="number" name="sort_order" min="0" value="{{ old('sort_order', $testimonial->sort_order) }}"></div>
                                            <div class="col-md-6 d-flex align-items-end">
                                                <div class="mb-3">
                                                    <input type="hidden" name="is_active" value="0">
                                                    <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $testimonial->is_active))><label class="form-check-label">Active</label></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button class="btn-ghost-x" type="button" data-bs-dismiss="modal">Cancel</button>
                                        <button class="btn-primary-x" type="submit"><i class="bi bi-check-lg"></i> Save changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif

        {{-- =================== TEAM =================== --}}
        @elseif ($section === 'team')
            <div class="content-grid">
                @forelse ($records as $member)
                    <section class="content-card">
                        <div class="d-flex justify-content-end mb-2">
                            @if ($canEdit)
                                <button class="btn-ghost-x btn-sm" data-bs-toggle="modal" data-bs-target="#cms-edit-{{ $member->id }}"><i class="bi bi-pencil"></i> Edit</button>
                            @endif
                            @if ($canDelete)
                                <form method="POST" action="{{ route('admin.cms.destroy', ['team', $member->id]) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn-ghost-x btn-sm" style="color: var(--f-danger);" type="submit" onclick="return confirm('Delete this team member?')"><i class="bi bi-trash"></i> Delete</button>
                                </form>
                            @endif
                        </div>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            @if ($member->photo)
                                <img class="rounded-circle" style="width:52px;height:52px;object-fit:cover" src="{{ asset('storage/'.ltrim($member->photo, '/')) }}" alt="">
                            @else
                                <div class="rounded-circle bg-light d-flex align-items-center justify-content-center" style="width:52px;height:52px"><i class="bi bi-person text-secondary"></i></div>
                            @endif
                            <div>
                                <div class="fw-semibold">{{ $member->name }}</div>
                                <div class="text-secondary">{{ $member->designation ?: '—' }}</div>
                            </div>
                        </div>
                        <div class="text-secondary mb-3" style="font-size: .9rem;">{{ Str::limit(strip_tags((string) $member->bio), 220) ?: 'No bio provided.' }}</div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            @if ($member->linkedin_url)
                                <a class="text-secondary" href="{{ $member->linkedin_url }}" target="_blank" rel="noopener" style="font-size: .84rem;"><i class="bi bi-linkedin"></i> LinkedIn</a>
                            @endif
                            <span class="badge-x {{ $badgeClass($member->is_active ? 'active' : 'inactive') }}">{{ $member->is_active ? 'Active' : 'Inactive' }}</span>
                            <span class="text-secondary">Order: {{ $member->sort_order }}</span>
                        </div>
                    </section>
                @empty
                    <div class="col-12"><section class="panel"><div class="panel-body"><div class="empty-state"><i class="bi bi-people"></i><div class="empty-title">No team members found</div></div></div></section></div>
                @endforelse
            </div>

            @if ($canCreate)
                <div class="modal fade" id="cms-create" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content pf">
                            <div class="modal-header"><h5 class="modal-title panel-title">New team member</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <form method="POST" action="{{ route('admin.cms.store', 'team') }}">
                                @csrf <input type="hidden" name="_editing" value="new">
                                <div class="modal-body">
                                    <div class="row g-3">
                                        <div class="col-md-6"><label class="form-label">Name <span class="text-danger">*</span></label><input class="form-control" name="name" value="{{ old('name') }}" required></div>
                                        <div class="col-md-6"><label class="form-label">Designation <span class="text-danger">*</span></label><input class="form-control" name="designation" value="{{ old('designation') }}" required></div>
                                        <div class="col-12"><label class="form-label">Bio</label><textarea class="form-control" name="bio" rows="5">{{ old('bio') }}</textarea></div>
                                        <div class="col-md-6 cms-upload">
                                            <label class="form-label">Photo</label>
                                            <input type="hidden" name="photo" value="{{ old('photo', '') }}" data-cms-upload-target>
                                            <input class="form-control" type="file" accept="image/*" data-cms-upload>
                                            <img class="img-thumbnail mt-2 cms-upload-preview d-none" style="max-height:110px" alt="Preview">
                                            <div class="small text-secondary cms-upload-feedback mt-1"></div>
                                        </div>
                                        <div class="col-md-6"><label class="form-label">LinkedIn URL</label><input class="form-control" type="url" name="linkedin_url" value="{{ old('linkedin_url') }}" placeholder="https://..."></div>
                                        <div class="col-md-6"><label class="form-label">Sort order</label><input class="form-control" type="number" name="sort_order" min="0" value="{{ old('sort_order', 0) }}"></div>
                                        <div class="col-md-6 d-flex align-items-end">
                                            <div class="mb-3">
                                                <input type="hidden" name="is_active" value="0">
                                                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', true))><label class="form-check-label">Active</label></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button class="btn-ghost-x" type="button" data-bs-dismiss="modal">Cancel</button>
                                    <button class="btn-primary-x" type="submit"><i class="bi bi-check-lg"></i> Create team member</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            @if ($canEdit)
                @foreach ($records as $member)
                    <div class="modal fade" id="cms-edit-{{ $member->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content pf">
                                <div class="modal-header"><h5 class="modal-title panel-title">Edit team member</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <form method="POST" action="{{ route('admin.cms.update', ['team', $member->id]) }}">
                                    @csrf @method('PUT') <input type="hidden" name="_editing" value="{{ $member->id }}">
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-md-6"><label class="form-label">Name <span class="text-danger">*</span></label><input class="form-control" name="name" value="{{ old('name', $member->name) }}" required></div>
                                            <div class="col-md-6"><label class="form-label">Designation <span class="text-danger">*</span></label><input class="form-control" name="designation" value="{{ old('designation', $member->designation) }}" required></div>
                                            <div class="col-12"><label class="form-label">Bio</label><textarea class="form-control" name="bio" rows="5">{{ old('bio', $member->bio) }}</textarea></div>
                                            <div class="col-md-6 cms-upload">
                                                <label class="form-label">Photo</label>
                                                <input type="hidden" name="photo" value="{{ old('photo', $member->photo) }}" data-cms-upload-target>
                                                <input class="form-control" type="file" accept="image/*" data-cms-upload>
                                                <img class="img-thumbnail mt-2 cms-upload-preview {{ $member->photo ? '' : 'd-none' }}" style="max-height:110px" src="{{ $member->photo ? asset('storage/'.ltrim($member->photo, '/')) : '' }}" alt="Preview">
                                                <div class="small text-secondary cms-upload-feedback mt-1"></div>
                                            </div>
                                            <div class="col-md-6"><label class="form-label">LinkedIn URL</label><input class="form-control" type="url" name="linkedin_url" value="{{ old('linkedin_url', $member->linkedin_url) }}" placeholder="https://..."></div>
                                            <div class="col-md-6"><label class="form-label">Sort order</label><input class="form-control" type="number" name="sort_order" min="0" value="{{ old('sort_order', $member->sort_order) }}"></div>
                                            <div class="col-md-6 d-flex align-items-end">
                                                <div class="mb-3">
                                                    <input type="hidden" name="is_active" value="0">
                                                    <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $member->is_active))><label class="form-check-label">Active</label></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button class="btn-ghost-x" type="button" data-bs-dismiss="modal">Cancel</button>
                                        <button class="btn-primary-x" type="submit"><i class="bi bi-check-lg"></i> Save changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif

        {{-- =================== ENQUIRIES =================== --}}
        @elseif ($section === 'enquiries')
            <section class="panel mb-3">
                <div class="panel-body py-3" style="background: #e3ebff; border-radius: .9rem; color: var(--f-blue-dark); font-size: .9rem;">
                    <i class="bi bi-info-circle-fill me-2"></i> Update a status inline, or open a record to read the full message.
                </div>
            </section>

            <section class="panel">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>From</th>
                                <th>Subject</th>
                                <th>Status</th>
                                <th>Received</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($records as $enquiry)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $enquiry->name }}</div>
                                        <div class="text-secondary">{{ $enquiry->email }}</div>
                                    </td>
                                    <td class="text-secondary">{{ $enquiry->subject ?: '—' }}</td>
                                    <td><span class="badge-x {{ $badgeClass($enquiry->status?->value) }}">{{ $enquiry->status?->label() }}</span></td>
                                    <td class="text-secondary">{{ $enquiry->created_at?->format('M j, Y H:i') ?: '—' }}</td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-2 align-items-center">
                                            <button class="btn-ghost-x btn-sm" data-bs-toggle="modal" data-bs-target="#cms-view-{{ $enquiry->id }}"><i class="bi bi-eye"></i> View</button>
                                            @if ($canEdit)
                                                <form method="POST" action="{{ route('admin.cms.update', ['enquiries', $enquiry->id]) }}" class="d-flex gap-2">
                                                    @csrf @method('PUT')
                                                    <select class="form-select" name="status" style="width: auto; min-height: 2.2rem; padding: .2rem 2rem .2rem .5rem; font-size: .82rem;">
                                                        @foreach (\App\Enums\EnquiryStatus::cases() as $statusOption)
                                                            <option value="{{ $statusOption->value }}" @selected($enquiry->status?->value === $statusOption->value)>{{ $statusOption->label() }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button class="btn-ghost-x btn-sm" type="submit"><i class="bi bi-check-lg"></i></button>
                                                </form>
                                            @endif
                                            @if ($canDelete)
                                                <form method="POST" action="{{ route('admin.cms.destroy', ['enquiries', $enquiry->id]) }}">
                                                    @csrf @method('DELETE')
                                                    <button class="btn-ghost-x btn-sm" style="color: var(--f-danger);" type="submit" onclick="return confirm('Delete this enquiry?')"><i class="bi bi-trash"></i></button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><div class="empty-state"><i class="bi bi-envelope"></i><div class="empty-title">No enquiries found</div></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($records->hasPages())
                    <div class="pagination-wrap">
                        <div class="pagination-info">Showing {{ $records->firstItem() ?? 0 }} to {{ $records->lastItem() ?? 0 }} of {{ $records->total() }}</div>
                        <div class="pagination-links">{{ $records->links('pagination::bootstrap-5') }}</div>
                    </div>
                @endif
            </section>

            @foreach ($records as $enquiry)
                <div class="modal fade" id="cms-view-{{ $enquiry->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content pf">
                            <div class="modal-header"><h5 class="modal-title panel-title">Enquiry from {{ $enquiry->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6"><div class="text-secondary mb-1" style="font-size:.82rem">Email</div><div>{{ $enquiry->email }}</div></div>
                                    <div class="col-md-6"><div class="text-secondary mb-1" style="font-size:.82rem">Phone</div><div>{{ $enquiry->phone ?: '—' }}</div></div>
                                    <div class="col-md-6"><div class="text-secondary mb-1" style="font-size:.82rem">Subject</div><div>{{ $enquiry->subject ?: '—' }}</div></div>
                                    <div class="col-md-6"><div class="text-secondary mb-1" style="font-size:.82rem">Received</div><div>{{ $enquiry->created_at?->format('M j, Y H:i') ?: '—' }}</div></div>
                                    <div class="col-md-6"><div class="text-secondary mb-1" style="font-size:.82rem">Status</div><div><span class="badge-x {{ $badgeClass($enquiry->status?->value) }}">{{ $enquiry->status?->label() }}</span></div></div>
                                    <div class="col-md-6"><div class="text-secondary mb-1" style="font-size:.82rem">Handled by</div><div>{{ $enquiry->handler?->name ?: '—' }}</div></div>
                                    <div class="col-12">
                                        <div class="text-secondary mb-1" style="font-size:.82rem">Message</div>
                                        <div style="background: var(--f-soft); border: 1px solid var(--f-line); border-radius: .7rem; padding: 1rem; white-space: pre-wrap;">{{ $enquiry->message }}</div>
                                    </div>
                                </div>
                                @if ($canEdit)
                                    <form method="POST" action="{{ route('admin.cms.update', ['enquiries', $enquiry->id]) }}" class="row g-2 align-items-end border-top pt-3">
                                        @csrf @method('PUT')
                                        <div class="col-md-4">
                                            <label class="form-label">Update status</label>
                                            <select class="form-select" name="status">
                                                @foreach (\App\Enums\EnquiryStatus::cases() as $statusOption)
                                                    <option value="{{ $statusOption->value }}" @selected($enquiry->status?->value === $statusOption->value)>{{ $statusOption->label() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-auto">
                                            <button class="btn-primary-x" type="submit"><i class="bi bi-check-lg"></i> Save status</button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif
    </div>

    @push('scripts')
        <script>
            (function () {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                document.querySelectorAll('[data-cms-upload]').forEach(function (input) {
                    input.addEventListener('change', async function () {
                        const file = this.files && this.files[0];
                        if (!file) return;
                        const wrapper = this.closest('.cms-upload');
                        const target = wrapper.querySelector('[data-cms-upload-target]');
                        const preview = wrapper.querySelector('.cms-upload-preview');
                        const feedback = wrapper.querySelector('.cms-upload-feedback');
                        const payloadForm = new FormData();
                        payloadForm.append('file', file);
                        feedback.textContent = 'Uploading...';
                        try {
                            const response = await fetch('{{ route('admin.cms.upload') }}', {
                                method: 'POST',
                                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                                body: payloadForm
                            });
                            const result = await response.json();
                            if (!response.ok) {
                                throw new Error(result.message || 'Upload failed.');
                            }
                            target.value = result.path;
                            if (preview) {
                                preview.src = result.url;
                                preview.classList.remove('d-none');
                            }
                            feedback.textContent = '';
                        } catch (error) {
                            feedback.textContent = error.message || 'Upload failed.';
                        }
                    });
                });

                const editing = @json($editing ?? null);
                if (editing) {
                    const modalId = editing === 'new' ? 'cms-create' : 'cms-edit-' + editing;
                    const modal = document.getElementById(modalId);
                    if (modal && window.bootstrap) {
                        window.bootstrap.Modal.getOrCreateInstance(modal).show();
                    }
                }
            })();
        </script>
    @endpush
@endsection