<?php // Second login step (AdminAuthController::loginForm), shown after a correct password. ?>
<div class="admin-login">
  <div class="admin-card">
    <h1><?= e(t('two_factor.login_title')) ?></h1>
    <p class="hint"><?= e(t('two_factor.login_intro')) ?></p>
    <?php if (!empty($error)): ?>
      <div class="flash flash-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form class="form-grid" method="post" action="/admin/login">
      <?= csrf_field() ?>
      <label>
        <?= e(t('two_factor.code')) ?>
        <input type="text" name="code" required autofocus inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" autocomplete="one-time-code" class="two-factor-code" />
      </label>
      <button class="btn" type="submit"><?= e(t('two_factor.verify')) ?></button>
    </form>
    <details class="two-factor-recovery">
      <summary><?= e(t('two_factor.use_recovery_code')) ?></summary>
      <form class="form-grid" method="post" action="/admin/login">
        <?= csrf_field() ?>
        <label>
          <?= e(t('two_factor.recovery_code')) ?>
          <input type="text" name="code" required autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="20" />
          <span class="hint"><?= e(t('two_factor.recovery_code_hint')) ?></span>
        </label>
        <button class="btn btn-secondary" type="submit"><?= e(t('two_factor.verify')) ?></button>
      </form>
    </details>
    <form method="post" action="/admin/login" class="two-factor-cancel">
      <?= csrf_field() ?>
      <button class="btn-link" type="submit" name="cancel" value="1"><?= e(t('two_factor.cancel')) ?></button>
    </form>
  </div>
</div>
