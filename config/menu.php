<?php

// Dual guard: web access dies (neither constant exists); the Antonella console
// defines ANTONELLA_CLI to read this data file when no WordPress is present.
defined('ABSPATH') or defined('ANTONELLA_CLI') or exit;

return [
    // Admin menu pages (add_menu_page / add_submenu_page / add_options_page).
    // 'path' => ['page'] top level | ['subpage', 'parent_slug'] | ['option'] settings page.
    // 'function' accepts [Controller::class, 'method'] or a 'Class::method' string.
    [
        'path' => ['page'],
        'name' => 'Hello World',
        'function' => [CH\Controllers\ExampleController::class, 'adminPage'],
        'icon' => 'antonella-icon.png',
        'slug' => 'antonella-example',
    ],
    // @example with subpages:
    // [
    //     'path' => ['page'],
    //     'name' => 'My Plugin',
    //     'function' => [CH\Controllers\MyController::class, 'adminPage'],
    //     'icon' => 'my-icon.png',
    //     'slug' => 'my-plugin',
    //     'subpages' => [
    //         ['name' => 'Settings', 'slug' => 'my-plugin-settings', 'function' => [CH\Controllers\MyController::class, 'settingsPage']],
    //     ],
    // ],
];
