<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function config(?string $key = null, mixed $default = null): mixed
{
    static $config = null;
    if ($config === null) {
        $config = load_config(dirname(__DIR__) . '/config');
    }
    if ($key === null) {
        return $config;
    }
    $parts = explode('.', $key);
    $value = $config;
    foreach ($parts as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/**
 * Environment variables that override config keys (used by Docker, handy for CI and hosting).
 */
const CONFIG_ENV_MAP = [
    'CMS_DB_HOST' => 'db.host',
    'CMS_DB_PORT' => 'db.port',
    'CMS_DB_NAME' => 'db.name',
    'CMS_DB_USER' => 'db.user',
    'CMS_DB_PASS' => 'db.pass',
    'CMS_SITE_NAME' => 'site_name',
    'CMS_THEME' => 'theme',
    'CMS_DEBUG' => 'debug',
];

/**
 * Build the configuration in three layers, later ones win:
 *   1. config/config.example.php  (committed defaults)
 *   2. config/config.php          (local file, git-ignored, written by bin/install.php)
 *   3. CMS_* environment variables (see CONFIG_ENV_MAP)
 * Fails if neither config.php nor any CMS_* variable is present, so a forgotten setup is noticed.
 */
function load_config(string $dir): array
{
    $config = require $dir . '/config.example.php';

    $localPath = $dir . '/config.php';
    $hasLocal = is_file($localPath);
    if ($hasLocal) {
        $config = array_replace_recursive($config, require $localPath);
    }

    $hasEnv = false;
    foreach (CONFIG_ENV_MAP as $var => $path) {
        $value = getenv($var);
        if ($value === false) {
            continue;
        }
        $hasEnv = true;
        $value = match ($path) {
            'db.port' => (int) $value,
            'debug' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            default => $value,
        };
        $target = &$config;
        foreach (explode('.', $path) as $part) {
            if (!is_array($target)) {
                $target = [];
            }
            $target = &$target[$part];
        }
        $target = $value;
        unset($target);
    }

    if (!$hasLocal && !$hasEnv) {
        throw new RuntimeException(
            'Missing configuration: run "php bin/install.php", copy config/config.example.php to config/config.php, '
            . 'or set CMS_* environment variables (see README).'
        );
    }

    return $config;
}

function redirect(string $path, int $status = 302): never
{
    header('Location: ' . $path, true, $status);
    exit;
}

/** Send JSON and stop, for endpoints that are called by JavaScript. */
function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/**
 * URL of a local CSS or JS file with its modification time (?v=…). Browsers then load the file again after
 * an update instead of using an old copy from their cache. Other URLs (for example a CDN) stay as they are.
 */
function asset_url(string $url): string
{
    if (!str_starts_with($url, '/') || str_starts_with($url, '//') || str_contains($url, '?')) {
        return $url;
    }
    $file = Theme::resolvePublicAsset($url) ?? dirname(__DIR__) . '/public' . $url;
    return is_file($file) ? $url . '?v=' . filemtime($file) : $url;
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function request_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($uri, PHP_URL_PATH) ?: '/';
    $path = rawurldecode($path);
    if ($path !== '/' && str_ends_with($path, '/')) {
        $path = rtrim($path, '/');
    }
    return $path === '' ? '/' : $path;
}

/** True for /admin and everything below it, but not for paths like /administration. */
function is_admin_path(string $path): bool
{
    return $path === '/admin' || str_starts_with($path, '/admin/');
}

function slugify(string $text): string
{
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'page';
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || $token === '' || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $token)) {
        http_response_code(403);
        exit(t('error.csrf'));
    }
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return is_string($value) ? $value : null;
}

function view(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $file = Theme::viewPath($name);
    if ($file === null) {
        throw new RuntimeException('View not found: ' . $name);
    }
    require $file;
}

function render(string $viewName, array $data = [], string $layout = 'layouts/public'): void
{
    ob_start();
    view($viewName, $data);
    $content = ob_get_clean() ?: '';
    view($layout, array_merge($data, ['content' => $content]));
}

function site_name(): string
{
    return (string) config('site_name', config('app_name', 'Lightweight CMS'));
}

/**
 * Allowlist sanitize for Quill HTML (pages, posts, home HTML sections).
 */
function clean_html(string $html): string
{
    $allowed = '<p><br><strong><b><em><i><u><s><h1><h2><h3><h4><ul><ol><li><a><img><blockquote><pre><code><span>';
    $clean = strip_tags($html, $allowed);
    $clean = preg_replace('/\son\w+\s*=\s*("|\').*?\1/iu', '', $clean) ?? $clean;
    $clean = preg_replace_callback(
        '/<a\s+[^>]*href\s*=\s*(["\'])(.*?)\1[^>]*>/i',
        static function (array $m): string {
            $url = trim(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($url === '' || preg_match('/^\s*javascript:/i', $url)) {
                return '<a>';
            }
            if (!preg_match('#^(https?://|mailto:|/|\./|\.\./|#)#i', $url)) {
                return '<a>';
            }
            return '<a href="' . e($url) . '">';
        },
        $clean
    ) ?? $clean;

    $clean = preg_replace_callback(
        '/<img\s+[^>]*>/i',
        static function (array $m): string {
            $tag = $m[0];
            if (!preg_match('/\ssrc\s*=\s*(["\'])(.*?)\1/i', $tag, $src)) {
                return '';
            }
            $url = trim(html_entity_decode($src[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($url === '' || preg_match('/^\s*javascript:/i', $url)) {
                return '';
            }
            // Local uploads/images or absolute http(s) only.
            if (!preg_match('#^(/uploads/|/images/|https?://)#i', $url)) {
                return '';
            }
            $alt = '';
            if (preg_match('/\salt\s*=\s*(["\'])(.*?)\1/i', $tag, $altMatch)) {
                $alt = html_entity_decode($altMatch[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
            return '<img src="' . e($url) . '" alt="' . e($alt) . '">';
        },
        $clean
    ) ?? $clean;

    return trim($clean);
}

/**
 * Languages of the admin UI and the public site. Each one has a file core/lang/{code}.php.
 */
const LOCALES = ['de', 'en'];

/**
 * UI language of the current request. The public site uses the configured site locale, so that it
 * matches the content. The admin uses the best match for the browser's Accept-Language header,
 * else the site locale. Falls back to English.
 */
function current_locale(): string
{
    static $locale = null;
    if ($locale !== null) {
        return $locale;
    }

    $isAdmin = is_admin_path(request_path());
    $accepted = $isAdmin ? (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '') : '';
    $best = null;
    $bestQuality = 0.0;
    foreach (explode(',', $accepted) as $entry) {
        $parts = explode(';', $entry);
        $code = primary_language($parts[0]);
        $quality = preg_match('/^\s*q\s*=\s*([\d.]+)/i', $parts[1] ?? '', $m) === 1 ? (float) $m[1] : 1.0;
        if ($quality > $bestQuality && in_array($code, LOCALES, true)) {
            $best = $code;
            $bestQuality = $quality;
        }
    }

    $fallback = primary_language((string) config('locale', 'en'));
    return $locale = $best ?? (in_array($fallback, LOCALES, true) ? $fallback : 'en');
}

/** "de-AT" => "de" */
function primary_language(string $tag): string
{
    return strtolower(trim(preg_split('/[-_]/', $tag)[0]));
}

/**
 * Translate a UI string. Keys live in core/lang/{locale}.php and in the lang/ folders of active
 * plugins (core strings win). ":name" placeholders are filled from $params. A key missing in the current language falls back to English, then to the key.
 * Returns plain text, so escape it with e() in views.
 */
function t(string $key, array $params = []): string
{
    static $strings = null;
    if ($strings === null) {
        $strings = array_replace(
            Plugins::strings('en'),
            Plugins::strings(current_locale()),
            require __DIR__ . '/lang/en.php',
            require __DIR__ . '/lang/' . current_locale() . '.php'
        );
    }

    $replace = [];
    foreach ($params as $name => $value) {
        $replace[':' . $name] = (string) $value;
    }
    return strtr($strings[$key] ?? $key, $replace);
}

/** Date in the current UI language, for example "December 1, 2026". */
function format_date(?string $datetime): string
{
    $ts = $datetime ? strtotime($datetime) : false;
    if ($ts === false) {
        return '';
    }
    $months = explode('|', t('date.months'));
    return t('date.format', [
        'day' => date('j', $ts),
        'month' => $months[(int) date('n', $ts) - 1],
        'year' => date('Y', $ts),
    ]);
}

/** Kept for theme view overrides written before format_date() existed. */
function format_date_de(?string $datetime): string
{
    return format_date($datetime);
}

/**
 * Entries of a plugin collection, for use in plugin and theme views:
 * plugin_items('calendar', 'events') => [['id' => 1, 'date' => '2027-01-15', 'title' => '…'], …]
 */
function plugin_items(string $plugin, string $collection): array
{
    return Plugins::items($plugin, $collection);
}

/**
 * Load CSS and JS files of a plugin on the current page (public or admin). Call it in a plugin view:
 * plugin_assets('my-plugin', css: ['css/admin.css'], js: ['js/admin.js']).
 * Widgets declare their files in plugin.php instead.
 */
function plugin_assets(string $plugin, array $css = [], array $js = []): void
{
    Plugins::addAssets($plugin, $css, $js);
}

function nav_is_active(array $item, string $path): bool
{
    $href = $item['href'] ?? '';
    if (!empty($item['exact_match'])) {
        return $path === $href || ($href === '/' && ($path === '/' || $path === '/index.php'));
    }
    if ($path === $href) {
        return true;
    }
    $prefix = $item['active_prefix'] ?? null;
    if (is_string($prefix) && $prefix !== '' && str_starts_with($path, $prefix)) {
        return true;
    }
    return false;
}
