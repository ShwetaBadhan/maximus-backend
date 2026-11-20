<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\Industry;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyManagementTest extends TestCase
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

    public function test_admin_can_create_company_with_multiple_industries(): void
    {
        $technology = Industry::create(['name' => 'Technology', 'slug' => 'technology', 'is_active' => true]);
        $finance = Industry::create(['name' => 'Finance', 'slug' => 'finance', 'is_active' => true]);

        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/admin/companies', [
            'name' => 'Acme Holdings',
            'industry_ids' => [$technology->id, $finance->id],
            'short_introduction' => 'A trusted regional employer.',
            'status' => 'active',
        ]);

        $response->assertCreated()
            ->assertJsonCount(2, 'data.industries')
            ->assertJsonPath('data.short_introduction', 'A trusted regional employer.');

        $companyId = $response->json('data.id');

        $this->assertDatabaseHas('company_industry', ['company_id' => $companyId, 'industry_id' => $technology->id]);
        $this->assertDatabaseHas('company_industry', ['company_id' => $companyId, 'industry_id' => $finance->id]);
    }

    public function test_admin_can_remove_all_industries_from_a_company(): void
    {
        $industry = Industry::create(['name' => 'Technology', 'slug' => 'technology', 'is_active' => true]);
        $company = Company::factory()->create();
        $company->industries()->sync([$industry->id]);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/v1/admin/companies/{$company->id}/update", [
                'industry_ids_present' => true,
                'short_introduction' => 'Updated introduction.',
            ])
            ->assertOk()
            ->assertJsonCount(0, 'data.industries');

        $this->assertDatabaseMissing('company_industry', ['company_id' => $company->id]);
    }

    public function test_short_introduction_is_limited_to_250_words(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/admin/companies', [
            'name' => 'Acme Holdings',
            'short_introduction' => str_repeat('word ', 251),
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('short_introduction');
    }
}
