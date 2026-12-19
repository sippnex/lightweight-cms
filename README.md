# Lightweight CMS

A small **PHP + MySQL** content management system for simple websites, such as associations, small businesses or personal homepages. Edit the homepage structure, pages, news and navigation in a browser, without WordPress, a framework or a build step.

It ships with a neutral `default` theme and generic demo content that you replace in the admin. The admin UI and the public site are available in German and English. The admin follows the browser language, and the public site uses the `locale` from the config.

## Features

- Pages and news posts (draft / published, custom slugs, meta description)
- Configurable main and footer navigation, with active-state rules
- Homepage built from ordered, toggleable sections: hero, news, discover, free HTML and widgets
- **Themes** for look and feel (swap CSS, optionally override any view)
- Quill WYSIWYG editor for pages, posts and free HTML sections, with server-side HTML sanitizing
- Media library: images on disk in `public/uploads/YYYY/MM/`, metadata in MySQL, uploads straight from the editor
- **Plugins** that add widgets to the homepage, pages and posts. They can also have their own URLs, admin pages and tables. Includes an event calendar and a form builder
- Plain PHP, one stylesheet for the admin UI, no npm, no Composer

## Quick start (Docker, recommended)

All you need is [Docker Desktop](https://www.docker.com/products/docker-desktop/) (or Docker Engine with Compose v2). You don't need local PHP or MySQL, and you don't need a config file.

```bash
git clone https://github.com/sippnex/lightweight-cms.git
cd lightweight-cms
docker compose up -d
```

The first start takes about a minute, because the image is built and the demo content is imported. Then open:

| What | URL | Login |
|------|-----|-------|
| Website | http://localhost:8080/ | |
| Admin | http://localhost:8080/admin/login | `admin@example.local` / `admin` |
| Database UI (Adminer) | http://localhost:8081/ | server `db`, user `cms`, password `cmssecret`, database `lightweight_cms` |

These credentials are for local development only. All ports listen on `127.0.0.1` only.

Your working copy is mounted into the container, so **changes to PHP, views, CSS and JS show up on the next page reload**. Uploaded images land in `public/uploads/` (git-ignored).

### Everyday commands

| Task | Command |
|------|---------|
| Start (in the background) | `docker compose up -d` |
| Stop (content is kept) | `docker compose stop` |
| Show the PHP/Apache log | `docker compose logs -f web` |
| Check PHP syntax | `docker compose exec web php bin/lint.php` |
| Open a MySQL shell | `docker compose exec db mysql -ucms -pcmssecret lightweight_cms` |
| **Reset** to fresh demo content (deletes all DB content) | `docker compose down -v` and then `docker compose up -d` |
| Rebuild after a `Dockerfile` change | `docker compose up -d --build` |

The database is created from `sql/schema.sql`, `sql/seed.sql` and `docker/mysql/03-dev-admin.sql` **only on the first start** of an empty database volume. After you change those files, reset to apply them.

### Ports already in use?

Set different host ports in a `.env` file next to `docker-compose.yml` (it's git-ignored):

```dotenv
CMS_HTTP_PORT=8090
CMS_DB_PORT=3308
CMS_ADMINER_PORT=8091
```

### What's in the Docker setup

| File | Purpose |
|------|---------|
| `docker-compose.yml` | Services `web` (PHP 8.3 + Apache), `db` (MySQL 8.4) and `adminer`, plus the `CMS_*` config variables |
| `Dockerfile` | PHP image with `pdo_mysql`, `mod_rewrite` and `public/` as the document root |
| `docker/php/cms.ini` | PHP settings for development (upload limit 8 MB, show errors) |
| `docker/mysql/03-dev-admin.sql` | Creates the development admin in a fresh database |

## Quick start (local PHP)

Requirements:
- PHP 8.2+ with `pdo_mysql` (and `iconv`, `fileinfo`/`gd` for image checks, usually enabled by default)
- MySQL 5.7+ / 8.x (JSON column support required)

```bash
php bin/install.php                                  # asks for DB credentials, writes config/config.php
php -S localhost:8080 -t public public/router.php
```

- Site: http://localhost:8080/
- Admin: http://localhost:8080/admin/login (credentials as entered in the installer; without a password, it generates one and shows it once). Change name, email and password later under **My account**, where you can also turn on two-factor authentication with an authenticator app and connect a single sign-on account.

> ⚠️ `bin/install.php` **empties all CMS tables** before seeding. Run it only on a fresh database.

The installer accepts flags for non-interactive use:

```bash
php bin/install.php --yes --host=127.0.0.1 --user=root --pass=secret --db=lightweight_cms \
  --admin-email=me@example.org --admin-pass='long-password' --theme=default --site-name="My Site"
```

The full development workflow (verification, recipes, deployment) is in [docs/development.md](docs/development.md).

## Configuration

The configuration is built in three layers, and later layers win:

1. `config/config.example.php`: the committed defaults
2. `config/config.php`: your local file, written by the installer or copied from the example. **It contains secrets and is git-ignored.**
3. `CMS_*` environment variables: Docker sets these, so no `config.php` is needed there

The app stops with a clear error if neither `config.php` nor any `CMS_*` variable exists.

| Key | Environment variable | Purpose |
|-----|----------------------|---------|
| `app_name` | | Fallback when `site_name` is missing |
| `site_name` | `CMS_SITE_NAME` | Shown in titles, header, footer |
| `footer_text` | | Text after `© {year}` in the footer |
| `meta_description` | | Meta description of the homepage |
| `locale` | | Language of the public site: `en` (default) or `de`. Set it to the language of your content. Also the admin language when the browser asks for neither German nor English |
| `theme` | `CMS_THEME` | Active theme slug (folder in `themes/`, default `default`) |
| `logo` | | Optional logo URL that overrides the theme's logo |
| `base_url` | `CMS_BASE_URL` | Public address without a trailing slash (`https://example.org`). Used for the single sign-on redirect URI; empty means it is taken from the request. Set it behind a reverse proxy |
| `debug` | `CMS_DEBUG` (`true`/`false`) | `true` shows PHP errors. Off by default and in `bin/install.php`; Docker turns it on. **Keep it `false` in production.** |
| `db.host`, `db.port`, `db.name`, `db.user`, `db.pass` | `CMS_DB_HOST`, `CMS_DB_PORT`, `CMS_DB_NAME`, `CMS_DB_USER`, `CMS_DB_PASS` | MySQL connection (`db.charset` defaults to `utf8mb4`) |
| `session_name` | | Session cookie name |
| `uploads.max_bytes` | | Upload size limit (PHP's `upload_max_filesize` / `post_max_size` must also allow it) |
| `oidc.enabled`, `oidc.issuer`, `oidc.client_id`, `oidc.client_secret`, `oidc.label` | `CMS_OIDC_ENABLED`, `CMS_OIDC_ISSUER`, `CMS_OIDC_CLIENT_ID`, `CMS_OIDC_CLIENT_SECRET`, `CMS_OIDC_LABEL` | Single sign-on with one OpenID Connect provider, off by default. See [Single sign-on](#single-sign-on-openid-connect) |

### Single sign-on (OpenID Connect)

Admins can log in with an account at one OpenID Connect provider, such as Microsoft Entra ID (Microsoft 365), Google, Keycloak or Authentik. Every admin keeps a password, and links the provider account once under **My account** (with the current password). After that, **Log in with …** on the login page opens the account. Accounts are matched by the provider's fixed user ID, never by email, so nobody gets into the CMS just because the provider shows a matching address. New admins are still created as before. A login through the provider skips the CMS's own two-factor code: set up MFA at the provider.

Setup for **Microsoft Entra ID**:

1. In the [Entra admin center](https://entra.microsoft.com), open **App registrations → New registration**. Choose "Accounts in this organizational directory only", platform **Web**, and as redirect URI the address of your site plus `/admin/login`, e.g. `https://example.org/admin/login`.
2. Under **Certificates & secrets**, create a client secret and copy its **value**.
3. From **Overview**, copy the **Application (client) ID** and the **Directory (tenant) ID**.
4. Configure the CMS (in `config/config.php`, or with the `CMS_OIDC_*` variables):

```php
'base_url' => 'https://example.org',
'oidc' => [
    'enabled' => true,
    'issuer' => 'https://login.microsoftonline.com/<tenant-id>/v2.0',
    'client_id' => '<application-id>',
    'client_secret' => '<secret value>',
    'label' => 'Microsoft',
],
```

Other providers: the issuer is the address whose `/.well-known/openid-configuration` describes the provider, for example `https://accounts.google.com` for Google or `https://keycloak.example.org/realms/<realm>` for Keycloak. Register the same redirect URI there. Requirements: the PHP extensions `curl` and `openssl`, HTTPS for the provider, RS256 signed ID tokens, and a login page on the issuer's host. Multi-tenant issuers such as Microsoft's `common` endpoint are not supported, because their issuer changes per tenant. Errors are written to the PHP error log with their reason; the login page only says that the login did not work.

### Production requirements

- PHP 8.2+ with `pdo_mysql` and `dom` (both usually built in), and MySQL 5.7+ / 8.x. Single sign-on also needs `curl` and `openssl`
- Apache with `mod_rewrite` (see `public/.htaccess`), or any server that routes unknown paths to `public/index.php` and `/themes/*` and `/plugins/*` to `public/theme-asset.php`
- Deployment notes: [docs/development.md](docs/development.md#deployment-notes)

## Themes

Themes live in `themes/{slug}/`:

| Path | Purpose |
|------|---------|
| `theme.json` | Name, CSS files, web fonts, default logo |
| `css/` | Public stylesheets |
| `views/` | Optional overrides of `site/views/...` (same relative paths) |

The bundled **`default`** theme is a neutral starter. Copy it to create your own.

Details: [docs/themes.md](docs/themes.md).

## Plugins

Plugins live in `plugins/{slug}/`. Copy a plugin folder there and activate it under **Plugins** in the admin. Its widgets can then be added as homepage sections, or with **Insert widget** in the editor of pages and posts.

Two plugins are bundled as references for your own: **`calendar`** (month view and event list) and **`forms`** (build your own forms and read the submissions in the admin; not active by default). Guide with a complete example: [docs/plugins.md](docs/plugins.md).

## Project layout

| Path | Role |
|------|------|
| `public/` | Document root, the only folder browsers can reach: front controller, router, admin CSS, JS, images, uploads |
| `site/` | Public area (no login): controllers and views |
| `admin/` | Admin area (login required): controllers and views |
| `core/` | Shared code: database, repositories, login, themes, uploads, helpers, translations |
| `themes/` | Swappable front-end themes (served through PHP) |
| `plugins/` | Plugins with widgets, such as the calendar (assets served through PHP) |
| `config/` | `config.example.php` (defaults) → optional `config.php` (local, git-ignored) |
| `sql/` | Schema, seed data, migrations |
| `bin/` | CLI scripts: installer, migrations, linter |
| `docker/` | PHP and MySQL files for the Docker development setup |
| `docs/` | Developer documentation |

## Documentation

- [docs/architecture.md](docs/architecture.md): request lifecycle, routes, layers, security model
- [docs/database.md](docs/database.md): schema and home section settings
- [docs/themes.md](docs/themes.md): building and switching themes
- [docs/plugins.md](docs/plugins.md): using and building plugins and widgets
- [docs/development.md](docs/development.md): local and Docker setup, verification, recipes for common changes
- [docs/known-issues.md](docs/known-issues.md): known bugs, gaps and backlog
- [AGENTS.md](AGENTS.md): working rules for AI coding agents
- [CONTRIBUTING.md](CONTRIBUTING.md): branches, commit messages, pull requests, documentation rules
- [CHANGELOG.md](CHANGELOG.md): notable changes per version

## License

[MIT](LICENSE), © 2026 sippnex.

Third-party content: the Quill editor (BSD-3-Clause) and Google Fonts (OFL) are loaded from CDNs and are not bundled.
