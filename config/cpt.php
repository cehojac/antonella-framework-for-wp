<?php

// Dual guard: web access dies (neither constant exists); the Antonella console
// defines ANTONELLA_CLI to read this data file when no WordPress is present.
defined('ABSPATH') or defined('ANTONELLA_CLI') or exit;

return [
    // @example [
    //     'book' => [
    //         'labels' => [
    //             'name' => _x('Books', 'Post type general name', 'antonella'),
    //             'singular_name' => _x('Book', 'Post type singular name', 'antonella'),
    //         ],
    //         'args' => [
    //             'public' => true,
    //             'has_archive' => true,
    //             'supports' => ['title', 'editor', 'thumbnail'],
    //             'show_in_rest' => true,
    //         ],
    //     ],
    // ]
];
