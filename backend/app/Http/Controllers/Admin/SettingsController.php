<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(private readonly SettingsService $settingsService)
    {
    }

    public function index(): View
    {
        return view('admin.settings.index', [
            'groups' => $this->settingsService->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'settings' => ['required', 'array'],
        ]);

        $settings = $data['settings'];

        foreach (SettingsService::GROUPS as $group) {
            foreach ($group['settings'] as $key => $definition) {
                if ($definition['type'] === 'boolean' && array_key_exists($key, $settings)) {
                    $settings[$key] = filter_var($settings[$key], FILTER_VALIDATE_BOOL) ? '1' : '0';
                }
            }
        }

        $this->settingsService->update($settings);

        return redirect()->route('admin.settings.index')->with('status', 'Settings saved.');
    }

    public function upload(Request $request, string $key): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,svg,webp', 'max:2048'],
        ]);

        $this->settingsService->upload($key, $request->file('file'));

        return back()->with('status', 'Image uploaded.');
    }
}
