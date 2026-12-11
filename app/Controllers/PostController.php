<?php

declare(strict_types=1);

final class PostController
{
    public function index(): void
    {
        render('posts/index', [
            'title' => 'Aktuelles – ' . site_name(),
            'metaDescription' => 'Aktuelle Neuigkeiten.',
            'posts' => (new PostRepository())->published(),
            'scripts' => ['/js/main.js'],
        ]);
    }

    public function show(string $slug): void
    {
        $post = (new PostRepository())->findBySlug($slug);
        if (!$post) {
            http_response_code(404);
            render('pages/not-found', [
                'title' => 'Beitrag nicht gefunden – ' . site_name(),
                'metaDescription' => '',
                'scripts' => ['/js/main.js'],
            ]);
            return;
        }

        render('posts/show', [
            'title' => $post['title'] . ' – ' . site_name(),
            'metaDescription' => $post['teaser'] ?? '',
            'post' => $post,
            'scripts' => ['/js/main.js'],
        ]);
    }
}
