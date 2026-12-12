<?php

declare(strict_types=1);

final class AdminDashboardController
{
    public function index(): void
    {
        Auth::requireLogin();
        $pages = (new PageRepository())->all();
        $posts = (new PostRepository())->all();
        $nav = (new NavRepository())->all();
        $sections = (new HomeSectionRepository())->all();
        $mediaCount = (new MediaRepository())->count();

        render('admin/dashboard/index', [
            'title' => t('dashboard.title'),
            'counts' => [
                'pages' => count($pages),
                'posts' => count($posts),
                'nav' => count($nav),
                'sections' => count($sections),
                'media' => $mediaCount,
            ],
            'success' => flash('success'),
        ], 'layouts/admin');
    }
}
