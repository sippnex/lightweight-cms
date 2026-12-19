<?php

declare(strict_types=1);

/**
 * Default configuration (layer 1). Do not put secrets here.
 * Override it in config/config.php (layer 2, git-ignored, written by bin/install.php)
 * and/or with CMS_* environment variables (layer 3, used by Docker).
 * Keys are documented in README.md ("Configuration").
 */
return [
    'app_name' => 'Lightweight CMS',
    'site_name' => 'Demo Site',
    'footer_text' => 'Demo Site. All rights reserved.',
    'meta_description' => 'Demo Site', // homepage <meta name="description">
    'locale' => 'en', // language of the public site (en or de), fallback language of the admin
    'theme' => 'default', // folder in themes/
    'logo' => null, // optional logo URL override, otherwise theme.json "logo"
    'base_url' => '', // reserved, currently unused
    'debug' => false, // true shows PHP errors: only while developing (Docker sets CMS_DEBUG=true)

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
