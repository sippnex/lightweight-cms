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
        render('admin/nav/index', [
            'title' => t('nav.title'),
            'items' => $this->nav->all(),
            'success' => flash('success'),
        ], 'admin/layouts/admin');
    }

    public function create(): void
    {
        render('admin/nav/form', [
            'title' => t('nav.create'),
            'item' => null,
            'error' => flash('error'),
        ], 'admin/layouts/admin');
    }

    public function store(): void
    {
        verify_csrf();
        $data = $this->validated();
        if ($data === null) {
            redirect('/admin/nav/create');
        }
        $this->nav->create($data);
        flash('success', t('nav.saved'));
        redirect('/admin/nav');
    }

    public function edit(int $id): void
    {
        $item = $this->nav->find($id);
        if (!$item) {
            redirect('/admin/nav');
        }
        render('admin/nav/form', [
            'title' => t('nav.edit'),
            'item' => $item,
            'error' => flash('error'),
        ], 'admin/layouts/admin');
    }

    public function update(int $id): void
    {
        verify_csrf();
        if (!$this->nav->find($id)) {
            redirect('/admin/nav');
        }
        $data = $this->validated();
        if ($data === null) {
            redirect('/admin/nav/' . $id . '/edit');
        }
        $this->nav->update($id, $data);
        flash('success', t('nav.updated'));
        redirect('/admin/nav');
    }

    public function destroy(int $id): void
    {
        verify_csrf();
        $this->nav->delete($id);
        flash('success', t('nav.deleted'));
        redirect('/admin/nav');
    }

    private function validated(): ?array
    {
        $label = trim((string) ($_POST['label'] ?? ''));
        $href = trim((string) ($_POST['href'] ?? ''));
        $location = ($_POST['location'] ?? '') === 'footer' ? 'footer' : 'main';
        if ($label === '' || $href === '') {
            flash('error', t('nav.required'));
            return null;
        }
        if (safe_url($href) === '') {
            flash('error', t('error.invalid_url'));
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
