<div class="admin-grid">
  <div class="admin-card admin-stat">
    <span>Seiten</span>
    <strong><?= (int) $counts['pages'] ?></strong>
  </div>
  <div class="admin-card admin-stat">
    <span>Beiträge</span>
    <strong><?= (int) $counts['posts'] ?></strong>
  </div>
  <div class="admin-card admin-stat">
    <span>Nav-Einträge</span>
    <strong><?= (int) $counts['nav'] ?></strong>
  </div>
  <div class="admin-card admin-stat">
    <span>Start-Abschnitte</span>
    <strong><?= (int) $counts['sections'] ?></strong>
  </div>
  <div class="admin-card admin-stat">
    <span>Medien</span>
    <strong><?= (int) $counts['media'] ?></strong>
  </div>
</div>

<div class="admin-card">
  <p>Willkommen bei Lightweight CMS. Hier könnt ihr Startseite, Seiten, Nachrichten und die Navigation pflegen.</p>
  <p class="hint">Aktives Theme: <code><?= e(Theme::slug()) ?></code> (wechselbar in <code>config/config.php</code>).</p>
  <div class="admin-actions">
    <a class="btn" href="/admin/posts/create">Neuer Beitrag</a>
    <a class="btn btn-secondary" href="/admin/pages/create">Neue Seite</a>
    <a class="btn btn-secondary" href="/admin/media">Mediathek</a>
    <a class="btn btn-secondary" href="/admin/home">Startseite bearbeiten</a>
  </div>
</div>
