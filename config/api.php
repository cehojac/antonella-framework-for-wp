<?php

return [
    'endpoint_name' => 'my-plugin-endpoint',
    'version' => 1,
    'routes' => [
        // @example Full route + explicit permission_callback (recommended):
        // [
        //     'route' => 'items/(?P<id>\d+)',
        //     'methods' => 'GET',
        //     'callback' => __NAMESPACE__ . '\\Controllers\\ApiController::show',
        //     'permission_callback' => __NAMESPACE__ . '\\Controllers\\ApiController::can_view_item',
        //     'args' => [
        //         'id' => ['validate_callback' => 'is_numeric'],
        //     ],
        // ],
        //
        // Legacy positional format (v1) still works:
        // ['items', 'POST', __NAMESPACE__ . '\\Controllers\\ApiController::store', '__return_true']
    ],
];
