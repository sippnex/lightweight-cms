<?php
$navRepo = new NavRepository();
$mainNav = $navRepo->active('main');
$footerNav = $navRepo->active('footer');
$path = request_path();
// The content is already rendered here, so the plugins know which widgets need CSS and JS.
$scripts = array_merge(Plugins::jsUrls(), $scripts ?? ['/js/main.js']);
$metaDescription = $metaDescription ?? '';
$bodyClass = $bodyClass ?? 'content';
$year = date('Y');
$siteName = site_name();
$footerText = (string) config('footer_text', $siteName);
$logoUrl = Theme::logoUrl();
$logoAlt = Theme::logoAlt();
?>
<!doctype html>
<html lang="<?= e((string) config('locale', 'en')) ?>">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <?php if ($metaDescription !== ''): ?>
      <meta name="description" content="<?= e($metaDescription) ?>" />
    <?php endif; ?>
    <title><?= e($title ?? $siteName) ?></title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico" />
    <?php if (Theme::fontUrls() !== []): ?>
      <link rel="preconnect" href="https://fonts.googleapis.com" />
      <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
      <?php foreach (Theme::fontUrls() as $fontUrl): ?>
        <link href="<?= e($fontUrl) ?>" rel="stylesheet" />
      <?php endforeach; ?>
    <?php endif; ?>
    <?php foreach (Plugins::cssUrls() as $cssUrl): ?>
      <link rel="stylesheet" href="<?= e(asset_url($cssUrl)) ?>" />
    <?php endforeach; ?>
    <?php foreach (Theme::cssUrls() as $cssUrl): ?>
      <link rel="stylesheet" href="<?= e(asset_url($cssUrl)) ?>" />
    <?php endforeach; ?>
  </head>
  <body>
    <a class="skip-link" href="#main-content"><?= e(t('site.skip_link')) ?></a>

    <header class="site-header">
      <?php
      $split = (int) ceil(count($mainNav) / 2);
      $left = array_slice($mainNav, 0, $split);
      $right = array_slice($mainNav, $split);
      ?>
      <nav class="toolbar toolbar-desktop" aria-label="<?= e(t('site.nav_main')) ?>">
        <div class="toolbar-left">
          <?php foreach ($left as $item): ?>
            <?php $active = nav_is_active($item, $path); ?>
            <a href="<?= e($item['href']) ?>"<?= $active ? ' class="is-active" aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
          <?php endforeach; ?>
        </div>
        <a href="/" class="logo-link" aria-label="<?= e($siteName) ?> – <?= e(t('site.home')) ?>" title="<?= e(t('site.home_link')) ?>">
          <img class="logo" src="<?= e($logoUrl) ?>" width="100" height="100" alt="<?= e($logoAlt) ?>" />
        </a>
        <div class="toolbar-right">
          <?php foreach ($right as $item): ?>
            <?php $active = nav_is_active($item, $path); ?>
            <a href="<?= e($item['href']) ?>"<?= $active ? ' class="is-active" aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
          <?php endforeach; ?>
        </div>
      </nav>
      <div class="toolbar toolbar-mobile">
        <div id="burger-menu">
          <button
            id="burger-menu-button"
            type="button"
            popovertarget="burger-menu-navigation"
            aria-label="<?= e(t('site.menu_open')) ?>"
            data-close-label="<?= e(t('site.menu_close')) ?>"
            aria-controls="burger-menu-navigation"
            aria-expanded="false"
          >
            <span></span>
            <span></span>
            <span></span>
          </button>
          <nav id="burger-menu-navigation" popover aria-label="<?= e(t('site.nav_mobile')) ?>">
            <?php foreach ($mainNav as $item): ?>
              <?php $active = nav_is_active($item, $path); ?>
              <a href="<?= e($item['href']) ?>"<?= $active ? ' class="is-active" aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
            <?php endforeach; ?>
          </nav>
        </div>
        <a href="/" class="logo-link mobile-header-logo" aria-label="<?= e($siteName) ?> – <?= e(t('site.home')) ?>" title="<?= e(t('site.home_link')) ?>">
          <img class="logo" src="<?= e($logoUrl) ?>" width="100" height="100" alt="<?= e($logoAlt) ?>" />
        </a>
      </div>
    </header>

    <main id="main-content" class="<?= e($bodyClass) ?>">
      <?= $content ?>
    </main>

    <footer class="footer">
      <p class="footer-brand"><?= e($siteName) ?></p>
      <p class="footer-copy">&copy; <?= e($year) ?> <?= e($footerText) ?></p>
      <nav class="footer-nav" aria-label="<?= e(t('site.nav_footer')) ?>">
        <?php foreach ($footerNav as $item): ?>
          <a href="<?= e($item['href']) ?>"><?= e($item['label']) ?></a>
        <?php endforeach; ?>
      </nav>
    </footer>

    <?php foreach ($scripts as $src): ?>
      <script src="<?= e(asset_url($src)) ?>" defer></script>
    <?php endforeach; ?>
  </body>
</html>
