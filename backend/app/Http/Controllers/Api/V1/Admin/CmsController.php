<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\BlogPostStatus;
use App\Enums\EnquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\ContactEnquiry;
use App\Models\Faq;
use App\Models\HomepageSection;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\WebsitePage;
use App\Services\CmsService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CmsController extends Controller
{
    public function __construct(private readonly CmsService $cmsService)
    {
    }

    public function pages(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'is_published' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $pages = $this->cmsService->pages($filters);

        return ApiResponse::paginated($pages, $pages->items());
    }

    public function storePage(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:150'],
            'content' => ['required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
            'og_image' => ['nullable', 'string', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        return ApiResponse::success($this->cmsService->createPage($data), 'Page created.', 201);
    }

    public function updatePage(Request $request, WebsitePage $page): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:150'],
            'content' => ['sometimes', 'string'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
            'og_image' => ['nullable', 'string', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        return ApiResponse::success($this->cmsService->updatePage($page, $data), 'Page updated.');
    }

    public function deletePage(WebsitePage $page): JsonResponse
    {
        $this->cmsService->deletePage($page);

        return ApiResponse::success(null, 'Page deleted.');
    }

    public function posts(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::enum(BlogPostStatus::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $posts = $this->cmsService->blogPosts($filters);

        return ApiResponse::paginated(
            $posts,
            collect($posts->items())->map(fn (BlogPost $post) => $this->postPayload($post))->all()
        );
    }

    public function storePost(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'featured_image' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(BlogPostStatus::class)],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
        ]);

        return ApiResponse::success(
            $this->postPayload($this->cmsService->createBlogPost($data)),
            'Post created.',
            201
        );
    }

    public function updatePost(Request $request, BlogPost $post): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['sometimes', 'string'],
            'featured_image' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(BlogPostStatus::class)],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
        ]);

        return ApiResponse::success(
            $this->postPayload($this->cmsService->updateBlogPost($post, $data)),
            'Post updated.'
        );
    }

    public function deletePost(BlogPost $post): JsonResponse
    {
        $this->cmsService->deleteBlogPost($post);

        return ApiResponse::success(null, 'Post deleted.');
    }

    public function faqs(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'group_name' => ['nullable', 'string', 'max:80'],
        ]);

        return ApiResponse::success($this->cmsService->faqs($filters));
    }

    public function storeFaq(Request $request): JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:500'],
            'answer' => ['required', 'string'],
            'group_name' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        return ApiResponse::success($this->cmsService->createFaq($data), 'FAQ created.', 201);
    }

    public function updateFaq(Request $request, Faq $faq): JsonResponse
    {
        $data = $request->validate([
            'question' => ['sometimes', 'string', 'max:500'],
            'answer' => ['sometimes', 'string'],
            'group_name' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        return ApiResponse::success($this->cmsService->updateFaq($faq, $data), 'FAQ updated.');
    }

    public function deleteFaq(Faq $faq): JsonResponse
    {
        $this->cmsService->deleteFaq($faq);

        return ApiResponse::success(null, 'FAQ deleted.');
    }

    public function sections(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        return ApiResponse::success($this->cmsService->homepageSections($filters));
    }

    public function updateSection(Request $request, HomepageSection $section): JsonResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:200'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'array'],
            'image' => ['nullable', 'string', 'max:255'],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'cta_url' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        return ApiResponse::success($this->cmsService->updateHomepageSection($section, $data), 'Section updated.');
    }

    public function testimonials(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        return ApiResponse::success($this->cmsService->testimonials($filters));
    }

    public function storeTestimonial(Request $request): JsonResponse
    {
        $data = $request->validate($this->testimonialRules());

        return ApiResponse::success($this->cmsService->createTestimonial($data), 'Testimonial created.', 201);
    }

    public function updateTestimonial(Request $request, Testimonial $testimonial): JsonResponse
    {
        $data = $request->validate($this->testimonialRules(false));

        return ApiResponse::success($this->cmsService->updateTestimonial($testimonial, $data), 'Testimonial updated.');
    }

    public function deleteTestimonial(Testimonial $testimonial): JsonResponse
    {
        $this->cmsService->deleteTestimonial($testimonial);

        return ApiResponse::success(null, 'Testimonial deleted.');
    }

    public function team(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        return ApiResponse::success($this->cmsService->teamMembers($filters));
    }

    public function storeTeam(Request $request): JsonResponse
    {
        $data = $request->validate($this->teamRules());

        return ApiResponse::success($this->cmsService->createTeamMember($data), 'Team member created.', 201);
    }

    public function updateTeam(Request $request, TeamMember $member): JsonResponse
    {
        $data = $request->validate($this->teamRules(false));

        return ApiResponse::success($this->cmsService->updateTeamMember($member, $data), 'Team member updated.');
    }

    public function deleteTeam(TeamMember $member): JsonResponse
    {
        $this->cmsService->deleteTeamMember($member);

        return ApiResponse::success(null, 'Team member deleted.');
    }

    public function enquiries(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::enum(EnquiryStatus::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $enquiries = $this->cmsService->enquiries($filters);

        return ApiResponse::paginated(
            $enquiries,
            collect($enquiries->items())->map(fn (ContactEnquiry $enquiry) => $this->enquiryPayload($enquiry))->all()
        );
    }

    public function updateEnquiry(Request $request, ContactEnquiry $enquiry): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(EnquiryStatus::class)],
        ]);

        return ApiResponse::success(
            $this->enquiryPayload($this->cmsService->updateEnquiry($enquiry, $data)),
            'Enquiry updated.'
        );
    }

    public function deleteEnquiry(ContactEnquiry $enquiry): JsonResponse
    {
        $this->cmsService->deleteEnquiry($enquiry);

        return ApiResponse::success(null, 'Enquiry deleted.');
    }

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,svg,webp', 'max:4096'],
        ]);

        $path = $this->cmsService->storeImage($request->file('file'));

        return ApiResponse::success([
            'path' => $path,
            'url' => asset('storage/'.ltrim($path, '/')),
        ], 'Image uploaded.');
    }

    private function testimonialRules(bool $required = true): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'author_name' => [$presence, 'string', 'max:120'],
            'author_role' => ['nullable', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:120'],
            'quote' => [$presence, 'string'],
            'photo' => ['nullable', 'string', 'max:255'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    private function teamRules(bool $required = true): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'name' => [$presence, 'string', 'max:120'],
            'designation' => [$presence, 'string', 'max:120'],
            'bio' => ['nullable', 'string'],
            'photo' => ['nullable', 'string', 'max:255'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    private function postPayload(BlogPost $post): array
    {
        return [
            ...$post->toArray(),
            'status' => $post->status?->value,
            'author' => $post->relationLoaded('author') ? $post->author?->name : null,
            'featured_image_url' => filled($post->featured_image)
                ? asset('storage/'.ltrim($post->featured_image, '/'))
                : null,
        ];
    }

    private function enquiryPayload(ContactEnquiry $enquiry): array
    {
        return [
            ...$enquiry->toArray(),
            'status' => $enquiry->status?->value,
            'status_label' => $enquiry->status?->label(),
            'handler' => $enquiry->relationLoaded('handler') ? $enquiry->handler?->name : null,
        ];
    }
}
