<?php

declare(strict_types=1);

final class PostController
{
    public function index(): void
    {
        render('posts/index', [
            'title' => t('site.news') . ' – ' . site_name(),
            'metaDescription' => t('site.news_meta'),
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
                'title' => t('site.post_not_found') . ' – ' . site_name(),
                'metaDescription' => '',
                'scripts' => ['/js/main.js'],
            ]);
            return;
        }

        $post['body_html'] = Plugins::renderContent($post['body_html']);
        render('posts/show', [
            'title' => $post['title'] . ' – ' . site_name(),
            'metaDescription' => $post['teaser'] ?? '',
            'post' => $post,
            'scripts' => ['/js/main.js'],
        ]);
    }
}
