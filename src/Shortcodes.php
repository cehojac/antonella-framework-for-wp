<?php

namespace CH;

defined('ABSPATH') or exit;

use CH\Config;

class Shortcodes
{
    public function __construct()
    {
    }

    public static function index()
    {
        $filter = Config::get('shortcodes', []);
        // add_shortcode('example', array('Shortcodes','example_function'));
        if ($filter) {
            foreach ($filter as $data) {
                $callback = CallbackResolver::resolve($data[1] ?? null);
                if (isset($data[0]) && $callback !== null) {
                    \add_shortcode($data[0], $callback);
                }
            }
        }
    }
    /*
    * shortcode example
    * @info: https://codex.wordpress.org/Shortcode
    * @return string
    */
    public function example_function($atts)
    {
        extract(
            shortcode_atts(
                array(
                'data1' => 1,
                'data2'   => 1
                ),
                $atts
            )
        );
        return ("<div>$content</div>");
    }
}
