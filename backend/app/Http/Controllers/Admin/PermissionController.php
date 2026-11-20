<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    public function __construct(private readonly PermissionService $permissionService)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'type' => ['nullable', 'in:all,standard,legacy'],
            'module' => ['nullable', 'string', 'max:100'],
        ]);

        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));
        $type = $filters['type'] ?? 'all';
        $module = mb_strtolower(trim((string) ($filters['module'] ?? '')));

        $permissions = collect($this->permissionService->all())
            ->filter(function (array $permission) use ($search, $type, $module) {
                if ($search !== '' && ! str_contains(mb_strtolower($permission['name'].' '.$permission['label']), $search)) {
                    return false;
                }

                if ($type === 'legacy' && ! $permission['is_legacy']) {
                    return false;
                }

                if ($type === 'standard' && $permission['is_legacy']) {
                    return false;
                }

                if ($module !== '' && ! str_starts_with(mb_strtolower($permission['name']), $module.'.')) {
                    return false;
                }

                return true;
            })
            ->values()
            ->all();

        return view('admin.permissions.index', [
            'permissions' => $permissions,
            'catalog' => $this->permissionService->catalog(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('admin.permissions.form', [
            'permission' => new Permission(['guard_name' => 'web']),
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->permissionService->create($this->validated($request));

        return redirect()->route('admin.permissions.index')->with('status', 'Permission created.');
    }

    public function edit(Permission $permission): View
    {
        return view('admin.permissions.form', [
            'permission' => $permission,
            'mode' => 'edit',
        ]);
    }

    public function update(Request $request, Permission $permission): RedirectResponse
    {
        $this->permissionService->update($permission, $this->validated($request, $permission));

        return redirect()->route('admin.permissions.index')->with('status', 'Permission renamed.');
    }

    public function destroy(Permission $permission): RedirectResponse
    {
        $this->permissionService->delete($permission);

        return back()->with('status', 'Permission deleted.');
    }

    private function validated(Request $request, ?Permission $permission = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9_]+(\.[a-z0-9_]+)+$/',
                Rule::unique('permissions', 'name')->ignore($permission?->id),
            ],
        ]);
    }
}
