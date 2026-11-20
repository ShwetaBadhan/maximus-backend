<?php

namespace Tests\Feature\Web;

use App\Models\Job;
use App\Models\JobCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_lists_only_published_jobs(): void
    {
        $published = Job::factory()->published()->create(['title' => 'Visible Home Role']);
        Job::factory()->create(['title' => 'Hidden Draft Role']);

        $this->get(route('home'))
            ->assertOk()
            ->assertViewIs('public.home')
            ->assertSee($published->title)
            ->assertDontSee('Hidden Draft Role');
    }

    public function test_jobs_page_can_filter_by_category(): void
    {
        $category = JobCategory::create(['name' => 'Engineering', 'slug' => 'engineering', 'is_active' => true]);
        $other = JobCategory::create(['name' => 'Sales', 'slug' => 'sales', 'is_active' => true]);

        $matching = Job::factory()->published()->create([
            'title' => 'Backend Engineer',
            'job_category_id' => $category->id,
        ]);
        Job::factory()->published()->create([
            'title' => 'Account Executive',
            'job_category_id' => $other->id,
        ]);

        $this->get(route('jobs.index', ['job_category_id' => $category->id]))
            ->assertOk()
            ->assertViewIs('public.jobs.index')
            ->assertSee($matching->title)
            ->assertDontSee('Account Executive');
    }

    public function test_job_detail_page_renders_and_increments_views(): void
    {
        $job = Job::factory()->published()->create([
            'title' => 'Laravel Developer',
            'description' => '<p>Build useful products.</p>',
        ]);

        $this->get(route('jobs.show', $job->slug))
            ->assertOk()
            ->assertViewIs('public.jobs.show')
            ->assertSee('Laravel Developer')
            ->assertSee('Build useful products.', false);

        $this->assertSame(1, $job->fresh()->views_count);
    }

    public function test_draft_job_detail_is_not_public(): void
    {
        $job = Job::factory()->create();

        $this->get(route('jobs.show', $job->slug))->assertNotFound();
    }
}
