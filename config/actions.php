<?php

// Dual guard: web access dies (neither constant exists); the Antonella console
// defines ANTONELLA_CLI to read this data file when no WordPress is present.
defined('ABSPATH') or defined('ANTONELLA_CLI') or exit;

return [
    // WordPress add_action() entries:
    // [hook_name, callback, priority (default 10), accepted_args (default 1)]
    // Callback syntax (v2, IDE-navigable): [Controllers\MyController::class, 'boot']
    // @example ['init', [CH\Controllers\MyController::class, 'boot'], 10, 0]
    // @example ['init', __NAMESPACE__ . '\\Controllers\\MyController::boot', 10, 0] (v1)
];
