<?php

// Dual guard: web access dies (neither constant exists); the Antonella console
// defines ANTONELLA_CLI to read this data file when no WordPress is present.
defined('ABSPATH') or defined('ANTONELLA_CLI') or exit;

return [
    // Custom tables created via dbDelta() on activation.
    // @example
    // 'tables' => [
    //     [
    //         'name' => 'my_table',
    //         'columns' => "id BIGINT(20) unsigned NOT NULL AUTO_INCREMENT, name VARCHAR(191) NOT NULL, PRIMARY KEY (id)",
    //     ],
    // ],
    'tables' => [],

    // Columns added to existing tables on activation.
    // @example
    // 'updates' => [
    //     'my_table' => [
    //         ['name' => 'new_col', 'definition' => 'VARCHAR(191) NOT NULL DEFAULT ""'],
    //     ],
    // ],
    'updates' => [],

    // Whether custom tables (and all their data) are dropped when the plugin
    // is uninstalled. Defaults to false so data survives accidental uninstalls.
    // Set to true only if you are sure the data must be wiped on removal.
    'drop_tables_on_uninstall' => false,
];
