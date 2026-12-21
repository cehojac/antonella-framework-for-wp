<?php
namespace CH\Admin;

defined('ABSPATH') or exit;

use CH\Config;
use CH\CallbackResolver;

class Dashboard
{
    public $array_dashboard;
    public $files_dashboard;
    public function __construct()
    {
        $this->array_dashboard = Config::get('admin.dashboard', []);
        $this->files_dashboard = Config::get('admin.files_dashboard', []);
    }

    public static function index()
    {
        $dashboard= new Dashboard;
        $datas=$dashboard->array_dashboard;
        // Skip individual entries with empty names — checking only
        // $datas[0] would gate the whole list on the first row.
        foreach($datas as $data)
        {
            if (($data['name'] ?? '') === '' || ($data['slug'] ?? '') === '') {
                continue;
            }
            $callback = CallbackResolver::resolve($data['function'] ?? null);
            if ($callback === null) {
                continue;
            }
            $control = isset($data['callback']) && $data['callback'] !== ''
                ? CallbackResolver::resolve($data['callback'])
                : null;
            wp_add_dashboard_widget($data['slug'],$data['name'],$callback,$control,$data['args'] ?? null);
        }
    }

    public function scripts($hook)
    {
        
        if( 'index.php' != $hook ) {
            return;
        }
        $datas=$this->files_dashboard;
        foreach($datas as $data)
        {
             wp_enqueue_style( 'dashboard-widget-styles', plugins_url( '', __FILE__ ) . $data, array(), '1.0.0' );
        }
	   
    }
}