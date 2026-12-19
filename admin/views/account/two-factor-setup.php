<?php // Setup of two-factor authentication (AdminTwoFactorController::setup). ?>
<section class="admin-card two-factor-setup">
  <ol class="two-factor-steps">
    <li>
      <p><?= e(t('two_factor.setup_step_app')) ?></p>
    </li>
    <li>
      <p><?= e(t('two_factor.setup_step_scan')) ?></p>
      <div class="two-factor-qr"><?= $qrSvg /* SVG built by QrCode; the only text in it is escaped */ ?></div>
      <details class="account-details">
        <summary><?= e(t('two_factor.setup_manual')) ?></summary>
        <p class="hint"><?= e(t('two_factor.setup_manual_hint')) ?></p>
        <code class="two-factor-secret"><?= e($secret) ?></code>
      </details>
    </li>
    <li>
      <p><?= e(t('two_factor.setup_step_confirm')) ?></p>
      <form class="form-grid" method="post" action="/admin/account/two-factor/enable">
        <?= csrf_field() ?>
        <label>
          <?= e(t('two_factor.code')) ?>
          <input type="text" name="code" required inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" autocomplete="one-time-code" class="two-factor-code" />
        </label>
        <label>
          <?= e(t('account.current_password')) ?>
          <input type="password" name="current_password" required autocomplete="current-password" />
        </label>
        <div class="admin-actions">
          <button class="btn" type="submit"><?= e(t('two_factor.enable')) ?></button>
          <a class="btn btn-secondary" href="/admin/account"><?= e(t('action.cancel')) ?></a>
        </div>
      </form>
    </li>
  </ol>
</section>
