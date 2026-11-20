<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleService
{
    public const SYSTEM_ROLES = ['Super Admin', 'Recruitment Admin', 'Content Admin'];

    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function all(): array
    {
        $userCounts = DB::table(config('permission.table_names.model_has_roles'))
            ->select('role_id', DB::raw('count(*) as users_count'))
            ->where('model_type', $this->userMorphType())
            ->groupBy('role_id')
            ->pluck('users_count', 'role_id');

        return Role::query()
            ->withCount('permissions')
            ->orderByRaw("CASE name WHEN 'Super Admin' THEN 0 WHEN 'Recruitment Admin' THEN 1 WHEN 'Content Admin' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'guard_name' => $role->guard_name,
                'is_system' => in_array($role->name, self::SYSTEM_ROLES, true),
                'permissions_count' => $role->permissions_count,
                'users_count' => (int) $userCounts->get($role->id, 0),
                'permissions' => $role->permissions()->pluck('name')->values()->all(),
                'created_at' => $role->created_at?->toIso8601String(),
            ])
            ->all();
    }

    public function create(array $data): Role
    {
        $role = Role::findOrCreate($data['name'], 'web');

        if (array_key_exists('permissions', $data)) {
            $role->syncPermissions($data['permissions'] ?? []);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->auditService->log('role.created', $role, 'Role created');

        return $role->loadCount('permissions')->load('permissions');
    }

    public function update(Role $role, array $data): Role
    {
        return DB::transaction(function () use ($role, $data) {
            if (filled($data['name'] ?? null) && $data['name'] !== $role->name) {
                if (in_array($role->name, self::SYSTEM_ROLES, true)) {
                    throw ValidationException::withMessages([
                        'name' => 'System role names cannot be changed.',
                    ]);
                }

                $role->update(['name' => $data['name']]);
            }

            if (array_key_exists('permissions', $data)) {
                $role->syncPermissions($data['permissions'] ?? []);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
            $this->auditService->log('role.updated', $role, 'Role updated');

            return $role->refresh()->loadCount('permissions')->load('permissions');
        });
    }

    public function delete(Role $role): void
    {
        if (in_array($role->name, self::SYSTEM_ROLES, true)) {
            throw ValidationException::withMessages([
                'role' => 'System roles cannot be deleted.',
            ]);
        }

        if ($this->roleHasUsers($role)) {
            throw ValidationException::withMessages([
                'role' => 'Reassign users before deleting this role.',
            ]);
        }

        $role->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->auditService->log('role.deleted', null, "Role {$role->name} deleted");
    }

    private function roleHasUsers(Role $role): bool
    {
        return DB::table(config('permission.table_names.model_has_roles'))
            ->where('role_id', $role->id)
            ->where('model_type', $this->userMorphType())
            ->exists();
    }

    private function userMorphType(): string
    {
        $userModel = config('auth.providers.users.model');

        return (new $userModel)->getMorphClass();
    }
}
