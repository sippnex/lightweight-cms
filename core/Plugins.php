<?php

declare(strict_types=1);

/**
 * Finds, loads and renders plugins from plugins/{slug}/. Guide: docs/plugins.md.
 *
 * A plugin that fails to load or render is logged and skipped, so it can never take down the
 * site or lock you out of the admin, where it can be deactivated.
 */
final class Plugins
{
    private const SLUG = '/^[a-z0-9]+(-[a-z0-9]+)*$/';
    private const NAME = '/^[a-z][a-z0-9_]*$/';

    /** @var list<string>|null */
    private static ?array $activeSlugs = null;
    private static ?array $definitions = null;
    private static array $errors = [];
    private static array $css = [];
    private static array $js = [];
    private static int $widgetCount = 0;

    public static function rootPath(string $slug): string
    {
        return dirname(__DIR__) . '/plugins/' . $slug;
    }

    /** All plugins found in plugins/, active or not: slug => plugin.json content. */
    public static function installed(): array
    {
        $plugins = [];
        foreach (glob(dirname(__DIR__) . '/plugins/*/plugin.json') ?: [] as $file) {
            $slug = basename(dirname($file));
            if (preg_match(self::SLUG, $slug) !== 1) {
                continue;
            }
            $manifest = json_decode((string) file_get_contents($file), true);
            $manifest = is_array($manifest) ? $manifest : [];
            $plugins[$slug] = [
                'name' => self::translated($manifest['name'] ?? $slug),
                'description' => self::translated($manifest['description'] ?? ''),
                'version' => self::translated($manifest['version'] ?? ''),
            ];
        }
        return $plugins;
    }

    /** @return list<string> slugs of the active plugins whose folder exists */
    public static function activeSlugs(): array
    {
        return self::$activeSlugs ??= array_values(array_filter(
            (new PluginRepository())->activeSlugs(),
            static fn (string $slug): bool => preg_match(self::SLUG, $slug) === 1
                && is_file(self::rootPath($slug) . '/plugin.php')
        ));
    }

    /** Why active plugins could not be loaded: slug => message. */
    public static function errors(): array
    {
        self::definitions();
        return self::$errors;
    }

    /** Widgets of all active plugins: widget name => label, plugin, fields, view, css, js. */
    public static function widgets(): array
    {
        return array_merge(...array_column(self::definitions(), 'widgets'));
    }

    /** Collections of all active plugins: plugin slug => collection name => label, fields, sort. */
    public static function collections(): array
    {
        return array_column(self::definitions(), 'collections', 'slug');
    }

    /** Public endpoints of one active plugin. */
    public static function routes(string $slug): array
    {
        return array_column(self::definitions(), 'routes', 'slug')[$slug] ?? [];
    }

    /** Admin pages of all active plugins: plugin slug => page name => label, routes. */
    public static function adminPages(): array
    {
        return array_column(self::definitions(), 'admin', 'slug');
    }

    /** Sidebar links of all active plugins: URL => label. */
    public static function adminLinks(): array
    {
        $links = [];
        foreach (self::definitions() as $plugin) {
            foreach ($plugin['admin'] + $plugin['collections'] as $name => $item) {
                $links['/admin/plugins/' . $plugin['slug'] . '/' . $name] = $item['label'];
            }
        }
        return $links;
    }

    public static function collection(string $slug, string $name): ?array
    {
        return self::collections()[$slug][$name] ?? null;
    }

    /** Entries of a collection, sorted by its "sort" field. */
    public static function items(string $slug, string $name): array
    {
        $collection = self::collection($slug, $name);
        if ($collection === null) {
            return [];
        }
        $items = [];
        foreach ((new PluginItemRepository())->all($slug, $name) as $row) {
            $items[] = ['id' => (int) $row['id']] + PluginFields::clean($collection['fields'], $row['data']);
        }
        $sort = $collection['sort'];
        if ($sort !== null) {
            usort($items, static fn (array $a, array $b): int => $a[$sort] <=> $b[$sort]);
        }
        return $items;
    }

    /** HTML of one widget. Empty if its plugin is missing or not active. */
    public static function renderWidget(string $name, array $settings): string
    {
        $widget = self::widgets()[$name] ?? null;
        if ($widget === null) {
            return '';
        }

        $level = ob_get_level();
        ob_start();
        try {
            view('plugins/' . $widget['plugin'] . '/' . $widget['view'], [
                'settings' => PluginFields::clean($widget['fields'], $settings),
                'widgetId' => 'widget-' . ++self::$widgetCount,
            ]);
            $html = (string) ob_get_clean();
        } catch (Throwable $error) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            error_log('Widget "' . $name . '" failed: ' . $error);
            return config('debug') ? '<p>Widget "' . e($name) . '" failed: ' . e($error->getMessage()) . '</p>' : '';
        }

        self::addAssets($widget['plugin'], $widget['css'], $widget['js']);
        return $html;
    }

    /** Files of a plugin that the layout has to load on the current page. */
    public static function addAssets(string $slug, array $css, array $js): void
    {
        foreach ($css as $file) {
            self::$css['/plugins/' . $slug . '/' . $file] = true;
        }
        foreach ($js as $file) {
            self::$js['/plugins/' . $slug . '/' . $file] = true;
        }
    }

    /**
     * Replace [widget name key="value"] in stored rich text with the widget's HTML.
     * Call it on sanitized HTML only. Text inside HTML tags (such as an alt text) is left alone.
     */
    public static function renderContent(string $html): string
    {
        if (!str_contains($html, '[widget')) {
            return $html;
        }
        $space = '(?:\s|&nbsp;)';
        $code = '\[widget' . $space . '+([a-z0-9\-]+)'
            . '((?:' . $space . '+[a-z][a-z0-9_]*="[^"\[\]<>]*")*)' . $space . '*\]';
        // A shortcode alone in a paragraph replaces the paragraph, because <p> must not contain blocks.
        $pattern = '~(?|<p(?:\s[^>]*)?>' . $space . '*' . $code . $space . '*</p>'
            . '|<[^>]*>(*SKIP)(*FAIL)|' . $code . ')~u';

        return preg_replace_callback($pattern, static function (array $match): string {
            preg_match_all('/([a-z][a-z0-9_]*)="([^"]*)"/', $match[2], $pairs, PREG_SET_ORDER);
            $settings = [];
            foreach ($pairs as [, $key, $value]) {
                $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $settings[$key] = str_replace("\u{a0}", ' ', $value);
            }
            return self::renderWidget($match[1], $settings);
        }, $html) ?? $html;
    }

    /** @return list<string> plugin stylesheets needed on the current page */
    public static function cssUrls(): array
    {
        return array_keys(self::$css);
    }

    /** @return list<string> plugin scripts needed on the current page */
    public static function jsUrls(): array
    {
        return array_keys(self::$js);
    }

    /** UI strings of the active plugins, from plugins/{slug}/lang/{locale}.php. Used by t(). */
    public static function strings(string $locale): array
    {
        $strings = [];
        foreach (self::activeSlugs() as $slug) {
            $file = self::rootPath($slug) . '/lang/' . $locale . '.php';
            if (!is_file($file)) {
                continue;
            }
            try {
                $strings = array_replace($strings, (array) require $file);
            } catch (Throwable $error) {
                error_log('Plugin "' . $slug . '": ' . $error);
            }
        }
        return $strings;
    }

    private static function definitions(): array
    {
        if (self::$definitions !== null) {
            return self::$definitions;
        }
        self::$definitions = [];
        $loaded = [];
        foreach (self::activeSlugs() as $slug) {
            try {
                self::migrate($slug);
                self::autoload($slug);
                $definition = (static fn (string $file): mixed => require $file)(self::rootPath($slug) . '/plugin.php');
                $loaded[] = self::checked($slug, $definition);
            } catch (Throwable $error) {
                self::$errors[$slug] = $error->getMessage();
                error_log('Plugin "' . $slug . '" could not be loaded: ' . $error);
            }
        }
        return self::$definitions = $loaded;
    }

    /**
     * Run the SQL files in migrations/ that have not run yet, in the order of their names. This
     * happens on the first request after a plugin was activated or updated.
     */
    private static function migrate(string $slug): void
    {
        $files = array_map('basename', glob(self::rootPath($slug) . '/migrations/*.sql') ?: []);
        $repository = new PluginMigrationRepository();
        if ($files === [] || array_diff($files, $repository->applied($slug)) === []) {
            return;
        }

        $repository->lock();
        try {
            $repository->createTable();
            // Read again: another request may have run them while this one waited for the lock.
            foreach (array_diff($files, $repository->applied($slug)) as $file) {
                try {
                    $sql = (string) file_get_contents(self::rootPath($slug) . '/migrations/' . $file);
                    foreach (Database::statements($sql) as $statement) {
                        Database::pdo()->exec($statement);
                    }
                } catch (PDOException $error) {
                    throw new RuntimeException("Migration {$file} failed: " . $error->getMessage(), 0, $error);
                }
                $repository->record($slug, $file);
            }
        } finally {
            $repository->unlock();
        }
    }

    /** Finds the plugin's classes by file name: class FooController lives in src/FooController.php. */
    private static function autoload(string $slug): void
    {
        spl_autoload_register(static function (string $class) use ($slug): void {
            $file = self::rootPath($slug) . '/src/' . $class . '.php';
            if (preg_match('/^\w+$/', $class) === 1 && is_file($file)) {
                require_once $file;
            }
        });
    }

    /** Check the array returned by plugin.php and fill in defaults. */
    private static function checked(string $slug, mixed $definition): array
    {
        if (!is_array($definition)) {
            throw new RuntimeException('plugin.php must return an array.');
        }

        $widgets = [];
        foreach ($definition['widgets'] ?? [] as $name => $widget) {
            if (preg_match(self::SLUG, (string) $name) !== 1 || ($name !== $slug && !str_starts_with($name, $slug . '-'))) {
                throw new RuntimeException("Widget \"{$name}\" must be named \"{$slug}\" or \"{$slug}-…\".");
            }
            $widgets[$name] = [
                'plugin' => $slug,
                'label' => (string) ($widget['label'] ?? $name),
                'fields' => self::checkedFields($widget['fields'] ?? [], PluginFields::WIDGET_TYPES),
                'view' => (string) ($widget['view'] ?? $name),
                'css' => (array) ($widget['css'] ?? []),
                'js' => (array) ($widget['js'] ?? []),
            ];
        }

        $collections = [];
        foreach ($definition['collections'] ?? [] as $name => $collection) {
            if (preg_match(self::NAME, (string) $name) !== 1) {
                throw new RuntimeException("Collection name \"{$name}\" may only contain a-z, 0-9 and _.");
            }
            $fields = self::checkedFields($collection['fields'] ?? [], PluginFields::TYPES);
            $sort = $collection['sort'] ?? null;
            if ($fields === [] || ($sort !== null && !isset($fields[$sort]))) {
                throw new RuntimeException("Collection \"{$name}\" needs fields, and \"sort\" must be one of them.");
            }
            $collections[$name] = [
                'label' => (string) ($collection['label'] ?? $name),
                'fields' => $fields,
                'sort' => $sort,
            ];
        }

        $admin = [];
        foreach ($definition['admin'] ?? [] as $name => $page) {
            if (preg_match(self::NAME, (string) $name) !== 1 || isset($collections[$name])) {
                throw new RuntimeException("Admin page name \"{$name}\" may only contain a-z, 0-9 and _, and must not be the name of a collection.");
            }
            if (!isset($page['routes']['GET /'])) {
                throw new RuntimeException("Admin page \"{$name}\" needs the route \"GET /\".");
            }
            $admin[$name] = [
                'label' => (string) ($page['label'] ?? $name),
                'routes' => PluginRouter::checked($page['routes'], true),
            ];
        }

        return [
            'slug' => $slug,
            'widgets' => $widgets,
            'collections' => $collections,
            'routes' => PluginRouter::checked($definition['routes'] ?? [], false),
            'admin' => $admin,
        ];
    }

    private static function checkedFields(array $fields, array $types): array
    {
        $checked = [];
        foreach ($fields as $name => $field) {
            if (preg_match(self::NAME, (string) $name) !== 1 || $name === 'id') {
                throw new RuntimeException("Field name \"{$name}\" is not allowed (a-z, 0-9 and _, but not \"id\").");
            }
            // clean_html() removes attributes like onclick="…" and would also hit only="1" in a shortcode.
            if ($types === PluginFields::WIDGET_TYPES && str_starts_with($name, 'on')) {
                throw new RuntimeException("Widget field \"{$name}\" must not start with \"on\".");
            }
            $type = $field['type'] ?? 'text';
            if (!in_array($type, $types, true)) {
                throw new RuntimeException("Field \"{$name}\" has an unsupported type. Allowed here: " . implode(', ', $types) . '.');
            }
            if ($type === 'select' && empty($field['options'])) {
                throw new RuntimeException("Field \"{$name}\" needs \"options\".");
            }
            $checked[$name] = [
                'type' => $type,
                'label' => (string) ($field['label'] ?? $name),
                'hint' => (string) ($field['hint'] ?? ''),
                'required' => (bool) ($field['required'] ?? false),
                'options' => (array) ($field['options'] ?? []),
                'min' => $field['min'] ?? null,
                'max' => $field['max'] ?? null,
                'default' => $field['default'] ?? match ($type) {
                    'number' => 0,
                    'checkbox' => false,
                    'select' => (string) array_key_first($field['options']),
                    default => '',
                },
            ];
        }
        return $checked;
    }

    /** plugin.json texts are a string, or one string per language: {"en": "…", "de": "…"}. */
    private static function translated(mixed $text): string
    {
        if (is_array($text)) {
            $text = $text[current_locale()] ?? $text['en'] ?? reset($text);
        }
        return is_scalar($text) ? (string) $text : '';
    }
}
