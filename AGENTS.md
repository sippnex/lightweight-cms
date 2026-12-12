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
| Local run, Docker, verification, step-by-step recipes | `docs/development.md` |
| Known bugs, gaps and backlog (check before "fixing" something) | `docs/known-issues.md` |

## Stack at a glance

- PHP app under `app/` (no framework, no Composer). Classes are plain global classes and load through the **hand-maintained map** in `app/bootstrap.php`.
- Front controller: `public/index.php`, which holds **all routes** in two `match (true)` blocks (admin and public).
- Document root: `public/`. `public/router.php` is the router script for the PHP built-in server. `public/.htaccess` does the same job for Apache.
- Data access: one repository class per table in `app/Repositories/`, using PDO prepared statements through `Database::pdo()`.
- Views: plain PHP templates in `app/Views/`, rendered with `render($view, $data, $layout)` from `app/helpers.php`.
- Themes: `themes/{slug}/` (`theme.json`, `css/`, optional `views/` overrides). Assets are served through PHP because `themes/` sits outside the document root.
- UI strings (admin and public): `app/lang/de.php` and `app/lang/en.php`, read with `t('key')`. The admin follows the browser language, the public site uses the `locale` config key (`current_locale()` in `app/helpers.php`).
- MySQL schema in `sql/schema.sql`, demo content in `sql/seed.sql`.
- Admin CSS: `public/css/admin.css`. Shared public JS in `public/js/`: `main.js` (burger menu), `calendar.js` + `events.js` (calendar).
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

Configuration layers: `config/config.example.php` (defaults), then `config/config.php` (local, git-ignored), then `CMS_*` environment variables (Docker). Later layers win. See `load_config()` in `app/helpers.php` and the README.

**WARNING:** `bin/install.php` **truncates every table** (`users`, `pages`, `posts`, `nav_items`, `home_sections`, `media`) before it re-seeds. Never run it against a database with real content. Ask the user first.

The project has no automated test suite. Verification is `php bin/lint.php` plus a manual smoke test (checklist in `docs/development.md`). Say so honestly when you could not run something.

## Working rules

- Keep changes minimal and easy to maintain by hand. This project is meant to be edited by non-experts.
- This repository is the **plain, site-neutral CMS**. Do not add content, branding or themes for a specific organization. Those belong in a separate deployment or a private theme.
- Prefer editing existing PHP/HTML/CSS over adding tooling, dependencies or abstractions.
- Follow the existing patterns: `final class`, `declare(strict_types=1);`, one repository per table, controllers that validate `$_POST` in a private `validated()` method.
- Public look and feel belongs in the **active theme**, not hard-coded in core views or `admin.css`.
- Navigation content lives in the DB (`nav_items`) and is rendered by the layout. Do not hard-code menu links.
- Homepage structure lives in the DB (`home_sections`).
- Site branding (`site_name`, `footer_text`, `logo`, `meta_description`) is config, not theme.
- **Never commit `config/config.php`** (it contains secrets). New config keys go into `config/config.example.php` (the defaults layer). Keep `bin/install.php` and the README config table in sync. Add a `CMS_*` variable in `CONFIG_ENV_MAP` only if Docker or hosting needs it.
- Never commit files under `public/uploads/` (except `.gitkeep`).

## Security checklist (for every change)

- **Output escaping:** wrap every dynamic value in `e()` in views. The only values echoed raw are HTML fields that were stored through `clean_html()`: `pages.body_html`, `posts.body_html` and the `html` setting of `html` home sections.
- **Rich text input:** run any HTML coming from a Quill editor through `clean_html()` before you store it. To allow a new tag or attribute, extend the allowlist in `app/helpers.php` with care.
- **SQL:** use prepared statements only. Never interpolate request data into SQL.
- **Admin actions:** every admin controller method starts with `Auth::requireLogin();`. Every state-changing action is a POST with `verify_csrf();` and a form containing `<?= csrf_field() ?>`.
- **Routing:** state-changing routes must be POST only. Delete actions use `POST /admin/{entity}/{id}/delete`.
- **Uploads:** go through `MediaUploader` (MIME sniffing via `getimagesize`, random file names, size limit).

## Accessibility and UI language

- Semantic HTML, a skip link, landmarks (`header`/`nav`/`main`/`footer` with `aria-label` on each `nav`) and visible focus styles.
- Meet WCAG 2.1 AA basics: contrast, labels on every form control, `alt` on images (`alt=""` for decorative ones), `aria-current="page"` for the active nav item.
- **UI text is translated**, in the admin and on the public site (German and English). Never hard-code it: add a key to **every** file in `app/lang/` and output it with `e(t('key'))`. JavaScript gets its strings through `data-*` attributes.
- **One language per public site:** it never follows the browser, because content from the database exists in one language only.
- **Routes, slugs and paths are English.**
- **Demo content is English:** `sql/seed.sql`, `public/js/events.js` and the default texts in `config/config.example.php` and `bin/install.php`.
- Write German strings with the formal "Sie". Code, comments and docs are in English.

## Common tasks: where to touch

| Task | Files |
|------|-------|
| New public or admin route | `public/index.php` (route), controller, view. New class? Add it to the map in `app/bootstrap.php` |
| New content type (table) | `sql/schema.sql`, a migration file `sql/migrate_*.sql`, repository, admin controller, admin views, admin sidebar in `app/Views/layouts/admin.php`, truncate list in `bin/install.php`, `docs/database.md` |
| New column | `sql/schema.sql`, migration file, the repository's INSERT/UPDATE, the controller's `validated()`, the form view |
| New home section type | `home_sections.type` ENUM, migration, `AdminHomeSectionController::validated()` and its `$allowed` list, `app/Views/admin/home_sections/form.php`, `app/Views/home/index.php`, `docs/database.md` |
| New page template | `pages.template` ENUM, migration, `AdminPageController` allowlist, `app/Views/admin/pages/form.php`, `app/Views/pages/show.php` (and scripts in `PageController`) |
| UI text or a new UI language | `app/lang/*.php` (new language: also `LOCALES` in `app/helpers.php`) |
| Styling the public site | `themes/{active}/css/*.css` |
| Change a theme's markup only | `themes/{slug}/views/<same path as app/Views>.php` |
| Calendar events | `public/js/events.js` (`window.CMS_EVENTS`) |

Step-by-step versions of these recipes: `docs/development.md`.

## Gotchas

- **Autoload map:** a new class that is missing from the `spl_autoload_register` map in `app/bootstrap.php` fails with "Class not found".
- **Two schema sources:** `sql/schema.sql` is for fresh installs. Existing databases need an idempotent `sql/migrate_*.sql` file (see `sql/migrate_media.sql` and `bin/migrate-media.php`). Keep them consistent.
- **Docker DB init** (`schema.sql`, `seed.sql`, `docker/mysql/03-dev-admin.sql`) runs only on the first start of an empty `db_data` volume. Reset with `docker compose down -v`.
- **Route order matters** in the `match (true)` blocks: the first matching arm wins.
- **`redirect()` and the JSON helper call `exit`.** Code after them never runs.
- **`flash()` reads once:** reading a flash value removes it.
- **Theme view override paths** must mirror `app/Views/` exactly, for example `themes/x/views/home/index.php`.
- **`themes/` is outside the doc root:** theme assets are only reachable in `css/`, `js/`, `images/` and `fonts/` subfolders. `.php`, `.json`, `.md` and `.sql` files are blocked (`Theme::resolvePublicAsset`).
- **Line endings:** the repo stores LF (`.gitattributes`). Indent PHP with 4 spaces and everything else with 2 (`.editorconfig`).

## Git and contributions

Follow `CONTRIBUTING.md`. The short version:

- **Branches:** `<type>/<short-description>` (`feat/`, `fix/`, `docs/`, `refactor/`, `style/`, `chore/`, `security/`) off `main`. Never commit or push directly to `main`, and never force-push it.
- **Commits:** Conventional Commits, `type(scope): imperative summary` in English, for example `fix(admin): verify CSRF token on logout`. One topic per commit. Add a `Co-Authored-By:` trailer. Mark breaking changes with `!` and a `BREAKING CHANGE:` footer.
- **Docs in the same change:** update the matching file in `docs/` (see the table in `CONTRIBUTING.md`), add a `CHANGELOG.md` entry under `[Unreleased]`, and update this file if a rule or command changed.
- **Never commit** secrets, `config/config.php`, uploads, real-content DB dumps or organization-specific content.
- Commit, push or open PRs only when the user asks.
