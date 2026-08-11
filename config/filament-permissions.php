<?php

declare(strict_types=1);

return [
    'policies' => [
        'methods' => [
            'viewAny', 'view', 'create', 'update', 'delete', 'deleteAny',
            'restore', 'restoreAny', 'forceDelete', 'forceDeleteAny',
            'reorder', 'replicate',
        ],
    ],
    'discovery' => [
        'exclude' => [],
    ],

    /*
     * Permissions no component declares, written as `'entity' => ['ability', ...]`.
     * A key naming a discovered resource, page or widget merges into that entity;
     * any other key opens a new entity under `EntityOrigin::Custom`.
     */
    'custom' => [],

    /*
     * How the role screen shows up in the panel. `icon` takes an icon name as a
     * string or any backed enum, `group` a string or an enum, `sort` an integer.
     * `null` means no icon, no group, and Filament's own ordering respectively.
     *
     * `slug` is the Resource's route and also the key of its own permissions:
     * moving it renames `security/roles.*` to `<slug>.*`, and every row already
     * granted stays behind orphaned. Re-run `filament-permission:sync --prune`.
     */
    'navigation' => [
        'icon' => Filament\Support\Icons\Heroicon::OutlinedShieldCheck,
        'group' => null,
        'sort' => null,
        'slug' => 'security/roles',
    ],

    /*
     * The icons on the relation manager's two reading actions, which it draws as icon
     * buttons. Same shape as `navigation.icon`: a name as a string, or any backed enum.
     */
    'relation' => [
        'view_icon' => Filament\Support\Icons\Heroicon::OutlinedEye,
        'permissions_icon' => Filament\Support\Icons\Heroicon::OutlinedKey,
    ],

    'super_admin' => [
        'enabled' => false,
        'role' => null,
    ],

    /*
     * Who hands out what on the role screen. `unrestricted` names the permission whose holder may
     * grant anything in the catalogue and not only what they hold; `null` disables that lift.
     * `reserved` lists what nobody grants unless they hold it, not even a holder of `unrestricted`,
     * as exact names or wildcards (`billing/*.forceDelete`, `security/users.*`).
     */
    'grants' => [
        'unrestricted' => null,
        'reserved' => [],
    ],
    'key' => null,

    /*
     * The words the role screen puts on a checkbox and on a tab, as `'key' => 'Label'`.
     * A key named here wins over the package's `resources/lang/{locale}/roles.php`;
     * anything named in neither falls back to `Str::headline()`.
     */
    'labels' => [
        'abilities' => [],
        'abilities_short' => [],
        'origins' => [],
        'scopes' => [],
    ],

    /*
     * How far an ability reaches, as `'ability' => 'scope'`, which sorts the checkboxes of
     * a card into bands. Accepts `read`, `write`, `remove`, `destroy`, `other`, and
     * overrides the scopes the package ships; an ability named nowhere lands in `other`.
     */
    'scopes' => [],
];
