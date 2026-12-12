<?php

declare(strict_types=1);

/**
 * Finds and runs the endpoints that plugins declare in plugin.php. Guide: docs/plugins.md.
 *   public: /plugin/{slug}/…                  from "routes"
 *   admin:  /admin/plugins/{slug}/{page}/…    from "admin". public/index.php has checked the login before.
 */
final class PluginRouter
{
    public static function publicRoute(string $method, string $path): ?array
    {
        if (preg_match('~^/plugin/([a-z0-9\-]+)(/.*)?$~', $path, $m) !== 1) {
            return null;
        }
        return self::find(Plugins::routes($m[1]), $method, $m[2] ?? '/');
    }

    public static function adminRoute(string $method, string $path): ?array
    {
        if (preg_match('~^/admin/plugins/([a-z0-9\-]+)/([a-z0-9_]+)(/.*)?$~', $path, $m) !== 1) {
            return null;
        }
        return self::find(Plugins::adminPages()[$m[1]][$m[2]]['routes'] ?? [], $method, $m[3] ?? '/');
    }

    public static function run(array $route): void
    {
        if ($route['csrf'] && is_post()) {
            verify_csrf();
        }
        [$class, $action] = $route['handler'];
        (new $class())->$action(...$route['args']);
    }

    /** Check the routes of plugin.php: 'GET /{id}' => [SomeController::class, 'show']. */
    public static function checked(array $routes, bool $isAdmin): array
    {
        $checked = [];
        foreach ($routes as $key => $handler) {
            if (preg_match('~^(GET|POST) (/|(?:/(?:[a-z0-9\-]+|\{[a-z_]+\}))+)$~', (string) $key, $m) !== 1) {
                throw new RuntimeException("Route \"{$key}\" must look like \"GET /list\" or \"POST /{id}/delete\".");
            }
            if (!is_array($handler) || !is_string($handler[0] ?? null) || !is_string($handler[1] ?? null)) {
                throw new RuntimeException("Route \"{$key}\" needs a class and a method: [SomeController::class, 'show'].");
            }
            $csrf = (bool) ($handler['csrf'] ?? true);
            if ($isAdmin && !$csrf) {
                throw new RuntimeException("Admin route \"{$key}\" cannot switch off the CSRF check.");
            }
            $checked[] = ['method' => $m[1], 'path' => $m[2], 'handler' => [$handler[0], $handler[1]], 'csrf' => $csrf];
        }
        return $checked;
    }

    /** The first matching route, with its {placeholders} as "args". {id} is a number, others are slugs. */
    private static function find(array $routes, string $method, string $path): ?array
    {
        foreach ($routes as $route) {
            $pattern = preg_replace(['/\{id\}/', '/\{[a-z_]+\}/'], ['(\d+)', '([A-Za-z0-9_\-]+)'], $route['path']);
            if ($route['method'] !== $method || preg_match('~^' . $pattern . '$~D', $path, $m) !== 1) {
                continue;
            }
            preg_match_all('/\{([a-z_]+)\}/', $route['path'], $names);
            $route['args'] = [];
            foreach ($names[1] as $i => $name) {
                $route['args'][] = $name === 'id' ? (int) $m[$i + 1] : $m[$i + 1];
            }
            return $route;
        }
        return null;
    }
}
