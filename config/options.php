<?php

// Dual guard: web access dies (neither constant exists); the Antonella console
// defines ANTONELLA_CLI to read this data file when no WordPress is present.
defined('ABSPATH') or defined('ANTONELLA_CLI') or exit;

return [
    // Plugin options stored in the database (option_name => default value).
    // Created on activation via add_option(), deleted on uninstall.
    // @example 'my_option_key' => 'default_value'
];
