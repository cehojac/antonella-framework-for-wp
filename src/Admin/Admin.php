<?php

namespace CH\Admin;

defined('ABSPATH') or exit;

use CH\Config;
use CH\MenuIcon;
use CH\Security;
use CH\CallbackResolver;

class Admin
{
    public $plugin_prefix;
    public $plugin_menu;

    public function __construct()
    {
        // Load from new config repository (with legacy fallback)
        $this->plugin_prefix = Config::get('app.plugin_prefix', 'antonella');
        $this->plugin_menu   = Config::get('menu', []);
    }
    /*
     * Admin Menu Page
     *
     */
    public static function menu()
    {
        $admin = new Admin();
        $admin->menu_generator($admin->plugin_menu);
    }

    /**
     * Backend Menu Generator
     * @param array Config::config_menu
     * @ver 1.0
     */
    public function menu_generator($params)
    {
        foreach ($params as $param) {
            $callback = CallbackResolver::resolve($param['function'] ?? null);
            if ($callback === null) {
                continue;
            }
            $capability = $param['capability'] ?? 'manage_options';
            if (is_array($param['path'] ?? null) && $param['path'][0] == 'page') {
                $icon = MenuIcon::resolve($param['icon'] ?? '');
                add_menu_page($param['name'], $param['name'], $capability, $param['slug'], $callback, $icon);
                if (isset($param['subpages'])) {
                    foreach ($param['subpages'] as $subpage) {
                        $sub_callback = CallbackResolver::resolve($subpage['function'] ?? null);
                        if ($sub_callback === null) {
                            continue;
                        }
                        add_submenu_page(
                            $param['slug'],
                            $subpage['name'],
                            $subpage['name'],
                            'manage_options',
                            $subpage['slug'],
                            $sub_callback
                        );
                    }
                }
            } elseif ($param['path'][0] == 'subpage') {
                add_submenu_page(
                    $param['path'][1],
                    $param['name'],
                    $param['name'],
                    'manage_options',
                    $param['slug'],
                    $callback
                );
            } elseif ($param['path'][0] == 'option') {
                add_options_page($param['name'], $param['name'], 'manage_options', $param['slug'], $callback);
            }
        }
    }

    public function option_page()
    {
        // Check user capabilities
        Security::check_user_capability('manage_options');

        return ('Hello World !!');
    }
}
