<?php

/**
 * No modify this file !!!
 */

namespace CH;

defined('ABSPATH') or exit;

use CH\Config;

class Request
{
    public $post_data = array();
    public $get_data = array();

    /**
     * Defer processing to the init hook so WordPress is fully loaded
     * (pluggable functions, current user, nonces) before handling input.
     * @return void
     */
    public function __construct()
    {
        \add_action('init', [$this, 'handle_requests']);
    }

    /**
     * Process the configured POST and GET mappings.
     * @return void
     */
    public function handle_requests()
    {
        $this->process(Config::get('post', []), 'POST');
        $this->process(Config::get('get', []), 'GET');
    }

    /**
     * Verify nonce for security
     * @param string $nonce_name The name of the nonce field
     * @param string $action The action name for the nonce
     * @return void
     */
    public function verify_nonce($nonce_name, $action)
    {
        // Sanitize and unslash POST data before verification
        $nonce_value = isset($_POST[$nonce_name]) ? sanitize_text_field(wp_unslash($_POST[$nonce_name])) : '';
        
        if (empty($nonce_value) || !wp_verify_nonce($nonce_value, $action)) {
            wp_die(esc_html__('Security check failed', 'antonella-framework'));
        }
    }

    /**
     * process function
     * Process the request input for the given HTTP method.
     *
     * POST mappings verify a `_wpnonce` field automatically, using the
     * mapping key as nonce action (emit it with wp_nonce_field($key)).
     * Opt out per mapping with ['callback' => ..., 'nonce' => false],
     * e.g. for stateless webhooks. GET mappings never require a nonce.
     *
     * @param array  $datas  Config array of key => callback (or options array)
     * @param string $method 'POST' or 'GET'
     * @return void
     */
    public function process($datas, $method = 'POST')
    {
        $source = $method === 'POST' ? $_POST : $_GET;

        foreach ((array) $datas as $key => $data) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verified below for POST; not required for GET
            if (!isset($source[$key])) {
                continue;
            }

            $callback = $data;
            $verify_nonce = ($method === 'POST');
            // Options-array syntax: ['callback' => ..., 'nonce' => bool]
            if (!is_callable($data) && is_array($data) && !isset($data[0])) {
                $callback = $data['callback'] ?? null;
                $verify_nonce = $data['nonce'] ?? ($method === 'POST');
            }

            if ($verify_nonce) {
                $this->verify_nonce('_wpnonce', $key);
            }

            $callback = CallbackResolver::resolve($callback);
            // Only scalar input is forwarded — `?key[]=x` arrays would
            // TypeError in sanitize_text_field and are never valid here.
            if ($callback !== null && is_scalar($source[$key])) {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verified above for POST; not required for GET
                $sanitized_value = sanitize_text_field(wp_unslash($source[$key]));
                call_user_func_array($callback, [$sanitized_value]);
            }
        }
    }
}
