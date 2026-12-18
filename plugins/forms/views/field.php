<?php
// One input with label and error message (a checkbox group: a fieldset with one box per option). Expects $field, $inputName, $inputId, $value, $error and
// $state (visible, required, enabled: the result of the form's rules, see FormsRules).
// js/forms.js applies the rules again while the visitor types, checks the input and fills the error
// message (data-forms-error) itself. data-forms-required is the field's own setting, the rules start from it.
$isActive = $state['visible'] && $state['enabled'];
$attributes = 'id="' . e($inputId) . '" name="' . e($inputName) . '"'
    . ($state['required'] && $isActive ? ' required' : '')
    . ($isActive ? '' : ' disabled')
    . ($error !== null ? ' aria-invalid="true" aria-describedby="' . e($inputId) . '-error"' : '');
$inputTypes = ['email' => 'email', 'phone' => 'tel', 'number' => 'number', 'date' => 'date'];
$autocomplete = ['email' => 'email', 'phone' => 'tel'][$field['type']] ?? null;

// The same rules as in FormsValidator, so that the browser can tell the visitor before sending.
// $messages are the texts for the limits, by the name of the browser's check (ValidityState).
['min' => $min, 'max' => $max, 'integer' => $integer] = $field['validation'];
$limits = [];
$messages = [];
$cap = FormsValidator::MAX_LENGTH[$field['type']] ?? null;
if ($cap !== null) {
    $limits['maxlength'] = $max !== '' ? min((int) $max, $cap) : $cap;
}
if (in_array($field['type'], ['text', 'textarea'], true)) {
    if ($min !== '') {
        $limits['minlength'] = $min;
        $messages['tooShort'] = t('forms.error_min_length', ['min' => $min]);
    }
    if ($max !== '') {
        $messages['tooLong'] = t('forms.error_max_length', ['max' => $max]);
    }
} elseif ($field['type'] === 'number' || $field['type'] === 'date') {
    $suffix = $field['type'] === 'number' ? 'number' : 'date';
    $show = $field['type'] === 'date' ? format_date(...) : static fn (string $v): string => $v;
    // In the order of FormsValidator: the first broken rule gives the message.
    if ($field['type'] === 'number') {
        $limits['step'] = $integer ? '1' : 'any';
        $messages['stepMismatch'] = t('forms.error_integer');
    }
    if ($min !== '') {
        $limits['min'] = $min;
        $messages['rangeUnderflow'] = t("forms.error_min_{$suffix}", ['min' => $show($min)]);
    }
    if ($max !== '') {
        $limits['max'] = $max;
        $messages['rangeOverflow'] = t("forms.error_max_{$suffix}", ['max' => $show($max)]);
    }
}
if ($field['type'] === 'phone') {
    $limits['pattern'] = '[0-9+\(\)\/ .\-]{3,40}';
}
// A checkbox group has no check in the browser for its number of checked boxes. js/forms.js checks it
// with data-forms-min and data-forms-max and shows these messages.
$counts = '';
if ($field['type'] === 'checkboxes') {
    $messages['valueMissing'] = t('forms.error_required');
    if ($min !== '') {
        $messages['tooFew'] = t('forms.error_min_checked', ['min' => $min]);
    }
    if ($max !== '') {
        $messages['tooMany'] = t('forms.error_max_checked', ['max' => $max]);
    }
    $counts = 'data-forms-min="' . e($min) . '" data-forms-max="' . e($max) . '"';
}
$limitAttributes = implode(' ', array_map(
    static fn (string $name, string|int $value): string => $name . '="' . e((string) $value) . '"',
    array_keys($limits),
    $limits
));

// Required fields are marked with a star, which js/forms.js shows and hides. Screen readers announce
// "required" from the input instead.
$star = ' <span class="forms-required" aria-hidden="true" data-forms-star ' . ($state['required'] ? '' : 'hidden') . '>*</span>';
if ($field['type'] === 'checkboxes') {
    // A group of checkboxes cannot be "required" for screen readers, so its legend says it.
    $star = ' <span data-forms-star ' . ($state['required'] ? '' : 'hidden') . '><span class="forms-required" aria-hidden="true">*</span>'
        . '<span class="forms-sr"> (' . e(t('forms.required')) . ')</span></span>';
}
$json = static fn (array $data): string => e(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
?>
<div
  class="forms-field<?= $state['enabled'] ? '' : ' is-disabled' ?>"
  data-forms-field
  data-forms-required="<?= $field['required'] ? '1' : '0' ?>"
  <?= $state['visible'] ? '' : 'hidden' ?>
  data-forms-key="<?= e($field['key']) ?>"
  data-forms-type="<?= e($field['type']) ?>"
  data-forms-label="<?= e($field['label']) ?>"
  <?= $messages ? 'data-forms-messages="' . $json($messages) . '"' : '' ?>
  <?= $counts ?>
>
  <?php if ($field['type'] === 'checkbox'): ?>
    <label class="forms-check">
      <input type="checkbox" value="1" <?= $attributes ?> <?= $value === true ? 'checked' : '' ?> />
      <span><?= e($field['label']) ?><?= $star ?></span>
    </label>
  <?php elseif ($field['type'] === 'checkboxes'): ?>
    <?php
    // The first box has the id of the field, so that links in the list of errors lead to it.
    $checked = is_array($value) ? $value : [];
    $boxAttributes = ($isActive ? '' : ' disabled')
        . ($error !== null ? ' aria-invalid="true" aria-describedby="' . e($inputId) . '-error"' : '');
    ?>
    <fieldset class="forms-choices">
      <legend><?= e($field['label']) ?><?= $star ?></legend>
      <?php foreach ($field['options'] as $n => $option): ?>
        <label class="forms-check">
          <input type="checkbox" id="<?= e($n === 0 ? $inputId : "{$inputId}-{$n}") ?>" name="<?= e($inputName) ?>[]" value="<?= e($option) ?>" <?= in_array($option, $checked, true) ? 'checked' : '' ?><?= $boxAttributes ?> />
          <span><?= e($option) ?></span>
        </label>
      <?php endforeach; ?>
    </fieldset>
  <?php else: ?>
    <label for="<?= e($inputId) ?>"><?= e($field['label']) ?><?= $star ?></label>
    <?php if ($field['type'] === 'textarea'): ?>
      <textarea rows="5" <?= $limitAttributes ?> <?= $attributes ?>><?= e($value) ?></textarea>
    <?php elseif ($field['type'] === 'select'): ?>
      <select <?= $attributes ?>>
        <option value=""><?= e(t('forms.choose')) ?></option>
        <?php foreach ($field['options'] as $option): ?>
          <option value="<?= e($option) ?>" <?= $option === $value ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
      </select>
    <?php else: ?>
      <input
        type="<?= $inputTypes[$field['type']] ?? 'text' ?>"
        value="<?= e($value) ?>"
        <?= $limitAttributes ?>
        <?= $autocomplete !== null ? 'autocomplete="' . $autocomplete . '"' : '' ?>
        <?= $attributes ?>
      />
    <?php endif; ?>
  <?php endif; ?>
  <p class="forms-error" id="<?= e($inputId) ?>-error" data-forms-error <?= $error === null ? 'hidden' : '' ?>><?= e($error ?? '') ?></p>
</div>
