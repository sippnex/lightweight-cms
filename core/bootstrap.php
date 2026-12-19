<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

// Finds classes by file name: class PageRepository lives in core/repositories/PageRepository.php.
spl_autoload_register(static function (string $class): void {
    $root = dirname(__DIR__);
    foreach (['core', 'core/repositories', 'site/controllers', 'admin/controllers'] as $folder) {
        $file = $root . '/' . $folder . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

$sessionName = (string) config('session_name', 'lightweight_cms_session');
session_name($sessionName);
if (session_status() !== PHP_SESSION_ACTIVE) {
    // The session cookie: not readable by JavaScript, not sent with requests from other websites,
    // only over HTTPS when the site uses it. Strict mode refuses session IDs the server did not create.
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

SecurityHeaders::sendBasic();

if (config('debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}
