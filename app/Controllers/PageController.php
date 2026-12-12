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

        $scripts = ['/js/main.js'];
        if ($page['template'] === 'calendar') {
            $scripts = ['/js/events.js', '/js/calendar.js', '/js/main.js'];
        }

        render('pages/show', [
            'title' => $page['title'] . ' – ' . site_name(),
            'metaDescription' => $page['meta_description'] ?? '',
            'page' => $page,
            'scripts' => $scripts,
        ]);
    }
}
