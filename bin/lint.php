<?php

declare(strict_types=1);

// Command line only: never run this script through the web server.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/**
 * Syntax-check every PHP file in the project (php -l).
 *   php bin/lint.php
 *
 * Exits with code 1 if any file fails. No dependencies.
 */

$root = dirname(__DIR__);
$dirs = ['admin', 'bin', 'config', 'core', 'plugins', 'public', 'site', 'themes'];
$skip = [$root . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads'];

$files = [];
foreach ($dirs as $dir) {
    $path = $root . DIRECTORY_SEPARATOR . $dir;
    if (!is_dir($path)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        $real = $file->getPathname();
        foreach ($skip as $prefix) {
            if (str_starts_with($real, $prefix)) {
                continue 2;
            }
        }
        if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
            $files[] = $real;
        }
    }
}
sort($files);

$failed = 0;
foreach ($files as $file) {
    $output = [];
    $code = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $code);
    if ($code !== 0) {
        $failed++;
        echo implode(PHP_EOL, $output) . PHP_EOL;
    }
}

$checked = count($files);
if ($failed > 0) {
    fwrite(STDERR, "Lint failed: {$failed} of {$checked} files have syntax errors." . PHP_EOL);
    exit(1);
}

echo "Lint OK: {$checked} PHP files checked." . PHP_EOL;
