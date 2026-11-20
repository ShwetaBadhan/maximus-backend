<?php

namespace App\Services;

use App\Enums\BlogPostStatus;
use App\Enums\EnquiryStatus;
use App\Models\BlogPost;
use App\Models\ContactEnquiry;
use App\Models\Faq;
use App\Models\HomepageSection;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\WebsitePage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mews\Purifier\Facades\Purifier;

class CmsService
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function pages(array $filters = [])
    {
        return WebsitePage::query()
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%");
            }))
            ->when(isset($filters['is_published']), fn ($query) => $query->where('is_published', (bool) $filters['is_published']))
            ->orderBy('title')
            ->paginate((int) ($filters['per_page'] ?? 15));
    }

    public function createPage(array $data): WebsitePage
    {
        $page = WebsitePage::query()->create([
            'slug' => $this->uniqueSlug(WebsitePage::class, $data['slug'] ?? $data['title']),
            'title' => $data['title'],
            'content' => Purifier::clean($data['content']),
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'og_image' => $data['og_image'] ?? null,
            'is_published' => (bool) ($data['is_published'] ?? true),
            'published_at' => ($data['is_published'] ?? true) ? now() : null,
            'updated_by' => auth()->id(),
        ]);

        $this->auditService->log('cms.page_created', $page, 'Website page created');

        return $page;
    }

    public function updatePage(WebsitePage $page, array $data): WebsitePage
    {
        $page->update([
            'slug' => filled($data['slug'] ?? null) && $data['slug'] !== $page->slug
                ? $this->uniqueSlug(WebsitePage::class, $data['slug'], $page->id)
                : $page->slug,
            'title' => $data['title'] ?? $page->title,
            'content' => isset($data['content']) ? Purifier::clean($data['content']) : $page->content,
            'meta_title' => $data['meta_title'] ?? $page->meta_title,
            'meta_description' => $data['meta_description'] ?? $page->meta_description,
            'og_image' => $data['og_image'] ?? $page->og_image,
            'is_published' => $data['is_published'] ?? $page->is_published,
            'published_at' => ($data['is_published'] ?? $page->is_published) ? ($page->published_at ?? now()) : null,
            'updated_by' => auth()->id(),
        ]);

        $this->auditService->log('cms.page_updated', $page, 'Website page updated');

        return $page->refresh();
    }

    public function deletePage(WebsitePage $page): void
    {
        $page->delete();
        $this->auditService->log('cms.page_deleted', null, "Website page {$page->title} deleted");
    }

    public function blogPosts(array $filters = [])
    {
        return BlogPost::query()
            ->with('author')
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%");
            }))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate((int) ($filters['per_page'] ?? 15));
    }

    public function createBlogPost(array $data): BlogPost
    {
        $status = $data['status'] ?? BlogPostStatus::Draft->value;

        $post = BlogPost::query()->create([
            'author_id' => auth()->id(),
            'title' => $data['title'],
            'slug' => $this->uniqueSlug(BlogPost::class, $data['slug'] ?? $data['title']),
            'excerpt' => $data['excerpt'] ?? null,
            'body' => Purifier::clean($data['body']),
            'featured_image' => $data['featured_image'] ?? null,
            'status' => $status,
            'published_at' => $status === BlogPostStatus::Published->value ? now() : null,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
        ]);

        $this->auditService->log('cms.post_created', $post, 'Blog post created');

        return $post->load('author');
    }

    public function updateBlogPost(BlogPost $post, array $data): BlogPost
    {
        $status = $data['status'] ?? $post->status->value;

        $post->update([
            'title' => $data['title'] ?? $post->title,
            'slug' => filled($data['slug'] ?? null) && $data['slug'] !== $post->slug
                ? $this->uniqueSlug(BlogPost::class, $data['slug'], $post->id)
                : $post->slug,
            'excerpt' => $data['excerpt'] ?? $post->excerpt,
            'body' => isset($data['body']) ? Purifier::clean($data['body']) : $post->body,
            'featured_image' => $data['featured_image'] ?? $post->featured_image,
            'status' => $status,
            'published_at' => $status === BlogPostStatus::Published->value
                ? ($post->published_at ?? now())
                : null,
            'meta_title' => $data['meta_title'] ?? $post->meta_title,
            'meta_description' => $data['meta_description'] ?? $post->meta_description,
        ]);

        $this->auditService->log('cms.post_updated', $post, 'Blog post updated');

        return $post->refresh()->load('author');
    }

    public function deleteBlogPost(BlogPost $post): void
    {
        $post->delete();
        $this->auditService->log('cms.post_deleted', null, "Blog post {$post->title} deleted");
    }

    public function faqs(array $filters = [])
    {
        return Faq::query()
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('question', 'like', "%{$search}%"))
            ->when($filters['group_name'] ?? null, fn ($query, $group) => $query->where('group_name', $group))
            ->orderBy('group_name')
            ->orderBy('sort_order')
            ->get();
    }

    public function createFaq(array $data): Faq
    {
        $faq = Faq::query()->create([
            'question' => $data['question'],
            'answer' => $data['answer'],
            'group_name' => $data['group_name'] ?? 'general',
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        $this->auditService->log('cms.faq_created', $faq, 'FAQ created');

        return $faq;
    }

    public function updateFaq(Faq $faq, array $data): Faq
    {
        $faq->update($data);

        $this->auditService->log('cms.faq_updated', $faq, 'FAQ updated');

        return $faq->refresh();
    }

    public function deleteFaq(Faq $faq): void
    {
        $faq->delete();
        $this->auditService->log('cms.faq_deleted', null, 'FAQ deleted');
    }

    public function homepageSections(array $filters = [])
    {
        return HomepageSection::query()
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($builder) use ($search) {
                $builder->where('section_key', 'like', "%{$search}%")->orWhere('title', 'like', "%{$search}%");
            }))
            ->orderBy('sort_order')
            ->get();
    }

    public function updateHomepageSection(HomepageSection $section, array $data): HomepageSection
    {
        $section->update([
            'title' => $data['title'] ?? $section->title,
            'subtitle' => $data['subtitle'] ?? $section->subtitle,
            'content' => $data['content'] ?? $section->content,
            'image' => $data['image'] ?? $section->image,
            'cta_label' => $data['cta_label'] ?? $section->cta_label,
            'cta_url' => $data['cta_url'] ?? $section->cta_url,
            'sort_order' => $data['sort_order'] ?? $section->sort_order,
            'is_active' => $data['is_active'] ?? $section->is_active,
            'updated_by' => auth()->id(),
        ]);

        $this->auditService->log('cms.section_updated', $section, 'Homepage section updated');

        return $section->refresh();
    }

    public function testimonials(array $filters = [])
    {
        return Testimonial::query()
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('author_name', 'like', "%{$search}%"))
            ->orderBy('sort_order')
            ->get();
    }

    public function createTestimonial(array $data): Testimonial
    {
        $testimonial = Testimonial::query()->create($data);
        $this->auditService->log('cms.testimonial_created', $testimonial, 'Testimonial created');

        return $testimonial;
    }

    public function updateTestimonial(Testimonial $testimonial, array $data): Testimonial
    {
        $testimonial->update($data);
        $this->auditService->log('cms.testimonial_updated', $testimonial, 'Testimonial updated');

        return $testimonial->refresh();
    }

    public function deleteTestimonial(Testimonial $testimonial): void
    {
        $testimonial->delete();
        $this->auditService->log('cms.testimonial_deleted', null, 'Testimonial deleted');
    }

    public function teamMembers(array $filters = [])
    {
        return TeamMember::query()
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('sort_order')
            ->get();
    }

    public function createTeamMember(array $data): TeamMember
    {
        $member = TeamMember::query()->create($data);
        $this->auditService->log('cms.team_created', $member, 'Team member created');

        return $member;
    }

    public function updateTeamMember(TeamMember $member, array $data): TeamMember
    {
        $member->update($data);
        $this->auditService->log('cms.team_updated', $member, 'Team member updated');

        return $member->refresh();
    }

    public function deleteTeamMember(TeamMember $member): void
    {
        $member->delete();
        $this->auditService->log('cms.team_deleted', null, 'Team member deleted');
    }

    public function enquiries(array $filters = [])
    {
        return ContactEnquiry::query()
            ->with('handler')
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%");
            }))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate((int) ($filters['per_page'] ?? 15));
    }

    public function updateEnquiry(ContactEnquiry $enquiry, array $data): ContactEnquiry
    {
        $enquiry->update([
            'status' => $data['status'] ?? $enquiry->status,
            'handled_by' => auth()->id(),
            'responded_at' => ($data['status'] ?? null) === EnquiryStatus::Responded->value ? now() : $enquiry->responded_at,
        ]);

        $this->auditService->log('cms.enquiry_updated', $enquiry, 'Enquiry updated');

        return $enquiry->refresh()->load('handler');
    }

    public function deleteEnquiry(ContactEnquiry $enquiry): void
    {
        $enquiry->delete();
        $this->auditService->log('cms.enquiry_deleted', null, 'Enquiry deleted');
    }

    public function storeImage(UploadedFile $file, string $directory = 'cms'): string
    {
        return $file->store($directory, 'public');
    }

    private function uniqueSlug(string $model, string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: Str::random(8);
        $slug = $base;
        $counter = 1;

        while ($model::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
