<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Services\PermissionService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    public function __construct(private readonly PermissionService $permissionService)
    {
    }

    public function index(): JsonResponse
    {
        return ApiResponse::success($this->permissionService->all());
    }

    public function catalog(): JsonResponse
    {
        return ApiResponse::success($this->permissionService->catalog());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9_]+(\.[a-z0-9_]+)+$/',
                'unique:permissions,name',
            ],
        ]);

        $permission = $this->permissionService->create($data);

        return ApiResponse::success($permission, 'Permission created.', 201);
    }

    public function update(Request $request, Permission $permission): JsonResponse
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9_]+(\.[a-z0-9_]+)+$/',
                Rule::unique('permissions', 'name')->ignore($permission->id),
            ],
        ]);

        $permission = $this->permissionService->update($permission, $data);

        return ApiResponse::success($permission, 'Permission updated.');
    }

    public function destroy(Permission $permission): JsonResponse
    {
        $this->permissionService->delete($permission);

        return ApiResponse::success(null, 'Permission deleted.');
    }
}
