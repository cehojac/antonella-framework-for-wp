<?php
/**
 * security-check.php — standalone direct-file-access audit for Antonella v1 plugins.
 *
 * Any executable PHP file under src/ without `defined('ABSPATH') or exit;`
 * can be invoked directly by URL with no WordPress loaded: no login, no
 * nonces, no capability checks. This scanner fails (exit 1) when it finds
 * one, so it can gate builds and CI pipelines:
 *
 *   php security-check.php          scan and report
 *   php security-check.php --fix    insert missing guards automatically
 *
 * Zero dependencies — safe to run anywhere PHP CLI exists.
 */

$root = __DIR__;
$fix = in_array('--fix', $argv ?? [], true);

// Files intentionally unguarded: loaded by the console/composer outside
// WordPress, so a guard would kill legitimate uses. They only define
// functions or data — never execute logic at load time.
const EXEMPT = [
    '#^src/Commands/#',
    '#^src/helpers\.php$#',
    '#^helpers\.php$#',
    '#^src/Helpers/blade\.php$#',
    '#^src/Config\.php$#',
    '#^config/.*\.php$#',
];

const SKIP_DIRS = ['vendor', 'node_modules', 'dev', 'tests', 'docker', '.git'];

function phpFiles(string $dir): Generator
{
    $it = new RecursiveIteratorIterator(
        new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            function ($current) {
                return !$current->isDir() || !in_array($current->getFilename(), SKIP_DIRS, true);
            }
        )
    );
    foreach ($it as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            yield $file->getPathname();
        }
    }
}

function isExempt(string $rel): bool
{
    foreach (EXEMPT as $pattern) {
        if (preg_match($pattern, $rel)) {
            return true;
        }
    }
    return false;
}

/** True when the file holds executable code (not a silent placeholder, not data-only). */
function isExecutable(string $code): bool
{
    $body = preg_replace('/\/\*[\s\S]*?\*\/|\/\/[^\n]*/', '', $code);
    $body = trim((string) preg_replace('/<\?php|\?>/', '', (string) $body));
    if ($body === '' || $body === 'exit;' || str_starts_with($body, 'exit')) {
        return false; // "silence is golden" placeholder
    }
    if (str_starts_with($body, 'return')) {
        return false; // data-only file — warning territory, not executable
    }
    return true;
}

function insertGuard(string $path): bool
{
    $code = file_get_contents($path);
    if ($code === false) {
        return false;
    }
    // Already guarded — an actual guard construct, that is: merely using
    // the constant in a path does not protect the file.
    if (preg_match("/defined\s*\(\s*['\"](ABSPATH|WPINC)['\"]\s*\)/", $code)) {
        return false;
    }
    $lines = explode("\n", $code);
    $insertAt = null;
    foreach ($lines as $i => $line) {
        if (preg_match('/^\s*namespace\s+\S+\s*;/', $line)) {
            $insertAt = $i + 1;
            break;
        }
    }
    if ($insertAt === null) {
        if (!preg_match('/^\s*<\?php/', $lines[0] ?? '')) {
            return false; // mixed HTML/PHP — not safe to auto-fix
        }
        $insertAt = 1;
    }
    array_splice($lines, $insertAt, 0, ['', "defined('ABSPATH') or exit;"]);
    return file_put_contents($path, implode("\n", $lines)) !== false;
}

$violations = [];
foreach (phpFiles($root . '/src') as $file) {
    $rel = ltrim(substr(str_replace(chr(92), '/', $file), strlen(str_replace(chr(92), '/', $root))), '/');
    if (isExempt($rel)) {
        continue;
    }
    $code = file_get_contents($file);
    if ($code === false) {
        continue;
    }
    // An actual guard construct — using the constant in a path is not a guard.
    if (preg_match("/defined\s*\(\s*['\"](ABSPATH|WPINC)['\"]\s*\)/", $code)) {
        continue;
    }
    if (isExecutable($code)) {
        $violations[] = $rel;
    }
}

if ($violations === []) {
    echo "✅ security-check: all executable PHP files are guarded against direct access.\n";
    exit(0);
}

echo "🚨 security-check: " . count($violations) . " executable PHP file(s) reachable directly from the web:\n";
foreach ($violations as $rel) {
    echo "   • $rel\n";
}
echo "\n";
echo "   Why this matters: without `defined('ABSPATH') or exit;` anyone can invoke\n";
echo "   these files by URL with no WordPress loaded — no login, no nonces, no\n";
echo "   capability checks. This is a direct file access vulnerability class.\n";

if ($fix) {
    $fixed = 0;
    foreach ($violations as $rel) {
        if (insertGuard($root . '/' . $rel)) {
            echo "   🔧 guard inserted: $rel\n";
            $fixed++;
        } else {
            echo "   ⚠️  could not auto-fix: $rel — review manually\n";
        }
    }
    exit($fixed === count($violations) ? 0 : 1);
}

echo "\n   Fix automatically with: php security-check.php --fix\n";
exit(1);
