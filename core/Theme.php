<?php

declare(strict_types=1);

final class Theme
{
    /** File types that themes and plugins may serve from css/, js/, images/ and fonts/ (see public/theme-mime.php). */
    public const ASSET_TYPES = ['css', 'js', 'svg', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'ico', 'woff', 'woff2', 'ttf'];

    private static ?array $manifest = null;
    private static ?string $slug = null;

    public static function slug(): string
    {
        if (self::$slug === null) {
            $configured = (string) config('theme', 'default');
            $configured = preg_replace('/[^a-z0-9\-]/', '', strtolower($configured)) ?: 'default';
            if (!is_dir(self::rootPath($configured))) {
                $configured = 'default';
            }
            self::$slug = $configured;
        }
        return self::$slug;
    }

    public static function rootPath(?string $slug = null): string
    {
        return dirname(__DIR__) . '/themes/' . ($slug ?? self::slug());
    }

    public static function manifest(): array
    {
        if (self::$manifest !== null) {
            return self::$manifest;
        }

        $path = self::rootPath() . '/theme.json';
        $defaults = [
            'name' => self::slug(),
            'css' => ['css/styles.css'],
            'fonts' => [],
            'logo' => '/images/logo.svg',
            'logo_alt' => 'Logo',
        ];

        if (!is_file($path)) {
            self::$manifest = $defaults;
            return self::$manifest;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded)) {
            self::$manifest = $defaults;
            return self::$manifest;
        }

        self::$manifest = array_merge($defaults, $decoded);
        return self::$manifest;
    }

    public static function assetUrl(string $relativePath): string
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        return '/themes/' . self::slug() . '/' . $relativePath;
    }

    public static function cssUrls(): array
    {
        $urls = [];
        foreach ((array) (self::manifest()['css'] ?? []) as $file) {
            $urls[] = self::assetUrl((string) $file);
        }
        return $urls;
    }

    public static function fontUrls(): array
    {
        $fonts = [];
        foreach ((array) (self::manifest()['fonts'] ?? []) as $url) {
            $fonts[] = (string) $url;
        }
        return $fonts;
    }

    public static function logoUrl(): string
    {
        $fromConfig = config('logo');
        if (is_string($fromConfig) && $fromConfig !== '') {
            return $fromConfig;
        }
        return (string) (self::manifest()['logo'] ?? '/images/logo.svg');
    }

    public static function logoAlt(): string
    {
        return (string) (self::manifest()['logo_alt'] ?? config('site_name', 'Logo'));
    }

    /**
     * Find a view file. The active theme wins, then "admin/..." comes from admin/views/,
     * "plugins/{slug}/..." from that plugin's views/ folder and everything else from site/views/.
     */
    public static function viewPath(string $name): ?string
    {
        $themeFile = self::rootPath() . '/views/' . $name . '.php';
        if (is_file($themeFile)) {
            return $themeFile;
        }
        $root = dirname(__DIR__);
        $parts = explode('/', $name, 3);
        $coreFile = match (true) {
            $parts[0] === 'admin' => $root . '/admin/views/' . substr($name, strlen('admin/')) . '.php',
            $parts[0] === 'plugins' && count($parts) === 3 => $root . '/plugins/' . $parts[1] . '/views/' . $parts[2] . '.php',
            default => $root . '/site/views/' . $name . '.php',
        };
        return is_file($coreFile) ? $coreFile : null;
    }

    /**
     * Resolve a request under /themes/{slug}/... or /plugins/{slug}/... to a file in that folder.
     * Serves only the file types in ASSET_TYPES, never hidden files, and blocks path traversal.
     */
    public static function resolvePublicAsset(string $requestPath): ?string
    {
        if (!preg_match('#^/(themes|plugins)/([a-z0-9\-]+)/(css|js|images|fonts)/(.+)$#', $requestPath, $m)) {
            return null;
        }

        [, $area, $slug, $folder, $rest] = $m;
        // No "..", and no hidden files or folders such as .env or .git.
        if (str_contains($rest, '..') || preg_match('~(^|/)\.~', $rest) === 1) {
            return null;
        }

        $file = dirname(__DIR__) . '/' . $area . '/' . $slug . '/' . $folder . '/' . $rest;
        if (!is_file($file)) {
            return null;
        }

        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ASSET_TYPES, true)) {
            return null;
        }

        return $file;
    }
}
