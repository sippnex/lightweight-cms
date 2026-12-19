<?php
$user = Auth::user();
$path = request_path();
?>
<!doctype html>
<html lang="<?= e(current_locale()) ?>">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= e(($title ?? 'Admin') . ' – Lightweight CMS') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" />
    <link rel="stylesheet" href="<?= e(asset_url('/css/admin.css')) ?>" />
    <?php foreach (Plugins::cssUrls() as $cssUrl): ?>
      <link rel="stylesheet" href="<?= e(asset_url($cssUrl)) ?>" />
    <?php endforeach; ?>
  </head>
  <body class="admin-body">
    <div class="admin-shell">
      <aside class="admin-sidebar">
        <div class="admin-sidebar-head">
          <a class="admin-brand" href="/admin">Lightweight CMS</a>
          <?php // Only on small screens: opens the menu below the bar (js/main.js). ?>
          <button
            class="admin-menu-button"
            type="button"
            popovertarget="admin-nav"
            aria-controls="admin-nav"
            aria-expanded="false"
            aria-label="<?= e(t('site.menu_open')) ?>"
            data-close-label="<?= e(t('site.menu_close')) ?>"
          >
            <span></span>
            <span></span>
            <span></span>
          </button>
        </div>
        <?php // A popover on small screens; on wide screens admin.css shows it as part of the sidebar. ?>
        <nav class="admin-nav" id="admin-nav" popover aria-label="<?= e(t('layout.nav_label')) ?>">
          <a class="<?= $path === '/admin' ? 'is-active' : '' ?>" href="/admin"><?= e(t('dashboard.title')) ?></a>
          <a class="<?= str_starts_with($path, '/admin/home') ? 'is-active' : '' ?>" href="/admin/home"><?= e(t('home.title')) ?></a>
          <a class="<?= str_starts_with($path, '/admin/pages') ? 'is-active' : '' ?>" href="/admin/pages"><?= e(t('pages.title')) ?></a>
          <a class="<?= str_starts_with($path, '/admin/posts') ? 'is-active' : '' ?>" href="/admin/posts"><?= e(t('posts.title')) ?></a>
          <a class="<?= str_starts_with($path, '/admin/nav') ? 'is-active' : '' ?>" href="/admin/nav"><?= e(t('nav.title')) ?></a>
          <a class="<?= str_starts_with($path, '/admin/media') ? 'is-active' : '' ?>" href="/admin/media"><?= e(t('media.title')) ?></a>
          <?php foreach (Plugins::adminLinks() as $href => $label): ?>
            <a class="<?= $path === $href || str_starts_with($path, $href . '/') ? 'is-active' : '' ?>" href="<?= e($href) ?>"><?= e($label) ?></a>
          <?php endforeach; ?>
          <a class="<?= $path === '/admin/plugins' ? 'is-active' : '' ?>" href="/admin/plugins"><?= e(t('plugins.title')) ?></a>
          <a href="/" target="_blank" rel="noopener"><?= e(t('layout.view_site')) ?></a>
        </nav>
      </aside>
      <div class="admin-main">
        <div class="admin-topbar">
          <h1><?= e($title ?? 'Admin') ?></h1>
          <div class="admin-actions">
            <a class="admin-account-link" href="/admin/account"<?= $path === '/admin/account' ? ' aria-current="page"' : '' ?> title="<?= e(t('account.title')) ?>"><?= e($user['name'] ?? '') ?></a>
            <form method="post" action="/admin/logout">
              <?= csrf_field() ?>
              <button class="btn btn-secondary" type="submit"><?= e(t('layout.logout')) ?></button>
            </form>
          </div>
        </div>
        <?php if (!empty($success)): ?>
          <div class="flash flash-success"><?= e($success) ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
          <div class="flash flash-error"><?= e($error) ?></div>
        <?php endif; ?>
        <?= $content ?>
      </div>
    </div>
    <?php if (Plugins::widgets()): ?>
      <?php view('admin/partials/widget-dialog', ['widgets' => Plugins::widgets()]); ?>
    <?php endif; ?>
    <script src="<?= e(asset_url('/js/admin.js')) ?>" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
    <script
      src="<?= e(asset_url('/js/admin-editor.js')) ?>"
      data-placeholder="<?= e(t('editor.placeholder')) ?>"
      data-upload-failed="<?= e(t('upload.failed')) ?>"
      data-normal="<?= e(t('editor.normal')) ?>"
      data-heading-2="<?= e(t('editor.heading_2')) ?>"
      data-heading-3="<?= e(t('editor.heading_3')) ?>"
      data-visit-url="<?= e(t('editor.visit_url')) ?>"
      data-enter-link="<?= e(t('editor.enter_link')) ?>"
      data-edit="<?= e(t('editor.edit')) ?>"
      data-remove="<?= e(t('editor.remove')) ?>"
      data-save="<?= e(t('editor.save')) ?>"
      defer
    ></script>
    <script src="<?= e(asset_url('/js/main.js')) ?>" defer></script>
    <?php foreach (Plugins::jsUrls() as $jsUrl): ?>
      <script src="<?= e(asset_url($jsUrl)) ?>" defer></script>
    <?php endforeach; ?>
  </body>
</html>
