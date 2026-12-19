<?php

declare(strict_types=1);

function theme_mime_type(string $file): string
{
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    return match ($ext) {
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg', 'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        default => 'application/octet-stream',
    };
}

function theme_send_file(string $file): void
{
    header('Content-Type: ' . theme_mime_type($file));
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . (string) filesize($file));
    readfile($file);
}
