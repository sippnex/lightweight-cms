<?php

declare(strict_types=1);

// Command line only: never run this script through the web server.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/**
 * One-off: create media table on an existing database.
 *   php bin/migrate-media.php
 */

require dirname(__DIR__) . '/core/helpers.php';
require dirname(__DIR__) . '/core/Database.php';

$sql = file_get_contents(dirname(__DIR__) . '/sql/migrate-media.sql');
if ($sql === false) {
    fwrite(STDERR, "Could not read sql/migrate-media.sql\n");
    exit(1);
}

Database::pdo()->exec($sql);
echo "media table ready.\n";
