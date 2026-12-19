<?php

declare(strict_types=1);

// Command line only: never run this script through the web server.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/**
 * Turns off two-factor authentication for one admin who lost both the phone and the recovery codes.
 * The admin then logs in with the password only and can set it up again under My account.
 *   php bin/reset-two-factor.php admin@example.com
 *   docker compose exec web php bin/reset-two-factor.php admin@example.com
 */

require dirname(__DIR__) . '/core/helpers.php';
require dirname(__DIR__) . '/core/Database.php';
require dirname(__DIR__) . '/core/repositories/UserRepository.php';

$email = trim($argv[1] ?? '');
if ($email === '') {
    fwrite(STDERR, "Usage: php bin/reset-two-factor.php <email>\n");
    exit(1);
}
$users = new UserRepository();
$user = $users->findByEmail($email);
if ($user === null) {
    fwrite(STDERR, "No user with the email {$email}.\n");
    exit(1);
}
$users->updateTwoFactor((int) $user['id'], null, null, null);
echo "Two-factor authentication is off for {$email}. Other sessions of this user have been logged out.\n";
