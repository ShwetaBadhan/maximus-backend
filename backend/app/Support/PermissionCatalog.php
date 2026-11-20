<?php

namespace App\Support;

final class PermissionCatalog
{
    public const MODULES = [
        'dashboard' => [
            'label' => 'Dashboard',
            'actions' => [
                'view' => 'View dashboard',
            ],
        ],
        'companies' => [
            'label' => 'Company Management',
            'actions' => [
                'view' => 'View companies',
                'create' => 'Create companies',
                'edit' => 'Edit companies',
                'delete' => 'Delete companies',
            ],
        ],
        'candidates' => [
            'label' => 'Candidates',
            'actions' => [
                'view' => 'View candidates',
                'create' => 'Create candidates',
                'edit' => 'Edit candidates',
                'delete' => 'Delete candidates',
                'import' => 'Import candidates',
                'export' => 'Export candidates',
                'download_cv' => 'Download CVs',
                'notes' => 'Manage internal notes',
            ],
        ],
        'jobs' => [
            'label' => 'Jobs',
            'actions' => [
                'view' => 'View jobs',
                'create' => 'Create jobs',
                'edit' => 'Edit jobs',
                'delete' => 'Delete jobs',
                'publish' => 'Publish jobs',
                'close' => 'Close jobs',
            ],
        ],
        'applications' => [
            'label' => 'Applications',
            'actions' => [
                'view' => 'View applications',
                'create' => 'Create applications',
                'edit' => 'Edit applications',
                'delete' => 'Delete applications',
                'shortlist' => 'Shortlist applications',
                'reject' => 'Reject applications',
                'export' => 'Export applications',
            ],
        ],
        'interviews' => [
            'label' => 'Interviews',
            'actions' => [
                'view' => 'View interviews',
                'create' => 'Schedule interviews',
                'edit' => 'Edit interviews',
                'delete' => 'Delete interviews',
                'bulk' => 'Bulk schedule interviews',
                'import' => 'Import interview schedules',
            ],
        ],
        'users' => [
            'label' => 'Users',
            'actions' => [
                'view' => 'View users',
                'create' => 'Create users',
                'edit' => 'Edit users',
                'delete' => 'Delete users',
            ],
        ],
        'roles' => [
            'label' => 'Roles',
            'actions' => [
                'view' => 'View roles',
                'create' => 'Create roles',
                'edit' => 'Edit roles',
                'delete' => 'Delete roles',
            ],
        ],
        'permissions' => [
            'label' => 'Permissions',
            'actions' => [
                'view' => 'View permissions',
                'create' => 'Create permissions',
                'edit' => 'Edit permissions',
                'delete' => 'Delete permissions',
            ],
        ],
        'cms' => [
            'label' => 'Content Management',
            'actions' => [
                'view' => 'View content',
                'create' => 'Create content',
                'edit' => 'Edit content',
                'delete' => 'Delete content',
            ],
        ],
        'communications' => [
            'label' => 'Communications',
            'actions' => [
                'view' => 'View communications',
                'send' => 'Send emails',
            ],
        ],
        'email_logs' => [
            'label' => 'Email Logs',
            'actions' => [
                'view' => 'View email logs',
                'send' => 'Send reminders',
            ],
        ],
        'email_templates' => [
            'label' => 'Email Templates',
            'actions' => [
                'view' => 'View email templates',
                'create' => 'Create email templates',
                'edit' => 'Edit email templates',
                'delete' => 'Delete email templates',
                'manage' => 'Manage email templates',
            ],
        ],
        'reports' => [
            'label' => 'Reports',
            'actions' => [
                'view' => 'View reports',
                'export' => 'Export reports',
            ],
        ],
        'settings' => [
            'label' => 'Settings',
            'actions' => [
                'view' => 'View settings',
                'edit' => 'Edit settings',
            ],
        ],
    ];

    /**
     * Legacy permissions kept for backwards compatibility with earlier releases.
     */
    public const LEGACY = [
        'jobs.manage' => 'Manage jobs (legacy)',
        'candidates.manage' => 'Manage candidates (legacy)',
        'applications.manage' => 'Manage applications (legacy)',
        'interviews.manage' => 'Manage interviews (legacy)',
        'cms.manage' => 'Manage content (legacy)',
        'admins.manage' => 'Manage administrators (legacy)',
        'settings.manage' => 'Manage settings (legacy)',
        'enquiries.manage' => 'Manage enquiries (legacy)',
    ];

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return array_merge(self::granular(), array_keys(self::LEGACY));
    }

    /**
     * @return array<int, string>
     */
    public static function granular(): array
    {
        $permissions = [];

        foreach (self::MODULES as $module => $definition) {
            foreach (array_keys($definition['actions']) as $action) {
                $permissions[] = $module.'.'.$action;
            }
        }

        return $permissions;
    }

    /**
     * @return array<int, array{module: string, label: string, permissions: array<int, array{name: string, action: string, label: string}>}>
     */
    public static function grouped(): array
    {
        $groups = [];

        foreach (self::MODULES as $module => $definition) {
            $permissions = [];

            foreach ($definition['actions'] as $action => $label) {
                $permissions[] = [
                    'name' => $module.'.'.$action,
                    'action' => $action,
                    'label' => $label,
                ];
            }

            $groups[] = [
                'module' => $module,
                'label' => $definition['label'],
                'permissions' => $permissions,
            ];
        }

        return $groups;
    }

    public static function isLegacy(string $permission): bool
    {
        return array_key_exists($permission, self::LEGACY);
    }

    /**
     * @return array<int, array{name: string, label: string}>
     */
    public static function legacyOptions(): array
    {
        return collect(self::LEGACY)
            ->map(fn (string $label, string $name) => ['name' => $name, 'label' => $label])
            ->values()
            ->all();
    }

    public static function label(string $permission): string
    {
        [$module, $action] = array_pad(explode('.', $permission, 2), 2, '');

        $moduleLabel = self::MODULES[$module]['label'] ?? ucfirst(str_replace('_', ' ', $module));
        $actionLabel = self::MODULES[$module]['actions'][$action] ?? ucfirst(str_replace('_', ' ', $action));

        return $moduleLabel.': '.$actionLabel;
    }
}
