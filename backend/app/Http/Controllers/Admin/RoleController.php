<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RoleService;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct(private readonly RoleService $roleService)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'type' => ['nullable', 'in:all,system,custom'],
            'permission' => ['nullable', 'string', 'max:150'],
        ]);

        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));
        $type = $filters['type'] ?? 'all';
        $permission = mb_strtolower(trim((string) ($filters['permission'] ?? '')));

        $roles = collect($this->roleService->all())
            ->filter(function (array $role) use ($search, $type, $permission) {
                if ($search !== '' && ! str_contains(mb_strtolower($role['name']), $search)) {
                    return false;
                }

                if ($type === 'system' && ! $role['is_system']) {
                    return false;
                }

                if ($type === 'custom' && $role['is_system']) {
                    return false;
                }

                if ($permission !== '') {
                    $names = array_map('mb_strtolower', $role['permissions']);

                    return in_array($permission, $names, true);
                }

                return true;
            })
            ->values()
            ->all();

        return view('admin.roles.index', [
            'roles' => $roles,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return $this->form(new Role(['guard_name' => 'web']), []);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $this->roleService->create($data);

        return redirect()->route('admin.roles.index')->with('status', 'Role created.');
    }

    public function edit(Role $role): View
    {
        return $this->form($role, $role->permissions()->pluck('name')->all());
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $this->validated($request, $role);

        $this->roleService->update($role, $data);

        return redirect()->route('admin.roles.index')->with('status', 'Role updated.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->roleService->delete($role);

        return back()->with('status', 'Role deleted.');
    }

    private function form(Role $role, array $selected): View
    {
        $groups = PermissionCatalog::grouped();

        return view('admin.roles.form', [
            'role' => $role,
            'groups' => $groups,
            'selected' => $selected,
            'mode' => $role->exists ? 'edit' : 'create',
        ]);
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('roles', 'name')->ignore($role?->id),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);
    }
}
