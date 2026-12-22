<?php

// Dual guard: web access dies (neither constant exists); the Antonella console
// defines ANTONELLA_CLI to read this data file when no WordPress is present.
defined('ABSPATH') or defined('ANTONELLA_CLI') or exit;

return [
    // Core app config
    'language_name' => 'antonella',
    'plugin_prefix' => 'ch_nella',

    // Plugin options moved to config/options.php
    // Database tables/updates moved to config/database.php
];
