<?php

namespace App\Services;

use App\Support\PermissionCatalog;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionService
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function all(): array
    {
        return Permission::query()
            ->withCount('roles')
            ->orderBy('name')
            ->get()
            ->map(fn (Permission $permission) => [
                'id' => $permission->id,
                'name' => $permission->name,
                'guard_name' => $permission->guard_name,
                'label' => PermissionCatalog::label($permission->name),
                'is_legacy' => PermissionCatalog::isLegacy($permission->name),
                'roles_count' => $permission->roles_count,
                'created_at' => $permission->created_at?->toIso8601String(),
            ])
            ->all();
    }

    public function catalog(): array
    {
        $existing = Permission::query()->pluck('name')->all();

        $groups = collect(PermissionCatalog::grouped())
            ->map(fn (array $group) => [
                ...$group,
                'permissions' => collect($group['permissions'])
                    ->map(fn (array $permission) => [
                        ...$permission,
                        'exists' => in_array($permission['name'], $existing, true),
                    ])
                    ->all(),
            ])
            ->all();

        return [
            'groups' => $groups,
            'legacy' => collect(PermissionCatalog::legacyOptions())
                ->map(fn (array $permission) => [
                    ...$permission,
                    'exists' => in_array($permission['name'], $existing, true),
                ])
                ->all(),
        ];
    }

    public function create(array $data): Permission
    {
        $permission = Permission::findOrCreate($data['name'], 'web');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->auditService->log('permission.created', $permission, 'Permission created');

        return $permission;
    }

    public function update(Permission $permission, array $data): Permission
    {
        $permission->update(['name' => $data['name']]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->auditService->log('permission.updated', $permission, 'Permission renamed');

        return $permission->refresh();
    }

    public function delete(Permission $permission): void
    {
        if ($permission->roles()->exists()) {
            throw ValidationException::withMessages([
                'permission' => 'Remove this permission from all roles before deleting it.',
            ]);
        }

        $name = $permission->name;
        $permission->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->auditService->log('permission.deleted', null, "Permission {$name} deleted");
    }
}
