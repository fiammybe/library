#!/usr/bin/env php
<?php
/**
 * Builds dist/<module>-<version>.zip for an ImpressCMS module laid out as src/ + docs/.
 *
 * Generic: everything is derived from the location of this script (<root>/bin/).
 *  - module name: name of the repository folder (a leading "impresscms-module-" is dropped),
 *                 override with --name=<dirname>
 *  - version:     'version' and 'status_version' from <root>/src/icms_version.php
 *  - optional:    <root>/stub/<dir> folders (redirect stubs) and LICENSE, README.md, CHANGELOG.md
 *                 are added when present.
 *
 * Cross-platform (Windows, Linux, macOS); needs only PHP 7.4+ with the zip extension.
 * Usage: php bin/build-release.php [--name=<dirname>] [--exclude=<path in src/>]...
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

if (!class_exists(ZipArchive::class)) {
    fwrite(STDERR, "The PHP zip extension is required.\n");
    exit(1);
}

$root = dirname(__DIR__);

/** Module directory name: --name=<x> or the repository folder name. */
function moduleName(string $root, array $argv): string
{
    foreach (array_slice($argv, 1) as $arg) {
        if (strpos($arg, '--name=') === 0) {
            $name = substr($arg, 7);
            if (!preg_match('/^[A-Za-z0-9_-]+$/', $name)) {
                throw new RuntimeException("Invalid module name '$name'");
            }
            return $name;
        }
    }

    $name = preg_replace('/^impresscms-module-/', '', basename($root));
    if ($name === '' || $name === null) {
        throw new RuntimeException('Cannot determine the module name; use --name=<dirname>');
    }

    return $name;
}

/** Reads "<version>[-<status_version>]" from src/icms_version.php, spaces replaced by dashes. */
function readVersion(string $root): string
{
    $source = file_get_contents($root . '/src/icms_version.php');
    if ($source === false) {
        throw new RuntimeException('Cannot read src/icms_version.php');
    }

    $pattern = static function (string $key): string {
        return '/[\'"]' . $key . '[\'"]\s*=>\s*([\'"])([^\'"]*)\1/';
    };

    $version = '';
    $status = '';
    if (preg_match($pattern('version'), $source, $m)) {
        $version = trim($m[2]);
    }
    if (preg_match($pattern('status_version'), $source, $m)) {
        $status = trim($m[2]);
    }
    if ($version === '' && $status === '') {
        throw new RuntimeException("Cannot read 'version' or 'status_version' from src/icms_version.php");
    }

    if ($status === $version) {
        $status = '';
    }

    return str_replace(' ', '-', trim($version . ' ' . $status));
}

/** True when $relative is one of the excluded paths or lies below one (paths relative to src/). */
function isExcluded(string $relative, array $exclude): bool
{
    foreach ($exclude as $path) {
        if ($relative === $path || strpos($relative, $path . '/') === 0) {
            return true;
        }
    }

    return false;
}

/** Values of every --exclude=<path> argument, relative to src/ (e.g. --exclude=rector.php). */
function excludes(array $argv): array
{
    $paths = [];
    foreach (array_slice($argv, 1) as $arg) {
        if (strpos($arg, '--exclude=') === 0) {
            $paths[] = trim(str_replace('\\', '/', substr($arg, 10)), '/');
        }
    }

    return $paths;
}

/**
 * Adds a directory tree (or single file) to the archive under $target, with forward slashes.
 */
function addTree(ZipArchive $zip, string $source, string $target, array $exclude = []): void
{
    if (is_file($source)) {
        if (!$zip->addFile($source, $target)) {
            throw new RuntimeException("Cannot add $source");
        }
        return;
    }

    $zip->addEmptyDir($target);
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    $entries = [];
    foreach ($iterator as $item) {
        $relative = str_replace('\\', '/', $iterator->getSubPathname());
        if (isExcluded($relative, $exclude)) {
            continue;
        }
        $entries[$relative] = $item->isDir();
    }
    ksort($entries);
    foreach ($entries as $relative => $isDir) {
        $path = $source . '/' . $relative;
        $ok = $isDir ? $zip->addEmptyDir("$target/$relative") : $zip->addFile($path, "$target/$relative");
        if (!$ok) {
            throw new RuntimeException("Cannot add $path");
        }
    }
}

try {
    if (!is_file($root . '/src/icms_version.php')) {
        throw new RuntimeException("$root/src/icms_version.php not found; is this script located in <module>/bin/?");
    }

    $name = moduleName($root, $argv);
    $version = readVersion($root);
    $distDir = $root . '/dist';
    if (!is_dir($distDir) && !mkdir($distDir, 0777, true) && !is_dir($distDir)) {
        throw new RuntimeException("Cannot create $distDir");
    }

    $out = $distDir . '/' . $name . '-' . $version . '.zip';
    if (is_file($out) && !unlink($out)) {
        throw new RuntimeException("Cannot remove old $out");
    }

    $zip = new ZipArchive();
    if ($zip->open($out, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException("Cannot create $out");
    }

    $zip->addEmptyDir('modules');
    addTree($zip, $root . '/src', "modules/$name", excludes($argv));

    // Optional redirect stubs: stub/<dir> -> modules/<dir>
    $stubs = is_dir($root . '/stub') ? glob($root . '/stub/*', GLOB_ONLYDIR) : [];
    foreach ($stubs ?: [] as $stub) {
        addTree($zip, $stub, 'modules/' . basename($stub));
    }

    foreach (['LICENSE', 'README.md', 'CHANGELOG.md'] as $file) {
        if (is_file("$root/$file")) {
            addTree($zip, "$root/$file", "modules/$name/$file");
        }
    }
    if (is_dir($root . '/docs')) {
        addTree($zip, $root . '/docs', "modules/$name/docs");
    }

    if (!$zip->close()) {
        throw new RuntimeException("Cannot write $out");
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Build failed: ' . $e->getMessage() . "\n");
    exit(1);
}

echo $out, "\n";
