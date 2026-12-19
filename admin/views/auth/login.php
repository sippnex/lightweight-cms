<div class="admin-login">
  <div class="admin-card">
    <h1><?= e(t('login.title')) ?></h1>
    <p class="hint">Lightweight CMS</p>
    <?php if (!empty($error)): ?>
      <div class="flash flash-error"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($ssoLabel !== null): ?>
      <form method="post" action="/admin/login" class="sso-login">
        <?= csrf_field() ?>
        <button class="btn btn-secondary sso-button" type="submit" name="sso" value="1"><?= e(t('sso.login_button', ['provider' => $ssoLabel])) ?></button>
      </form>
      <p class="sso-divider"><span><?= e(t('sso.or')) ?></span></p>
    <?php endif; ?>
    <form class="form-grid" method="post" action="/admin/login">
      <?= csrf_field() ?>
      <label>
        <?= e(t('login.email')) ?>
        <input type="email" name="email" required autocomplete="username" />
      </label>
      <label>
        <?= e(t('login.password')) ?>
        <input type="password" name="password" required autocomplete="current-password" />
      </label>
      <button class="btn" type="submit"><?= e(t('login.submit')) ?></button>
    </form>
  </div>
</div>
