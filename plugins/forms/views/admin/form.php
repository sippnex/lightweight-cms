<?php
plugin_assets('forms', css: ['css/admin.css'], js: ['js/admin.js']);
$newField = [
    'key' => '', 'type' => 'text', 'label' => '', 'required' => false,
    'validation' => FormsRepository::NO_LIMITS, 'key_field' => false, 'options' => [],
    'form_id' => 0, 'multiple' => true, 'entry_label' => '', 'min' => 1, 'max' => 20,
];
// For the rule editor in js/admin.js: what fits which field type, and all texts.
$labelKeys = [
    'rule', 'if', 'then', 'match_all', 'match_any', 'match_none', 'add_check', 'add_group', 'add_action',
    'remove_rule', 'remove_check', 'remove_group', 'remove_action', 'move_up', 'move_down', 'condition_choose',
    'condition_missing', 'field', 'op_eq', 'op_neq', 'op_contains', 'op_lt', 'op_gt', 'op_before', 'op_after',
    'op_filled', 'op_empty', 'op_checked', 'op_unchecked', 'op_includes', 'op_some_checked', 'op_none_checked', 'action_show', 'action_hide', 'action_require',
    'action_optional', 'action_enable', 'action_disable', 'else_show', 'else_hide', 'else_require',
    'else_optional', 'else_enable', 'else_disable', 'condition_field', 'condition_op', 'condition_value',
    'action', 'action_field', 'group', 'no_rules',
];
$builder = [
    'operators' => FormsCondition::OPERATORS,
    'withValue' => FormsCondition::WITH_VALUE,
    'actions' => FormsRules::ACTIONS,
    'formActions' => FormsRules::FORM_ACTIONS,
    'labels' => array_combine($labelKeys, array_map(static fn (string $key): string => t('forms.' . $key), $labelKeys)),
];
$invalidRule = $form['invalid_rule'] ?? null;
?>
<div class="admin-card">
  <form
    class="form-grid"
    method="post"
    action="<?= e($baseUrl) ?><?= $id !== null ? '/' . $id : '' ?>"
    data-forms-builder
    data-forms-builder-config="<?= e(json_encode($builder, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) ?>"
    <?= $invalidRule !== null ? 'data-forms-invalid-rule="' . (int) $invalidRule . '"' : '' ?>
  >
    <?= csrf_field() ?>
    <label>
      <?= e(t('forms.name')) ?>
      <input type="text" name="name" value="<?= e($form['name']) ?>" maxlength="190" required />
    </label>

    <div class="forms-tabs" role="tablist" aria-label="<?= e(t('forms.editor_parts')) ?>">
      <button type="button" role="tab" id="forms-tab-fields" aria-controls="forms-panel-fields" aria-selected="true" data-forms-tab="fields"><?= e(t('forms.fields')) ?></button>
      <button type="button" role="tab" id="forms-tab-logic" aria-controls="forms-panel-logic" aria-selected="false" tabindex="-1" data-forms-tab="logic">
        <?= e(t('forms.logic')) ?> <span class="forms-tab-count" data-forms-rule-count><?= count($form['rules']) ?></span>
      </button>
    </div>

    <div class="form-grid" role="tabpanel" id="forms-panel-fields" aria-labelledby="forms-tab-fields" data-forms-panel="fields">
      <p class="hint"><?= e(t('forms.logic_field_hint')) ?></p>
      <div class="forms-builder" data-forms-rows>
        <?php foreach ($form['fields'] ?: [$newField] as $i => $field): ?>
          <?php view('plugins/forms/admin/field', ['field' => $field, 'index' => (string) $i, 'repeatable' => $repeatable]); ?>
        <?php endforeach; ?>
      </div>
      <template data-forms-template><?php view('plugins/forms/admin/field', ['field' => $newField, 'index' => '__index__', 'repeatable' => $repeatable]); ?></template>
      <button class="forms-add-field" type="button" data-forms-add>+ <?= e(t('forms.add_field')) ?></button>

      <section class="forms-texts" aria-labelledby="forms-texts-heading">
        <h2 id="forms-texts-heading"><?= e(t('forms.texts')) ?></h2>
        <div class="forms-row-main">
          <label>
            <?= e(t('forms.submit_label')) ?>
            <input type="text" name="submit_label" value="<?= e($form['submit_label']) ?>" maxlength="190" placeholder="<?= e(t('forms.send')) ?>" />
          </label>
          <label>
            <?= e(t('forms.success_message')) ?>
            <input type="text" name="success_message" value="<?= e($form['success_message']) ?>" maxlength="500" placeholder="<?= e(t('forms.sent')) ?>" />
          </label>
        </div>
      </section>
    </div>

    <div class="form-grid" role="tabpanel" id="forms-panel-logic" aria-labelledby="forms-tab-logic" data-forms-panel="logic" hidden>
      <p class="hint"><?= e(t('forms.logic_hint')) ?></p>
      <div class="forms-rules" data-forms-rules></div>
      <div><button class="btn btn-secondary" type="button" data-forms-add-rule>+ <?= e(t('forms.add_rule')) ?></button></div>
      <?php // js/admin.js keeps the rules here as JSON. FormsRules::clean() checks them. ?>
      <input type="hidden" name="rules" value="<?= e(json_encode($form['rules'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) ?>" data-forms-rules-input />
    </div>

    <div class="admin-actions">
      <button class="btn" type="submit"><?= e($id !== null ? t('action.save') : t('action.create')) ?></button>
      <a class="btn btn-secondary" href="<?= e($baseUrl) ?>"><?= e(t('action.cancel')) ?></a>
    </div>
  </form>
</div>
