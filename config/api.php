<?php

// Dual guard: web access dies (neither constant exists); the Antonella console
// defines ANTONELLA_CLI to read this data file when no WordPress is present.
defined('ABSPATH') or defined('ANTONELLA_CLI') or exit;

return [
    'endpoint_name' => 'my-plugin-endpoint',
    'version' => 1,
    'routes' => [
        // @example Full route + explicit permission_callback (recommended):
        // [
        //     'route' => 'items/(?P<id>\d+)',
        //     'methods' => 'GET',
        //     'callback' => [CH\Controllers\ApiController::class, 'show'],
        //     'permission_callback' => [CH\Controllers\ApiController::class, 'can_view_item'],
        //     'args' => [
        //         'id' => ['validate_callback' => 'is_numeric'],
        //     ],
        // ],
        // Callback syntax (v1): __NAMESPACE__ . '\\Controllers\\ApiController::show'
        //
        // Legacy positional format (v1) still works:
        // ['items', 'POST', __NAMESPACE__ . '\\Controllers\\ApiController::store', '__return_true']
    ],
];
