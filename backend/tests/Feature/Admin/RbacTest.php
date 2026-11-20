<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\PermissionCatalog;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_seeded_roles_expose_expected_permissions(): void
    {
        $this->assertCount(count(PermissionCatalog::all()), Permission::all());

        $recruitment = Role::findByName('Recruitment Admin');
        $content = Role::findByName('Content Admin');

        $this->assertTrue($recruitment->hasPermissionTo('jobs.manage'));
        $this->assertFalse($recruitment->hasPermissionTo('cms.manage'));
        $this->assertTrue($content->hasPermissionTo('cms.manage'));
        $this->assertFalse($content->hasPermissionTo('jobs.manage'));
        $this->assertFalse($content->hasPermissionTo('admins.manage'));
    }

    public function test_super_admin_seeded_account_has_all_permissions(): void
    {
        $admin = User::where('email', config('maximus.super_admin.email'))->firstOrFail();

        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->hasRole('Super Admin'));
        $this->assertTrue($admin->can('admins.manage'));
        $this->assertTrue($admin->can('candidates.download_cv'));
        $this->assertTrue($admin->can('reports.export'));
        $this->assertTrue($admin->hasVerifiedEmail());
    }

    public function test_super_admin_can_list_roles_through_sanctum_guard(): void
    {
        $admin = User::where('email', config('maximus.super_admin.email'))->firstOrFail();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/roles')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['name' => 'Super Admin', 'users_count' => 1]);
    }

    public function test_role_with_users_cannot_be_deleted_through_sanctum_guard(): void
    {
        $admin = User::where('email', config('maximus.super_admin.email'))->firstOrFail();
        $user = User::factory()->admin()->create();
        $role = Role::findOrCreate('Custom Role', 'web');
        $user->assignRole($role);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/roles')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Custom Role', 'users_count' => 1]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/v1/admin/roles/'.$role->id)
            ->assertStatus(422)
            ->assertJsonValidationErrors('role');
    }

    public function test_recruitment_admin_can_access_admin_area(): void
    {
        $user = User::factory()->admin()->create();
        $user->assignRole('Recruitment Admin');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/admin/me')
            ->assertOk()
            ->assertJsonPath('data.user_type', 'admin')
            ->assertJsonPath('data.roles.0', 'Recruitment Admin');
    }

    public function test_candidate_cannot_access_admin_area(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/admin/me')
            ->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN');
    }

    public function test_admin_without_permission_is_blocked(): void
    {
        $user = User::factory()->admin()->create();
        $user->assignRole(Role::findOrCreate('Limited Admin', 'web'));

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/admin/dashboard')
            ->assertStatus(403)
            ->assertJsonPath('code', 'FORBIDDEN');
    }

    public function test_guest_cannot_access_admin_area(): void
    {
        $this->getJson('/api/v1/admin/me')
            ->assertStatus(401)
            ->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_only_admin_user_type_passes_admin_middleware(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('dashboard.view');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/admin/me')
            ->assertStatus(403);
    }
}

