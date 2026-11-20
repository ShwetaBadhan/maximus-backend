<?php

namespace App\Http\Controllers\Admin;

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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class CmsController extends Controller
{
    private const SECTIONS = [
        'pages' => [
            'label' => 'Pages',
            'singular' => 'Page',
            'icon' => 'bi-file-earmark-text',
            'description' => 'Static pages, body content and SEO metadata',
        ],
        'posts' => [
            'label' => 'Blog posts',
            'singular' => 'Post',
            'icon' => 'bi-journal-text',
            'description' => 'Articles, publishing status and search metadata',
        ],
        'faqs' => [
            'label' => 'FAQs',
            'singular' => 'FAQ',
            'icon' => 'bi-question-circle',
            'description' => 'Grouped frequently asked questions',
        ],
        'sections' => [
            'label' => 'Homepage sections',
            'singular' => 'Section',
            'icon' => 'bi-layout-text-window',
            'description' => 'Editable blocks used on the homepage',
        ],
        'testimonials' => [
            'label' => 'Testimonials',
            'singular' => 'Testimonial',
            'icon' => 'bi-chat-quote',
            'description' => 'Client quotes, ratings and photos',
        ],
        'team' => [
            'label' => 'Team',
            'singular' => 'Team member',
            'icon' => 'bi-people',
            'description' => 'Team profiles and links',
        ],
        'enquiries' => [
            'label' => 'Enquiries',
            'singular' => 'Enquiry',
            'icon' => 'bi-envelope',
            'description' => 'Contact form submissions and their status',
        ],
    ];

    public function __construct(private readonly CmsService $cmsService)
    {
    }

    public function index(): View
    {
        $counts = [
            'pages' => $this->cmsService->pages(['per_page' => 1])->total(),
            'posts' => $this->cmsService->blogPosts(['per_page' => 1])->total(),
            'faqs' => $this->cmsService->faqs()->count(),
            'sections' => $this->cmsService->homepageSections()->count(),
            'testimonials' => $this->cmsService->testimonials()->count(),
            'team' => $this->cmsService->teamMembers()->count(),
            'enquiries' => $this->cmsService->enquiries(['per_page' => 1])->total(),
        ];

        return view('admin.cms.index', [
            'sections' => self::SECTIONS,
            'counts' => $counts,
        ]);
    }

    public function section(Request $request, string $section): View
    {
        abort_unless(array_key_exists($section, self::SECTIONS), 404);

        $filters = $request->validate($this->filterRules($section));

        $records = match ($section) {
            'pages' => $this->cmsService->pages($filters),
            'posts' => $this->cmsService->blogPosts($filters),
            'faqs' => $this->cmsService->faqs($filters),
            'sections' => $this->cmsService->homepageSections($filters),
            'testimonials' => $this->cmsService->testimonials($filters),
            'team' => $this->cmsService->teamMembers($filters),
            'enquiries' => $this->cmsService->enquiries($filters),
        };

        return view('admin.cms.section', [
            'section' => $section,
            'sections' => self::SECTIONS,
            'filters' => $filters,
            'records' => $records,
            'groups' => $section === 'faqs'
                ? $this->cmsService->faqs()->pluck('group_name')->filter()->unique()->sort()->values()->all()
                : [],
            'editing' => old('_editing', $request->query('edit')),
        ]);
    }

    public function store(Request $request, string $section): RedirectResponse
    {
        abort_unless(in_array($section, ['pages', 'posts', 'faqs', 'testimonials', 'team'], true), 404);

        $data = $request->validate($this->storeRules($section));

        try {
            match ($section) {
                'pages' => $this->cmsService->createPage($data),
                'posts' => $this->cmsService->createBlogPost($data),
                'faqs' => $this->cmsService->createFaq($data),
                'testimonials' => $this->cmsService->createTestimonial($data),
                'team' => $this->cmsService->createTeamMember($data),
            };
        } catch (Throwable) {
            return redirect()->route('admin.cms.section', $section)
                ->with('error', 'Unable to create the '.self::SECTIONS[$section]['singular'].'.');
        }

        return redirect()->route('admin.cms.section', $section)
            ->with('status', self::SECTIONS[$section]['singular'].' created.');
    }

    public function update(Request $request, string $section, int $record): RedirectResponse
    {
        abort_unless(array_key_exists($section, self::SECTIONS), 404);

        $model = $this->record($section, $record);

        if ($section === 'sections') {
            $content = $request->input('content');
            if (is_string($content)) {
                $decoded = json_decode($content, true);
                $request->merge(['content' => json_last_error() === JSON_ERROR_NONE ? $decoded : $content]);
            }
        }

        $data = $request->validate($this->updateRules($section));

        try {
            match ($section) {
                'pages' => $this->cmsService->updatePage($model, $data),
                'posts' => $this->cmsService->updateBlogPost($model, $data),
                'faqs' => $this->cmsService->updateFaq($model, $data),
                'sections' => $this->cmsService->updateHomepageSection($model, $data),
                'testimonials' => $this->cmsService->updateTestimonial($model, $data),
                'team' => $this->cmsService->updateTeamMember($model, $data),
                'enquiries' => $this->cmsService->updateEnquiry($model, $data),
            };
        } catch (Throwable) {
            return redirect()->route('admin.cms.section', $section)
                ->with('error', 'Unable to update the '.self::SECTIONS[$section]['singular'].'.');
        }

        return redirect()->route('admin.cms.section', $section)
            ->with('status', self::SECTIONS[$section]['singular'].' updated.');
    }

    public function destroy(string $section, int $record): RedirectResponse
    {
        abort_unless(in_array($section, ['pages', 'posts', 'faqs', 'testimonials', 'team', 'enquiries'], true), 404);

        $model = $this->record($section, $record);

        try {
            match ($section) {
                'pages' => $this->cmsService->deletePage($model),
                'posts' => $this->cmsService->deleteBlogPost($model),
                'faqs' => $this->cmsService->deleteFaq($model),
                'testimonials' => $this->cmsService->deleteTestimonial($model),
                'team' => $this->cmsService->deleteTeamMember($model),
                'enquiries' => $this->cmsService->deleteEnquiry($model),
            };
        } catch (Throwable) {
            return redirect()->route('admin.cms.section', $section)
                ->with('error', 'Unable to delete the '.self::SECTIONS[$section]['singular'].'.');
        }

        return redirect()->route('admin.cms.section', $section)
            ->with('status', self::SECTIONS[$section]['singular'].' deleted.');
    }

    public function upload(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,svg,webp', 'max:4096'],
        ]);

        $path = $this->cmsService->storeImage($data['file']);

        return response()->json([
            'path' => $path,
            'url' => asset('storage/'.ltrim($path, '/')),
        ]);
    }

    private function record(string $section, int $record): Model
    {
        return match ($section) {
            'pages' => WebsitePage::query()->findOrFail($record),
            'posts' => BlogPost::query()->findOrFail($record),
            'faqs' => Faq::query()->findOrFail($record),
            'sections' => HomepageSection::query()->findOrFail($record),
            'testimonials' => Testimonial::query()->findOrFail($record),
            'team' => TeamMember::query()->findOrFail($record),
            'enquiries' => ContactEnquiry::query()->findOrFail($record),
        };
    }

    private function filterRules(string $section): array
    {
        return match ($section) {
            'pages' => [
                'search' => ['nullable', 'string', 'max:150'],
                'is_published' => ['nullable', 'boolean'],
                'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            ],
            'posts' => [
                'search' => ['nullable', 'string', 'max:150'],
                'status' => ['nullable', Rule::enum(BlogPostStatus::class)],
                'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            ],
            'faqs' => [
                'search' => ['nullable', 'string', 'max:150'],
                'group_name' => ['nullable', 'string', 'max:80'],
            ],
            'sections' => [
                'search' => ['nullable', 'string', 'max:150'],
            ],
            'testimonials' => [
                'search' => ['nullable', 'string', 'max:150'],
            ],
            'team' => [
                'search' => ['nullable', 'string', 'max:150'],
            ],
            'enquiries' => [
                'search' => ['nullable', 'string', 'max:150'],
                'status' => ['nullable', Rule::enum(EnquiryStatus::class)],
                'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            ],
        };
    }

    private function storeRules(string $section): array
    {
        return match ($section) {
            'pages' => [
                'title' => ['required', 'string', 'max:200'],
                'slug' => ['nullable', 'string', 'max:150'],
                'content' => ['required', 'string'],
                'meta_title' => ['nullable', 'string', 'max:255'],
                'meta_description' => ['nullable', 'string', 'max:1000'],
                'og_image' => ['nullable', 'string', 'max:255'],
                'is_published' => ['nullable', 'boolean'],
            ],
            'posts' => [
                'title' => ['required', 'string', 'max:200'],
                'slug' => ['nullable', 'string', 'max:220'],
                'excerpt' => ['nullable', 'string', 'max:500'],
                'body' => ['required', 'string'],
                'featured_image' => ['nullable', 'string', 'max:255'],
                'status' => ['nullable', Rule::enum(BlogPostStatus::class)],
                'meta_title' => ['nullable', 'string', 'max:255'],
                'meta_description' => ['nullable', 'string', 'max:1000'],
            ],
            'faqs' => [
                'question' => ['required', 'string', 'max:500'],
                'answer' => ['required', 'string'],
                'group_name' => ['nullable', 'string', 'max:80'],
                'sort_order' => ['nullable', 'integer', 'min:0'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'testimonials' => $this->testimonialRules(),
            'team' => $this->teamRules(),
        };
    }

    private function updateRules(string $section): array
    {
        return match ($section) {
            'pages' => [
                'title' => ['sometimes', 'string', 'max:200'],
                'slug' => ['nullable', 'string', 'max:150'],
                'content' => ['sometimes', 'string'],
                'meta_title' => ['nullable', 'string', 'max:255'],
                'meta_description' => ['nullable', 'string', 'max:1000'],
                'og_image' => ['nullable', 'string', 'max:255'],
                'is_published' => ['nullable', 'boolean'],
            ],
            'posts' => [
                'title' => ['sometimes', 'string', 'max:200'],
                'slug' => ['nullable', 'string', 'max:220'],
                'excerpt' => ['nullable', 'string', 'max:500'],
                'body' => ['sometimes', 'string'],
                'featured_image' => ['nullable', 'string', 'max:255'],
                'status' => ['nullable', Rule::enum(BlogPostStatus::class)],
                'meta_title' => ['nullable', 'string', 'max:255'],
                'meta_description' => ['nullable', 'string', 'max:1000'],
            ],
            'faqs' => [
                'question' => ['sometimes', 'string', 'max:500'],
                'answer' => ['sometimes', 'string'],
                'group_name' => ['nullable', 'string', 'max:80'],
                'sort_order' => ['nullable', 'integer', 'min:0'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'sections' => [
                'title' => ['nullable', 'string', 'max:200'],
                'subtitle' => ['nullable', 'string', 'max:500'],
                'content' => ['nullable', 'array'],
                'image' => ['nullable', 'string', 'max:255'],
                'cta_label' => ['nullable', 'string', 'max:80'],
                'cta_url' => ['nullable', 'string', 'max:255'],
                'sort_order' => ['nullable', 'integer', 'min:0'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'testimonials' => $this->testimonialRules(false),
            'team' => $this->teamRules(false),
            'enquiries' => [
                'status' => ['required', Rule::enum(EnquiryStatus::class)],
            ],
        };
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
}
