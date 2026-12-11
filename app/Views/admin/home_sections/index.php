<div class="admin-actions" style="margin-bottom: 1rem">
  <a class="btn" href="/admin/home/create">Neuer Abschnitt</a>
</div>
<div class="admin-card">
  <p class="hint">Abschnitte steuern Aufbau und Inhalte der Startseite. Reihenfolge über die Zahl „Reihenfolge“.</p>
  <table class="admin-table">
    <thead>
      <tr>
        <th>Titel</th>
        <th>Typ</th>
        <th>Reihenfolge</th>
        <th>Aktiv</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($sections as $section): ?>
        <tr>
          <td><?= e($section['title']) ?></td>
          <td><?= e($section['type']) ?></td>
          <td><?= (int) $section['sort_order'] ?></td>
          <td><?= !empty($section['is_active']) ? 'ja' : 'nein' ?></td>
          <td class="admin-actions">
            <a class="btn btn-secondary" href="/admin/home/<?= (int) $section['id'] ?>/edit">Bearbeiten</a>
            <form method="post" action="/admin/home/<?= (int) $section['id'] ?>/delete" onsubmit="return confirm('Abschnitt löschen?');">
              <?= csrf_field() ?>
              <button class="btn btn-danger" type="submit">Löschen</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
