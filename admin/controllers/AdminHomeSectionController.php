<?php

declare(strict_types=1);

final class AdminHomeSectionController
{
    private HomeSectionRepository $sections;

    public function __construct()
    {
        $this->sections = new HomeSectionRepository();
    }

    public function index(): void
    {
        render('admin/home-sections/index', [
            'title' => t('home.title'),
            'sections' => $this->sections->all(),
            'success' => flash('success'),
        ], 'admin/layouts/admin');
    }

    public function create(): void
    {
        render('admin/home-sections/form', [
            'title' => t('home.create'),
            'section' => null,
            'error' => flash('error'),
        ], 'admin/layouts/admin');
    }

    public function store(): void
    {
        verify_csrf();
        $data = $this->validated();
        if ($data === null) {
            redirect('/admin/home/create');
        }
        $this->sections->create($data);
        flash('success', t('home.saved'));
        redirect('/admin/home');
    }

    public function edit(int $id): void
    {
        $section = $this->sections->find($id);
        if (!$section) {
            redirect('/admin/home');
        }
        render('admin/home-sections/form', [
            'title' => t('home.edit'),
            'section' => $section,
            'error' => flash('error'),
        ], 'admin/layouts/admin');
    }

    public function update(int $id): void
    {
        verify_csrf();
        if (!$this->sections->find($id)) {
            redirect('/admin/home');
        }
        $data = $this->validated();
        if ($data === null) {
            redirect('/admin/home/' . $id . '/edit');
        }
        $this->sections->update($id, $data);
        flash('success', t('home.updated'));
        redirect('/admin/home');
    }

    public function destroy(int $id): void
    {
        verify_csrf();
        $this->sections->delete($id);
        flash('success', t('home.deleted'));
        redirect('/admin/home');
    }

    private function validated(): ?array
    {
        $type = (string) ($_POST['type'] ?? '');
        $label = ucfirst($type);

        // The form lists every widget as its own type, "widget:{name}".
        $options = (array) ($_POST['options'] ?? []);
        $widgetName = '';
        $widget = null;
        if (str_starts_with($type, 'widget:')) {
            $widgetName = substr($type, strlen('widget:'));
            $widget = Plugins::widgets()[$widgetName] ?? null;
            $type = 'widget';
        }

        $allowed = ['hero', 'news', 'discover', 'html', 'widget'];
        if (!in_array($type, $allowed, true) || ($type === 'widget' && $widget === null)) {
            flash('error', t('home.invalid_type'));
            return null;
        }
        if ($widget !== null) {
            $label = $widget['label'];
            $invalid = PluginFields::firstInvalid($widget['fields'], $options);
            if ($invalid !== null) {
                flash('error', t('plugins.field_invalid', ['field' => $invalid]));
                return null;
            }
        }

        $settings = match ($type) {
            'hero' => [
                'brand' => trim((string) ($_POST['brand'] ?? '')),
                'heading' => trim((string) ($_POST['heading'] ?? '')),
                'lead' => trim((string) ($_POST['lead'] ?? '')),
                'image' => safe_url((string) ($_POST['image'] ?? ''), true),
                'primary_label' => trim((string) ($_POST['primary_label'] ?? '')),
                'primary_href' => safe_url((string) ($_POST['primary_href'] ?? '')),
                'secondary_label' => trim((string) ($_POST['secondary_label'] ?? '')),
                'secondary_href' => safe_url((string) ($_POST['secondary_href'] ?? '')),
            ],
            'news' => [
                'subtitle' => trim((string) ($_POST['subtitle'] ?? '')),
                'limit' => max(1, (int) ($_POST['limit'] ?? 3)),
                'more_label' => trim((string) ($_POST['more_label'] ?? '')),
                'more_href' => safe_url((string) ($_POST['more_href'] ?? '/news')),
            ],
            'widget' => [
                'widget' => $widgetName,
                'subtitle' => trim((string) ($_POST['subtitle'] ?? '')),
                'full_width' => isset($_POST['full_width']),
                'options' => PluginFields::clean($widget['fields'] ?? [], $options),
            ],
            'discover' => [
                'subtitle' => trim((string) ($_POST['subtitle'] ?? '')),
                'items' => $this->parseDiscoverItems((string) ($_POST['discover_items'] ?? '')),
            ],
            'html' => [
                'html' => clean_html((string) ($_POST['html'] ?? '')),
            ],
        };

        return [
            'type' => $type,
            'title' => trim((string) ($_POST['title'] ?? '')) ?: $label,
            'settings_json' => json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
    }

    private function parseDiscoverItems(string $raw): array
    {
        $items = [];
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line));
            if (count($parts) < 3) {
                continue;
            }
            $items[] = [
                'title' => $parts[0],
                'text' => $parts[1],
                'href' => safe_url($parts[2]),
            ];
        }
        return $items;
    }
}
