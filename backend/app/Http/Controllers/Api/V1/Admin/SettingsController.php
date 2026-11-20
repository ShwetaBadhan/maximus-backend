<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function __construct(private readonly SettingsService $settingsService)
    {
    }

    public function index(): JsonResponse
    {
        return ApiResponse::success($this->settingsService->all());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'settings' => ['required', 'array'],
        ]);

        return ApiResponse::success(
            $this->settingsService->update($data['settings']),
            'Settings saved.'
        );
    }

    public function upload(Request $request, string $key): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,svg,webp', 'max:2048'],
        ]);

        $path = $this->settingsService->upload($key, $request->file('file'));

        return ApiResponse::success([
            'key' => $key,
            'path' => $path,
            'url' => asset('storage/'.ltrim($path, '/')),
        ], 'Image uploaded.');
    }
}
