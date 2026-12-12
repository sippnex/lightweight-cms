<?php

declare(strict_types=1);

final class PageController
{
    public function show(string $slug): void
    {
        $page = (new PageRepository())->findBySlug($slug);
        if (!$page) {
            http_response_code(404);
            render('pages/not-found', [
                'title' => t('site.page_not_found') . ' – ' . site_name(),
                'metaDescription' => '',
                'scripts' => ['/js/main.js'],
            ]);
            return;
        }

        $page['body_html'] = Plugins::renderContent($page['body_html']);

        render('pages/show', [
            'title' => $page['title'] . ' – ' . site_name(),
            'metaDescription' => $page['meta_description'] ?? '',
            'page' => $page,
            'scripts' => ['/js/main.js'],
        ]);
    }
}
