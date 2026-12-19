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
</div>
