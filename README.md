# Lightweight CMS

A small **PHP + MySQL** content management system for simple websites, such as associations, small businesses or personal homepages. Edit the homepage structure, pages, news and navigation in a browser, without WordPress, a framework or a build step.

It ships with a neutral `default` theme and generic demo content that you replace in the admin. The admin UI is in German.

## Features

- Pages and news posts (draft / published, custom slugs, meta description)
- Configurable main and footer navigation, with active-state rules
- Homepage built from ordered, toggleable sections: hero, news, calendar, discover, free HTML
- **Themes** for look and feel (swap CSS, optionally override any view)
- Quill WYSIWYG editor for pages, posts and free HTML sections, with server-side HTML sanitizing
- Media library: images on disk in `public/uploads/YYYY/MM/`, metadata in MySQL, uploads straight from the editor
- Event calendar (month view and upcoming list) fed from `public/js/events.js`
- Plain PHP, one stylesheet for the admin UI, no npm, no Composer

## Requirements

- PHP 8.2+ with `pdo_mysql` (and `iconv`, `fileinfo`/`gd` for image checks; usually enabled by default)
- MySQL 5.7+ / 8.x (JSON column support required)
- For production: Apache with `mod_rewrite` (see `public/.htaccess`), or any server that routes unknown paths to `public/index.php` and `/themes/*` to `public/theme-asset.php`

## Quick start (local PHP)

```bash
php bin/install.php
php -S localhost:8080 -t public public/router.php
```

- Site: http://localhost:8080/
- Admin: http://localhost:8080/admin/login (credentials as entered in the installer, default `admin@example.local` / `change-me`)

> ⚠️ `bin/install.php` **empties all CMS tables** before seeding. Run it only on a fresh database.

The installer accepts flags for non-interactive use:

```bash
php bin/install.php --yes --host=127.0.0.1 --user=root --pass=secret --db=lightweight_cms \
  --admin-email=me@example.org --admin-pass='long-password' --theme=default --site-name="My Site"
```

Docker setup and the full development workflow: [docs/development.md](docs/development.md).

## Configuration

`config/config.php` is created by the installer, or copied by hand from `config/config.example.php`. **It contains secrets and is git-ignored.**

| Key | Purpose |
|-----|---------|
| `app_name` | Fallback when `site_name` is missing |
| `site_name` | Shown in titles, header, footer |
| `footer_text` | Text after `© {year}` in the footer |
| `meta_description` | Meta description of the homepage |
| `locale` | `<html lang>` of public pages |
| `theme` | Active theme slug (folder in `themes/`, default `default`) |
| `logo` | Optional logo URL that overrides the theme's logo |
| `base_url` | Reserved, currently unused |
| `debug` | `true` shows PHP errors. **Set it to `false` in production.** |
| `db.*` | MySQL connection (`host`, `port`, `name`, `user`, `pass`, `charset`) |
| `session_name` | Session cookie name |
| `uploads.max_bytes` | Upload size limit (PHP's `upload_max_filesize` / `post_max_size` must also allow it) |

## Themes

Themes live in `themes/{slug}/`:

| Path | Purpose |
|------|---------|
| `theme.json` | Name, CSS files, web fonts, default logo |
| `css/` | Public stylesheets |
| `views/` | Optional overrides of `app/Views/...` (same relative paths) |

The bundled **`default`** theme is a neutral starter. Copy it to create your own.

Details: [docs/themes.md](docs/themes.md).

## Project layout

| Path | Role |
|------|------|
| `public/` | Document root: front controller, router, admin CSS, JS, images, uploads |
| `app/` | PHP application: helpers, core classes, controllers, repositories, views |
| `themes/` | Swappable front-end themes (served through PHP) |
| `config/` | `config.example.php` → `config.php` |
| `sql/` | Schema, seed data, migrations |
| `bin/` | CLI scripts: installer, migrations, linter |
| `docs/` | Developer documentation |

## Documentation

- [docs/architecture.md](docs/architecture.md): request lifecycle, routes, layers, security model
- [docs/database.md](docs/database.md): schema and home section settings
- [docs/themes.md](docs/themes.md): building and switching themes
- [docs/development.md](docs/development.md): local and Docker setup, verification, recipes for common changes
- [docs/known-issues.md](docs/known-issues.md): known bugs, gaps and backlog
- [AGENTS.md](AGENTS.md): working rules for AI coding agents
- [CONTRIBUTING.md](CONTRIBUTING.md): branches, commit messages, pull requests, documentation rules
- [CHANGELOG.md](CHANGELOG.md): notable changes per version

## License

[MIT](LICENSE), © 2026 sippnex.

Third-party content: the Quill editor (BSD-3-Clause) and Google Fonts (OFL) are loaded from CDNs and are not bundled.
