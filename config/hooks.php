<?php

return [
    // POST mappings require a `_wpnonce` field verified against the key as
    // nonce action (emit it in your form with wp_nonce_field('my_post_key')).
    // Opt out per key: 'my_post_key' => ['callback' => ..., 'nonce' => false]
    // @example 'post' => ['my_post_key' => __NAMESPACE__ . '\\Controllers\\MyController::handle_post']
    'post' => [
        'submit_antonella_config' => __NAMESPACE__ . '\\Controllers\\ExampleController::process_form',
    ],
    // @example 'get' => ['my_get_key' => __NAMESPACE__ . '\\Controllers\\MyController::handle_get']
    'get' => [
    ],
    // @example ['the_content', __NAMESPACE__ . '\\Controllers\\MyController::filter_content', 10, 1]
    'add_filter' => [
    ],
    // @example ['init', __NAMESPACE__ . '\\Controllers\\MyController::boot', 10, 0]
    'add_action' => [
    ],
];
