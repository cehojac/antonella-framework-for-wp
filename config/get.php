<?php

// Dual guard: web access dies (neither constant exists); the Antonella console
// defines ANTONELLA_CLI to read this data file when no WordPress is present.
defined('ABSPATH') or defined('ANTONELLA_CLI') or exit;

return [
    // GET request mappings: 'input_name' => callback
    // GET mappings never require a nonce.
    // @example 'my_get_key' => __NAMESPACE__ . '\\Controllers\\MyController::handle_get'
];
