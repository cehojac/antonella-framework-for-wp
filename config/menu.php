<?php

return [
    // Admin menu pages (add_menu_page / add_submenu_page / add_options_page).
    // 'path' => ['page'] top level | ['subpage', 'parent_slug'] | ['option'] settings page.
    // 'function' accepts [Controller::class, 'method'] or a 'Class::method' string.
    [
        'path' => ['page'],
        'name' => 'Hello World',
        'function' => __NAMESPACE__ . '\\Controllers\\ExampleController::adminPage',
        'icon' => 'antonella-icon.png',
        'slug' => 'antonella-example',
    ],
    // @example with subpages:
    // [
    //     'path' => ['page'],
    //     'name' => 'My Plugin',
    //     'function' => __NAMESPACE__ . '\\Controllers\\MyController::adminPage',
    //     'icon' => 'my-icon.png',
    //     'slug' => 'my-plugin',
    //     'subpages' => [
    //         ['name' => 'Settings', 'slug' => 'my-plugin-settings', 'function' => __NAMESPACE__ . '\\Controllers\\MyController::settingsPage'],
    //     ],
    // ],
];
