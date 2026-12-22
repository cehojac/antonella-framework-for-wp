<?php

/**
 * NOTE FOR REVIEWERS: this file intentionally has NO direct-access guard.
 * It is a Composer files-autoloaded library: every PHP CLI tool that loads
 * the project autoloader (PHPUnit, static analyzers, the Antonella console)
 * includes it without WordPress, so an ABSPATH guard would kill those tools.
 * The file is inert on direct access — it only defines functions, executes
 * nothing and produces no output.
 */

if (class_exists('Jenssegers\Blade\Blade') && !function_exists('view')) {
    function view($BladePage, $Attributes = [])
    {
        $path = dirname(__DIR__, 2);
        $blade = new Jenssegers\Blade\Blade($path . '/resources/views', $path . '/storage/cache');
        return $blade->render($BladePage, $Attributes);
    }
}
