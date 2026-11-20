<?php

namespace Tests\Feature;

use App\Models\EmploymentType;
use App\Models\Industry;
use App\Models\JobCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_categories_only_include_active_categories(): void
    {
        $active = JobCategory::create(['name' => 'Software Engineering', 'slug' => 'software-engineering', 'is_active' => true]);
        JobCategory::create(['name' => 'Archived Category', 'slug' => 'archived-category', 'is_active' => false]);

        $response = $this->getJson('/api/v1/job-categories');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id);
    }

    public function test_job_categories_can_be_filtered_by_industry(): void
    {
        $industry = Industry::create(['name' => 'Technology', 'slug' => 'technology', 'is_active' => true]);
        $other = Industry::create(['name' => 'Finance', 'slug' => 'finance', 'is_active' => true]);

        $matching = JobCategory::create([
            'industry_id' => $industry->id,
            'name' => 'Software Engineering',
            'slug' => 'software-engineering',
            'is_active' => true,
        ]);
        JobCategory::create([
            'industry_id' => $other->id,
            'name' => 'Accounting',
            'slug' => 'accounting',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/v1/job-categories?industry_id='.$industry->id);

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matching->id);
    }

    public function test_employment_types_only_include_active_types(): void
    {
        EmploymentType::create(['name' => 'Full-time', 'slug' => 'full-time', 'is_active' => true]);
        EmploymentType::create(['name' => 'Retired', 'slug' => 'retired', 'is_active' => false]);

        $this->getJson('/api/v1/employment-types')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
