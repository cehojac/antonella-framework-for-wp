<?php

return [
    // POST request mappings: 'input_name' => callback
    // POST mappings require a `_wpnonce` field verified against the key as
    // nonce action (emit it in your form with wp_nonce_field('my_post_key')).
    // Opt out per key: 'my_post_key' => ['callback' => ..., 'nonce' => false]
    // Callback syntax (v2, IDE-navigable): [Controllers\MyController::class, 'handle_post']
    // Callback syntax (v1): __NAMESPACE__ . '\\Controllers\\MyController::handle_post'
    'submit_antonella_config' => __NAMESPACE__ . '\\Controllers\\ExampleController::process_form',
];
