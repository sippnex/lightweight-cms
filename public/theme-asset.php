<?php

declare(strict_types=1);

/**
 * Serves theme and plugin assets for Apache when /themes/... or /plugins/... is rewritten here.
 */
require_once dirname(__DIR__) . '/core/Theme.php';
require_once __DIR__ . '/theme-mime.php';

$path = $_GET['path'] ?? '';
if (!is_string($path) || $path === '') {
    http_response_code(404);
    exit('Not found');
}

$area = ($_GET['area'] ?? '') === 'plugins' ? 'plugins' : 'themes';
$requestPath = '/' . $area . '/' . ltrim($path, '/');
$file = Theme::resolvePublicAsset($requestPath);
if ($file === null) {
    http_response_code(404);
    exit('Not found');
}

theme_send_file($file);
