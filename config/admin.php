<?php

// Dual guard: web access dies (neither constant exists); the Antonella console
// defines ANTONELLA_CLI to read this data file when no WordPress is present.
defined('ABSPATH') or defined('ANTONELLA_CLI') or exit;

return [
    // Admin dashboard widgets and files
    'dashboard' => [
        // @example 
        //     'slug' => 'my_widget_slug',
        //     'name' => 'My Dashboard Widget',
        //     'function' => __NAMESPACE__ . '\\Admin\\PageAdmin::DashboardExample',
        //     'callback' => '',
        //     'args' => '',
        // 
    ],

    // @example ['/assets/css/dashboard-widget.css']
    'files_dashboard' => [],

    // Plugin menu pages moved to config/menu.php
];
