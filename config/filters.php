<?php

// Dual guard: web access dies (neither constant exists); the Antonella console
// defines ANTONELLA_CLI to read this data file when no WordPress is present.
defined('ABSPATH') or defined('ANTONELLA_CLI') or exit;

return [
    // WordPress add_filter() entries:
    // [hook_name, callback, priority (default 10), accepted_args (default 1)]
    // Callback syntax (v2, IDE-navigable): [Controllers\MyController::class, 'filter_content']
    // @example ['the_content', [CH\Controllers\MyController::class, 'filter_content'], 10, 1]
    // @example ['the_content', __NAMESPACE__ . '\\Controllers\\MyController::filter_content', 10, 1] (v1)
];
