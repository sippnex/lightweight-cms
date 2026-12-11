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
        Auth::requireLogin();
        render('admin/home_sections/index', [
            'title' => 'Startseite',
            'sections' => $this->sections->all(),
            'success' => flash('success'),
        ], 'layouts/admin');
    }

    public function create(): void
    {
        Auth::requireLogin();
        render('admin/home_sections/form', [
            'title' => 'Abschnitt anlegen',
            'section' => null,
            'error' => flash('error'),
        ], 'layouts/admin');
    }

    public function store(): void
    {
        Auth::requireLogin();
        verify_csrf();
        $data = $this->validated();
        if ($data === null) {
            redirect('/admin/home/create');
        }
        $this->sections->create($data);
        flash('success', 'Abschnitt gespeichert.');
        redirect('/admin/home');
    }

    public function edit(int $id): void
    {
        Auth::requireLogin();
        $section = $this->sections->find($id);
        if (!$section) {
            redirect('/admin/home');
        }
        render('admin/home_sections/form', [
            'title' => 'Abschnitt bearbeiten',
            'section' => $section,
            'error' => flash('error'),
        ], 'layouts/admin');
    }

    public function update(int $id): void
    {
        Auth::requireLogin();
        verify_csrf();
        if (!$this->sections->find($id)) {
            redirect('/admin/home');
        }
        $data = $this->validated();
        if ($data === null) {
            redirect('/admin/home/' . $id . '/edit');
        }
        $this->sections->update($id, $data);
        flash('success', 'Abschnitt aktualisiert.');
        redirect('/admin/home');
    }

    public function destroy(int $id): void
    {
        Auth::requireLogin();
        verify_csrf();
        $this->sections->delete($id);
        flash('success', 'Abschnitt gelöscht.');
        redirect('/admin/home');
    }

    private function validated(): ?array
    {
        $type = (string) ($_POST['type'] ?? '');
        $allowed = ['hero', 'news', 'calendar', 'discover', 'html'];
        if (!in_array($type, $allowed, true)) {
            flash('error', 'Ungültiger Abschnittstyp.');
            return null;
        }

        $settings = match ($type) {
            'hero' => [
                'brand' => trim((string) ($_POST['brand'] ?? '')),
                'heading' => trim((string) ($_POST['heading'] ?? '')),
                'lead' => trim((string) ($_POST['lead'] ?? '')),
                'image' => trim((string) ($_POST['image'] ?? '')),
                'primary_label' => trim((string) ($_POST['primary_label'] ?? '')),
                'primary_href' => trim((string) ($_POST['primary_href'] ?? '')),
                'secondary_label' => trim((string) ($_POST['secondary_label'] ?? '')),
                'secondary_href' => trim((string) ($_POST['secondary_href'] ?? '')),
            ],
            'news' => [
                'subtitle' => trim((string) ($_POST['subtitle'] ?? '')),
                'limit' => max(1, (int) ($_POST['limit'] ?? 3)),
                'more_label' => trim((string) ($_POST['more_label'] ?? '')),
                'more_href' => trim((string) ($_POST['more_href'] ?? '/aktuelles')),
            ],
            'calendar' => [
                'subtitle' => trim((string) ($_POST['subtitle'] ?? '')),
                'upcoming_limit' => max(1, (int) ($_POST['upcoming_limit'] ?? 4)),
                'more_href' => trim((string) ($_POST['more_href'] ?? '')),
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
            'title' => trim((string) ($_POST['title'] ?? '')) ?: ucfirst($type),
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
                'href' => $parts[2],
            ];
        }
        return $items;
    }
}
