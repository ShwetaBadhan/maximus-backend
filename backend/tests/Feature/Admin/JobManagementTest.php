<?php

namespace Tests\Feature\Admin;

use App\Enums\JobStatus;
use App\Models\Company;
use App\Models\EmploymentType;
use App\Models\ExperienceLevel;
use App\Models\Industry;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $recruitmentAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->recruitmentAdmin = User::factory()->admin()->create();
        $this->recruitmentAdmin->assignRole('Recruitment Admin');
    }

    private function payload(array $overrides = []): array
    {
        $industry = Industry::firstOrCreate(['slug' => 'technology'], ['name' => 'Technology', 'is_active' => true]);
        $category = JobCategory::firstOrCreate(
            ['slug' => 'software-engineering'],
            ['name' => 'Software Engineering', 'is_active' => true, 'industry_id' => $industry->id]
        );
        $level = ExperienceLevel::firstOrCreate(
            ['slug' => 'senior'],
            ['name' => 'Senior', 'min_years' => 5, 'sort_order' => 4]
        );
        $type = EmploymentType::firstOrCreate(
            ['slug' => 'full-time'],
            ['name' => 'Full-time', 'is_active' => true]
        );
        $company = Company::factory()->create();

        return array_merge([
            'company_id' => $company->id,
            'title' => 'Senior Laravel Developer',
            'industry_id' => $industry->id,
            'job_category_id' => $category->id,
            'experience_level_id' => $level->id,
            'employment_type_id' => $type->id,
            'location' => 'Dubai, UAE',
            'city' => 'Dubai',
            'country' => 'United Arab Emirates',
            'description' => '<p>Build and scale our platforms.</p>',
            'responsibilities' => '<ul><li>Write clean code.</li></ul>',
            'requirements' => '<ul><li>Five years of PHP.</li></ul>',
            'benefits' => '<p>Health insurance.</p>',
            'salary_min' => 8000,
            'salary_max' => 12000,
            'salary_currency' => 'usd',
            'salary_period' => 'month',
            'vacancies_count' => 2,
            'application_deadline' => now()->addMonth()->toDateString(),
            'meta_title' => null,
            'meta_description' => 'Build and scale our platforms.',
        ], $overrides);
    }

    public function test_recruitment_admin_can_create_a_draft_job_with_sanitized_html(): void
    {
        $response = $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/jobs', $this->payload([
                'description' => '<p>Safe content</p><script>alert(1)</script>',
            ]));

        $response->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.title', 'Senior Laravel Developer')
            ->assertJsonPath('data.slug', 'senior-laravel-developer');

        $this->assertStringNotContainsString('<script', $response->json('data.description_html'));
        $this->assertStringContainsString('Safe content', $response->json('data.description_html'));

        $this->assertDatabaseHas('jobs', [
            'title' => 'Senior Laravel Developer',
            'status' => 'draft',
            'created_by' => $this->recruitmentAdmin->id,
            'salary_currency' => 'USD',
        ]);

        $this->assertDatabaseHas('job_status_histories', [
            'job_id' => $response->json('data.id'),
            'from_status' => null,
            'to_status' => 'draft',
            'changed_by' => $this->recruitmentAdmin->id,
        ]);
    }

    public function test_duplicate_titles_generate_unique_slugs(): void
    {
        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/jobs', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.slug', 'senior-laravel-developer');

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/jobs', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.slug', 'senior-laravel-developer-2');
    }

    public function test_content_admin_can_view_jobs_but_cannot_manage_them(): void
    {
        $contentAdmin = User::factory()->admin()->create();
        $contentAdmin->assignRole('Content Admin');

        Job::factory()->create();

        $this->actingAs($contentAdmin, 'sanctum')
            ->getJson('/api/v1/admin/jobs')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->actingAs($contentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/jobs', $this->payload())
            ->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN');
    }

    public function test_recruitment_admin_can_publish_a_complete_job(): void
    {
        $data = $this->payload();

        $job = Job::factory()->create([
            'job_category_id' => $data['job_category_id'],
            'employment_type_id' => $data['employment_type_id'],
            'application_deadline' => now()->addWeek()->toDateString(),
        ]);

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/jobs/'.$job->id.'/publish')
            ->assertOk()
            ->assertJsonPath('data.status', 'published');

        $job->refresh();

        $this->assertSame(JobStatus::Published, $job->status);
        $this->assertNotNull($job->published_at);
    }

    public function test_publishing_without_deadline_or_required_fields_fails_validation(): void
    {
        $job = Job::factory()->create([
            'application_deadline' => null,
            'requirements' => '',
        ]);

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/jobs/'.$job->id.'/publish')
            ->assertStatus(422)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonValidationErrors(['application_deadline', 'requirements']);
    }

    public function test_admin_can_schedule_feature_and_close_a_job(): void
    {
        $data = $this->payload();

        $job = Job::factory()->published()->create([
            'job_category_id' => $data['job_category_id'],
            'employment_type_id' => $data['employment_type_id'],
            'application_deadline' => now()->addWeek()->toDateString(),
        ]);

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/jobs/'.$job->id.'/feature', [
                'is_featured' => true,
                'featured_until' => now()->addWeek()->toDateString(),
            ])
            ->assertOk()
            ->assertJsonPath('data.is_featured', true);

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/jobs/'.$job->id.'/schedule', [
                'scheduled_at' => now()->addDay()->toIso8601String(),
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'scheduled');

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/jobs/'.$job->id.'/close')
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');

        $this->assertDatabaseHas('jobs', ['id' => $job->id, 'status' => 'closed']);
        $this->assertNotNull($job->refresh()->closed_at);
    }

    public function test_admin_can_unpublish_a_published_job(): void
    {
        $job = Job::factory()->published()->create();

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/jobs/'.$job->id.'/unpublish')
            ->assertOk()
            ->assertJsonPath('data.status', 'draft');

        $this->assertNull($job->refresh()->published_at);
    }

    public function test_status_changes_are_recorded_in_history(): void
    {
        $data = $this->payload();

        $job = Job::factory()->create([
            'job_category_id' => $data['job_category_id'],
            'employment_type_id' => $data['employment_type_id'],
            'application_deadline' => now()->addWeek()->toDateString(),
        ]);

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/jobs/'.$job->id.'/publish')
            ->assertOk();

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/jobs/'.$job->id.'/unpublish')
            ->assertOk();

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/jobs/'.$job->id.'/publish')
            ->assertOk();

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/jobs/'.$job->id.'/close')
            ->assertOk();

        $this->assertDatabaseCount('job_status_histories', 4);

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->getJson('/api/v1/admin/jobs/'.$job->id)
            ->assertOk()
            ->assertJsonCount(4, 'data.status_history')
            ->assertJsonPath('data.status_history.0.from_status', 'draft')
            ->assertJsonPath('data.status_history.0.to_status', 'published')
            ->assertJsonPath('data.status_history.1.from_status', 'published')
            ->assertJsonPath('data.status_history.1.to_status', 'draft')
            ->assertJsonPath('data.status_history.2.to_status', 'published')
            ->assertJsonPath('data.status_history.3.from_status', 'published')
            ->assertJsonPath('data.status_history.3.to_status', 'closed')
            ->assertJsonPath('data.status_history.3.changed_by_name', $this->recruitmentAdmin->name);
    }

    public function test_updating_a_published_job_keeps_its_slug(): void
    {
        $job = Job::factory()->published()->create(['slug' => 'stable-slug']);

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->putJson('/api/v1/admin/jobs/'.$job->id, $this->payload(['title' => 'Renamed Published Role']))
            ->assertOk()
            ->assertJsonPath('data.slug', 'stable-slug');

        $this->assertDatabaseHas('jobs', ['id' => $job->id, 'title' => 'Renamed Published Role']);
    }

    public function test_admin_can_soft_delete_a_job(): void
    {
        $job = Job::factory()->create();

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->deleteJson('/api/v1/admin/jobs/'.$job->id)
            ->assertOk();

        $this->assertSoftDeleted('jobs', ['id' => $job->id]);
    }

    public function test_guest_cannot_manage_jobs(): void
    {
        $this->getJson('/api/v1/admin/jobs')
            ->assertStatus(401)
            ->assertJsonPath('code', 'UNAUTHENTICATED');
    }
}
