<?php
// Result of the last submit, stored by ContactFormController::back().
$state = json_decode((string) flash('contact-form.' . $widgetId), true) ?: [];
$values = $state['values'] ?? [];
?>
<div id="<?= e($widgetId) ?>" class="contact-form">
  <?php if (!empty($state['sent'])): ?>
    <p class="contact-form-success" role="status"><?= e(t('contact-form.sent')) ?></p>
  <?php else: ?>
    <?php if (!empty($state['error'])): ?>
      <p class="contact-form-error" role="alert"><?= e(t('contact-form.invalid')) ?></p>
    <?php endif; ?>
    <form method="post" action="/plugin/contact-form/submit">
      <?= csrf_field() ?>
      <input type="hidden" name="page" value="<?= e(request_path()) ?>" />
      <input type="hidden" name="widget" value="<?= e($widgetId) ?>" />
      <label>
        <?= e(t('contact-form.name')) ?>
        <input type="text" name="name" value="<?= e($values['name'] ?? '') ?>" maxlength="120" autocomplete="name" required />
      </label>
      <label>
        <?= e(t('contact-form.email')) ?>
        <input type="email" name="email" value="<?= e($values['email'] ?? '') ?>" maxlength="190" autocomplete="email" required />
      </label>
      <label>
        <?= e(t('contact-form.message')) ?>
        <textarea name="message" rows="6" maxlength="5000" required><?= e($values['message'] ?? '') ?></textarea>
      </label>
      <label class="contact-form-website" aria-hidden="true">
        Website
        <input type="text" name="website" tabindex="-1" autocomplete="off" />
      </label>
      <button type="submit"><?= e(t('contact-form.send')) ?></button>
    </form>
  <?php endif; ?>
</div>
