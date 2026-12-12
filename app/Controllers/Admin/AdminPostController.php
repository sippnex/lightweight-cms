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
            'title' => t('posts.title'),
            'posts' => $this->posts->all(),
            'success' => flash('success'),
        ], 'layouts/admin');
    }

    public function create(): void
    {
        Auth::requireLogin();
        render('admin/posts/form', [
            'title' => t('posts.create'),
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
        flash('success', t('posts.saved'));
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
            'title' => t('posts.edit'),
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
        flash('success', t('posts.updated'));
        redirect('/admin/posts');
    }

    public function destroy(int $id): void
    {
        Auth::requireLogin();
        verify_csrf();
        $this->posts->delete($id);
        flash('success', t('posts.deleted'));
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
            flash('error', t('error.title_required'));
            return null;
        }
        if ($this->posts->slugExists($slug, $exceptId)) {
            flash('error', t('error.slug_taken'));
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
