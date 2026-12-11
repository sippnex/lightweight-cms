<?php

declare(strict_types=1);

final class AdminNavController
{
    private NavRepository $nav;

    public function __construct()
    {
        $this->nav = new NavRepository();
    }

    public function index(): void
    {
        Auth::requireLogin();
        render('admin/nav/index', [
            'title' => 'Navigation',
            'items' => $this->nav->all(),
            'success' => flash('success'),
        ], 'layouts/admin');
    }

    public function create(): void
    {
        Auth::requireLogin();
        render('admin/nav/form', [
            'title' => 'Nav-Eintrag anlegen',
            'item' => null,
            'error' => flash('error'),
        ], 'layouts/admin');
    }

    public function store(): void
    {
        Auth::requireLogin();
        verify_csrf();
        $data = $this->validated();
        if ($data === null) {
            redirect('/admin/nav/create');
        }
        $this->nav->create($data);
        flash('success', 'Navigationseintrag gespeichert.');
        redirect('/admin/nav');
    }

    public function edit(int $id): void
    {
        Auth::requireLogin();
        $item = $this->nav->find($id);
        if (!$item) {
            redirect('/admin/nav');
        }
        render('admin/nav/form', [
            'title' => 'Nav-Eintrag bearbeiten',
            'item' => $item,
            'error' => flash('error'),
        ], 'layouts/admin');
    }

    public function update(int $id): void
    {
        Auth::requireLogin();
        verify_csrf();
        if (!$this->nav->find($id)) {
            redirect('/admin/nav');
        }
        $data = $this->validated();
        if ($data === null) {
            redirect('/admin/nav/' . $id . '/edit');
        }
        $this->nav->update($id, $data);
        flash('success', 'Navigationseintrag aktualisiert.');
        redirect('/admin/nav');
    }

    public function destroy(int $id): void
    {
        Auth::requireLogin();
        verify_csrf();
        $this->nav->delete($id);
        flash('success', 'Navigationseintrag gelöscht.');
        redirect('/admin/nav');
    }

    private function validated(): ?array
    {
        $label = trim((string) ($_POST['label'] ?? ''));
        $href = trim((string) ($_POST['href'] ?? ''));
        $location = ($_POST['location'] ?? '') === 'footer' ? 'footer' : 'main';
        if ($label === '' || $href === '') {
            flash('error', 'Label und Link sind erforderlich.');
            return null;
        }
        return [
            'label' => $label,
            'href' => $href,
            'location' => $location,
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'exact_match' => isset($_POST['exact_match']) ? 1 : 0,
            'active_prefix' => trim((string) ($_POST['active_prefix'] ?? '')) ?: null,
        ];
    }
}
