<?php

namespace CH;

defined('ABSPATH') or exit;

class Uninstall
{
    public function __construct()
    {
    }

    public static function index()
    {

        $uninstall = new Uninstall();
        $uninstall->delete_options(Config::get('options', []));

        if (Config::get('database.drop_tables_on_uninstall', false)) {
            $uninstall->drop_tables(Config::get('database.tables', []));
        }
    }

    public function delete_options($options)
    {
        foreach ($options as $key => $option) {
            // Strict comparison: loose `!= false` skips deletion of options
            // whose stored value is '0' or '' — both loosely equal to false.
            if (get_option($key) !== false) {
                delete_option($key);
            }
        }
    }

    /**
     * Drop the plugin custom tables. Only runs when the plugin developer
     * explicitly enables 'drop_tables_on_uninstall' in config/database.php;
     * by default tables (and their data) survive uninstallation.
     *
     * @param array $tables Table definitions from config/database.php
     */
    public function drop_tables($tables)
    {
        global $wpdb;

        foreach ($tables as $table_config) {
            $name = (string) ($table_config['name'] ?? '');
            if (!preg_match('/^[A-Za-z_]\w*$/', $name)) {
                continue;
            }
            $table_name = $wpdb->prefix . $name;
            // Table names cannot be parameterized; the regex above restricts
            // the identifier to a safe charset, as Install::create_tables does.
            $wpdb->query("DROP TABLE IF EXISTS `{$table_name}`");
        }
    }
}
