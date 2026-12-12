<div class="admin-grid">
  <div class="admin-card admin-stat">
    <span><?= e(t('pages.title')) ?></span>
    <strong><?= (int) $counts['pages'] ?></strong>
  </div>
  <div class="admin-card admin-stat">
    <span><?= e(t('posts.title')) ?></span>
    <strong><?= (int) $counts['posts'] ?></strong>
  </div>
  <div class="admin-card admin-stat">
    <span><?= e(t('dashboard.nav_items')) ?></span>
    <strong><?= (int) $counts['nav'] ?></strong>
  </div>
  <div class="admin-card admin-stat">
    <span><?= e(t('dashboard.sections')) ?></span>
    <strong><?= (int) $counts['sections'] ?></strong>
  </div>
  <div class="admin-card admin-stat">
    <span><?= e(t('dashboard.media')) ?></span>
    <strong><?= (int) $counts['media'] ?></strong>
  </div>
</div>

<div class="admin-card">
  <p><?= e(t('dashboard.welcome')) ?></p>
  <p class="hint"><?= e(t('dashboard.active_theme')) ?> <code><?= e(Theme::slug()) ?></code> (<?= e(t('dashboard.theme_change_in')) ?> <code>config/config.php</code>).</p>
  <div class="admin-actions">
    <a class="btn" href="/admin/posts/create"><?= e(t('posts.new')) ?></a>
    <a class="btn btn-secondary" href="/admin/pages/create"><?= e(t('pages.new')) ?></a>
    <a class="btn btn-secondary" href="/admin/media"><?= e(t('media.title')) ?></a>
    <a class="btn btn-secondary" href="/admin/home"><?= e(t('dashboard.edit_home')) ?></a>
  </div>
</div>
