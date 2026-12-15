<?php

namespace CH;

class Uninstall
{
    public function __construct()
    {
    }

    public static function index()
    {

        $uninstall = new Uninstall();
        $uninstall->delete_options(Config::get('app.plugin_options', []));
    }

    public function delete_options($options)
    {
        foreach ($options as $key => $option) {
            if (get_option($key) != false) {
                delete_option($key);
            }
        }
    }
}
