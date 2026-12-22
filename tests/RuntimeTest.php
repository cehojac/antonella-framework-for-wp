<?php
/**
 * PHPUnit coverage for the v2 runtime — the standalone tests/smoke.php
 * remains for CLI-driven checks; this suite runs under `php antonella test`
 * (phpunit) and exercises security-hardening behaviour.
 */

namespace CH\Controllers {
    // Fixture living in the plugin namespace — the resolver must be able
    // to instantiate config-declared callbacks like this one.
    class FixtureCtrl
    {
        public function go() { return 'went'; }
    }
}

namespace CH\Models {
    class ModelProbe extends Model
    {
        protected static string $table = 'probe';
        public static function probe(): void
        {
            static::validIdent('id; DROP TABLE users');
        }
    }
}

namespace {
    use PHPUnit\Framework\TestCase;
    use CH\Config;
    use CH\CallbackResolver;
    use CH\Api;
    use CH\Uninstall;
    use CH\Models\ModelProbe;

    class RuntimeTest extends TestCase
    {
        protected function setUp(): void
        {
            $GLOBALS['__hooks'] = [];
            Config::set('api', [
                'endpoint_name' => 'test-api',
                'version' => 1,
                'routes' => [],
            ]);
        }

        public function test_callback_resolver_accepts_plugin_class_instance(): void
        {
            $cb = CallbackResolver::resolve([\CH\Controllers\FixtureCtrl::class, 'go']);
            $this->assertIsArray($cb);
            $this->assertInstanceOf(\CH\Controllers\FixtureCtrl::class, $cb[0]);
        }

        public function test_callback_resolver_rejects_foreign_class_instantiation(): void
        {
            // A class outside the plugin namespace must never be instantiated
            // from config — arbitrary autoloadable classes could have ctor
            // side-effects.
            $this->assertNull(CallbackResolver::resolve([\Exception::class, 'getMessage']));
            $this->assertNull(CallbackResolver::resolve([RuntimeTest::class, 'setUp']));
        }

        public function test_callback_resolver_keeps_strings_and_closures(): void
        {
            $this->assertSame('__return_true', CallbackResolver::resolve('__return_true'));
            $fn = fn() => 'x';
            $this->assertSame($fn, CallbackResolver::resolve($fn));
        }

        public function test_api_keyed_route_without_permission_fails_closed(): void
        {
            Config::set('api.routes', [[
                'route' => 'items',
                'methods' => 'GET',
                'callback' => '__return_true',
                // no permission_callback — must default to logged-in, not public
            ]]);
            Api::index();
            $perm = $GLOBALS['__hooks']['rest'][0][2]['permission_callback'] ?? null;
            $this->assertSame('is_user_logged_in', $perm);
        }

        public function test_api_unresolvable_permission_denies(): void
        {
            Config::set('api.routes', [[
                'route' => 'items',
                'methods' => 'GET',
                'callback' => '__return_true',
                'permission_callback' => 'nonexistent_function_xyz',
            ]]);
            Api::index();
            $perm = $GLOBALS['__hooks']['rest'][0][2]['permission_callback'] ?? null;
            $this->assertSame('__return_false', $perm);
        }

        public function test_model_rejects_bad_identifiers(): void
        {
            $this->expectException(\InvalidArgumentException::class);
            ModelProbe::probe();
        }

        public function test_plugin_file_prefers_namespaced_constant(): void
        {
            // Multi-plugin coexistence: each Antonella plugin defines its own
            // <Vendor>\<Slug>\ANTONELLA_PLUGIN_FILE; a same-named global from
            // another plugin must not leak into this one's lifecycle hooks.
            if (!defined('CH\\ANTONELLA_PLUGIN_FILE')) {
                define('CH\\ANTONELLA_PLUGIN_FILE', '/tmp/own-plugin.php');
            }
            if (!defined('ANTONELLA_PLUGIN_FILE')) {
                define('ANTONELLA_PLUGIN_FILE', '/tmp/other-plugin.php');
            }
            $this->assertSame('/tmp/own-plugin.php', Config::plugin_file());
        }

        public function test_uninstall_drops_tables_when_enabled(): void
        {
            $wpdb = new class {
                public $prefix = 'wp_';
                public $queries = [];
                public function query($sql) { $this->queries[] = $sql; return true; }
            };
            $GLOBALS['wpdb'] = $wpdb;

            Config::set('database.tables', [
                ['name' => 'bookings'],
                ['name' => 'bad; DROP TABLE users'],
            ]);
            Config::set('database.drop_tables_on_uninstall', true);

            try {
                Uninstall::index();
                $this->assertSame(['DROP TABLE IF EXISTS `wp_bookings`'], $wpdb->queries);
            } finally {
                Config::set('database.tables', []);
                Config::set('database.drop_tables_on_uninstall', false);
                unset($GLOBALS['wpdb']);
            }
        }

        public function test_uninstall_retains_tables_by_default(): void
        {
            $wpdb = new class {
                public $prefix = 'wp_';
                public $queries = [];
                public function query($sql) { $this->queries[] = $sql; return true; }
            };
            $GLOBALS['wpdb'] = $wpdb;

            Config::set('database.tables', [['name' => 'bookings']]);
            Config::set('database.drop_tables_on_uninstall', false);

            try {
                Uninstall::index();
                // Default posture: table data survives uninstall — no DROP at all.
                $this->assertSame([], $wpdb->queries);
            } finally {
                Config::set('database.tables', []);
                unset($GLOBALS['wpdb']);
            }
        }

        public function test_uninstall_deletes_options_with_falsy_string_values(): void
        {
            // Regression: loose `!= false` used to skip deleting options whose
            // stored value is '0' or '' — both loosely equal to false in PHP.
            $GLOBALS['__options']['guitar_count'] = '0';
            $GLOBALS['__options']['empty_str'] = '';

            (new Uninstall())->delete_options(['guitar_count' => '0', 'empty_str' => '']);

            $this->assertArrayNotHasKey('guitar_count', $GLOBALS['__options']);
            $this->assertArrayNotHasKey('empty_str', $GLOBALS['__options']);
        }
    }
}
