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
    @endphp

    <ul class="nav nav-pills flex-wrap gap-1 mb-4">
        <li class="nav-item">
            <a class="nav-link" href="{{ route('admin.cms.index') }}"><i class="bi bi-grid"></i> Overview</a>
        </li>
        @foreach ($sections as $key => $meta)
            <li class="nav-item">
                <a class="nav-link {{ $key === $section ? 'active' : '' }}" href="{{ route('admin.cms.section', $key) }}">
                    <i class="bi {{ $meta['icon'] }}"></i> {{ $meta['label'] }}
                </a>
            </li>
        @endforeach
    </ul>

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        @if ($section === 'pages')
            <x-admin.filter :action="route('admin.cms.section', 'pages')" class="flex-grow-1">
                <div class="col-auto">
                    <label class="form-label small text-secondary mb-1" for="cms-search">Search</label>
                    <input class="form-control form-control-sm" id="cms-search" name="search" placeholder="Title or slug" value="{{ $filters['search'] ?? '' }}">
                </div>
                <div class="col-auto">
                    <label class="form-label small text-secondary mb-1" for="cms-published">Status</label>
                    <select class="form-select form-select-sm" id="cms-published" name="is_published">
                        <option value="">All statuses</option>
                        <option value="1" @selected(($filters['is_published'] ?? '') === '1')>Published</option>
                        <option value="0" @selected(($filters['is_published'] ?? '') === '0')>Draft</option>
                    </select>
                </div>
                <div class="col-auto">
                    <label class="form-label small text-secondary mb-1" for="cms-per-page">Per page</label>
                    <select class="form-select form-select-sm" id="cms-per-page" name="per_page">
                        @foreach ([15, 25, 50, 100] as $size)
                            <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 15) === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto d-flex gap-2">
                    <x-admin.button type="submit" size="sm" icon="bi-search">Filter</x-admin.button>
                    <x-admin.button :href="route('admin.cms.section', 'pages')" size="sm" variant="outline-secondary">Reset</x-admin.button>
                </div>
            </x-admin.filter>
        @elseif ($section === 'posts')
            <x-admin.filter :action="route('admin.cms.section', 'posts')" class="flex-grow-1">
                <div class="col-auto">
                    <label class="form-label small text-secondary mb-1" for="cms-search">Search</label>
                    <input class="form-control form-control-sm" id="cms-search" name="search" placeholder="Title or slug" value="{{ $filters['search'] ?? '' }}">
                </div>
                <div class="col-auto">
                    <label class="form-label small text-secondary mb-1" for="cms-status">Status</label>
                    <select class="form-select form-select-sm" id="cms-status" name="status">
                        <option value="">All statuses</option>
                        @foreach (\App\Enums\BlogPostStatus::cases() as $statusOption)
                            <option value="{{ $statusOption->value }}" @selected(($filters['status'] ?? '') === $statusOption->value)>{{ $statusOption->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <label class="form-label small text-secondary mb-1" for="cms-per-page">Per page</label>
                    <select class="form-select form-select-sm" id="cms-per-page" name="per_page">
                        @foreach ([15, 25, 50, 100] as $size)
                            <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 15) === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto d-flex gap-2">
                    <x-admin.button type="submit" size="sm" icon="bi-search">Filter</x-admin.button>
                    <x-admin.button :href="route('admin.cms.section', 'posts')" size="sm" variant="outline-secondary">Reset</x-admin.button>
                </div>
            </x-admin.filter>
        @elseif ($section === 'faqs')
            <x-admin.filter :action="route('admin.cms.section', 'faqs')" class="flex-grow-1">
                <div class="col-auto">
                    <label class="form-label small text-secondary mb-1" for="cms-search">Search</label>
                    <input class="form-control form-control-sm" id="cms-search" name="search" placeholder="Question" value="{{ $filters['search'] ?? '' }}">
                </div>
                <div class="col-auto">
                    <label class="form-label small text-secondary mb-1" for="cms-group">Group</label>
                    <select class="form-select form-select-sm" id="cms-group" name="group_name" data-searchable>
                        <option value="">All groups</option>
                        @foreach ($groups as $group)
                            <option value="{{ $group }}" @selected(($filters['group_name'] ?? '') === $group)>{{ $group }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto d-flex gap-2">
                    <x-admin.button type="submit" size="sm" icon="bi-search">Filter</x-admin.button>
                    <x-admin.button :href="route('admin.cms.section', 'faqs')" size="sm" variant="outline-secondary">Reset</x-admin.button>
                </div>
            </x-admin.filter>
        @elseif ($section === 'enquiries')
            <x-admin.filter :action="route('admin.cms.section', 'enquiries')" class="flex-grow-1">
                <div class="col-auto">
                    <label class="form-label small text-secondary mb-1" for="cms-search">Search</label>
                    <input class="form-control form-control-sm" id="cms-search" name="search" placeholder="Name, email or subject" value="{{ $filters['search'] ?? '' }}">
                </div>
                <div class="col-auto">
                    <label class="form-label small text-secondary mb-1" for="cms-status">Status</label>
                    <select class="form-select form-select-sm" id="cms-status" name="status">
                        <option value="">All statuses</option>
                        @foreach (\App\Enums\EnquiryStatus::cases() as $statusOption)
                            <option value="{{ $statusOption->value }}" @selected(($filters['status'] ?? '') === $statusOption->value)>{{ $statusOption->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <label class="form-label small text-secondary mb-1" for="cms-per-page">Per page</label>
                    <select class="form-select form-select-sm" id="cms-per-page" name="per_page">
                        @foreach ([15, 25, 50, 100] as $size)
                            <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 15) === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto d-flex gap-2">
                    <x-admin.button type="submit" size="sm" icon="bi-search">Filter</x-admin.button>
                    <x-admin.button :href="route('admin.cms.section', 'enquiries')" size="sm" variant="outline-secondary">Reset</x-admin.button>
                </div>
            </x-admin.filter>
        @else
            <x-admin.filter :action="route('admin.cms.section', $section)" class="flex-grow-1">
                <div class="col-auto">
                    <label class="form-label small text-secondary mb-1" for="cms-search">Search</label>
                    <input class="form-control form-control-sm" id="cms-search" name="search" placeholder="Search records" value="{{ $filters['search'] ?? '' }}">
                </div>
                <div class="col-auto d-flex gap-2">
                    <x-admin.button type="submit" size="sm" icon="bi-search">Filter</x-admin.button>
                    <x-admin.button :href="route('admin.cms.section', $section)" size="sm" variant="outline-secondary">Reset</x-admin.button>
                </div>
            </x-admin.filter>
        @endif

        @if ($canCreate && $creatable)
            <x-admin.button icon="bi-plus-lg" data-bs-toggle="modal" data-bs-target="#cms-create">
                New {{ $sections[$section]['singular'] }}
            </x-admin.button>
        @endif
    </div>

    @if ($section === 'pages')
        <x-admin.table :headers="['Title', 'Slug', 'Status', 'Updated', 'Actions']">
            @forelse ($records as $page)
                <tr>
                    <td class="fw-semibold">{{ $page->title }}</td>
                    <td class="small text-secondary">{{ $page->slug }}</td>
                    <td>
                        <x-admin.badge :status="$page->is_published ? 'published' : 'draft'" :value="$page->is_published ? 'Published' : 'Draft'" />
                    </td>
                    <td class="small text-secondary">{{ $page->updated_at?->format('M j, Y') ?: '—' }}</td>
                    <td class="text-end">
                        <div class="d-flex flex-wrap justify-content-end gap-1">
                            @if ($canEdit)
                                <x-admin.button size="sm" variant="outline-primary" icon="bi-pencil" data-bs-toggle="modal" data-bs-target="#cms-edit-{{ $page->id }}">Edit</x-admin.button>
                            @endif
                            @if ($canDelete)
                                <form class="d-inline" method="POST" action="{{ route('admin.cms.destroy', ['pages', $page->id]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-admin.button type="submit" size="sm" variant="outline-danger" icon="bi-trash" :confirm="'Delete page '.$page->title.'?'">Delete</x-admin.button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-admin.empty message="No pages found." icon="bi-file-earmark-text" /></td></tr>
            @endforelse
        </x-admin.table>
        <x-admin.pagination :paginator="$records" />

        @if ($canCreate)
            <x-admin.modal id="cms-create" title="New page">
                <form method="POST" action="{{ route('admin.cms.store', 'pages') }}">
                    @csrf
                    <input type="hidden" name="_editing" value="new">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <x-admin.field label="Title" name="title" :value="old('title')" required />
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Slug" name="slug" :value="old('slug')" placeholder="auto-generated from title" />
                        </div>
                        <div class="col-12">
                            <x-admin.field label="Content" name="content" type="textarea" :rows="8" :value="old('content')" required />
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Meta title" name="meta_title" :value="old('meta_title')" />
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Meta description" name="meta_description" type="textarea" :rows="3" :value="old('meta_description')" />
                        </div>
                        <div class="col-md-6 cms-upload">
                            <label class="form-label" for="page-create-og-image">OG image</label>
                            <input type="hidden" name="og_image" value="{{ old('og_image', '') }}" data-cms-upload-target>
                            <input class="form-control form-control-sm" id="page-create-og-image" type="file" accept="image/jpeg,image/png,image/svg+xml,image/webp" data-cms-upload>
                            <img class="img-thumbnail mt-2 cms-upload-preview d-none" style="max-height:110px" alt="Preview">
                            <div class="small text-secondary cms-upload-feedback mt-1"></div>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="mb-3">
                                <input type="hidden" name="is_published" value="0">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_published" id="page-create-published" value="1" @checked((bool) old('is_published', true))>
                                    <label class="form-check-label" for="page-create-published">Published</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <x-admin.button type="submit" icon="bi-check-lg">Create page</x-admin.button>
                        <x-admin.button type="button" variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
                    </div>
                </form>
            </x-admin.modal>
        @endif

        @if ($canEdit)
            @foreach ($records as $page)
                <x-admin.modal id="cms-edit-{{ $page->id }}" title="Edit page">
                    <form method="POST" action="{{ route('admin.cms.update', ['pages', $page->id]) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_editing" value="{{ $page->id }}">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <x-admin.field label="Title" name="title" :value="old('title', $page->title)" required />
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="Slug" name="slug" :value="old('slug', $page->slug)" />
                            </div>
                            <div class="col-12">
                                <x-admin.field label="Content" name="content" type="textarea" :rows="8" :value="old('content', $page->content)" required />
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="Meta title" name="meta_title" :value="old('meta_title', $page->meta_title)" />
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="Meta description" name="meta_description" type="textarea" :rows="3" :value="old('meta_description', $page->meta_description)" />
                            </div>
                            <div class="col-md-6 cms-upload">
                                <label class="form-label" for="page-edit-og-image-{{ $page->id }}">OG image</label>
                                <input type="hidden" name="og_image" value="{{ old('og_image', $page->og_image) }}" data-cms-upload-target>
                                <input class="form-control form-control-sm" id="page-edit-og-image-{{ $page->id }}" type="file" accept="image/jpeg,image/png,image/svg+xml,image/webp" data-cms-upload>
                                <img class="img-thumbnail mt-2 cms-upload-preview {{ $page->og_image ? '' : 'd-none' }}" style="max-height:110px" src="{{ $page->og_image ? asset('storage/'.ltrim($page->og_image, '/')) : '' }}" alt="Preview">
                                <div class="small text-secondary cms-upload-feedback mt-1"></div>
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="mb-3">
                                    <input type="hidden" name="is_published" value="0">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_published" id="page-edit-published-{{ $page->id }}" value="1" @checked((bool) old('is_published', $page->is_published))>
                                        <label class="form-check-label" for="page-edit-published-{{ $page->id }}">Published</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <x-admin.button type="submit" icon="bi-check-lg">Save changes</x-admin.button>
                            <x-admin.button type="button" variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
                        </div>
                    </form>
                </x-admin.modal>
            @endforeach
        @endif
    @elseif ($section === 'posts')
        <x-admin.table :headers="['Thumbnail', 'Title', 'Author', 'Status', 'Published', 'Actions']">
            @forelse ($records as $post)
                <tr>
                    <td>
                        @if ($post->featured_image)
                            <img class="rounded" style="width:52px;height:52px;object-fit:cover" src="{{ asset('storage/'.ltrim($post->featured_image, '/')) }}" alt="">
                        @else
                            <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width:52px;height:52px">
                                <i class="bi bi-image text-secondary"></i>
                            </div>
                        @endif
                    </td>
                    <td>
                        <div class="fw-semibold">{{ $post->title }}</div>
                        <div class="small text-secondary">{{ $post->slug }}</div>
                    </td>
                    <td class="small">{{ $post->author?->name ?: '—' }}</td>
                    <td><x-admin.badge :status="$post->status?->value" /></td>
                    <td class="small text-secondary">{{ $post->published_at?->format('M j, Y') ?: '—' }}</td>
                    <td class="text-end">
                        <div class="d-flex flex-wrap justify-content-end gap-1">
                            @if ($canEdit)
                                <x-admin.button size="sm" variant="outline-primary" icon="bi-pencil" data-bs-toggle="modal" data-bs-target="#cms-edit-{{ $post->id }}">Edit</x-admin.button>
                            @endif
                            @if ($canDelete)
                                <form class="d-inline" method="POST" action="{{ route('admin.cms.destroy', ['posts', $post->id]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-admin.button type="submit" size="sm" variant="outline-danger" icon="bi-trash" :confirm="'Delete post '.$post->title.'?'">Delete</x-admin.button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-admin.empty message="No blog posts found." icon="bi-journal-text" /></td></tr>
            @endforelse
        </x-admin.table>
        <x-admin.pagination :paginator="$records" />

        @if ($canCreate)
            <x-admin.modal id="cms-create" title="New blog post" size="xl">
                <form method="POST" action="{{ route('admin.cms.store', 'posts') }}">
                    @csrf
                    <input type="hidden" name="_editing" value="new">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <x-admin.field label="Title" name="title" :value="old('title')" required />
                        </div>
                        <div class="col-md-4">
                            <x-admin.field label="Slug" name="slug" :value="old('slug')" placeholder="auto-generated from title" />
                        </div>
                        <div class="col-12">
                            <x-admin.field label="Excerpt" name="excerpt" type="textarea" :rows="3" :value="old('excerpt')" />
                        </div>
                        <div class="col-12">
                            <x-admin.field label="Body" name="body" type="textarea" :rows="8" :value="old('body')" required />
                        </div>
                        <div class="col-md-6 cms-upload">
                            <label class="form-label" for="post-create-image">Featured image</label>
                            <input type="hidden" name="featured_image" value="{{ old('featured_image', '') }}" data-cms-upload-target>
                            <input class="form-control form-control-sm" id="post-create-image" type="file" accept="image/jpeg,image/png,image/svg+xml,image/webp" data-cms-upload>
                            <img class="img-thumbnail mt-2 cms-upload-preview d-none" style="max-height:110px" alt="Preview">
                            <div class="small text-secondary cms-upload-feedback mt-1"></div>
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Status" name="status" type="select" :options="['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived']" :value="old('status', 'draft')" />
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Meta title" name="meta_title" :value="old('meta_title')" />
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Meta description" name="meta_description" type="textarea" :rows="3" :value="old('meta_description')" />
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <x-admin.button type="submit" icon="bi-check-lg">Create post</x-admin.button>
                        <x-admin.button type="button" variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
                    </div>
                </form>
            </x-admin.modal>
        @endif

        @if ($canEdit)
            @foreach ($records as $post)
                <x-admin.modal id="cms-edit-{{ $post->id }}" title="Edit blog post" size="xl">
                    <form method="POST" action="{{ route('admin.cms.update', ['posts', $post->id]) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_editing" value="{{ $post->id }}">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <x-admin.field label="Title" name="title" :value="old('title', $post->title)" required />
                            </div>
                            <div class="col-md-4">
                                <x-admin.field label="Slug" name="slug" :value="old('slug', $post->slug)" />
                            </div>
                            <div class="col-12">
                                <x-admin.field label="Excerpt" name="excerpt" type="textarea" :rows="3" :value="old('excerpt', $post->excerpt)" />
                            </div>
                            <div class="col-12">
                                <x-admin.field label="Body" name="body" type="textarea" :rows="8" :value="old('body', $post->body)" required />
                            </div>
                            <div class="col-md-6 cms-upload">
                                <label class="form-label" for="post-edit-image-{{ $post->id }}">Featured image</label>
                                <input type="hidden" name="featured_image" value="{{ old('featured_image', $post->featured_image) }}" data-cms-upload-target>
                                <input class="form-control form-control-sm" id="post-edit-image-{{ $post->id }}" type="file" accept="image/jpeg,image/png,image/svg+xml,image/webp" data-cms-upload>
                                <img class="img-thumbnail mt-2 cms-upload-preview {{ $post->featured_image ? '' : 'd-none' }}" style="max-height:110px" src="{{ $post->featured_image ? asset('storage/'.ltrim($post->featured_image, '/')) : '' }}" alt="Preview">
                                <div class="small text-secondary cms-upload-feedback mt-1"></div>
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="Status" name="status" type="select" :options="['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived']" :value="old('status', $post->status?->value)" />
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="Meta title" name="meta_title" :value="old('meta_title', $post->meta_title)" />
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="Meta description" name="meta_description" type="textarea" :rows="3" :value="old('meta_description', $post->meta_description)" />
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <x-admin.button type="submit" icon="bi-check-lg">Save changes</x-admin.button>
                            <x-admin.button type="button" variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
                        </div>
                    </form>
                </x-admin.modal>
            @endforeach
        @endif
    @elseif ($section === 'faqs')
        @forelse ($records->groupBy('group_name') as $group => $items)
            <x-admin.card :title="$group ?: 'general'" :subtitle="$items->count().' '.($items->count() === 1 ? 'entry' : 'entries')" class="mb-3">
                <div class="list-group list-group-flush">
                    @foreach ($items as $faq)
                        <div class="list-group-item px-0 py-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                <div class="flex-grow-1">
                                    <div class="fw-semibold">{{ $faq->question }}</div>
                                    <div class="small text-secondary mt-1">{{ \Illuminate\Support\Str::limit(strip_tags($faq->answer), 240) }}</div>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                        <x-admin.badge :status="$faq->is_active ? 'active' : 'inactive'" />
                                        <span class="small text-secondary">Order: {{ $faq->sort_order }}</span>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-1">
                                    @if ($canEdit)
                                        <x-admin.button size="sm" variant="outline-primary" icon="bi-pencil" data-bs-toggle="modal" data-bs-target="#cms-edit-{{ $faq->id }}">Edit</x-admin.button>
                                    @endif
                                    @if ($canDelete)
                                        <form class="d-inline" method="POST" action="{{ route('admin.cms.destroy', ['faqs', $faq->id]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-admin.button type="submit" size="sm" variant="outline-danger" icon="bi-trash" confirm="Delete this FAQ?">Delete</x-admin.button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-admin.card>
        @empty
            <x-admin.card>
                <x-admin.empty message="No FAQs found." icon="bi-question-circle" />
            </x-admin.card>
        @endforelse

        @if ($canCreate)
            <x-admin.modal id="cms-create" title="New FAQ">
                <form method="POST" action="{{ route('admin.cms.store', 'faqs') }}">
                    @csrf
                    <input type="hidden" name="_editing" value="new">
                    <x-admin.field label="Question" name="question" :value="old('question')" required />
                    <x-admin.field label="Answer" name="answer" type="textarea" :rows="6" :value="old('answer')" required />
                    <x-admin.field label="Group" name="group_name" :value="old('group_name', 'general')" placeholder="general" />
                    <x-admin.field label="Sort order" name="sort_order" type="number" min="0" :value="old('sort_order', 0)" />
                    <div class="mb-3">
                        <input type="hidden" name="is_active" value="0">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" id="faq-create-active" value="1" @checked((bool) old('is_active', true))>
                            <label class="form-check-label" for="faq-create-active">Active</label>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <x-admin.button type="submit" icon="bi-check-lg">Create FAQ</x-admin.button>
                        <x-admin.button type="button" variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
                    </div>
                </form>
            </x-admin.modal>
        @endif

        @if ($canEdit)
            @foreach ($records as $faq)
                <x-admin.modal id="cms-edit-{{ $faq->id }}" title="Edit FAQ">
                    <form method="POST" action="{{ route('admin.cms.update', ['faqs', $faq->id]) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_editing" value="{{ $faq->id }}">
                        <x-admin.field label="Question" name="question" :value="old('question', $faq->question)" required />
                        <x-admin.field label="Answer" name="answer" type="textarea" :rows="6" :value="old('answer', $faq->answer)" required />
                        <x-admin.field label="Group" name="group_name" :value="old('group_name', $faq->group_name)" placeholder="general" />
                        <x-admin.field label="Sort order" name="sort_order" type="number" min="0" :value="old('sort_order', $faq->sort_order)" />
                        <div class="mb-3">
                            <input type="hidden" name="is_active" value="0">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" id="faq-edit-active-{{ $faq->id }}" value="1" @checked((bool) old('is_active', $faq->is_active))>
                                <label class="form-check-label" for="faq-edit-active-{{ $faq->id }}">Active</label>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <x-admin.button type="submit" icon="bi-check-lg">Save changes</x-admin.button>
                            <x-admin.button type="button" variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
                        </div>
                    </form>
                </x-admin.modal>
            @endforeach
        @endif
    @elseif ($section === 'sections')
        <div class="row g-3">
            @forelse ($records as $item)
                <div class="col-12">
                    <x-admin.card :title="$item->title ?: $item->section_key" :subtitle="$item->section_key">
                        <x-slot:actions>
                            @if ($canEdit)
                                <x-admin.button size="sm" variant="outline-primary" icon="bi-pencil" data-bs-toggle="modal" data-bs-target="#cms-edit-{{ $item->id }}">Edit</x-admin.button>
                            @endif
                        </x-slot:actions>
                        <div class="row g-3 align-items-center">
                            <div class="col-md-2">
                                @if ($item->image)
                                    <img class="img-thumbnail" style="max-height:90px" src="{{ asset('storage/'.ltrim($item->image, '/')) }}" alt="">
                                @else
                                    <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height:70px">
                                        <i class="bi bi-image text-secondary fs-4"></i>
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-10">
                                <div class="small text-secondary">{{ $item->subtitle ?: 'No subtitle' }}</div>
                                <div class="small text-secondary mt-1">{{ \Illuminate\Support\Str::limit((string) json_encode($item->content), 140) }}</div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                    <x-admin.badge :status="$item->is_active ? 'active' : 'inactive'" />
                                    <span class="small text-secondary">Order: {{ $item->sort_order }}</span>
                                    @if ($item->cta_label)
                                        <span class="small text-secondary">CTA: {{ $item->cta_label }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </x-admin.card>
                </div>
            @empty
                <div class="col-12">
                    <x-admin.card>
                        <x-admin.empty message="No homepage sections found." icon="bi-layout-text-window" />
                    </x-admin.card>
                </div>
            @endforelse
        </div>

        @if ($canEdit)
            @foreach ($records as $item)
                @php
                    $contentValue = old('content', json_encode($item->content ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                @endphp
                <x-admin.modal id="cms-edit-{{ $item->id }}" title="Edit {{ $item->section_key }}" size="xl">
                    <form method="POST" action="{{ route('admin.cms.update', ['sections', $item->id]) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_editing" value="{{ $item->id }}">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <x-admin.field label="Title" name="title" :value="old('title', $item->title)" />
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="Subtitle" name="subtitle" :value="old('subtitle', $item->subtitle)" />
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="section-content-{{ $item->id }}">Content (JSON)</label>
                                <textarea class="form-control font-monospace" id="section-content-{{ $item->id }}" name="content" rows="6">{{ is_array($contentValue) ? json_encode($contentValue, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : $contentValue }}</textarea>
                                @error('content')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 cms-upload">
                                <label class="form-label" for="section-image-{{ $item->id }}">Image</label>
                                <input type="hidden" name="image" value="{{ old('image', $item->image) }}" data-cms-upload-target>
                                <input class="form-control form-control-sm" id="section-image-{{ $item->id }}" type="file" accept="image/jpeg,image/png,image/svg+xml,image/webp" data-cms-upload>
                                <img class="img-thumbnail mt-2 cms-upload-preview {{ $item->image ? '' : 'd-none' }}" style="max-height:110px" src="{{ $item->image ? asset('storage/'.ltrim($item->image, '/')) : '' }}" alt="Preview">
                                <div class="small text-secondary cms-upload-feedback mt-1"></div>
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="CTA label" name="cta_label" :value="old('cta_label', $item->cta_label)" />
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="CTA URL" name="cta_url" :value="old('cta_url', $item->cta_url)" />
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="Sort order" name="sort_order" type="number" min="0" :value="old('sort_order', $item->sort_order)" />
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="mb-3">
                                    <input type="hidden" name="is_active" value="0">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="section-active-{{ $item->id }}" value="1" @checked((bool) old('is_active', $item->is_active))>
                                        <label class="form-check-label" for="section-active-{{ $item->id }}">Active</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <x-admin.button type="submit" icon="bi-check-lg">Save changes</x-admin.button>
                            <x-admin.button type="button" variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
                        </div>
                    </form>
                </x-admin.modal>
            @endforeach
        @endif
    @elseif ($section === 'testimonials')
        <div class="row g-3">
            @forelse ($records as $testimonial)
                <div class="col-md-6 col-xl-4">
                    <x-admin.card class="h-100">
                        <x-slot:actions>
                            <div class="d-flex gap-1">
                                @if ($canEdit)
                                    <x-admin.button size="sm" variant="outline-primary" icon="bi-pencil" data-bs-toggle="modal" data-bs-target="#cms-edit-{{ $testimonial->id }}">Edit</x-admin.button>
                                @endif
                                @if ($canDelete)
                                    <form class="d-inline" method="POST" action="{{ route('admin.cms.destroy', ['testimonials', $testimonial->id]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-admin.button type="submit" size="sm" variant="outline-danger" icon="bi-trash" confirm="Delete this testimonial?">Delete</x-admin.button>
                                    </form>
                                @endif
                            </div>
                        </x-slot:actions>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            @if ($testimonial->photo)
                                <img class="rounded-circle" style="width:52px;height:52px;object-fit:cover" src="{{ asset('storage/'.ltrim($testimonial->photo, '/')) }}" alt="">
                            @else
                                <div class="rounded-circle bg-light d-flex align-items-center justify-content-center" style="width:52px;height:52px">
                                    <i class="bi bi-person text-secondary"></i>
                                </div>
                            @endif
                            <div>
                                <div class="fw-semibold">{{ $testimonial->author_name }}</div>
                                <div class="small text-secondary">{{ trim(($testimonial->author_role ?: '').' '.($testimonial->company ? '· '.$testimonial->company : '')) ?: '—' }}</div>
                            </div>
                        </div>
                        <div class="small mb-3">{{ $testimonial->quote }}</div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="text-warning small">
                                @for ($star = 1; $star <= 5; $star++)
                                    <i class="bi {{ $star <= (int) $testimonial->rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                                @endfor
                            </span>
                            <x-admin.badge :status="$testimonial->is_active ? 'active' : 'inactive'" />
                            <span class="small text-secondary">Order: {{ $testimonial->sort_order }}</span>
                        </div>
                    </x-admin.card>
                </div>
            @empty
                <div class="col-12">
                    <x-admin.card>
                        <x-admin.empty message="No testimonials found." icon="bi-chat-quote" />
                    </x-admin.card>
                </div>
            @endforelse
        </div>

        @if ($canCreate)
            <x-admin.modal id="cms-create" title="New testimonial">
                <form method="POST" action="{{ route('admin.cms.store', 'testimonials') }}">
                    @csrf
                    <input type="hidden" name="_editing" value="new">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <x-admin.field label="Author" name="author_name" :value="old('author_name')" required />
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Role" name="author_role" :value="old('author_role')" />
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Company" name="company" :value="old('company')" />
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Rating" name="rating" type="select" :options="[1 => '1 star', 2 => '2 stars', 3 => '3 stars', 4 => '4 stars', 5 => '5 stars']" :value="old('rating', 5)" />
                        </div>
                        <div class="col-12">
                            <x-admin.field label="Quote" name="quote" type="textarea" :rows="5" :value="old('quote')" required />
                        </div>
                        <div class="col-md-6 cms-upload">
                            <label class="form-label" for="testimonial-create-photo">Photo</label>
                            <input type="hidden" name="photo" value="{{ old('photo', '') }}" data-cms-upload-target>
                            <input class="form-control form-control-sm" id="testimonial-create-photo" type="file" accept="image/jpeg,image/png,image/svg+xml,image/webp" data-cms-upload>
                            <img class="img-thumbnail mt-2 cms-upload-preview d-none" style="max-height:110px" alt="Preview">
                            <div class="small text-secondary cms-upload-feedback mt-1"></div>
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Sort order" name="sort_order" type="number" min="0" :value="old('sort_order', 0)" />
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="mb-3">
                                <input type="hidden" name="is_active" value="0">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="testimonial-create-active" value="1" @checked((bool) old('is_active', true))>
                                    <label class="form-check-label" for="testimonial-create-active">Active</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <x-admin.button type="submit" icon="bi-check-lg">Create testimonial</x-admin.button>
                        <x-admin.button type="button" variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
                    </div>
                </form>
            </x-admin.modal>
        @endif

        @if ($canEdit)
            @foreach ($records as $testimonial)
                <x-admin.modal id="cms-edit-{{ $testimonial->id }}" title="Edit testimonial">
                    <form method="POST" action="{{ route('admin.cms.update', ['testimonials', $testimonial->id]) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_editing" value="{{ $testimonial->id }}">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <x-admin.field label="Author" name="author_name" :value="old('author_name', $testimonial->author_name)" required />
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="Role" name="author_role" :value="old('author_role', $testimonial->author_role)" />
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="Company" name="company" :value="old('company', $testimonial->company)" />
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="Rating" name="rating" type="select" :options="[1 => '1 star', 2 => '2 stars', 3 => '3 stars', 4 => '4 stars', 5 => '5 stars']" :value="old('rating', $testimonial->rating)" />
                            </div>
                            <div class="col-12">
                                <x-admin.field label="Quote" name="quote" type="textarea" :rows="5" :value="old('quote', $testimonial->quote)" required />
                            </div>
                            <div class="col-md-6 cms-upload">
                                <label class="form-label" for="testimonial-edit-photo-{{ $testimonial->id }}">Photo</label>
                                <input type="hidden" name="photo" value="{{ old('photo', $testimonial->photo) }}" data-cms-upload-target>
                                <input class="form-control form-control-sm" id="testimonial-edit-photo-{{ $testimonial->id }}" type="file" accept="image/jpeg,image/png,image/svg+xml,image/webp" data-cms-upload>
                                <img class="img-thumbnail mt-2 cms-upload-preview {{ $testimonial->photo ? '' : 'd-none' }}" style="max-height:110px" src="{{ $testimonial->photo ? asset('storage/'.ltrim($testimonial->photo, '/')) : '' }}" alt="Preview">
                                <div class="small text-secondary cms-upload-feedback mt-1"></div>
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="Sort order" name="sort_order" type="number" min="0" :value="old('sort_order', $testimonial->sort_order)" />
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="mb-3">
                                    <input type="hidden" name="is_active" value="0">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="testimonial-edit-active-{{ $testimonial->id }}" value="1" @checked((bool) old('is_active', $testimonial->is_active))>
                                        <label class="form-check-label" for="testimonial-edit-active-{{ $testimonial->id }}">Active</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <x-admin.button type="submit" icon="bi-check-lg">Save changes</x-admin.button>
                            <x-admin.button type="button" variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
                        </div>
                    </form>
                </x-admin.modal>
            @endforeach
        @endif
    @elseif ($section === 'team')
        <div class="row g-3">
            @forelse ($records as $member)
                <div class="col-md-6 col-xl-4">
                    <x-admin.card class="h-100">
                        <x-slot:actions>
                            <div class="d-flex gap-1">
                                @if ($canEdit)
                                    <x-admin.button size="sm" variant="outline-primary" icon="bi-pencil" data-bs-toggle="modal" data-bs-target="#cms-edit-{{ $member->id }}">Edit</x-admin.button>
                                @endif
                                @if ($canDelete)
                                    <form class="d-inline" method="POST" action="{{ route('admin.cms.destroy', ['team', $member->id]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-admin.button type="submit" size="sm" variant="outline-danger" icon="bi-trash" confirm="Delete this team member?">Delete</x-admin.button>
                                    </form>
                                @endif
                            </div>
                        </x-slot:actions>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            @if ($member->photo)
                                <img class="rounded-circle" style="width:52px;height:52px;object-fit:cover" src="{{ asset('storage/'.ltrim($member->photo, '/')) }}" alt="">
                            @else
                                <div class="rounded-circle bg-light d-flex align-items-center justify-content-center" style="width:52px;height:52px">
                                    <i class="bi bi-person text-secondary"></i>
                                </div>
                            @endif
                            <div>
                                <div class="fw-semibold">{{ $member->name }}</div>
                                <div class="small text-secondary">{{ $member->designation ?: '—' }}</div>
                            </div>
                        </div>
                        <div class="small text-secondary mb-3">{{ \Illuminate\Support\Str::limit(strip_tags((string) $member->bio), 220) ?: 'No bio provided.' }}</div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            @if ($member->linkedin_url)
                                <a class="small" href="{{ $member->linkedin_url }}" target="_blank" rel="noopener"><i class="bi bi-linkedin"></i> LinkedIn</a>
                            @endif
                            <x-admin.badge :status="$member->is_active ? 'active' : 'inactive'" />
                            <span class="small text-secondary">Order: {{ $member->sort_order }}</span>
                        </div>
                    </x-admin.card>
                </div>
            @empty
                <div class="col-12">
                    <x-admin.card>
                        <x-admin.empty message="No team members found." icon="bi-people" />
                    </x-admin.card>
                </div>
            @endforelse
        </div>

        @if ($canCreate)
            <x-admin.modal id="cms-create" title="New team member">
                <form method="POST" action="{{ route('admin.cms.store', 'team') }}">
                    @csrf
                    <input type="hidden" name="_editing" value="new">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <x-admin.field label="Name" name="name" :value="old('name')" required />
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Designation" name="designation" :value="old('designation')" required />
                        </div>
                        <div class="col-12">
                            <x-admin.field label="Bio" name="bio" type="textarea" :rows="5" :value="old('bio')" />
                        </div>
                        <div class="col-md-6 cms-upload">
                            <label class="form-label" for="team-create-photo">Photo</label>
                            <input type="hidden" name="photo" value="{{ old('photo', '') }}" data-cms-upload-target>
                            <input class="form-control form-control-sm" id="team-create-photo" type="file" accept="image/jpeg,image/png,image/svg+xml,image/webp" data-cms-upload>
                            <img class="img-thumbnail mt-2 cms-upload-preview d-none" style="max-height:110px" alt="Preview">
                            <div class="small text-secondary cms-upload-feedback mt-1"></div>
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="LinkedIn URL" name="linkedin_url" type="url" :value="old('linkedin_url')" placeholder="https://..." />
                        </div>
                        <div class="col-md-6">
                            <x-admin.field label="Sort order" name="sort_order" type="number" min="0" :value="old('sort_order', 0)" />
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="mb-3">
                                <input type="hidden" name="is_active" value="0">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="team-create-active" value="1" @checked((bool) old('is_active', true))>
                                    <label class="form-check-label" for="team-create-active">Active</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <x-admin.button type="submit" icon="bi-check-lg">Create team member</x-admin.button>
                        <x-admin.button type="button" variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
                    </div>
                </form>
            </x-admin.modal>
        @endif

        @if ($canEdit)
            @foreach ($records as $member)
                <x-admin.modal id="cms-edit-{{ $member->id }}" title="Edit team member">
                    <form method="POST" action="{{ route('admin.cms.update', ['team', $member->id]) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_editing" value="{{ $member->id }}">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <x-admin.field label="Name" name="name" :value="old('name', $member->name)" required />
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="Designation" name="designation" :value="old('designation', $member->designation)" required />
                            </div>
                            <div class="col-12">
                                <x-admin.field label="Bio" name="bio" type="textarea" :rows="5" :value="old('bio', $member->bio)" />
                            </div>
                            <div class="col-md-6 cms-upload">
                                <label class="form-label" for="team-edit-photo-{{ $member->id }}">Photo</label>
                                <input type="hidden" name="photo" value="{{ old('photo', $member->photo) }}" data-cms-upload-target>
                                <input class="form-control form-control-sm" id="team-edit-photo-{{ $member->id }}" type="file" accept="image/jpeg,image/png,image/svg+xml,image/webp" data-cms-upload>
                                <img class="img-thumbnail mt-2 cms-upload-preview {{ $member->photo ? '' : 'd-none' }}" style="max-height:110px" src="{{ $member->photo ? asset('storage/'.ltrim($member->photo, '/')) : '' }}" alt="Preview">
                                <div class="small text-secondary cms-upload-feedback mt-1"></div>
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="LinkedIn URL" name="linkedin_url" type="url" :value="old('linkedin_url', $member->linkedin_url)" placeholder="https://..." />
                            </div>
                            <div class="col-md-6">
                                <x-admin.field label="Sort order" name="sort_order" type="number" min="0" :value="old('sort_order', $member->sort_order)" />
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="mb-3">
                                    <input type="hidden" name="is_active" value="0">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="team-edit-active-{{ $member->id }}" value="1" @checked((bool) old('is_active', $member->is_active))>
                                        <label class="form-check-label" for="team-edit-active-{{ $member->id }}">Active</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <x-admin.button type="submit" icon="bi-check-lg">Save changes</x-admin.button>
                            <x-admin.button type="button" variant="outline-secondary" data-bs-dismiss="modal">Cancel</x-admin.button>
                        </div>
                    </form>
                </x-admin.modal>
            @endforeach
        @endif
    @elseif ($section === 'enquiries')
        <x-admin.alert type="info" message="Update a status inline, or open a record to read the full message." />

        <x-admin.table :headers="['From', 'Subject', 'Status', 'Received', 'Actions']">
            @forelse ($records as $enquiry)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $enquiry->name }}</div>
                        <div class="small text-secondary">{{ $enquiry->email }}</div>
                    </td>
                    <td class="small">{{ $enquiry->subject ?: '—' }}</td>
                    <td>
                        <x-admin.badge
                            :value="$enquiry->status?->label()"
                            :tone="$enquiry->status?->value === 'responded' ? 'success' : ($enquiry->status?->value === 'new' ? 'warning' : 'secondary')"
                        />
                    </td>
                    <td class="small text-secondary">{{ $enquiry->created_at?->format('M j, Y H:i') ?: '—' }}</td>
                    <td class="text-end">
                        <div class="d-flex flex-wrap justify-content-end align-items-start gap-1">
                            <x-admin.button size="sm" variant="outline-info" icon="bi-eye" data-bs-toggle="modal" data-bs-target="#cms-view-{{ $enquiry->id }}">View</x-admin.button>
                            @if ($canEdit)
                                <form class="d-flex gap-1" method="POST" action="{{ route('admin.cms.update', ['enquiries', $enquiry->id]) }}">
                                    @csrf
                                    @method('PUT')
                                    <select class="form-select form-select-sm" name="status" aria-label="Update status" style="width:auto">
                                        @foreach (\App\Enums\EnquiryStatus::cases() as $statusOption)
                                            <option value="{{ $statusOption->value }}" @selected($enquiry->status?->value === $statusOption->value)>{{ $statusOption->label() }}</option>
                                        @endforeach
                                    </select>
                                    <x-admin.button type="submit" size="sm" variant="outline-primary" icon="bi-check-lg">Save</x-admin.button>
                                </form>
                            @endif
                            @if ($canDelete)
                                <form class="d-inline" method="POST" action="{{ route('admin.cms.destroy', ['enquiries', $enquiry->id]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-admin.button type="submit" size="sm" variant="outline-danger" icon="bi-trash" confirm="Delete this enquiry?">Delete</x-admin.button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-admin.empty message="No enquiries found." icon="bi-envelope" /></td></tr>
            @endforelse
        </x-admin.table>
        <x-admin.pagination :paginator="$records" />

        @foreach ($records as $enquiry)
            <x-admin.modal id="cms-view-{{ $enquiry->id }}" title="Enquiry from {{ $enquiry->name }}">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="small text-secondary">Email</div>
                        <div>{{ $enquiry->email }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-secondary">Phone</div>
                        <div>{{ $enquiry->phone ?: '—' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-secondary">Subject</div>
                        <div>{{ $enquiry->subject ?: '—' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-secondary">Received</div>
                        <div>{{ $enquiry->created_at?->format('M j, Y H:i') ?: '—' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-secondary">Status</div>
                        <div><x-admin.badge :value="$enquiry->status?->label()" :tone="$enquiry->status?->value === 'responded' ? 'success' : 'secondary'" /></div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-secondary">Handled by</div>
                        <div>{{ $enquiry->handler?->name ?: '—' }}</div>
                    </div>
                    <div class="col-12">
                        <div class="small text-secondary">Message</div>
                        <div class="border rounded bg-light p-3">{{ $enquiry->message }}</div>
                    </div>
                </div>
                @if ($canEdit)
                    <form class="row g-2 align-items-end border-top pt-3" method="POST" action="{{ route('admin.cms.update', ['enquiries', $enquiry->id]) }}">
                        @csrf
                        @method('PUT')
                        <div class="col-md-4">
                            <label class="form-label small text-secondary mb-1" for="enquiry-status-{{ $enquiry->id }}">Update status</label>
                            <select class="form-select form-select-sm" id="enquiry-status-{{ $enquiry->id }}" name="status">
                                @foreach (\App\Enums\EnquiryStatus::cases() as $statusOption)
                                    <option value="{{ $statusOption->value }}" @selected($enquiry->status?->value === $statusOption->value)>{{ $statusOption->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-auto">
                            <x-admin.button type="submit" size="sm" icon="bi-check-lg">Save status</x-admin.button>
                        </div>
                    </form>
                @endif
            </x-admin.modal>
        @endforeach
    @endif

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

                const editing = @json($editing);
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
