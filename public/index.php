<?php

declare(strict_types=1);

require dirname(__DIR__) . '/core/bootstrap.php';

$path = request_path();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

// Admin routes
if (is_admin_path($path)) {
    SecurityHeaders::sendAdmin();
    // The login check for the whole admin area. Only the login page is open.
    if ($path !== '/admin/login') {
        Auth::requireLogin();
    }

    $admin = new AdminAuthController();
    $account = new AdminAccountController();
    $twoFactor = new AdminTwoFactorController();
    $sso = new AdminSsoController();
    $dashboard = new AdminDashboardController();
    $pages = new AdminPageController();
    $posts = new AdminPostController();
    $nav = new AdminNavController();
    $home = new AdminHomeSectionController();
    $media = new AdminMediaController();
    $plugins = new AdminPluginController();
    $pluginItems = static fn (array $m): AdminPluginItemController => new AdminPluginItemController($m[1], $m[2]);
    $collection = '#^/admin/plugins/([a-z0-9\-]+)/([a-z0-9_]+)'; // /admin/plugins/{plugin}/{collection}

    match (true) {
        $path === '/admin/login' && $method === 'GET' => $admin->loginForm(),
        $path === '/admin/login' && $method === 'POST' => $admin->login(),
        $path === '/admin/logout' && $method === 'POST' => $admin->logout(),
        $path === '/admin' || $path === '/admin/' => $dashboard->index(),

        $path === '/admin/account' && $method === 'GET' => $account->edit(),
        $path === '/admin/account' && $method === 'POST' => $account->updateProfile(),
        $path === '/admin/account/password' && $method === 'POST' => $account->updatePassword(),
        $path === '/admin/account/two-factor' && $method === 'GET' => $twoFactor->setup(),
        $path === '/admin/account/two-factor/start' && $method === 'POST' => $twoFactor->start(),
        $path === '/admin/account/two-factor/enable' && $method === 'POST' => $twoFactor->enable(),
        $path === '/admin/account/two-factor/recovery-codes' && $method === 'GET' => $twoFactor->recoveryCodes(),
        $path === '/admin/account/two-factor/recovery-codes' && $method === 'POST' => $twoFactor->regenerate(),
        $path === '/admin/account/two-factor/disable' && $method === 'POST' => $twoFactor->disable(),
        $path === '/admin/account/sso/connect' && $method === 'POST' => $sso->connect(),
        $path === '/admin/account/sso/disconnect' && $method === 'POST' => $sso->disconnect(),

        $path === '/admin/media' && $method === 'GET' => $media->index(),
        $path === '/admin/media/upload' && $method === 'POST' => $media->upload(),
        preg_match('#^/admin/media/(\d+)$#', $path, $m) === 1 && $method === 'POST' => $media->update((int) $m[1]),
        preg_match('#^/admin/media/(\d+)/delete$#', $path, $m) === 1 && $method === 'POST' => $media->destroy((int) $m[1]),

        $path === '/admin/pages' && $method === 'GET' => $pages->index(),
        $path === '/admin/pages/create' && $method === 'GET' => $pages->create(),
        $path === '/admin/pages' && $method === 'POST' => $pages->store(),
        preg_match('#^/admin/pages/(\d+)/edit$#', $path, $m) === 1 && $method === 'GET' => $pages->edit((int) $m[1]),
        preg_match('#^/admin/pages/(\d+)$#', $path, $m) === 1 && $method === 'POST' => $pages->update((int) $m[1]),
        preg_match('#^/admin/pages/(\d+)/delete$#', $path, $m) === 1 && $method === 'POST' => $pages->destroy((int) $m[1]),

        $path === '/admin/posts' && $method === 'GET' => $posts->index(),
        $path === '/admin/posts/create' && $method === 'GET' => $posts->create(),
        $path === '/admin/posts' && $method === 'POST' => $posts->store(),
        preg_match('#^/admin/posts/(\d+)/edit$#', $path, $m) === 1 && $method === 'GET' => $posts->edit((int) $m[1]),
        preg_match('#^/admin/posts/(\d+)$#', $path, $m) === 1 && $method === 'POST' => $posts->update((int) $m[1]),
        preg_match('#^/admin/posts/(\d+)/delete$#', $path, $m) === 1 && $method === 'POST' => $posts->destroy((int) $m[1]),

        $path === '/admin/nav' && $method === 'GET' => $nav->index(),
        $path === '/admin/nav/create' && $method === 'GET' => $nav->create(),
        $path === '/admin/nav' && $method === 'POST' => $nav->store(),
        preg_match('#^/admin/nav/(\d+)/edit$#', $path, $m) === 1 && $method === 'GET' => $nav->edit((int) $m[1]),
        preg_match('#^/admin/nav/(\d+)$#', $path, $m) === 1 && $method === 'POST' => $nav->update((int) $m[1]),
        preg_match('#^/admin/nav/(\d+)/delete$#', $path, $m) === 1 && $method === 'POST' => $nav->destroy((int) $m[1]),

        $path === '/admin/home' && $method === 'GET' => $home->index(),
        $path === '/admin/home/create' && $method === 'GET' => $home->create(),
        $path === '/admin/home' && $method === 'POST' => $home->store(),
        preg_match('#^/admin/home/(\d+)/edit$#', $path, $m) === 1 && $method === 'GET' => $home->edit((int) $m[1]),
        preg_match('#^/admin/home/(\d+)$#', $path, $m) === 1 && $method === 'POST' => $home->update((int) $m[1]),
        preg_match('#^/admin/home/(\d+)/delete$#', $path, $m) === 1 && $method === 'POST' => $home->destroy((int) $m[1]),

        $path === '/admin/plugins' && $method === 'GET' => $plugins->index(),
        $path === '/admin/plugins/activate' && $method === 'POST' => $plugins->activate(),
        $path === '/admin/plugins/deactivate' && $method === 'POST' => $plugins->deactivate(),
        ($route = PluginRouter::adminRoute($method, $path)) !== null => PluginRouter::run($route),
        preg_match($collection . '$#', $path, $m) === 1 && $method === 'GET' => $pluginItems($m)->index(),
        preg_match($collection . '/create$#', $path, $m) === 1 && $method === 'GET' => $pluginItems($m)->create(),
        preg_match($collection . '$#', $path, $m) === 1 && $method === 'POST' => $pluginItems($m)->store(),
        preg_match($collection . '/(\d+)/edit$#', $path, $m) === 1 && $method === 'GET' => $pluginItems($m)->edit((int) $m[3]),
        preg_match($collection . '/(\d+)$#', $path, $m) === 1 && $method === 'POST' => $pluginItems($m)->update((int) $m[3]),
        preg_match($collection . '/(\d+)/delete$#', $path, $m) === 1 && $method === 'POST' => $pluginItems($m)->destroy((int) $m[3]),

        default => (function () {
            http_response_code(404);
            echo t('error.not_found');
        })(),
    };
    exit;
}

// Public routes
match (true) {
    $path === '/' || $path === '/index.php' => (new HomeController())->index(),
    $path === '/news' => (new PostController())->index(),
    preg_match('#^/post/([a-z0-9\-]+)$#', $path, $m) === 1 => (new PostController())->show($m[1]),
    preg_match('#^/page/([a-z0-9\-]+)$#', $path, $m) === 1 => (new PageController())->show($m[1]),
    ($route = PluginRouter::publicRoute($method, $path)) !== null => PluginRouter::run($route),

    // German paths used before the routes were renamed: keep old links working.
    $path === '/aktuelles' => redirect('/news', 301),
    preg_match('#^/beitrag/([a-z0-9\-]+)$#', $path, $m) === 1 => redirect('/post/' . $m[1], 301),
    preg_match('#^/seite/([a-z0-9\-]+)$#', $path, $m) === 1 => redirect('/page/' . $m[1], 301),

        default => (function () {
            http_response_code(404);
            render('pages/not-found', [
                'title' => t('site.page_not_found') . ' – ' . site_name(),
                'metaDescription' => '',
                'scripts' => ['/js/main.js'],
            ]);
        })(),
};
