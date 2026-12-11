<div class="admin-actions" style="margin-bottom: 1rem">
  <a class="btn" href="/admin/pages/create">Neue Seite</a>
</div>
<div class="admin-card">
  <table class="admin-table">
    <thead>
      <tr>
        <th>Titel</th>
        <th>Slug</th>
        <th>Status</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($pages as $page): ?>
        <tr>
          <td><?= e($page['title']) ?></td>
          <td><a href="/seite/<?= e($page['slug']) ?>" target="_blank" rel="noopener">/seite/<?= e($page['slug']) ?></a></td>
          <td><?= e($page['status']) ?></td>
          <td class="admin-actions">
            <a class="btn btn-secondary" href="/admin/pages/<?= (int) $page['id'] ?>/edit">Bearbeiten</a>
            <form method="post" action="/admin/pages/<?= (int) $page['id'] ?>/delete" onsubmit="return confirm('Seite wirklich löschen?');">
              <?= csrf_field() ?>
              <button class="btn btn-danger" type="submit">Löschen</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
