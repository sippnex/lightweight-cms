<?php

declare(strict_types=1);

// Router script for PHP built-in server: php -S localhost:8080 -t public public/router.php

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

require_once dirname(__DIR__) . '/core/Theme.php';

// Files of themes and plugins.
$themeAsset = Theme::resolvePublicAsset($path);
if ($themeAsset !== null) {
    require_once __DIR__ . '/theme-mime.php';
    theme_send_file($themeAsset);
    return true;
}

require __DIR__ . '/index.php';
