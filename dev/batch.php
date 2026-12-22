<?php
/**
 * Batch script example — `php antonella batch` executes each entry as a
 * shell command, in order. The command also looks for ./batch.php first
 * and accepts --file=path/to/your-script.php for custom locations.
 *
 * This file lives in dev/ on purpose: dev/ is excluded from the
 * production .zip by .antonellaignore, so your automation never ships.
 */
return [
    // Examples — uncomment and adapt to your workflow:
    // 'composer install',
    // 'php antonella test',
    // 'php antonella build',
];
