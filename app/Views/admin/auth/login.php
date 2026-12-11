<div class="admin-login">
  <div class="admin-card">
    <h1>Admin-Login</h1>
    <p class="hint">Lightweight CMS</p>
    <?php if (!empty($error)): ?>
      <div class="flash flash-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form class="form-grid" method="post" action="/admin/login">
      <?= csrf_field() ?>
      <label>
        E-Mail
        <input type="email" name="email" required autocomplete="username" />
      </label>
      <label>
        Passwort
        <input type="password" name="password" required autocomplete="current-password" />
      </label>
      <button class="btn" type="submit">Anmelden</button>
    </form>
  </div>
</div>
