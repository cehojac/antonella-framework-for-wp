<?php

namespace CH;

defined('ABSPATH') or exit;

use CH\Config;

/**
 * WordPress REST API integration for Antonella Framework
 * @see Documentation: docs/configuration/api-endpoints.md for examples
 */
class Api
{
    /**
     * Register all API endpoints from configuration
     * Called automatically by the Hooks system
     */
    public static function index()
    {
        $endpoints = Config::get('api.routes', []);
        if (!empty($endpoints)) {
            self::register_endpoints($endpoints);
        }
    }
    
    /**
     * Register REST API endpoints
     * @param Config $config Framework configuration
     * @param array $endpoints Array of endpoint configurations
     */
    private static function register_endpoints($endpoints)
    {
        $endpoint_name = Config::get('api.endpoint_name', 'my-plugin-endpoint');
        $version = Config::get('api.version', 1);
        $namespace = $endpoint_name . '/v' . $version;
        
        foreach ($endpoints as $endpoint) {
            if (!self::is_valid_endpoint($endpoint)) {
                continue;
            }
            $route = $endpoint['route'] ?? $endpoint[0];
            // Explicit permission_callback per endpoint. Fail-closed
            // defaults: a keyed v2 route without the key requires login,
            // and an unresolvable declared callback denies access —
            // a typo must never silently expose the route.
            $permission_callback = $endpoint['permission_callback']
                ?? $endpoint[3]
                ?? (isset($endpoint['route']) ? 'is_user_logged_in' : '__return_true');
            $args = $endpoint['args'] ?? [];
            $callback = CallbackResolver::resolve($endpoint['callback'] ?? $endpoint[2]);
            $permission = CallbackResolver::resolve($permission_callback) ?? '__return_false';

            \register_rest_route(
                $namespace,
                '/' . ltrim($route, '/'),
                [
                    'methods' => $endpoint['methods'] ?? $endpoint[1],
                    'callback' => $callback,
                    'permission_callback' => $permission,
                    'args' => $args,
                ]
            );
        }
    }
    
    /**
     * Validate endpoint configuration.
     * Supports keyed arrays (route/methods/callback/permission_callback/args)
     * and the legacy positional format [route, methods, callback, permission].
     *
     * @param array $endpoint Endpoint configuration array
     * @return bool True if valid, false otherwise
     */
    private static function is_valid_endpoint($endpoint)
    {
        $route = $endpoint['route'] ?? $endpoint[0] ?? null;
        $methods = $endpoint['methods'] ?? $endpoint[1] ?? null;
        $callback = $endpoint['callback'] ?? $endpoint[2] ?? null;
        // Resolve once — is_resolvable() instantiating then resolve()
        // instantiating again would construct each controller twice.
        return !empty($route) && !empty($methods) && CallbackResolver::resolve($callback) !== null;
    }
}
