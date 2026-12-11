<div class="admin-actions" style="margin-bottom: 1rem">
  <a class="btn" href="/admin/nav/create">Neuer Eintrag</a>
</div>
<div class="admin-card">
  <table class="admin-table">
    <thead>
      <tr>
        <th>Label</th>
        <th>Link</th>
        <th>Ort</th>
        <th>Reihenfolge</th>
        <th>Aktiv</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td><?= e($item['label']) ?></td>
          <td><?= e($item['href']) ?></td>
          <td><?= e($item['location']) ?></td>
          <td><?= (int) $item['sort_order'] ?></td>
          <td><?= !empty($item['is_active']) ? 'ja' : 'nein' ?></td>
          <td class="admin-actions">
            <a class="btn btn-secondary" href="/admin/nav/<?= (int) $item['id'] ?>/edit">Bearbeiten</a>
            <form method="post" action="/admin/nav/<?= (int) $item['id'] ?>/delete" onsubmit="return confirm('Eintrag löschen?');">
              <?= csrf_field() ?>
              <button class="btn btn-danger" type="submit">Löschen</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
