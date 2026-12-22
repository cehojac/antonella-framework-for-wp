<?php

// Dual guard: web access dies (neither constant exists); the Antonella console
// defines ANTONELLA_CLI to read this data file when no WordPress is present.
defined('ABSPATH') or defined('ANTONELLA_CLI') or exit;

return [
    // ['example', [CH\Controllers\ExampleController::class, 'example_shortcode']]
    // v1 syntax: ['example', __NAMESPACE__ . '\\Controllers\\ExampleController::example_shortcode']
];
