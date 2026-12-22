<?php

namespace CH;

defined('ABSPATH') or exit;

class Desactivate
{
    /*
    *
    */
    public static function index()
    {
        // Remove the custom post type / taxonomy rewrite rules. Subtlety:
        // during the deactivation hook the plugin is still loaded for this
        // request, so its CPTs are still registered and flush_rewrite_rules()
        // would regenerate the rules WITH them. Deleting the cache instead
        // makes WordPress regenerate the rules lazily on the next request —
        // when this plugin is no longer active.
        delete_option('rewrite_rules');
    }
}
