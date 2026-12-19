<?php
// Account of the logged-in admin (AdminAccountController). The autocomplete values help password managers.
$minLength = Auth::PASSWORD_MIN_LENGTH;
?>
<div class="account-grid">
  <section class="admin-card" aria-labelledby="account-profile-heading">
    <h2 id="account-profile-heading"><?= e(t('account.profile')) ?></h2>
    <form class="form-grid" method="post" action="/admin/account">
      <?= csrf_field() ?>
      <label>
        <?= e(t('account.name')) ?>
        <input type="text" name="name" value="<?= e($user['name']) ?>" maxlength="120" required autocomplete="name" />
      </label>
      <label>
        <?= e(t('account.email')) ?>
        <input type="email" name="email" value="<?= e($user['email']) ?>" maxlength="190" required autocomplete="username" />
        <span class="hint"><?= e(t('account.email_hint')) ?></span>
      </label>
      <label>
        <?= e(t('account.current_password')) ?>
        <input type="password" name="current_password" autocomplete="current-password" />
        <span class="hint"><?= e(t('account.current_password_email_hint')) ?></span>
      </label>
      <div class="admin-actions">
        <button class="btn" type="submit"><?= e(t('action.save')) ?></button>
      </div>
    </form>
  </section>

  <section class="admin-card" aria-labelledby="account-password-heading">
    <h2 id="account-password-heading"><?= e(t('account.password')) ?></h2>
    <form class="form-grid" method="post" action="/admin/account/password">
      <?= csrf_field() ?>
      <?php // For password managers: the account this password belongs to. ?>
      <input type="text" name="username" value="<?= e($user['email']) ?>" autocomplete="username" hidden />
      <label>
        <?= e(t('account.current_password')) ?>
        <input type="password" name="current_password" required autocomplete="current-password" />
      </label>
      <label>
        <?= e(t('account.new_password')) ?>
        <input type="password" name="new_password" required minlength="<?= $minLength ?>" autocomplete="new-password" aria-describedby="account-password-rules" />
        <span class="hint" id="account-password-rules"><?= e(t('account.password_rules', ['min' => $minLength])) ?></span>
      </label>
      <label>
        <?= e(t('account.new_password_confirm')) ?>
        <input type="password" name="new_password_confirm" required minlength="<?= $minLength ?>" autocomplete="new-password" />
      </label>
      <p class="hint"><?= e(t('account.password_other_sessions')) ?></p>
      <div class="admin-actions">
        <button class="btn" type="submit"><?= e(t('account.change_password')) ?></button>
      </div>
    </form>
  </section>

  <section class="admin-card" aria-labelledby="account-two-factor-heading">
    <h2 id="account-two-factor-heading">
      <?= e(t('two_factor.title')) ?>
      <span class="status-badge <?= $twoFactorEnabled ? 'is-on' : 'is-off' ?>"><?= e(t($twoFactorEnabled ? 'two_factor.status_on' : 'two_factor.status_off')) ?></span>
    </h2>
    <?php if (!$twoFactorEnabled): ?>
      <p><?= e(t('two_factor.intro')) ?></p>
      <form method="post" action="/admin/account/two-factor/start" class="admin-actions">
        <?= csrf_field() ?>
        <button class="btn" type="submit"><?= e(t('two_factor.set_up')) ?></button>
      </form>
    <?php else: ?>
      <p><?= e(t('two_factor.enabled_intro')) ?></p>
      <p class="<?= $recoveryCodesLeft <= 3 ? 'two-factor-warning' : 'hint' ?>"><?= e(t('two_factor.recovery_left', ['count' => $recoveryCodesLeft])) ?></p>
      <?php
      // Both actions need the current password and a code (from the app, or a recovery code).
      $actions = [
          ['path' => '/admin/account/two-factor/recovery-codes', 'summary' => 'two_factor.regenerate', 'hint' => 'two_factor.regenerate_hint', 'button' => 'btn', 'confirm' => null],
          ['path' => '/admin/account/two-factor/disable', 'summary' => 'two_factor.disable', 'hint' => 'two_factor.disable_hint', 'button' => 'btn btn-danger', 'confirm' => 'two_factor.disable_confirm'],
      ];
      ?>
      <?php foreach ($actions as $index => $action): ?>
        <details class="account-details">
          <summary><?= e(t($action['summary'])) ?></summary>
          <form class="form-grid" method="post" action="<?= e($action['path']) ?>"<?= $action['confirm'] ? ' data-confirm="' . e(t($action['confirm'])) . '"' : '' ?>>
            <?= csrf_field() ?>
            <p class="hint"><?= e(t($action['hint'])) ?></p>
            <input type="text" name="username" value="<?= e($user['email']) ?>" autocomplete="username" hidden />
            <label>
              <?= e(t('account.current_password')) ?>
              <input type="password" name="current_password" required autocomplete="current-password" />
            </label>
            <label>
              <?= e(t('two_factor.code_or_recovery')) ?>
              <input type="text" name="code" required autocomplete="one-time-code" autocapitalize="none" spellcheck="false" maxlength="20" />
            </label>
            <div class="admin-actions">
              <button class="<?= e($action['button']) ?>" type="submit"><?= e(t($action['summary'])) ?></button>
            </div>
          </form>
        </details>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <?php if ($ssoLabel !== null): ?>
    <section class="admin-card" aria-labelledby="account-sso-heading">
      <h2 id="account-sso-heading">
        <?= e(t('sso.title')) ?>
        <span class="status-badge <?= $ssoLinked ? 'is-on' : 'is-off' ?>"><?= e(t($ssoLinked ? 'sso.status_linked' : 'sso.status_unlinked')) ?></span>
      </h2>
      <?php if (!$ssoLinked): ?>
        <p><?= e(t('sso.intro', ['provider' => $ssoLabel])) ?></p>
        <form class="form-grid" method="post" action="/admin/account/sso/connect">
          <?= csrf_field() ?>
          <input type="text" name="username" value="<?= e($user['email']) ?>" autocomplete="username" hidden />
          <label>
            <?= e(t('account.current_password')) ?>
            <input type="password" name="current_password" required autocomplete="current-password" />
          </label>
          <?php if ($twoFactorEnabled): ?>
            <label>
              <?= e(t('two_factor.code_or_recovery')) ?>
              <input type="text" name="code" required autocomplete="one-time-code" autocapitalize="none" spellcheck="false" maxlength="20" />
            </label>
          <?php endif; ?>
          <div class="admin-actions">
            <button class="btn" type="submit"><?= e(t('sso.connect', ['provider' => $ssoLabel])) ?></button>
          </div>
        </form>
      <?php else: ?>
        <p><?= e(t('sso.linked_intro', ['provider' => $ssoLabel])) ?></p>
        <details class="account-details">
          <summary><?= e(t('sso.disconnect', ['provider' => $ssoLabel])) ?></summary>
          <form class="form-grid" method="post" action="/admin/account/sso/disconnect">
            <?= csrf_field() ?>
            <p class="hint"><?= e(t('sso.disconnect_hint')) ?></p>
            <input type="text" name="username" value="<?= e($user['email']) ?>" autocomplete="username" hidden />
            <label>
              <?= e(t('account.current_password')) ?>
              <input type="password" name="current_password" required autocomplete="current-password" />
            </label>
            <div class="admin-actions">
              <button class="btn btn-danger" type="submit"><?= e(t('sso.disconnect', ['provider' => $ssoLabel])) ?></button>
            </div>
          </form>
        </details>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</div>
