# Plugins and widgets

A plugin is a folder in `plugins/`. It can provide:

- **Widgets:** blocks such as a calendar or a list of questions. Editors add them to the homepage, pages and posts.
- **Collections:** lists of entries that editors maintain in the admin, such as events. You declare the fields, and the CMS provides the admin screens and stores the entries.
- **Endpoints:** own public URLs, for example to receive a form or a webhook.
- **Admin pages:** own screens in the admin, linked in the sidebar.
- **Database tables:** created and updated automatically.

Two plugins are bundled as reference examples: `calendar` (widget and collection) and `forms` (widget, endpoints, admin pages and database tables). `forms` is not active by default.

Use a collection when editors maintain a list, because it needs no code. Use your own tables and admin pages when visitors create the data, when there can be many rows, or when you need a special screen.

## Using plugins

**Install:** copy the plugin folder to `plugins/`, then open **Plugins** in the admin and activate it. Tables that the plugin needs are created automatically. To update a plugin, replace its folder. Plugins run PHP code with full access to your site, so only install plugins you trust. For the same reason, they cannot be uploaded in the admin.

**Add a widget:**

| Where | How |
|-------|-----|
| Homepage | **Homepage → New section**, then pick the widget as the type. By default it appears next to the news. Check "Full width" to place it below. |
| Pages, posts and free content | Click **Insert widget** above the editor. This inserts a shortcode such as `[widget calendar compact="1"]`. Keep it on a line of its own. |

**Deactivate:** widgets of an inactive plugin disappear from the site. The shortcodes, homepage sections, entries and tables are kept, so everything returns when you activate the plugin again.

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

## The forms plugin

Activate **Forms** under **Plugins**. Then build a form under **Forms** in the sidebar and add it to a page with **Insert widget**. Submissions are listed per form in the admin.

**Register one person or a whole group with the same form.** A form can insert another form, once or repeatable:

1. Create the form *Participant* with the fields for one person, such as name and date of birth. Put it on a page for people who register themselves.
2. Create the form *Club registration* with the fields for the club. Add a field of the type **Insert another form**, choose *Participant*, tick **Repeatable** and set the minimum and maximum number. Put this form on a second page.

Visitors of the second page add as many participants as they need and send everything at once. Every participant appears in the submissions of *Participant*, no matter how they registered. Entries from a club link to the club's submission. When you change the fields of *Participant*, both pages change.

Leave **Repeatable** unticked to insert the other form exactly once, for example a shared *Address* form in several forms.

**Checkbox groups.** The type **Checkbox group** shows one checkbox per line under **Options**, and visitors can tick several of them, for example the workshops someone wants to attend. **Required** means that at least one box must be ticked. Submissions store the ticked options and show them separated by commas.

**Key fields.** Tick **Key field** for the fields that identify an entry, such as the name. Visitors can collapse the entries of a repeated form, and a collapsed entry shows only its key fields (or its first field, if there are none). The list of submissions in the admin shows the key fields as columns (or the first five fields).

**Required and validation.** Every field has two options side by side: **Required** (rules under **Logic** can change it) and **Key field**. Fields whose type has limits also have a folded **Validation** section, which opens by itself once a limit is set. The limits of a repeatable inserted form sit next to the name of one entry.

| Type | Limits |
|------|--------|
| Text, several lines of text | minimum and maximum length |
| Number | smallest and largest number, whole numbers only |
| Date | earliest and latest date |
| Checkbox group | minimum and maximum number of ticked boxes (at most the number of options) |
| Repeatable inserted form | minimum and maximum number of entries |

**Logic.** The form editor has two tabs: **Fields** and **Logic**. Under Logic you add rules for the whole form: **If** *condition* **then** *action*, for example "if *Category* is *Child*, then show *Date of birth* and make it required".

- **Conditions** compare a field with a value. The choice depends on that field: texts can be equal to a value, not equal or contain it; numbers and dates can also be less or greater (before or after); a checkbox can be checked or not; a checkbox group can have a given option checked, at least one box checked or none; every field can be filled in or empty. A rule combines its conditions with **all apply** (AND), **at least one applies** (OR) or **none applies** (NOT), and can contain groups with their own choice, for example "*Guests* is greater than 10 and none of (*Member* is checked)".
- **Actions** are *Show* / *Hide*, *Make required* / *Make optional* and *Activate* / *Deactivate* a field. An inserted form can be shown, hidden, activated and deactivated as a whole. A rule can have several actions.
- **The "else" is automatic.** You only set what happens when the condition is met; otherwise the opposite applies. A field with a *Show* rule is hidden until the rule matches, a field with a *Hide* rule is visible until it matches, and so on. *Required* starts from the setting under Fields. If rules disagree, *Hide*, *Make optional* and *Deactivate* win.
- **Hidden and deactivated fields** are not checked, are sent empty and count as empty in other conditions. A deactivated field stays visible, greyed out.
- The rules of an inserted form apply inside each of its entries. Rules of the outer form can refer to its own fields only.

`FormsRules` and `FormsCondition` decide on the server, `js/forms.js` in the same way in the browser, while visitors type. Rules can depend on each other; both sides repeat the evaluation until nothing changes (at most 10 rounds), so avoid rules that switch each other back and forth.

**Checking the input.** Required fields are marked with *. When visitors send a form with mistakes, a list above the form names every field to correct and links to it. The fields show their message, and entries of a repeated form with mistakes are marked red, also when they are collapsed. The browser checks the input first, the server checks it again in `FormsValidator`. Errors that only the server finds appear in the same list.

Good to know:

- There is one level: a form that inserts another form cannot be inserted itself.
- One submission can hold at most 100 entries per repeated form. Forms with many fields allow fewer, because PHP accepts a limited number of inputs (`max_input_vars`, 1000 by default).
- Deleting a submission also deletes the entries that were sent with it.
- Submissions keep the labels they were sent with, so they stay readable after you change a form.
- Submissions contain personal data. Delete them when you no longer need them, and mention the form in your privacy page.

## Endpoints, admin pages and tables

This section shows the parts of the bundled `forms` plugin. Read its files for the complete code.

```
plugins/forms/
  plugin.json
  plugin.php
  migrations/001-create-definitions.sql    # database tables
  migrations/002-create-submissions.sql
  src/FormsRepository.php                  # SQL for the forms
  src/FormsSubmissionRepository.php        # SQL for the submissions
  src/FormsValidator.php                   # checks the input of visitors
  src/FormsController.php                  # public endpoints
  src/FormsAdminController.php             # admin: form builder
  src/FormsSubmissionAdminController.php   # admin: submissions
  views/forms.php, entry.php, field.php    # widget
  views/admin/                             # admin pages
  lang/, css/, js/
```

`plugin.php` connects URLs with methods (shortened):

```php
'routes' => [
    'POST /{id}' => [FormsController::class, 'submit'],
],
'admin' => [
    'forms' => [
        'label' => t('forms.title'),
        'routes' => [
            'GET /' => [FormsAdminController::class, 'index'],
            'GET /{id}/edit' => [FormsAdminController::class, 'edit'],
            'POST /{id}/delete' => [FormsAdminController::class, 'destroy'],
        ],
    ],
],
```

| Declared in | URL | Who can open it |
|-------------|-----|-----------------|
| `routes` | `/plugin/{slug}/…`, here `/plugin/forms/5` | everyone |
| `admin` | `/admin/plugins/{slug}/{page}/…`, here `/admin/plugins/forms/forms/5/edit` | logged-in users only. The CMS checks this. |

### Routes

- A route is `GET` or `POST`, a space and a path. Use `GET` only to show something, and `POST` for every change.
- `{id}` matches a number and is passed to the method as `int`. Any other placeholder, such as `{name}`, matches letters, digits, `-` and `_` and is passed as `string`.
- The first matching route wins. Every admin page needs `GET /`, the target of its sidebar link.
- **Every `POST` is protected against forged requests (CSRF).** Put `<?= csrf_field() ?>` into each form. You don't call `verify_csrf()` yourself.
- Only for calls from other servers, such as webhooks, switch this check off: `'POST /hook' => [HookController::class, 'receive', 'csrf' => false]`. Then check the sender yourself, for example with a signature. Admin routes cannot switch it off.

### Classes

Classes live in `src/`, one per file, named like the file. They are found automatically while the plugin is active. Start their names with the plugin name (`Forms…`), because all plugins and the CMS share the same names. The CMS creates the class without arguments and calls the method.

### Responses

```php
// A page in the design of the public site
render('plugins/my-plugin/page', ['title' => 'My page – ' . site_name()]);

// A page in the admin. The layout shows $title, $success and $error.
render('plugins/my-plugin/admin/index', ['title' => 'My page', 'success' => flash('success')], 'admin/layouts/admin');

// After a change: show a message on the next page
flash('success', t('my-plugin.saved'));
redirect('/admin/plugins/my-plugin/list');

// JSON for your JavaScript
json_response(['ok' => true]);
```

The first argument of `render()` is the path below the plugin's `views/` folder. For the markup of admin pages, reuse the classes of `public/css/admin.css` (`admin-card`, `admin-table`, `form-grid`, `btn`). Load extra files with `plugin_assets('my-plugin', css: ['css/admin.css'], js: ['js/admin.js'])` at the top of the view. The admin's Content Security Policy blocks inline `<script>` and `on…=""` attributes, and scripts from other servers: put behaviour in your `js/` files. For a confirmation before a form is sent, add `data-confirm="…"` to the `<form>`.

### Database tables

Put SQL files into `migrations/`, named with a number: `001-create-definitions.sql`, `002-create-submissions.sql`. The CMS runs each file once, in the order of the names, on the first request after the plugin was activated or updated. So nobody has to run SQL by hand.

- **Never change a file that was already published.** Add a new one, because the old one does not run again.
- Start table names with the plugin name (`forms_submissions`).
- Prefer one statement per file. MySQL cannot undo table changes, so if the second statement of a file fails, the first one has already run when the file is tried again.
- If a file fails, the plugin is switched off until it is fixed, and **Plugins** in the admin shows the error.

Access your tables through `Database::pdo()` with prepared statements, in a repository class like `FormsRepository`.

### Security checklist

- Treat everything in `$_POST` and `$_GET` as hostile: check the type, length and format before you store it.
- Escape every output with `e()`, in the admin too, because visitors wrote the data.
- Use prepared statements. Never put input into an SQL string.
- Only redirect to paths of your own site.
- Store only the personal data you need, and let editors delete it.

## Reference

### `plugin.json`

`name`, `description` and `version` are shown in the plugin list. `name` and `description` are either a text or one text per language: `{ "en": "Calendar", "de": "Kalender" }`. The folder name is the plugin's slug: lowercase letters, digits and hyphens.

### `plugin.php`

Returns an array with `widgets`, `collections`, `routes` and `admin`, all optional. It only runs while the plugin is active.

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

**Routes** (the key is the method and path, such as `GET /{id}`): `[SomeController::class, 'method']`, optionally with `'csrf' => false` for public routes. See [Routes](#routes).

**Admin page** (the key is its name: lowercase letters, digits and underscores, different from the collections):

| Key | Default | Meaning |
|-----|---------|---------|
| `label` | page name | sidebar entry |
| `routes` | required | see [Routes](#routes). Must contain `GET /`. |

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

A plugin that fails to load is skipped, and **Plugins** in the admin shows the reason. A widget that fails to render shows its error on the page if `debug` is on, and nothing otherwise. Both are written to the PHP error log. Errors in endpoints and admin pages only affect that page.

## Limits

- Plugins cannot change core pages or react to core events, such as a page being saved.
- Endpoints always start with `/plugin/{slug}/`.
- Collections are loaded as a whole, which suits lists of up to a few hundred entries. Use your own table for more.
- Removing a plugin does not delete its data. To delete it for good, remove the plugin's tables and its rows in `plugin_items` and `plugin_migrations` in the database.

## How it works

| File | Role |
|------|------|
| `core/Plugins.php` | finds, checks and loads plugins, renders widgets and shortcodes, collects their CSS and JS |
| `core/PluginRouter.php` | finds and runs endpoints and admin pages, checks CSRF |
| `core/PluginFields.php` | cleans values by field type |
| `core/repositories/PluginRepository.php` | active plugins (`plugins` table) |
| `core/repositories/PluginItemRepository.php` | collection entries (`plugin_items` table) |
| `core/repositories/PluginMigrationRepository.php` | migrations that have run (`plugin_migrations` table) |
| `admin/controllers/AdminPluginController.php` | plugin list, activate and deactivate |
| `admin/controllers/AdminPluginItemController.php` | admin screens of all collections |
| `admin/views/partials/plugin-fields.php` | form inputs for declared fields |
| `admin/views/partials/widget-dialog.php`, `public/js/admin-editor.js` | "Insert widget" dialog |
