<?php

declare(strict_types=1);

final class HomeController
{
    public function index(): void
    {
        $sections = (new HomeSectionRepository())->active();
        $postsRepo = new PostRepository();
        $newsLimit = 3;
        foreach ($sections as $section) {
            if ($section['type'] === 'news') {
                $newsLimit = (int) ($section['settings']['limit'] ?? 3);
            }
        }

        render('home/index', [
            'title' => site_name(),
            'metaDescription' => (string) config('meta_description', site_name()),
            'bodyClass' => 'content content--home',
            'sections' => $sections,
            'newsPosts' => $postsRepo->published($newsLimit),
            'scripts' => ['/js/events.js', '/js/calendar.js', '/js/main.js'],
        ]);
    }
}
