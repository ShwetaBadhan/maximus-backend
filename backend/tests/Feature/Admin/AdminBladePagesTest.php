<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\EmploymentType;
use App\Models\Industry;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBladePagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->admin()->create();
        $this->admin->assignRole('Recruitment Admin');
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin/companies')->assertRedirect('/admin/login');
    }

    public function test_admin_can_view_recruitment_blade_pages(): void
    {
        $industry = Industry::create(['name' => 'Technology', 'slug' => 'technology', 'is_active' => true]);
        $company = Company::factory()->create();
        $company->industries()->attach($industry);
        $category = JobCategory::create(['name' => 'Engineering', 'slug' => 'engineering', 'industry_id' => $industry->id]);
        $type = EmploymentType::create(['name' => 'Full-time', 'slug' => 'full-time']);
        $job = Job::factory()->create([
            'company_id' => $company->id,
            'job_category_id' => $category->id,
            'employment_type_id' => $type->id,
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/companies')
            ->assertOk()
            ->assertSee($company->name);

        $this->actingAs($this->admin)
            ->get('/admin/companies/create')
            ->assertOk()
            ->assertSee('New Company');

        $this->actingAs($this->admin)
            ->get("/admin/companies/{$company->id}")
            ->assertOk()
            ->assertSee($company->company_id);

        $this->actingAs($this->admin)
            ->get("/admin/companies/{$company->id}/edit")
            ->assertOk()
            ->assertSee($industry->name);

        $this->actingAs($this->admin)
            ->get('/admin/jobs')
            ->assertOk()
            ->assertSee($job->title);

        $this->actingAs($this->admin)
            ->get('/admin/jobs/create')
            ->assertOk()
            ->assertSee('New Job');

        $this->actingAs($this->admin)
            ->get("/admin/jobs/{$job->id}/edit")
            ->assertOk()
            ->assertSee($job->job_id);

        $this->actingAs($this->admin)
            ->get('/admin/lookups/job-categories')
            ->assertOk()
            ->assertSee($category->name);
    }

    public function test_admin_can_create_and_update_a_company_through_blade(): void
    {
        $industry = Industry::create(['name' => 'Technology', 'slug' => 'technology', 'is_active' => true]);

        $this->actingAs($this->admin)
            ->post('/admin/companies', [
                'name' => 'Blade Holdings',
                'industry_ids_present' => '1',
                'industry_ids' => [$industry->id],
                'short_introduction' => 'A Blade-managed company.',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.companies.index'));

        $company = Company::where('name', 'Blade Holdings')->firstOrFail();
        $this->assertDatabaseHas('company_industry', ['company_id' => $company->id, 'industry_id' => $industry->id]);

        $this->actingAs($this->admin)
            ->put("/admin/companies/{$company->id}", [
                'name' => 'Blade Holdings Updated',
                'industry_ids_present' => '1',
                'short_introduction' => 'Updated introduction.',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.companies.show', $company));

        $this->assertDatabaseMissing('company_industry', ['company_id' => $company->id]);
        $this->assertDatabaseHas('companies', ['id' => $company->id, 'name' => 'Blade Holdings Updated']);
    }

    public function test_admin_can_create_a_lookup_through_blade(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/lookups/industries', [
                '_editing' => 'new',
                'name' => 'Renewable Energy',
                'is_active' => '1',
                'sort_order' => 2,
            ])
            ->assertRedirect(route('admin.lookups.index', ['type' => 'industries']));

        $this->assertDatabaseHas('industries', ['name' => 'Renewable Energy', 'slug' => 'renewable-energy']);
    }

    public function test_admin_can_create_a_job_through_blade(): void
    {
        $industry = Industry::create(['name' => 'Technology', 'slug' => 'technology', 'is_active' => true]);
        $category = JobCategory::create(['name' => 'Engineering', 'slug' => 'engineering', 'industry_id' => $industry->id]);
        $type = EmploymentType::create(['name' => 'Full-time', 'slug' => 'full-time']);
        $company = Company::factory()->create();

        $this->actingAs($this->admin)
            ->post('/admin/jobs', [
                'title' => 'Blade Developer',
                'company_id' => $company->id,
                'industry_id' => $industry->id,
                'job_category_id' => $category->id,
                'employment_type_id' => $type->id,
                'location' => 'Dubai, UAE',
                'description' => '<p>Build things.</p>',
                'responsibilities' => '<ul><li>Write code.</li></ul>',
                'requirements' => '<ul><li>Know PHP.</li></ul>',
                'salary_currency' => 'USD',
                'salary_period' => 'month',
                'vacancies_count' => 1,
                'application_deadline' => now()->addMonth()->toDateString(),
                'work_mode' => 'onsite',
                'is_featured' => '0',
                'salary_negotiable' => '0',
            ])
            ->assertRedirect();

        $job = Job::where('title', 'Blade Developer')->firstOrFail();
        $this->assertSame('draft', $job->status->value);
        $this->assertDatabaseHas('job_status_histories', ['job_id' => $job->id, 'to_status' => 'draft']);
    }
}
