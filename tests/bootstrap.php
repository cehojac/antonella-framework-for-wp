<?php
/**
 * PHPUnit bootstrap — runs plugin unit tests WITHOUT a WordPress install.
 *
 * Defines ABSPATH and minimal stubs for the WP functions the runtime and
 * generated code touch. Extend per-test as needed; integration tests that
 * need a real WP belong behind the docker environment, not here.
 */

define('ABSPATH', dirname(__DIR__) . '/');
define('WPINC', 'wp-includes');
error_reporting(E_ALL);

require dirname(__DIR__) . '/vendor/autoload.php';

$GLOBALS['__hooks'] = [];
$GLOBALS['__options'] = [];

// Hooks / registration -------------------------------------------------------
if (!function_exists('add_action')) {
    function add_action(...$a) { $GLOBALS['__hooks']['actions'][] = $a; return true; }
    function add_filter(...$a) { $GLOBALS['__hooks']['filters'][] = $a; return true; }
    function do_action(...$a) { return null; }
    function apply_filters($tag, $v) { return $v; }
    function register_activation_hook(...$a) { $GLOBALS['__hooks']['activation'] = $a; }
    function register_deactivation_hook(...$a) { $GLOBALS['__hooks']['deactivation'] = $a; }
    function register_uninstall_hook(...$a) { $GLOBALS['__hooks']['uninstall'] = $a; }
    function register_rest_route($ns, $route, $args) { $GLOBALS['__hooks']['rest'][] = [$ns, $route, $args]; }
    function register_post_type(...$a) { $GLOBALS['__hooks']['cpt'][] = $a; }
    function register_taxonomy(...$a) { $GLOBALS['__hooks']['tax'][] = $a; }
    function register_block_type(...$a) { $GLOBALS['__hooks']['blocks'][] = $a; }
    function register_post_meta(...$a) { $GLOBALS['__hooks']['meta'][] = $a; }
    function register_widget(...$a) { $GLOBALS['__hooks']['widgets'][] = $a; }
    function add_shortcode(...$a) { $GLOBALS['__hooks']['shortcodes'][] = $a; }
}

// Options / users ------------------------------------------------------------
if (!function_exists('get_option')) {
    function get_option($k, $d = false) { return $GLOBALS['__options'][$k] ?? $d; }
    function update_option($k, $v) { $GLOBALS['__options'][$k] = $v; return true; }
    function add_option($k, $v) { $GLOBALS['__options'][$k] = $v; return true; }
    function delete_option($k) { unset($GLOBALS['__options'][$k]); return true; }
    function current_user_can(...$a) { return true; }
    function is_user_logged_in() { return false; }
    function __return_true() { return true; }
    function __return_false() { return false; }
}

// Sanitize / escape / i18n ---------------------------------------------------
if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field($v) { return trim(strip_tags((string) $v)); }
    function sanitize_title($v) { return strtolower(trim((string) $v)); }
    function absint($v) { return abs((int) $v); }
    function wp_unslash($v) { return is_string($v) ? stripslashes($v) : $v; }
    function esc_html($v) { return htmlspecialchars((string) $v, ENT_QUOTES); }
    function esc_attr($v) { return htmlspecialchars((string) $v, ENT_QUOTES); }
    function esc_url($v) { return (string) $v; }
    function esc_sql($v) { return (string) $v; }
    function esc_html__($v, $d = null) { return $v; }
    function esc_html_e($v, $d = null) { echo $v; }
    function esc_html_x($v, $c, $d = null) { return $v; }
    function __($v, $d = null) { return $v; }
    function _e($v, $d = null) { echo $v; }
    function _x($v, $c, $d = null) { return $v; }
    function _n($s, $p, $n, $d = null) { return $n === 1 ? $s : $p; }
    function number_format_i18n($n, $d = 0) { return number_format($n, $d); }
}

// Request / nonce ------------------------------------------------------------
if (!function_exists('wp_verify_nonce')) {
    function wp_verify_nonce($n, $a) { return $n === 'valid-' . $a; }
    function wp_create_nonce($a) { return 'valid-' . $a; }
    function wp_nonce_field($a, $n = '_wpnonce', $r = true, $e = true) {
        $f = '<input type="hidden" name="' . $n . '" value="valid-' . $a . '">';
        if ($e) { echo $f; }
        return $f;
    }
    function wp_die($m) { throw new \Exception('wp_die: ' . $m); }
    function wp_send_json_success($d = null) { throw new \Exception('json success'); }
}

// Paths / URLs ---------------------------------------------------------------
if (!function_exists('plugins_url')) {
    function plugins_url($p = '', $f = '') { return 'http://example.test/wp-content/plugins/x/' . ltrim($p, '/'); }
    function plugin_dir_url($d) { return 'http://example.test/wp-content/plugins/x/'; }
    function plugin_dir_path($d) { return dirname($d) . '/'; }
    function trailingslashit($s) { return rtrim($s, '/\\') . '/'; }
    function site_url($p = '') { return 'http://example.test' . $p; }
    function home_url($p = '') { return 'http://example.test' . $p; }
    function admin_url($p = '') { return 'http://example.test/wp-admin/' . $p; }
    function get_file_data($file, $headers) {
        $c = (string) @file_get_contents($file);
        $out = [];
        foreach ($headers as $k => $h) {
            $out[$k] = preg_match('/' . preg_quote($h) . ':\s*(.+)/', $c, $m) ? trim($m[1]) : '';
        }
        return $out;
    }
    function get_plugin_data($file) {
        return ['Name' => 'Plugin', 'Version' => '2.0.0'];
    }
}

// Posts / meta ---------------------------------------------------------------
if (!function_exists('get_post_meta')) {
    function get_post_meta($id, $k, $s = true) { return ''; }
    function get_post_type($p = null) { return 'post'; }
    function is_singular($t = null) { return true; }
    function get_the_ID() { return 1; }
    function wp_insert_post($d, $e = false) { return 1; }
    function get_posts(...$a) { return []; }
}

// Enqueue / blocks -----------------------------------------------------------
if (!function_exists('wp_enqueue_script')) {
    function wp_register_script(...$a) { return true; }
    function wp_enqueue_script(...$a) { return true; }
    function wp_enqueue_style(...$a) { return true; }
    function get_block_wrapper_attributes($a = []) { return 'class="wp-block"'; }
    function rest_ensure_response($d) { return $d; }
    function is_wp_error($t) { return $t instanceof WP_Error; }
}

if (!class_exists('WP_Error')) {
    class WP_Error {
        public function __construct(public string $code = '', public string $message = '', public mixed $data = null) {}
    }
    class WP_REST_Request {
        private array $params = [];
        public function get_param($k) { return $this->params[$k] ?? null; }
        public function set_param($k, $v) { $this->params[$k] = $v; }
    }
}
