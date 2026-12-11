<?php

declare(strict_types=1);

final class AdminPostController
{
    private PostRepository $posts;

    public function __construct()
    {
        $this->posts = new PostRepository();
    }

    public function index(): void
    {
        Auth::requireLogin();
        render('admin/posts/index', [
            'title' => 'Beiträge',
            'posts' => $this->posts->all(),
            'success' => flash('success'),
        ], 'layouts/admin');
    }

    public function create(): void
    {
        Auth::requireLogin();
        render('admin/posts/form', [
            'title' => 'Beitrag anlegen',
            'post' => null,
            'error' => flash('error'),
        ], 'layouts/admin');
    }

    public function store(): void
    {
        Auth::requireLogin();
        verify_csrf();
        $data = $this->validated();
        if ($data === null) {
            redirect('/admin/posts/create');
        }
        $this->posts->create($data);
        flash('success', 'Beitrag gespeichert.');
        redirect('/admin/posts');
    }

    public function edit(int $id): void
    {
        Auth::requireLogin();
        $post = $this->posts->find($id);
        if (!$post) {
            redirect('/admin/posts');
        }
        render('admin/posts/form', [
            'title' => 'Beitrag bearbeiten',
            'post' => $post,
            'error' => flash('error'),
        ], 'layouts/admin');
    }

    public function update(int $id): void
    {
        Auth::requireLogin();
        verify_csrf();
        if (!$this->posts->find($id)) {
            redirect('/admin/posts');
        }
        $data = $this->validated($id);
        if ($data === null) {
            redirect('/admin/posts/' . $id . '/edit');
        }
        $this->posts->update($id, $data);
        flash('success', 'Beitrag aktualisiert.');
        redirect('/admin/posts');
    }

    public function destroy(int $id): void
    {
        Auth::requireLogin();
        verify_csrf();
        $this->posts->delete($id);
        flash('success', 'Beitrag gelöscht.');
        redirect('/admin/posts');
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
        $publishedAt = trim((string) ($_POST['published_at'] ?? ''));
        if ($status === 'published' && $publishedAt === '') {
            $publishedAt = date('Y-m-d H:i:s');
        }
        if ($publishedAt !== '') {
            $publishedAt = str_replace('T', ' ', $publishedAt);
            if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $publishedAt)) {
                $publishedAt .= ':00';
            }
        } else {
            $publishedAt = null;
        }
        if ($title === '') {
            flash('error', 'Titel ist erforderlich.');
            return null;
        }
        if ($this->posts->slugExists($slug, $exceptId)) {
            flash('error', 'Slug ist bereits vergeben.');
            return null;
        }
        return [
            'title' => $title,
            'slug' => $slug,
            'teaser' => trim((string) ($_POST['teaser'] ?? '')),
            'body_html' => clean_html((string) ($_POST['body_html'] ?? '')),
            'image_path' => trim((string) ($_POST['image_path'] ?? '')) ?: null,
            'image_alt' => trim((string) ($_POST['image_alt'] ?? '')) ?: null,
            'status' => $status,
            'published_at' => $publishedAt,
        ];
    }
}
