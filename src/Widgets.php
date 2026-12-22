<?php

namespace CH;

defined('ABSPATH') or exit;

use CH\Config;

class Widgets
{
    public function __construct()
    {
    }

    public static function index()
    {
        $filter = Config::get('widgets', []);
        if (is_array($filter) && count($filter) > 0) {
            foreach ($filter as $data) {
                // Accept 'Vendor\\WidgetClass' or [WidgetClass::class]
                $class = is_array($data) ? ($data[0] ?? null) : $data;
                if (is_string($class) && class_exists($class)) {
                    \register_widget($class);
                }
            }
        }
    }
}
