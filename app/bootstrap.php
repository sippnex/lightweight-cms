<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Theme.php';
require_once __DIR__ . '/MediaUploader.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'PageRepository' => __DIR__ . '/Repositories/PageRepository.php',
        'PostRepository' => __DIR__ . '/Repositories/PostRepository.php',
        'NavRepository' => __DIR__ . '/Repositories/NavRepository.php',
        'HomeSectionRepository' => __DIR__ . '/Repositories/HomeSectionRepository.php',
        'MediaRepository' => __DIR__ . '/Repositories/MediaRepository.php',
        'HomeController' => __DIR__ . '/Controllers/HomeController.php',
        'PageController' => __DIR__ . '/Controllers/PageController.php',
        'PostController' => __DIR__ . '/Controllers/PostController.php',
        'AdminAuthController' => __DIR__ . '/Controllers/Admin/AuthController.php',
        'AdminDashboardController' => __DIR__ . '/Controllers/Admin/DashboardController.php',
        'AdminPageController' => __DIR__ . '/Controllers/Admin/PageController.php',
        'AdminPostController' => __DIR__ . '/Controllers/Admin/PostController.php',
        'AdminNavController' => __DIR__ . '/Controllers/Admin/NavController.php',
        'AdminHomeSectionController' => __DIR__ . '/Controllers/Admin/HomeSectionController.php',
        'AdminMediaController' => __DIR__ . '/Controllers/Admin/MediaController.php',
    ];
    if (isset($map[$class])) {
        require_once $map[$class];
    }
});

$sessionName = (string) config('session_name', 'lightweight_cms_session');
session_name($sessionName);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (config('debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}
