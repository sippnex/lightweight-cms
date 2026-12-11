<div class="admin-actions" style="margin-bottom: 1rem">
  <a class="btn" href="/admin/posts/create">Neuer Beitrag</a>
</div>
<div class="admin-card">
  <table class="admin-table">
    <thead>
      <tr>
        <th>Titel</th>
        <th>Datum</th>
        <th>Status</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($posts as $post): ?>
        <tr>
          <td><?= e($post['title']) ?></td>
          <td><?= e(format_date_de($post['published_at'] ?? $post['created_at'])) ?></td>
          <td><?= e($post['status']) ?></td>
          <td class="admin-actions">
            <a class="btn btn-secondary" href="/admin/posts/<?= (int) $post['id'] ?>/edit">Bearbeiten</a>
            <form method="post" action="/admin/posts/<?= (int) $post['id'] ?>/delete" onsubmit="return confirm('Beitrag wirklich löschen?');">
              <?= csrf_field() ?>
              <button class="btn btn-danger" type="submit">Löschen</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
