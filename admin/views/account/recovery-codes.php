<?php // Recovery codes, shown once after they were created (AdminTwoFactorController::recoveryCodes). ?>
<section class="admin-card two-factor-setup">
  <p class="recovery-intro"><?= e(t('two_factor.recovery_intro')) ?></p>
  <p class="two-factor-warning"><?= e(t('two_factor.recovery_once')) ?></p>
  <ul class="recovery-codes">
    <?php foreach ($codes as $code): ?>
      <li><code><?= e($code) ?></code></li>
    <?php endforeach; ?>
  </ul>
  <div class="admin-actions">
    <button class="btn btn-secondary" type="button" data-copy-text="<?= e(implode("\n", $codes)) ?>" data-copied-label="<?= e(t('two_factor.copied')) ?>"><?= e(t('two_factor.copy')) ?></button>
    <button class="btn btn-secondary" type="button" data-print><?= e(t('two_factor.print')) ?></button>
    <a class="btn" href="/admin/account"><?= e(t('two_factor.recovery_done')) ?></a>
  </div>
</section>
