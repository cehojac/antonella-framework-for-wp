<?php

namespace CH;

defined('ABSPATH') or exit;

use CH\Config;

/**
 * Install Class - Handles plugin installation, database setup and updates
 * 
 * This class manages all database operations during plugin activation including:
 * - Table creation using WordPress dbDelta() function
 * - Column additions with proper validation
 * - Plugin options setup
 * - Error handling and logging
 * 
 * @package Antonella Framework
 * @version 2.0.0
 * @since 1.0.0
 */
class Install
{
    /**
     * Database charset for tables
     * @var string
     */
    private static $charset_collate;
    
    /**
     * WordPress database object
     * @var \wpdb
     */
    private static $wpdb;
    
    /**
     * Installation errors log
     * @var array
     */
    private static $errors = array();

    /**
     * Constructor - Initialize database properties
     */
    public function __construct()
    {
        global $wpdb;
        self::$wpdb = $wpdb;
        self::$charset_collate = $wpdb->get_charset_collate();
    }

    /**
     * Main installation function - Entry point for plugin activation
     * 
     * @since 1.0.0
     * @return void
     */
    public static function index()
    {
        try {
            $install = new Install();
            
            // Log installation start
    
            
            // Create/update database tables
            $database_tables = Config::get('database.tables', []);
            if (!empty($database_tables)) {
                $install->create_tables($database_tables);
            }
            
            // Add new columns to existing tables
            $table_updates = Config::get('database.updates', []);
            if (!empty($table_updates)) {
                $install->update_table_columns($table_updates);
            }
            
            // Setup plugin options
            $plugin_options = Config::get('options', []);
            if (!empty($plugin_options)) {
                $install->setup_plugin_options($plugin_options);
            }
            
            // Update plugin version
            $install->update_plugin_version();

            // Flush rewrite rules so custom post type / taxonomy permalinks
            // work immediately. CPTs normally register on `init`, which does
            // not run for a freshly activated plugin in this request — so we
            // register them manually first, otherwise flush_rewrite_rules()
            // would generate rules without them and permalinks would 404.
            PostTypes::index();
            flush_rewrite_rules();
            
        } catch (\Exception $e) {
            self::$errors[] = 'Installation failed: ' . $e->getMessage();
    
            
            // Show admin notice on error
            add_action('admin_notices', array(__CLASS__, 'show_installation_errors'));
        }
    }

    /**
     * Create database tables using WordPress dbDelta function
     * 
     * @since 1.0.0
     * @param array $tables Array of table definitions
     * @return bool Success status
     */
    public function create_tables($tables)
    {
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        $success = true;
        
        foreach ($tables as $table_config) {
            try {
                // Table names are developer-authored config, but validate the
                // identifier anyway — a bad name must fail loudly, not produce
                // malformed SQL.
                if (!preg_match('/^[A-Za-z_]\w*$/', (string) ($table_config['name'] ?? ''))) {
                    throw new \Exception("Invalid table name in config/database.php: " . var_export($table_config['name'] ?? null, true)); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- exception message for developers, never printed to output
                }
                $table_name = self::$wpdb->prefix . $table_config['name'];

                // Skip dbDelta when the table already exists: re-running it
                // on an existing AUTO_INCREMENT table produces invalid ALTERs
                // (e.g. `ALTER COLUMN id SET DEFAULT ''` under MySQL 8). Schema
                // evolution belongs in config 'updates' → update_table_columns.
                $wpdb = self::$wpdb;
                $existing = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_name));
                if ($existing === $table_name) {
                    continue;
                }

                // Build complete SQL with proper formatting for dbDelta
                $sql = "CREATE TABLE `{$table_name}` (\n";
                $sql .= $table_config['columns'] . "\n";
                $sql .= ") " . self::$charset_collate . ";";
                
                // Use dbDelta for intelligent table creation/updates
                $result = dbDelta($sql);
                
                // Check if table creation was successful
                if (empty($result)) {
                    throw new \Exception(esc_html("Failed to create table: {$table_name}"));
                }
                
            } catch (\Exception $e) {
                self::$errors[] = "Table creation error: " . $e->getMessage();
                $success = false;
            }
        }
        
        return $success;
    }

    /**
     * Add columns to existing tables with proper validation
     * 
     * @since 1.0.0
     * @param array $updates Array of table update configurations
     * @return bool Success status
     */
    public function update_table_columns($updates)
    {
        $success = true;
        
        foreach ($updates as $table_name => $columns) {
            $full_table_name = self::$wpdb->prefix . $table_name;
            
            // Verify table exists first
            if (!$this->table_exists($full_table_name)) {
                self::$errors[] = "Cannot update columns: Table '{$full_table_name}' does not exist";
                $success = false;
                continue;
            }
            
            foreach ($columns as $column) {
                try {
                    $this->add_column_if_not_exists($full_table_name, $column);
                } catch (\Exception $e) {
                    self::$errors[] = "Column addition error: " . $e->getMessage();
                    $success = false;
                }
            }
        }
        
        return $success;
    }

    /**
     * Add column to table if it doesn't exist
     * 
     * @since 1.0.0
     * @param string $table_name Full table name with prefix
     * @param array $column Column configuration
     * @return bool True if column was added, false if already exists
     */
    private function add_column_if_not_exists($table_name, $column)
    {
        // Check if column already exists
        // Use information_schema for better prepared statement compatibility
        global $wpdb;
        $column_exists = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s AND COLUMN_NAME = %s",
                $table_name,
                $column['name']
            )
        );
        
        if (!empty($column_exists)) {
            return false; // Column already exists
        }
        
        // Column name is an identifier — %i prepares it correctly (esc_sql
        // only escapes string literals and would be wrong here). The column
        // 'definition' is developer-authored DDL by design (it IS the schema
        // fragment), so it cannot be escaped — only the identifier can.
        if (!preg_match('/^[A-Za-z_]\w*$/', (string) ($column['name'] ?? ''))) {
            throw new \Exception("Invalid column name in config/database.php: " . var_export($column['name'] ?? null, true)); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- exception message for developers, never printed to output
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- identifiers go through %i; the concatenated 'definition' is developer-authored DDL by design (it IS the schema fragment and cannot be placeholder-escaped)
        $result = self::$wpdb->query(
            self::$wpdb->prepare(
                'ALTER TABLE %i ADD COLUMN %i ' . $column['definition'],
                $table_name,
                $column['name']
            )
        );
        
        if ($result === false) {
            throw new \Exception(esc_html("Failed to add column '{$column['name']}' to table '{$table_name}'"));
        }
        
        return true;
    }

    /**
     * Check if a table exists in the database
     * 
     * @since 1.0.0
     * @param string $table_name Full table name with prefix
     * @return bool True if table exists
     */
    private function table_exists($table_name)
    {
        // Use information_schema for better prepared statement compatibility
        global $wpdb;
        $table_exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s",
                $table_name
            )
        );
        
        return $table_exists === $table_name;
    }

    /**
     * Setup plugin options with proper handling
     * 
     * @since 1.0.0
     * @param array $options Plugin options to set
     * @return void
     */
    public function setup_plugin_options($options)
    {
        foreach ($options as $key => $option) {
            // Use add_option which won't overwrite existing values
            $result = add_option($key, $option);
            

        }
    }

    /**
     * Update plugin version in database
     * 
     * @since 1.0.0
     * @return void
     */
    private function update_plugin_version()
    {
        $current_version = get_option('antonella_framework_version', '0.0.0');
        $new_version = Config::plugin_version();
        
        if ($new_version && version_compare($current_version, $new_version, '<')) {
            update_option('antonella_framework_version', $new_version);

        }
    }

    /**
     * Show installation errors in admin notices
     * 
     * @since 1.0.0
     * @return void
     */
    public static function show_installation_errors()
    {
        if (!empty(self::$errors)) {
            echo '<div class="notice notice-error"><p>';
            echo esc_html(__('Antonella Framework installation encountered errors. Check error logs for details.', 'antonella-framework'));
            echo '</p></div>';
        }
    }

    /**
     * Get installation errors (for debugging)
     * 
     * @since 1.0.0
     * @return array Array of error messages
     */
    public static function get_errors()
    {
        return self::$errors;
    }
}
