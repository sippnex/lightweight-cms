<?php

declare(strict_types=1);

final class AdminPageController
{
    private PageRepository $pages;

    public function __construct()
    {
        $this->pages = new PageRepository();
    }

    public function index(): void
    {
        Auth::requireLogin();
        render('admin/pages/index', [
            'title' => 'Seiten',
            'pages' => $this->pages->all(),
            'success' => flash('success'),
        ], 'layouts/admin');
    }

    public function create(): void
    {
        Auth::requireLogin();
        render('admin/pages/form', [
            'title' => 'Seite anlegen',
            'page' => null,
            'error' => flash('error'),
        ], 'layouts/admin');
    }

    public function store(): void
    {
        Auth::requireLogin();
        verify_csrf();
        $data = $this->validated();
        if ($data === null) {
            redirect('/admin/pages/create');
        }
        $this->pages->create($data);
        flash('success', 'Seite gespeichert.');
        redirect('/admin/pages');
    }

    public function edit(int $id): void
    {
        Auth::requireLogin();
        $page = $this->pages->find($id);
        if (!$page) {
            flash('error', 'Seite nicht gefunden.');
            redirect('/admin/pages');
        }
        render('admin/pages/form', [
            'title' => 'Seite bearbeiten',
            'page' => $page,
            'error' => flash('error'),
        ], 'layouts/admin');
    }

    public function update(int $id): void
    {
        Auth::requireLogin();
        verify_csrf();
        if (!$this->pages->find($id)) {
            redirect('/admin/pages');
        }
        $data = $this->validated($id);
        if ($data === null) {
            redirect('/admin/pages/' . $id . '/edit');
        }
        $this->pages->update($id, $data);
        flash('success', 'Seite aktualisiert.');
        redirect('/admin/pages');
    }

    public function destroy(int $id): void
    {
        Auth::requireLogin();
        verify_csrf();
        $this->pages->delete($id);
        flash('success', 'Seite gelöscht.');
        redirect('/admin/pages');
    }

    private function validated(?int $exceptId = null): ?array
    {
        $title = trim((string) ($_POST['title'] ?? ''));
        $slug = trim((string) ($_POST['slug'] ?? ''));
        if ($slug === '') {
            $slug = slugify($title);
        } else {
            $slug = slugify($slug);
        }
        $status = ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft';
        $template = $_POST['template'] ?? 'default';
        if (!in_array($template, ['default', 'calendar'], true)) {
            $template = 'default';
        }
        if ($title === '') {
            flash('error', 'Titel ist erforderlich.');
            return null;
        }
        if ($this->pages->slugExists($slug, $exceptId)) {
            flash('error', 'Slug ist bereits vergeben.');
            return null;
        }
        return [
            'title' => $title,
            'slug' => $slug,
            'meta_description' => trim((string) ($_POST['meta_description'] ?? '')),
            'body_html' => clean_html((string) ($_POST['body_html'] ?? '')),
            'status' => $status,
            'template' => $template,
        ];
    }
}
