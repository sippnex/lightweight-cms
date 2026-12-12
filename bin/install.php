<?php

declare(strict_types=1);

/**
 * Interactive installer:
 *   php bin/install.php
 *
 * Creates database, schema, seed data, config.php, and admin user.
 */

$root = dirname(__DIR__);
$configPath = $root . '/config/config.php';
$opts = getopt('', [
    'host::',
    'port::',
    'user::',
    'pass::',
    'db::',
    'admin-email::',
    'admin-pass::',
    'admin-name::',
    'theme::',
    'site-name::',
    'yes::',
]);

echo "Lightweight CMS Installer\n";
echo "=========================\n\n";

$nonInteractive = array_key_exists('yes', $opts);
$host = $opts['host'] ?? ($nonInteractive ? '127.0.0.1' : ask('MySQL host', '127.0.0.1'));
$port = $opts['port'] ?? ($nonInteractive ? '3306' : ask('MySQL port', '3306'));
$user = $opts['user'] ?? ($nonInteractive ? 'root' : ask('MySQL user', 'root'));
$pass = array_key_exists('pass', $opts)
    ? (string) $opts['pass']
    : ($nonInteractive ? '' : ask('MySQL password', ''));
$dbName = $opts['db'] ?? ($nonInteractive ? 'lightweight_cms' : ask('Database name', 'lightweight_cms'));
$adminEmail = $opts['admin-email'] ?? ($nonInteractive ? 'admin@example.local' : ask('Admin e-mail', 'admin@example.local'));
$adminPassword = $opts['admin-pass'] ?? ($nonInteractive ? 'change-me' : ask('Admin password', 'change-me'));
$adminName = $opts['admin-name'] ?? ($nonInteractive ? 'Administrator' : ask('Admin name', 'Administrator'));
$theme = $opts['theme'] ?? ($nonInteractive ? 'default' : ask('Theme (folder in themes/)', 'default'));
$siteName = $opts['site-name'] ?? ($nonInteractive ? 'My Website' : ask('Site name', 'My Website'));

try {
    $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '``', $dbName) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . str_replace('`', '``', $dbName) . '`');

    runSqlFile($pdo, $root . '/sql/schema.sql');

    // Clean slate so re-running install does not duplicate seed rows.
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (['plugin_items', 'plugins', 'media', 'home_sections', 'nav_items', 'posts', 'pages', 'users'] as $table) {
        $pdo->exec('TRUNCATE TABLE `' . $table . '`');
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    runSqlFile($pdo, $root . '/sql/seed.sql');

    $hash = password_hash($adminPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        'INSERT INTO users (email, password_hash, name) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), name = VALUES(name)'
    );
    $stmt->execute([$adminEmail, $hash, $adminName]);

    $configData = [
        'app_name' => 'Lightweight CMS',
        'site_name' => $siteName,
        'footer_text' => rtrim($siteName, '.') . '. All rights reserved.',
        'locale' => 'en',
        'theme' => $theme,
        'logo' => null,
        'meta_description' => $siteName,
        'base_url' => '',
        'debug' => true,
        'db' => [
            'host' => $host,
            'port' => (int) $port,
            'name' => $dbName,
            'user' => $user,
            'pass' => $pass,
            'charset' => 'utf8mb4',
        ],
        'session_name' => 'lightweight_cms_session',
        'uploads' => [
            'max_bytes' => 5 * 1024 * 1024,
        ],
    ];
    $config = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($configData, true) . ";\n";

    if (!is_dir(dirname($configPath))) {
        mkdir(dirname($configPath), 0775, true);
    }
    file_put_contents($configPath, $config);

    echo "\nInstallation complete.\n";
    echo "Config written to config/config.php\n";
    echo "Admin login: {$adminEmail}\n";
    echo "Start server: php -S localhost:8080 -t public public/router.php\n";
    echo "Open: http://localhost:8080/ and http://localhost:8080/admin/login\n";
} catch (Throwable $e) {
    fwrite(STDERR, "\nInstall failed: " . $e->getMessage() . "\n");
    exit(1);
}

function ask(string $label, string $default = '', bool $silentDefault = false): string
{
    $suffix = $default !== '' ? " [{$default}]" : '';
    echo $label . $suffix . ': ';
    $line = fgets(STDIN);
    if ($line === false) {
        return $default;
    }
    $value = trim($line);
    return $value === '' ? $default : $value;
}

function runSqlFile(PDO $pdo, string $path): void
{
    if (!is_file($path)) {
        throw new RuntimeException('SQL file missing: ' . $path);
    }
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('Could not read: ' . $path);
    }
    // Strip line comments, then split on ';' only outside of quoted strings
    // (seed HTML contains entities like &amp; which must not split statements).
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    foreach (splitSqlStatements($sql) as $statement) {
        $pdo->exec($statement);
    }
    echo 'Applied ' . basename($path) . "\n";
}

/**
 * @return list<string>
 */
function splitSqlStatements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $length = strlen($sql);
    $quote = null;

    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];

        if ($quote !== null) {
            $buffer .= $char;
            if ($char === '\\' && $i + 1 < $length) {
                $buffer .= $sql[++$i];
                continue;
            }
            if ($char === $quote) {
                // SQL escaped quote: ''
                if ($char === "'" && $i + 1 < $length && $sql[$i + 1] === "'") {
                    $buffer .= $sql[++$i];
                    continue;
                }
                $quote = null;
            }
            continue;
        }

        if ($char === "'" || $char === '"') {
            $quote = $char;
            $buffer .= $char;
            continue;
        }

        if ($char === ';') {
            $statement = trim($buffer);
            if ($statement !== '') {
                $statements[] = $statement;
            }
            $buffer = '';
            continue;
        }

        $buffer .= $char;
    }

    $statement = trim($buffer);
    if ($statement !== '') {
        $statements[] = $statement;
    }

    return $statements;
}
