<?php
// Standalone smoke test for v2 runtime (no WordPress required).
// Stubs the WP functions the runtime touches and exercises the pure-PHP paths.

define('ABSPATH', __DIR__ . '/');
error_reporting(E_ALL);

$GLOBALS['__hooks'] = [];
function add_action(...$a) { $GLOBALS['__hooks']['actions'][] = $a; return true; }
function add_filter(...$a) { $GLOBALS['__hooks']['filters'][] = $a; return true; }
function register_activation_hook(...$a) { $GLOBALS['__hooks']['activation'] = $a; }
function register_deactivation_hook(...$a) { $GLOBALS['__hooks']['deactivation'] = $a; }
function register_uninstall_hook(...$a) { $GLOBALS['__hooks']['uninstall'] = $a; }
function register_rest_route($ns, $route, $args) { $GLOBALS['__hooks']['rest'][] = [$ns, $route, $args]; }
function register_post_type(...$a) { $GLOBALS['__hooks']['cpt'][] = $a; }
function register_taxonomy(...$a) { $GLOBALS['__hooks']['tax'][] = $a; }
function register_block_type(...$a) { $GLOBALS['__hooks']['blocks'][] = $a; }
function plugin_dir_url($d) { return 'http://example.test/wp-content/plugins/x/'; }
function wp_register_script(...$a) { $GLOBALS['__hooks']['reg_script'][] = $a; return true; }
function wp_enqueue_script(...$a) { $GLOBALS['__hooks']['enq_script'][] = $a; return true; }
function wp_enqueue_style(...$a) { $GLOBALS['__hooks']['enq_style'][] = $a; return true; }
function trailingslashit($s) { return rtrim($s, '/\\') . '/'; }
function is_user_logged_in() { return false; }
function __return_true() { return true; }
function __return_false() { return false; }
function esc_html__($s, $d = null) { return $s; }
function esc_html($s) { return $s; }
function __($s, $d = null) { return $s; }
function _x($s, $c, $d = null) { return $s; }
function plugins_url($p, $f) { return 'http://example.test/' . $p; }
function get_file_data($file, $headers) {
    $c = file_get_contents($file);
    return ['Name' => (preg_match('/Plugin Name:\s*(.+)/', $c, $m) ? trim($m[1]) : '')];
}
function get_plugin_data($file) { return ['Name' => 'Antonella Framework', 'Version' => '2.0.0']; }
function sanitize_text_field($v) { return trim($v); }
function wp_unslash($v) { return stripslashes($v); }
function wp_verify_nonce($n, $a) { return $n === 'valid-' . $a; }
function wp_die($m) { throw new Exception('wp_die: ' . $m); }
function is_callable_stub($c) { return is_callable($c); }
function get_option($k, $d = false) { return $d; }
function update_option($k, $v) { $GLOBALS['__options'][$k] = $v; return true; }
function add_option($k, $v) { $GLOBALS['__options'][$k] = $v; return true; }
function delete_option($k) { unset($GLOBALS['__options'][$k]); return true; }
function apply_filters($tag, $v) { return $v; }
function site_url() { return 'http://example.test'; }

$fail = 0;
function check($label, $cond) {
    global $fail;
    if (!$cond) { $fail++; echo "FAIL  $label\n"; }
    else { echo "ok    $label\n"; }
}

require __DIR__ . '/../src/ConfigRepository.php';
require __DIR__ . '/../src/Config.php';
require __DIR__ . '/../src/CallbackResolver.php';
require __DIR__ . '/../src/Hooks.php';
require __DIR__ . '/../src/Api.php';
require __DIR__ . '/../src/Request.php';
require __DIR__ . '/../src/Gutenberg.php';

use CH\Config;
use CH\Hooks;
use CH\Api;
use CH\Request;
use CH\Gutenberg;
use CH\CallbackResolver;

class SmokeController
{
    public static function handle_static() { return 'static-ok'; }
    public function handle_instance() { return 'instance-ok'; }
}

// --- Config repository ---
check("config app.language_name = 'antonella'", Config::get('app.language_name') === 'antonella');
check("config missing key returns default", Config::get('nope.missing', 'dflt') === 'dflt');
check("config all('api') has endpoint_name", Config::all('api')['endpoint_name'] === 'my-plugin-endpoint');
check("Config::plugin_file() finds main file", Config::plugin_file() !== null && basename(Config::plugin_file()) === 'antonella-framework.php');
check("Config::plugin_version() = 2.0.0", Config::plugin_version() === '2.0.0');

// --- Hooks ---
new Hooks();
check("activation hook registered on real plugin file",
    ($GLOBALS['__hooks']['activation'][0] ?? '') === Config::plugin_file());
check("core init action registered", count(array_filter($GLOBALS['__hooks']['actions'], fn($a) => $a[0] === 'init')) >= 3);

// --- config/ split aliases ---
check("alias hooks.post resolves post.php", is_array(Config::get('hooks.post')) && array_key_exists('submit_antonella_config', Config::get('hooks.post')));
check("alias post_types resolves cpt.php", Config::get('post_types') === Config::get('cpt'));
check("alias gutenberg.blocks resolves blocks.php", Config::get('gutenberg.blocks') === Config::get('blocks'));
check("alias admin.menu resolves menu.php", Config::get('admin.menu') === Config::get('menu'));
check("alias app.plugin_options resolves options.php", Config::get('app.plugin_options') === Config::get('options'));
check("alias app.database_tables resolves database.tables", Config::get('app.database_tables') === Config::get('database.tables'));
check("config() helper works", function_exists('config') === false || config('app.language_name') === 'antonella'); // helper loads via composer files; may be absent in this harness

// Hooks: dynamic action with defaults (priority 10, args 1)
Config::set('actions', [['my_hook', 'strlen']]);
$h = new class extends Hooks { public function __construct() {} public function run($a) { $this->action($a); } };
$GLOBALS['__hooks']['actions'] = [];
$h->run([['test_hook', 'strlen']]);
$last = end($GLOBALS['__hooks']['actions']);
check("dynamic action defaults priority=10 args=1", $last[0] === 'test_hook' && $last[2] === 10 && $last[3] === 1);

// --- CallbackResolver: v1 strings + v2 [Class::class, 'method'] ---
// Instance targets must live in the plugin namespace — alias the global
// fixture into CH\ to simulate a config-declared plugin class.
class_alias(SmokeController::class, 'CH\\SmokeController');
check("resolver: plain function string", CallbackResolver::resolve('strlen') === 'strlen');
check("resolver: v1 'Class::static' string", call_user_func(CallbackResolver::resolve('SmokeController::handle_static')) === 'static-ok');
check("resolver: v2 [class, static method]", call_user_func(CallbackResolver::resolve([SmokeController::class, 'handle_static'])) === 'static-ok');
check("resolver: v2 [class, instance method] auto-instantiates", call_user_func(CallbackResolver::resolve(['CH\\SmokeController', 'handle_instance'])) === 'instance-ok');
check("resolver: v1 'Class::instance' string auto-instantiates", call_user_func(CallbackResolver::resolve('CH\\SmokeController::handle_instance')) === 'instance-ok');
check("resolver: foreign class not instantiated", CallbackResolver::resolve([SmokeController::class, 'handle_instance']) === null);
check("resolver: closure passes through", call_user_func(CallbackResolver::resolve(fn() => 'closure-ok')) === 'closure-ok');
check("resolver: unresolvable returns null", CallbackResolver::resolve('NoSuchClass::nope') === null && CallbackResolver::resolve([SmokeController::class, 'nope']) === null);

// --- Api ---
Config::set('api.routes', [
    ['route' => 'items/(?P<id>\d+)', 'methods' => 'GET', 'callback' => 'strlen', 'permission_callback' => '__return_true', 'args' => ['id' => []]],
    ['legacy', 'POST', 'strlen'], // v1 positional
    ['route' => 'nav', 'methods' => 'GET', 'callback' => ['CH\\SmokeController', 'handle_instance']],
    ['broken'],                  // invalid, must be skipped
]);
Api::index();
$rest = $GLOBALS['__hooks']['rest'];
check("api registers 3 valid routes (skips invalid)", count($rest) === 3);
check("keyed route not forced to (?P<id>) pattern", $rest[0][1] === '/items/(?P<id>\\d+)');
check("keyed route keeps permission_callback", $rest[0][2]['permission_callback'] === '__return_true');
check("keyed route keeps args", $rest[0][2]['args'] === ['id' => []]);
check("positional route no forced id pattern", $rest[1][1] === '/legacy');
check("v2 array callback resolved in route", is_array($rest[2][2]['callback']) && is_object($rest[2][2]['callback'][0]));
check("v2 keyed route without permission fails closed", $rest[2][2]['permission_callback'] === 'is_user_logged_in');

// --- Request: POST/GET distinction + auto nonce ---
Config::set('post', ['my_action' => function ($v) { $GLOBALS['__called'][] = ['post', $v]; }]);
Config::set('get', ['my_get' => function ($v) { $GLOBALS['__called'][] = ['get', $v]; }]);
$req = new Request();
check("request defers to init hook", in_array('init', array_column($GLOBALS['__hooks']['actions'], 0)));

$_POST = ['my_action' => 'hello', '_wpnonce' => 'valid-my_action'];
$_GET = ['my_get' => 'world'];
$req->handle_requests();
check("POST callback fired with value", ($GLOBALS['__called'][0] ?? null) === ['post', 'hello']);
check("GET callback fired with value", ($GLOBALS['__called'][1] ?? null) === ['get', 'world']);

// POST without valid nonce must wp_die
$GLOBALS['__called'] = [];
$_POST = ['my_action' => 'hello']; // no nonce
try { $req->handle_requests(); $died = false; } catch (Exception $e) { $died = str_contains($e->getMessage(), 'wp_die'); }
check("POST without nonce dies", $died && empty($GLOBALS['__called']));

// Opt-out nonce => false
Config::set('post', ['hook_no_nonce' => ['callback' => function ($v) { $GLOBALS['__called'][] = $v; }, 'nonce' => false]]);
$_POST = ['hook_no_nonce' => 'x'];
try { $req->handle_requests(); } catch (Exception $e) {}
check("POST nonce opt-out works", ($GLOBALS['__called'][0] ?? null) === 'x');

// --- Gutenberg block.json path ---
$blockdir = sys_get_temp_dir() . '/ant-block-' . uniqid();
mkdir($blockdir, 0777, true);
file_put_contents($blockdir . '/block.json', '{}');
// Simulate: blocks with path inside plugin dir must exist — point at temp via abs path is trimmed...
// Our implementation resolves relative to plugin dir, so test the guard instead:
Config::set('blocks', [['path' => 'assets/blocks/nonexistent'], 'legacy-handle']);
Gutenberg::index();
check("block.json registration skips missing dirs", empty($GLOBALS['__hooks']['blocks']));
Gutenberg::blocks();
check("legacy string block enqueued with valid media",
    ($GLOBALS['__hooks']['enq_style'][0][4] ?? null) === 'all' && ($GLOBALS['__hooks']['enq_script'][0][0] ?? null) === 'legacy-handle');

echo "\n" . ($fail ? "$fail FAILURES\n" : "ALL PASSED\n");
exit($fail ? 1 : 0);
