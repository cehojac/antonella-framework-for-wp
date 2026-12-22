<?php

// Dual guard: web access dies (neither constant exists); the Antonella console
// defines ANTONELLA_CLI to read this data file when no WordPress is present.
defined('ABSPATH') or defined('ANTONELLA_CLI') or exit;

return [
    // Modern format (recommended): path to a directory containing block.json.
    // The block is registered on init via register_block_type().
    // @example ['path' => 'assets/blocks/my-block']
    //
    // Legacy format (v1): a string handle; assets/js/<name>.js and
    // assets/css/<name>.css are enqueued on enqueue_block_editor_assets.
    // @example 'my-legacy-block'
];
