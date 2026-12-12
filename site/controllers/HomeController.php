<?php

declare(strict_types=1);

final class HomeController
{
    public function index(): void
    {
        $sections = (new HomeSectionRepository())->active();
        $postsRepo = new PostRepository();
        $newsLimit = 3;
        foreach ($sections as &$section) {
            $settings = $section['settings'];
            if ($section['type'] === 'news') {
                $newsLimit = (int) ($settings['limit'] ?? 3);
            } elseif ($section['type'] === 'html') {
                $section['settings']['html'] = Plugins::renderContent((string) ($settings['html'] ?? ''));
            } elseif ($section['type'] === 'widget') {
                $section['widget_html'] = Plugins::renderWidget(
                    (string) ($settings['widget'] ?? ''),
                    (array) ($settings['options'] ?? [])
                );
            }
        }
        unset($section);
        // Widgets of missing or inactive plugins render nothing, so drop the whole section.
        $sections = array_filter($sections, static fn (array $s): bool => ($s['widget_html'] ?? null) !== '');

        render('home/index', [
            'title' => site_name(),
            'metaDescription' => (string) config('meta_description', site_name()),
            'bodyClass' => 'content content--home',
            'sections' => $sections,
            'newsPosts' => $postsRepo->published($newsLimit),
            'scripts' => ['/js/main.js'],
        ]);
    }
}
