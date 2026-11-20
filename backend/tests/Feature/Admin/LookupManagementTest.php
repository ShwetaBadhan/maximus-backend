<?php

namespace Tests\Feature\Admin;

use App\Models\Industry;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LookupManagementTest extends TestCase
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

    public function test_admin_can_create_and_list_an_industry_with_generated_slug(): void
    {
        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/lookups/industries', [
                'name' => 'Renewable Energy',
                'is_active' => true,
                'sort_order' => 4,
            ])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'renewable-energy');

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->getJson('/api/v1/admin/lookups/industries')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Renewable Energy');
    }

    public function test_duplicate_names_are_rejected(): void
    {
        Industry::create(['name' => 'Technology', 'slug' => 'technology']);

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/lookups/industries', ['name' => 'Technology'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_admin_can_update_and_delete_a_lookup(): void
    {
        $industry = Industry::create(['name' => 'Technology', 'slug' => 'technology']);

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->putJson('/api/v1/admin/lookups/industries/'.$industry->id, [
                'name' => 'Digital Technology',
            ])
            ->assertOk()
            ->assertJsonPath('data.slug', 'digital-technology');

        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->deleteJson('/api/v1/admin/lookups/industries/'.$industry->id)
            ->assertOk();

        $this->assertDatabaseMissing('industries', ['id' => $industry->id]);
    }

    public function test_content_admin_cannot_modify_lookups(): void
    {
        $contentAdmin = User::factory()->admin()->create();
        $contentAdmin->assignRole('Content Admin');

        $this->actingAs($contentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/lookups/industries', ['name' => 'Energy'])
            ->assertStatus(403);
    }

    public function test_experience_level_max_years_must_be_at_least_min_years(): void
    {
        $this->actingAs($this->recruitmentAdmin, 'sanctum')
            ->postJson('/api/v1/admin/lookups/experience-levels', [
                'name' => 'Expert',
                'min_years' => 8,
                'max_years' => 4,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('max_years');
    }
}
