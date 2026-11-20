<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SettingsService
{
    public const GROUPS = [
        'general' => [
            'label' => 'General',
            'settings' => [
                'site_name' => ['label' => 'Site name', 'type' => 'string', 'default' => 'Maximus'],
                'site_tagline' => ['label' => 'Tagline', 'type' => 'string', 'default' => 'Connecting talent with opportunity'],
                'site_email' => ['label' => 'Contact email', 'type' => 'string', 'default' => 'hello@maximus.test'],
                'site_phone' => ['label' => 'Contact phone', 'type' => 'string', 'default' => ''],
                'site_address' => ['label' => 'Office address', 'type' => 'text', 'default' => ''],
                'footer_text' => ['label' => 'Footer text', 'type' => 'text', 'default' => ''],
            ],
        ],
        'branding' => [
            'label' => 'Branding',
            'settings' => [
                'logo' => ['label' => 'Logo', 'type' => 'image', 'default' => null],
                'favicon' => ['label' => 'Favicon', 'type' => 'image', 'default' => null],
            ],
        ],
        'social' => [
            'label' => 'Social Links',
            'settings' => [
                'facebook_url' => ['label' => 'Facebook URL', 'type' => 'string', 'default' => null],
                'twitter_url' => ['label' => 'X / Twitter URL', 'type' => 'string', 'default' => null],
                'linkedin_url' => ['label' => 'LinkedIn URL', 'type' => 'string', 'default' => null],
                'instagram_url' => ['label' => 'Instagram URL', 'type' => 'string', 'default' => null],
            ],
        ],
        'recruitment' => [
            'label' => 'Recruitment',
            'settings' => [
                'auto_publish_jobs' => ['label' => 'Auto publish new jobs', 'type' => 'boolean', 'default' => '0'],
                'application_confirmation' => ['label' => 'Send application confirmation', 'type' => 'boolean', 'default' => '1'],
                'max_cv_size_mb' => ['label' => 'Maximum CV size (MB)', 'type' => 'string', 'default' => '5'],
                'default_application_status' => ['label' => 'Default application status', 'type' => 'string', 'default' => 'applied'],
            ],
        ],
        'email' => [
            'label' => 'Email',
            'settings' => [
                'email_from_name' => ['label' => 'From name', 'type' => 'string', 'default' => 'Maximus'],
                'email_from_address' => ['label' => 'From address', 'type' => 'string', 'default' => 'noreply@maximus.test'],
                'admin_notification_email' => ['label' => 'Admin notification email', 'type' => 'string', 'default' => ''],
                'interview_reminder_hours' => ['label' => 'Interview reminder (hours before)', 'type' => 'string', 'default' => '24'],
            ],
        ],
        'seo' => [
            'label' => 'SEO',
            'settings' => [
                'meta_title' => ['label' => 'Default meta title', 'type' => 'string', 'default' => 'Maximus'],
                'meta_description' => ['label' => 'Default meta description', 'type' => 'text', 'default' => ''],
                'google_analytics_id' => ['label' => 'Google Analytics ID', 'type' => 'string', 'default' => null],
            ],
        ],
        'security' => [
            'label' => 'Security',
            'settings' => [
                'session_timeout_minutes' => ['label' => 'Session timeout (minutes)', 'type' => 'string', 'default' => '120'],
                'password_min_length' => ['label' => 'Minimum password length', 'type' => 'string', 'default' => '8'],
            ],
        ],
    ];

    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function all(): array
    {
        $stored = SiteSetting::query()->get()->keyBy('setting_key');

        return collect(self::GROUPS)
            ->map(function (array $group, string $groupKey) use ($stored) {
                $settings = [];

                foreach ($group['settings'] as $key => $definition) {
                    $setting = $stored->get($key);
                    $value = $setting?->value;

                    if ($value === null) {
                        $value = $definition['default'];
                    }

                    if ($definition['type'] === 'boolean') {
                        $value = filter_var($value, FILTER_VALIDATE_BOOL);
                    }

                    $settings[] = [
                        'key' => $key,
                        'label' => $definition['label'],
                        'type' => $definition['type'],
                        'value' => $value,
                        'default' => $definition['default'],
                        'updated_at' => $setting?->updated_at?->toIso8601String(),
                    ];
                }

                return [
                    'key' => $groupKey,
                    'label' => $group['label'],
                    'settings' => $settings,
                ];
            })
            ->values()
            ->all();
    }

    public function update(array $values): array
    {
        $definitions = $this->definitions();

        foreach ($values as $key => $value) {
            if (! array_key_exists($key, $definitions)) {
                continue;
            }

            $definition = $definitions[$key];

            if ($definition['type'] === 'boolean') {
                $value = filter_var($value, FILTER_VALIDATE_BOOL) ? '1' : '0';
            }

            SiteSetting::query()->updateOrCreate(
                ['setting_key' => $key],
                [
                    'value' => $value === null ? null : (string) $value,
                    'group_name' => $definition['group'],
                    'type' => $definition['type'],
                ]
            );
        }

        $this->auditService->log('settings.updated', null, 'Site settings updated', [
            'keys' => array_keys($values),
        ]);

        return $this->all();
    }

    public function upload(string $key, UploadedFile $file): string
    {
        $definition = $this->definitions()[$key] ?? null;

        if ($definition === null || $definition['type'] !== 'image') {
            throw ValidationException::withMessages([
                'file' => 'This setting does not accept an image upload.',
            ]);
        }

        $existing = SiteSetting::query()->where('setting_key', $key)->first();
        $oldPath = $existing?->value;

        $path = $file->store('branding', 'public');

        SiteSetting::query()->updateOrCreate(
            ['setting_key' => $key],
            [
                'value' => $path,
                'group_name' => $definition['group'],
                'type' => 'image',
            ]
        );

        if (filled($oldPath) && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->auditService->log('settings.image_uploaded', null, "Branding image {$key} uploaded");

        return $path;
    }

    private function definitions(): array
    {
        $definitions = [];

        foreach (self::GROUPS as $groupKey => $group) {
            foreach ($group['settings'] as $key => $definition) {
                $definitions[$key] = [...$definition, 'group' => $groupKey];
            }
        }

        return $definitions;
    }
}
