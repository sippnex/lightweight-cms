# AGENTS.md

Instructions for AI coding agents (Claude Code, Codex, Cursor, Copilot, …) and human contributors working on **Lightweight CMS**.
This file is the single source of truth for agent instructions; `CLAUDE.md` imports it.

Lightweight CMS is a plain **PHP 8.2+ / MySQL** CMS for small homepages (associations, small businesses, personal sites). It ships with a neutral `default` theme, swappable themes, an admin UI and public site in German and English, and no build step.

## Read first

| Topic | File |
|-------|------|
| Setup, configuration and project overview | `README.md` |
| Request flow, routing table, layers and security model | `docs/architecture.md` |
| Tables, columns, home section settings JSON | `docs/database.md` |
| Themes and view overrides | `docs/themes.md` |
| Plugins and widgets: usage, API, example | `docs/plugins.md` |
| Local run, Docker, verification, step-by-step recipes | `docs/development.md` |
| Known bugs, gaps and backlog (check before "fixing" something) | `docs/known-issues.md` |

## Stack at a glance

- Plain PHP (no framework, no Composer), grouped by area: `site/` (public pages, no login), `admin/` (admin UI, login required) and `core/` (shared code). Only `public/` is reachable by browsers.
- Classes are plain global classes. The autoloader in `core/bootstrap.php` finds them by file name in `core/`, `core/repositories/`, `site/controllers/` and `admin/controllers/`.
- Front controller: `public/index.php`, which holds **all core routes** in two `match (true)` blocks (admin and public). Plugins declare theirs in `plugin.php`, run by `core/PluginRouter.php`.
- Document root: `public/`. `public/router.php` is the router script for the PHP built-in server. `public/.htaccess` does the same job for Apache.
- Data access: one repository class per table in `core/repositories/`, using PDO prepared statements through `Database::pdo()`.
- Views: plain PHP templates in `site/views/` and `admin/views/`, rendered with `render($view, $data, $layout)` from `core/helpers.php`. View names starting with `admin/` come from `admin/views/`, all others from `site/views/`.
- Themes: `themes/{slug}/` (`theme.json`, `css/`, optional `views/` overrides). Assets are served through PHP because `themes/` sits outside the document root.
- Plugins: `plugins/{slug}/` (`plugin.json`, `plugin.php`, `src/`, `views/`, `migrations/`, `css/`, `js/`, `lang/`), loaded by `core/Plugins.php` once activated in the admin. They provide widgets (homepage sections, or `[widget name]` in rich text) collections (entries with generated admin screens), public endpoints, admin pages and their own tables. Examples: `plugins/calendar/`, `plugins/forms/`.
- UI strings (admin and public): `core/lang/de.php` and `core/lang/en.php`, read with `t('key')`. The admin follows the browser language, the public site uses the `locale` config key (`current_locale()` in `core/helpers.php`).
- MySQL schema in `sql/schema.sql`, demo content in `sql/seed.sql`.
- Admin CSS: `public/css/admin.css`. Shared JS in `public/js/`: `main.js` (burger menus of the public site and the admin), `admin.js` (small admin behaviours such as `data-confirm`).
- Admin rich text: Quill 2 via CDN plus `public/js/admin-editor.js`, which enhances every `<textarea data-quill>`. The Quill image button posts to `/admin/media/upload`.
- Uploads: files in `public/uploads/YYYY/MM/`, rows in the `media` table.
- **No npm, no JS framework, no Composer, no WordPress** unless the user explicitly asks for one.

## Commands

```bash
# Run with Docker (recommended): site, demo content and admin login out of the box
docker compose up -d
#   site:    http://localhost:8080/
#   admin:   http://localhost:8080/admin/login   (admin@example.local / admin)
#   adminer: http://localhost:8081/              (server db, user cms, password cmssecret)
docker compose exec web php bin/lint.php   # verify: syntax-check every PHP file (after every PHP change)
docker compose logs -f web                 # PHP/Apache errors
docker compose down -v && docker compose up -d   # reset DB to fresh demo content (destroys DB data, ask first)

# Without Docker (local PHP + MySQL)
php bin/install.php                       # interactive: creates DB, schema, seed, config/config.php, admin
php -S localhost:8080 -t public public/router.php
php bin/lint.php
```

Configuration layers: `config/config.example.php` (defaults), then `config/config.php` (local, git-ignored), then `CMS_*` environment variables (Docker). Later layers win. See `load_config()` in `core/helpers.php` and the README.

**WARNING:** `bin/install.php` **truncates every table** (`users`, `pages`, `posts`, `nav_items`, `home_sections`, `media`, `plugins`, `plugin_items`) before it re-seeds. Never run it against a database with real content. Ask the user first.

The project has no automated test suite. Verification is `php bin/lint.php` plus a manual smoke test (checklist in `docs/development.md`). Say so honestly when you could not run something.

## Working rules

- Keep changes minimal and easy to maintain by hand. This project is meant to be edited by non-experts.
- This repository is the **plain, site-neutral CMS**. Do not add content, branding or themes for a specific organization. Those belong in a separate deployment or a private theme.
- Prefer editing existing PHP/HTML/CSS over adding tooling, dependencies or abstractions.
- Follow the existing patterns: `final class`, `declare(strict_types=1);`, one repository per table, controllers that validate `$_POST` in a private `validated()` method.
- New optional features (galleries, FAQs, opening hours, …) belong in a **plugin**, not in core.
- Public look and feel belongs in the **active theme**, not hard-coded in core views or `admin.css`.
- Navigation content lives in the DB (`nav_items`) and is rendered by the layout. Do not hard-code menu links.
- Homepage structure lives in the DB (`home_sections`).
- Site branding (`site_name`, `footer_text`, `logo`, `meta_description`) is config, not theme.
- **Never commit `config/config.php`** (it contains secrets). New config keys go into `config/config.example.php` (the defaults layer). Keep `bin/install.php` and the README config table in sync. Add a `CMS_*` variable in `CONFIG_ENV_MAP` only if Docker or hosting needs it.
- Never commit files under `public/uploads/` (except `.gitkeep`).

## Security checklist (for every change)

- **Output escaping:** wrap every dynamic value in `e()` in views. The only values echoed raw are HTML fields that were stored through `clean_html()`: `pages.body_html`, `posts.body_html` and the `html` setting of `html` home sections. Rendered widgets (`widget_html`) are raw too, so every widget view must escape its own output.
- **Rich text input:** run any HTML coming from a Quill editor through `clean_html()` before you store it. To allow a new tag or attribute, extend the allowlist in `clean_html_nodes()` in `core/helpers.php` with care.
- **URLs from input:** pass every link or image URL that ends up in `href` or `src` through `safe_url()` (images: `safe_url($url, true)`).
- **No inline JavaScript in the admin:** the admin's Content Security Policy (`core/SecurityHeaders.php`) blocks `<script>` blocks and `on…=""` attributes. Put behaviour in `public/js/admin.js` or a plugin's `js/` file. Forms that need a confirmation get `data-confirm="…"`.
- **SQL:** use prepared statements only. Never interpolate request data into SQL.
- **Admin actions:** the login check for all `/admin` routes is in one place, at the top of the admin block in `public/index.php`. Never add an admin route outside that block, and never widen the exception for `/admin/login`. Every state-changing action is a POST with `verify_csrf();` and a form containing `<?= csrf_field() ?>`.
- **Authentication:** keep the login rate limit (`LoginThrottle`) and `Auth::PASSWORD_MIN_LENGTH` for every new way to log in or set a password. A new way to log in with a password must also respect two-factor authentication (`Auth::attempt()` starts the pending login, `TwoFactor::verify()` checks the code). Sensitive account changes need the current password (`Auth::confirmPassword()`). Single sign-on matches accounts only by issuer and subject (`users.oidc_issuer`/`oidc_subject`), never by email, and its callback stays on `/admin/login`.
- **Plugin routes:** `PluginRouter` checks CSRF for every POST, and admin pages are behind the login check. Use `'csrf' => false` only for webhooks that verify the sender themselves.
- **Routing:** state-changing routes must be POST only. Delete actions use `POST /admin/{entity}/{id}/delete`.
- **Uploads:** go through `MediaUploader` (MIME sniffing via `getimagesize`, random file names, size limit).

## Accessibility and UI language

- Semantic HTML, a skip link, landmarks (`header`/`nav`/`main`/`footer` with `aria-label` on each `nav`) and visible focus styles.
- Meet WCAG 2.1 AA basics: contrast, labels on every form control, `alt` on images (`alt=""` for decorative ones), `aria-current="page"` for the active nav item.
- **UI text is translated**, in the admin and on the public site (German and English). Never hard-code it: add a key to **every** file in `core/lang/` and output it with `e(t('key'))`. JavaScript gets its strings through `data-*` attributes.
- **One language per public site:** it never follows the browser, because content from the database exists in one language only.
- **Routes, slugs and paths are English.**
- **Demo content is English:** `sql/seed.sql` and the default texts in `config/config.example.php` and `bin/install.php`.
- Write German strings with the formal "Sie". Code, comments and docs are in English.

## Common tasks: where to touch

| Task | Files |
|------|-------|
| New public or admin route | `public/index.php` (route), controller, view. |
| New content type (table) | `sql/schema.sql`, a migration file `sql/migrate-*.sql`, repository, admin controller, admin views, admin sidebar in `admin/views/layouts/admin.php`, truncate list in `bin/install.php`, `docs/database.md` |
| New column | `sql/schema.sql`, migration file, the repository's INSERT/UPDATE, the controller's `validated()`, the form view |
| New home section type | `home_sections.type` ENUM, migration, `AdminHomeSectionController::validated()` and its `$allowed` list, `admin/views/home-sections/form.php`, `site/views/home/index.php`, `docs/database.md` |
| New page template | `pages.template` ENUM, migration, `AdminPageController` allowlist, `admin/views/pages/form.php`, `site/views/pages/show.php` (and scripts in `PageController`) |
| UI text or a new UI language | `core/lang/*.php` (new language: also `LOCALES` in `core/helpers.php`) |
| Styling the public site | `themes/{active}/css/*.css` |
| Change a theme's markup only | `themes/{slug}/views/<same path as site/views>.php` |
| New widget or list of entries | `plugins/{slug}/` only, see `docs/plugins.md` |
| Feature with own URLs, admin pages or tables | `plugins/{slug}/` only, modeled on `plugins/forms/` |
| Calendar | `plugins/calendar/` (events are entries in the admin) |

Step-by-step versions of these recipes: `docs/development.md`.

## Gotchas

- **Autoloading goes by file name:** class `FooRepository` must be in `core/repositories/FooRepository.php`, with exactly the same upper and lower case (Linux servers are case-sensitive). Otherwise it fails with "Class not found".
- **Two schema sources:** `sql/schema.sql` is for fresh installs. Existing databases need an idempotent `sql/migrate-*.sql` file (see `sql/migrate-media.sql` and `bin/migrate-media.php`). Keep them consistent.
- **Plugin tables** come from `plugins/{slug}/migrations/*.sql`, which run automatically once each. Never edit a published file, add a new one.
- **Docker DB init** (`schema.sql`, `seed.sql`, `docker/mysql/03-dev-admin.sql`) runs only on the first start of an empty `db_data` volume. Reset with `docker compose down -v`.
- **Route order matters** in the `match (true)` blocks: the first matching arm wins.
- **`redirect()` and `json_response()` call `exit`.** Code after them never runs.
- **`flash()` reads once:** reading a flash value removes it.
- **Theme view override paths** must mirror `site/views/` exactly, for example `themes/x/views/home/index.php`.
- **`themes/` and `plugins/` are outside the doc root:** their assets are only reachable in `css/`, `js/`, `images/` and `fonts/` subfolders. `.php`, `.json`, `.md` and `.sql` files are blocked (`Theme::resolvePublicAsset`).
- **Line endings:** the repo stores LF (`.gitattributes`). Indent PHP with 4 spaces and everything else with 2 (`.editorconfig`).

## Git and contributions

Follow `CONTRIBUTING.md`. The short version:

- **Branches:** `<type>/<short-description>` (`feat/`, `fix/`, `docs/`, `refactor/`, `style/`, `chore/`, `security/`) off `main`. Never commit or push directly to `main`, and never force-push it.
- **Commits:** Conventional Commits, `type(scope): imperative summary` in English, for example `fix(admin): verify CSRF token on logout`. One topic per commit. Add a `Co-Authored-By:` trailer. Mark breaking changes with `!` and a `BREAKING CHANGE:` footer.
- **Docs in the same change:** update the matching file in `docs/` (see the table in `CONTRIBUTING.md`), add a `CHANGELOG.md` entry under `[Unreleased]`, and update this file if a rule or command changed.
- **Never commit** secrets, `config/config.php`, uploads, real-content DB dumps or organization-specific content.
- Commit, push or open PRs only when the user asks.
