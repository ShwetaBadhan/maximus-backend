<?php

namespace Tests\Feature\Jobs;

use App\Enums\JobStatus;
use App\Models\Candidate;
use App\Models\EmploymentType;
use App\Models\ExperienceLevel;
use App\Models\Industry;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_only_returns_currently_published_jobs(): void
    {
        $visible = Job::factory()->published()->create(['title' => 'Visible Role']);
        Job::factory()->create(['title' => 'Draft Role']);
        Job::factory()->published()->create([
            'title' => 'Expired Role',
            'application_deadline' => now()->subDay()->toDateString(),
        ]);

        $this->getJson('/api/v1/jobs')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $visible->id)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_listing_can_filter_by_category_and_employment_type(): void
    {
        $category = JobCategory::create(['name' => 'Engineering', 'slug' => 'engineering', 'is_active' => true]);
        $otherCategory = JobCategory::create(['name' => 'Sales', 'slug' => 'sales', 'is_active' => true]);
        $type = EmploymentType::create(['name' => 'Full-time', 'slug' => 'full-time', 'is_active' => true]);

        $match = Job::factory()->published()->create([
            'job_category_id' => $category->id,
            'employment_type_id' => $type->id,
        ]);
        Job::factory()->published()->create(['job_category_id' => $otherCategory->id]);

        $this->getJson('/api/v1/jobs?job_category_id='.$category->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);

        $this->getJson('/api/v1/jobs?employment_type_id='.$type->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_listing_can_search_keyword(): void
    {
        $match = Job::factory()->published()->create([
            'title' => 'Laravel Platform Engineer',
            'description' => '<p>Build Laravel services.</p>',
            'requirements' => '<p>PHP experience.</p>',
        ]);
        Job::factory()->published()->create([
            'title' => 'Warehouse Supervisor',
            'description' => '<p>Operations role.</p>',
            'requirements' => '<p>Logistics experience.</p>',
        ]);

        $this->getJson('/api/v1/jobs?keyword=Laravel')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_featured_jobs_are_listed_first(): void
    {
        Job::factory()->published()->create(['title' => 'Regular Role', 'published_at' => now()]);
        $featured = Job::factory()->published()->create([
            'title' => 'Featured Role',
            'is_featured' => true,
            'published_at' => now()->subDay(),
        ]);

        $this->getJson('/api/v1/jobs')
            ->assertOk()
            ->assertJsonPath('data.0.id', $featured->id);
    }

    public function test_facets_return_counts_for_published_jobs_only(): void
    {
        $industry = Industry::create(['name' => 'Technology', 'slug' => 'technology', 'is_active' => true]);
        $level = ExperienceLevel::create(['name' => 'Senior', 'slug' => 'senior', 'sort_order' => 4, 'min_years' => 5]);

        Job::factory()->published()->create([
            'industry_id' => $industry->id,
            'experience_level_id' => $level->id,
            'salary_min' => 5000,
            'salary_max' => 9000,
        ]);
        Job::factory()->published()->create(['industry_id' => $industry->id]);
        Job::factory()->create(['industry_id' => $industry->id]);

        $this->getJson('/api/v1/jobs/facets')
            ->assertOk()
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.industries.0.id', $industry->id)
            ->assertJsonPath('data.industries.0.count', 2)
            ->assertJsonPath('data.experience_levels.0.count', 1);
    }

    public function test_job_detail_returns_sanitized_content_and_increments_views(): void
    {
        $job = Job::factory()->published()->create([
            'description' => '<p>Job description body.</p>',
        ]);

        $this->getJson('/api/v1/jobs/'.$job->slug)
            ->assertOk()
            ->assertJsonPath('data.title', $job->title)
            ->assertJsonPath('data.description_html', '<p>Job description body.</p>')
            ->assertJsonPath('data.is_open', true)
            ->assertJsonPath('data.views_count', 1);

        $this->assertDatabaseHas('jobs', ['id' => $job->id, 'views_count' => 1]);
    }

    public function test_closed_jobs_are_visible_but_not_open(): void
    {
        $job = Job::factory()->published()->create([
            'status' => JobStatus::Closed,
            'closed_at' => now(),
        ]);

        $this->getJson('/api/v1/jobs/'.$job->slug)
            ->assertOk()
            ->assertJsonPath('data.is_open', false);
    }

    public function test_draft_job_detail_returns_not_found(): void
    {
        $job = Job::factory()->create();

        $this->getJson('/api/v1/jobs/'.$job->slug)
            ->assertNotFound()
            ->assertJsonPath('code', 'NOT_FOUND');
    }

    public function test_similar_jobs_match_category_and_exclude_current_job(): void
    {
        $category = JobCategory::create(['name' => 'Engineering', 'slug' => 'engineering', 'is_active' => true]);

        $job = Job::factory()->published()->create(['job_category_id' => $category->id]);
        $match = Job::factory()->published()->create(['job_category_id' => $category->id]);
        Job::factory()->published()->create();

        $this->getJson('/api/v1/jobs/'.$job->slug.'/similar')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_apply_state_explains_why_candidate_without_cv_cannot_apply(): void
    {
        $user = User::factory()->unverified()->create();
        Candidate::factory()->create(['user_id' => $user->id]);

        $job = Job::factory()->published()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/jobs/'.$job->slug)
            ->assertOk()
            ->assertJsonPath('data.apply_state.can_apply', false)
            ->assertJsonPath('data.apply_state.reason', 'cv_required');
    }
}
