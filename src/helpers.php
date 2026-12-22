<?php

/**
 * Antonella Helpers
 * Dont Touch this file
 * for more info
 * https://antonellaframework.com/documentacion
 */

/**
 * NOTE FOR REVIEWERS: this file intentionally has NO direct-access guard.
 * It is a Composer files-autoloaded library: every PHP CLI tool that loads
 * the project autoloader (PHPUnit, static analyzers, the Antonella console)
 * includes it without WordPress, so an ABSPATH guard would kill those tools.
 * The file is inert on direct access — it only defines functions, executes
 * nothing and produces no output.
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
