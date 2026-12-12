<?php

declare(strict_types=1);

final class AdminPluginController
{
    public function index(): void
    {
        render('admin/plugins/index', [
            'title' => t('plugins.title'),
            'plugins' => Plugins::installed(),
            'active' => Plugins::activeSlugs(),
            'errors' => Plugins::errors(),
            'success' => flash('success'),
            'error' => flash('error'),
        ], 'admin/layouts/admin');
    }

    public function activate(): void
    {
        verify_csrf();
        $slug = (string) ($_POST['slug'] ?? '');
        if (!isset(Plugins::installed()[$slug])) {
            flash('error', t('plugins.not_found'));
            redirect('/admin/plugins');
        }
        (new PluginRepository())->activate($slug);
        flash('success', t('plugins.activated'));
        redirect('/admin/plugins');
    }

    public function deactivate(): void
    {
        verify_csrf();
        (new PluginRepository())->deactivate((string) ($_POST['slug'] ?? ''));
        flash('success', t('plugins.deactivated'));
        redirect('/admin/plugins');
    }
}
