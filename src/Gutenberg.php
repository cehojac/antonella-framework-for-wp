<?php

namespace CH;

defined('ABSPATH') or exit;

use CH\Config;

class Gutenberg
{
    public function __construct()
    {
    }

    /**
     * Register blocks that ship a block.json (modern format).
     * Runs on init.
     *
     * @return void
     */
    public static function index()
    {
        $blocks = Config::get('blocks', []);
        $plugin_dir = dirname(__DIR__);

        foreach ((array) $blocks as $block) {
            if (!is_array($block) || empty($block['path'])) {
                continue;
            }
            $dir = trailingslashit($plugin_dir) . trim($block['path'], '/');
            if (file_exists($dir . '/block.json')) {
                \register_block_type($dir);
            }
        }
    }

    /**
     * Enqueue legacy blocks (script/style handles resolved from assets/).
     * Runs on enqueue_block_editor_assets.
     *
     * @return void
     */
    public static function blocks()
    {
        // Load Gutenberg blocks from configuration (with legacy fallback)
        $blocks = Config::get('blocks', []);
        
        foreach ((array) $blocks as $block) {
            if (!is_string($block)) {
                continue;
            }
            \wp_register_script(
                $block,
                \plugin_dir_url(__DIR__) . 'assets/js/' . $block . '.js',
                ['wp-blocks', 'wp-i18n', 'wp-element', 'wp-components', 'wp-editor' ],
                '1.0.0',
                true
            );
            \wp_enqueue_style(
                $block . '-css',
                \plugin_dir_url(__DIR__) . 'assets/css/' . $block . '.css',
                [ 'wp-edit-blocks' ],
                '1.0.0',
                'all'
            );
            // Enqueue the block script after registering
            \wp_enqueue_script($block);
        }
    }
}
