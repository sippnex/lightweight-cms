# Plugins and widgets

A plugin is a folder in `plugins/`. It can provide:

- **Widgets:** blocks such as a calendar or a list of questions. Editors add them to the homepage, pages and posts.
- **Collections:** lists of entries that editors maintain in the admin, such as events. You declare the fields, and the CMS provides the admin screens and stores the entries.

The bundled `calendar` plugin uses both and is the reference example.

## Using plugins

**Install:** copy the plugin folder to `plugins/`, then open **Plugins** in the admin and activate it. Plugins run PHP code with full access to your site, so only install plugins you trust. For the same reason, they cannot be uploaded in the admin.

**Add a widget:**

| Where | How |
|-------|-----|
| Homepage | **Homepage → New section**, then pick the widget as the type. By default it appears next to the news. Check "Full width" to place it below. |
| Pages, posts and free content | Click **Insert widget** above the editor. This inserts a shortcode such as `[widget calendar compact="1"]`. Keep it on a line of its own. |

**Deactivate:** widgets of an inactive plugin disappear from the site. The shortcodes, homepage sections and entries are kept, so everything returns when you activate the plugin again.

## Your first plugin

This complete plugin shows frequently asked questions. It needs four small files.

```
plugins/faq/
  plugin.json       # name, description, version
  plugin.php        # declares widgets and collections
  views/faq.php     # HTML of the widget
  css/faq.css       # loaded only on pages that show the widget
```

`plugins/faq/plugin.json`

```json
{
  "name": "FAQ",
  "description": "Frequently asked questions that open on click.",
  "version": "1.0.0"
}
```

`plugins/faq/plugin.php`

```php
<?php

declare(strict_types=1);

return [
    'widgets' => [
        'faq' => [
            'label' => 'FAQ',
            'fields' => [
                'limit' => ['type' => 'number', 'label' => 'Maximum number of questions', 'default' => 10, 'min' => 1],
            ],
            'css' => ['css/faq.css'],
        ],
    ],
    'collections' => [
        'questions' => [
            'label' => 'Questions',
            'sort' => 'position',
            'fields' => [
                'question' => ['label' => 'Question', 'required' => true],
                'answer' => ['type' => 'textarea', 'label' => 'Answer', 'required' => true],
                'position' => ['type' => 'number', 'label' => 'Order'],
            ],
        ],
    ],
];
```

`plugins/faq/views/faq.php`

```php
<?php foreach (array_slice(plugin_items('faq', 'questions'), 0, $settings['limit']) as $item): ?>
  <details class="faq-item">
    <summary><?= e($item['question']) ?></summary>
    <p><?= nl2br(e($item['answer'])) ?></p>
  </details>
<?php endforeach; ?>
```

`plugins/faq/css/faq.css`

```css
.faq-item {
  padding: 0.75rem 0;
  border-bottom: 1px solid var(--color-surface-strong, #e4ece7);
}
```

Activate it in the admin. **Questions** now appears in the sidebar, and `[widget faq]` works in every page and post.

## Reference

### `plugin.json`

`name`, `description` and `version` are shown in the plugin list. `name` and `description` are either a text or one text per language: `{ "en": "Calendar", "de": "Kalender" }`. The folder name is the plugin's slug: lowercase letters, digits and hyphens.

### `plugin.php`

Returns an array with `widgets` and `collections`, both optional. It only runs while the plugin is active.

**Widget** (the key is its name, which must be the plugin slug or start with it, such as `faq` or `faq-teaser`):

| Key | Default | Meaning |
|-----|---------|---------|
| `label` | widget name | name shown to editors |
| `fields` | `[]` | settings, see below. All types except `textarea`. Names must not start with `on`. |
| `view` | widget name | file in `views/`, without `.php` |
| `css`, `js` | `[]` | files relative to the plugin folder. Loaded once, and only on pages that show the widget. |

**Collection** (the key is its name: lowercase letters, digits and underscores):

| Key | Default | Meaning |
|-----|---------|---------|
| `label` | collection name | sidebar entry and heading in the admin |
| `fields` | required | see below |
| `sort` | order of creation | field that sorts the entries, ascending |

**Field** (the key is its name: lowercase letters, digits and underscores, not `id`):

| Key | Default | Meaning |
|-----|---------|---------|
| `type` | `text` | see the next table |
| `label` | field name | label in the form |
| `default` | empty, `0` or `false` | value when nothing was entered |
| `required` | `false` | must be filled in |
| `hint` | | placeholder text |
| `options` | | `select` only: `['value' => 'Label', …]` |
| `min`, `max` | | `number` only |

| Type | Value in the view |
|------|-------------------|
| `text`, `textarea` | plain text |
| `number` | whole number |
| `checkbox` | `true` or `false` |
| `select` | one of the `options` keys, as a string |
| `url` | `http(s)`, `mailto:` or `tel:` link, path or `#anchor`, else `''` |
| `date` | `YYYY-MM-DD` or `''` |

Values are checked when they are saved and again when they are shown, so a view always gets every declared field with the right type.

### Widget views

A view is a plain PHP template with two variables:

| Variable | Meaning |
|----------|---------|
| `$settings` | the widget's settings, one entry per field |
| `$widgetId` | unique HTML ID, because a widget can appear several times on a page |

Inside a view you can use every helper from `core/helpers.php`, most importantly:

- `e($value)`: escapes a value. **Wrap every output in it**, otherwise the plugin opens a security hole.
- `plugin_items('faq', 'questions')`: the entries of a collection, each with an `id` and its fields. Use it in views, not in `plugin.php`.
- `t('faq.more')`: translated text, see below.
- `format_date($item['date'])`: date in the site language.

Pass data to JavaScript through `data-*` attributes, as `plugins/calendar/views/calendar.php` does.

### Translations

Put texts into `lang/en.php` and `lang/de.php`. Each file returns an array, like the files in `core/lang/`. Start every key with the plugin slug (`'faq.more' => 'More'`) and read it with `t('faq.more')`. This also works in `plugin.php`. A missing text falls back to English.

### Files and themes

- Browsers can reach the subfolders `css/`, `js/`, `images/` and `fonts/` under `/plugins/{slug}/…`. All other files are private.
- Use the color variables of the theme with a fallback, such as `var(--color-brand, #0f6b4c)`. Theme stylesheets load after plugin stylesheets, so a theme can override every rule.
- A theme can replace the markup of a widget with `themes/{theme}/views/plugins/{slug}/{view}.php`.

### Errors

A plugin that fails to load is skipped, and **Plugins** in the admin shows the reason. A widget that fails to render shows its error on the page if `debug` is on, and nothing otherwise. Both are written to the PHP error log.

## Limits

Plugins cannot add their own routes, forms, database tables or custom admin pages. Collections are loaded as a whole, which suits lists of up to a few hundred entries.

## How it works

| File | Role |
|------|------|
| `core/Plugins.php` | finds, checks and loads plugins, renders widgets and shortcodes, collects their CSS and JS |
| `core/PluginFields.php` | cleans values by field type |
| `core/repositories/PluginRepository.php` | active plugins (`plugins` table) |
| `core/repositories/PluginItemRepository.php` | collection entries (`plugin_items` table) |
| `admin/controllers/AdminPluginController.php` | plugin list, activate and deactivate |
| `admin/controllers/AdminPluginItemController.php` | admin screens of all collections |
| `admin/views/partials/plugin-fields.php` | form inputs for declared fields |
| `admin/views/partials/widget-dialog.php`, `public/js/admin-editor.js` | "Insert widget" dialog |
