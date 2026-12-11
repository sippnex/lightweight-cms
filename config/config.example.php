<?php

declare(strict_types=1);

/**
 * Copy to config.php and adjust for your local MySQL / site.
 * bin/install.php writes config.php for you. config.php is git-ignored: never commit it.
 * Keys are documented in README.md ("Configuration").
 */
return [
    'app_name' => 'Lightweight CMS',
    'site_name' => 'Demo Site',
    'footer_text' => 'Demo Site. Alle Rechte vorbehalten.',
    'meta_description' => 'Demo Site', // homepage <meta name="description">
    'locale' => 'de', // <html lang> on public pages
    'theme' => 'default', // folder in themes/
    'logo' => null, // optional logo URL override, otherwise theme.json "logo"
    'base_url' => '', // reserved, currently unused
    'debug' => true, // set to false in production

    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'lightweight_cms',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],

    'session_name' => 'lightweight_cms_session',

    'uploads' => [
        'max_bytes' => 5 * 1024 * 1024, // 5 MB (PHP upload_max_filesize/post_max_size must allow it too)
    ],
];
