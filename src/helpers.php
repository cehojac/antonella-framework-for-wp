<?php

/**
 * Antonella Helpers
 * Dont Touch this file
 * for more info
 * https://antonellaframework.com/documentacion
 */

foreach (glob(__DIR__ . '/Helpers/*.php') as $filename) {
    require   $filename;
}

if (!function_exists('config')) {
    /**
     * Read a configuration value using dot-notation (file.key.subkey).
     * @see \CH\Config::get()
     *
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    function config(string $key, $default = null)
    {
        return \CH\Config::get($key, $default);
    }
}
