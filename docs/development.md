# Development

## Local setup without Docker (PHP + MySQL on the host)

1. Install PHP 8.2+ (with `pdo_mysql`) and MySQL 8.
2. Run `php bin/install.php` and answer the prompts. Or pass the values as flags:

   | Flag | Default with `--yes` |
   |------|----------------------|
   | `--host` / `--port` | `127.0.0.1` / `3306` |
   | `--user` / `--pass` | `root` / *(empty)* |
   | `--db` | `lightweight_cms` |
   | `--admin-email` / `--admin-pass` / `--admin-name` | `admin@example.local` / `change-me` / `Administrator` |
   | `--theme` | `default` |
   | `--site-name` | `My Website` |

   Flags take the form `--key=value`.

   > ⚠️ The installer truncates all CMS tables before seeding. Never point it at a database with real content.

3. Start the server: `php -S localhost:8080 -t public public/router.php`
4. Open http://localhost:8080/ and http://localhost:8080/admin/login

To skip the installer, copy `config/config.example.php` to `config/config.php`, then import `sql/schema.sql` and `sql/seed.sql` and insert a user yourself (see `docs/database.md`).

## Docker (recommended)

`docker compose up -d` gives you a working site with demo content and an admin login, with no further setup. The README has the quick start, the URLs, the credentials and the everyday commands.

How it fits together:
- **`web`:** PHP 8.3 + Apache, built from the `Dockerfile`. The project directory is bind-mounted at `/var/www/html`, so code changes are live. `docker/php/cms.ini` holds the PHP settings (upload limit, error display). On start, the container makes `public/uploads/` writable for Apache.
- **`db`:** MySQL 8.4 with the `db_data` volume. On the **first start of an empty volume** it runs `sql/schema.sql`, `sql/seed.sql` and `docker/mysql/03-dev-admin.sql` (admin `admin@example.local` / `admin`). The healthcheck uses TCP, so `web` only starts once that import is finished.
- **`adminer`:** a database UI at http://localhost:8081.
- **Configuration:** the `CMS_*` variables in `docker-compose.yml` configure the app (see "Configuration" in the README). A local `config/config.php`, if present, is loaded too, but the environment variables win.
- **Ports:** they listen on `127.0.0.1` only. Override them with `CMS_HTTP_PORT`, `CMS_DB_PORT` and `CMS_ADMINER_PORT` in a git-ignored `.env` file.

To reset the database, run `docker compose down -v`, then `docker compose up -d`. Do this after you change the schema, seed or dev-admin SQL files, because they only run on an empty volume.

## Verification

The project has no automated tests yet. Before you call a change done:

1. **Lint:** run `docker compose exec web php bin/lint.php` (or `php bin/lint.php` with local PHP), which must print `Lint OK`.
2. **Smoke test** whatever you touched, with the dev server running:
   - [ ] `/` renders every active home section, with no PHP warnings (keep `debug` set to `true` locally)
   - [ ] `/news`, one `/post/{slug}`, one `/page/{slug}`, `/page/events` (calendar)
   - [ ] an unknown URL returns a 404 page
   - [ ] mobile menu opens and closes (narrow window), and keyboard focus is visible
   - [ ] admin: `/admin/pages` redirects to the login when logged out. Log in, then create, edit and delete the entity you changed, check the flash messages, then log out. After auth changes, also test **My account** (wrong current password, password change logs out other sessions) and two-factor authentication (set up, log in with an app code and with a recovery code, turn off). For single sign-on, a local test provider helps: `docker run -d --name oidc-mock --network lightweight-cms_default -p 127.0.0.1:8090:8080 -e 'JSON_CONFIG={"interactiveLogin":true}' ghcr.io/navikt/mock-oauth2-server` with issuer `http://oidc-mock:8080/default` (HTTP works only with `debug` on)
   - [ ] UI text: check the admin with the browser language set to German and to English, and the public site with `locale` set to `de` and to `en`
   - [ ] plugins: deactivate and activate `calendar`, add an event, insert a widget into a page with the editor
   - [ ] Quill editor loads, saves formatting and uploads an image
   - [ ] views and CSS still work with the `default` theme (and any custom theme you use)
3. **Accessibility** for UI changes: labels, contrast, `alt` text, landmarks and heading order.

## Coding conventions

- PHP: `declare(strict_types=1);`, `final class`, typed parameters and return types, 4-space indent, single quotes unless you interpolate.
- One repository per table, and SQL only in repositories. Named placeholders must match the keys of the data array exactly.
- Controllers: call `verify_csrf()` first on every admin POST. The login check for all admin routes is in `public/index.php`. Validate in `validated()`, which returns `?array` and flashes an error on failure. Finish with Post/Redirect/Get.
- Views: plain PHP with the alternative syntax (`if: … endif;`). Escape with `e()`, cast IDs with `(int)`.
- File names: a class file is named exactly like its class (the autoloader relies on it). Everything else is lowercase with hyphens (folders, views, SQL, scripts, CSS, JS, images, docs), except database tables and columns, which use underscores.
- JS: vanilla ES2020+ in an IIFE, loaded with `defer`, no dependencies. Hook into the DOM through `data-*` attributes.
- CSS: public styles go in the theme, admin styles in `public/css/admin.css`. 2-space indent.
- UI strings (admin and public) go through `t()` and `core/lang/*.php`. Code, comments and docs are English.

## Recipes

### Add a public route

1. Add an arm to the public `match` in `public/index.php`, for example:
   `preg_match('#^/gallery/([a-z0-9\-]+)$#', $path, $m) === 1 => (new GalleryController())->show($m[1]),`
   Place it before `default`.
2. Create `site/controllers/GalleryController.php` (`final class`, named like the file).
3. Call `render('gallery/show', ['title' => … . ' – ' . site_name(), 'metaDescription' => …, 'scripts' => ['/js/main.js']])`.
4. Create `site/views/gallery/show.php` and add styles to the theme(s).
5. Add the route to the table in `docs/architecture.md`.

### Add an admin CRUD entity

Model it on `nav` (the simplest one):

1. **Schema:** add the table to `sql/schema.sql`, add `sql/migrate-<entity>.sql`, and add the table to the truncate list in `bin/install.php`.
2. **Repository:** create `core/repositories/<Entity>Repository.php` with `all`, `find`, `create`, `update` and `delete`.
3. **Controller:** create `admin/controllers/Admin<Entity>Controller.php` with class `Admin<Entity>Controller`, implementing `index`, `create`, `store`, `edit`, `update`, `destroy` and `validated`.
4. **Routes:** copy the six `nav` arms in `public/index.php` and instantiate the controller at the top of the admin block. Routes in this block require a login automatically.
5. **Views:** create `admin/views/<entity>/index.php` and `form.php`. Include `<?= csrf_field() ?>` in every form, and use a POST form with a confirm prompt for delete. Add the UI strings to every file in `core/lang/`.
6. **Navigation:** add a sidebar link in `admin/views/layouts/admin.php`, and optionally a counter in the dashboard.
7. **Docs:** update `docs/database.md` and `docs/architecture.md`.

### Add a home section type

1. Extend the `home_sections.type` ENUM in `schema.sql`, plus a migration (`ALTER TABLE home_sections MODIFY type ENUM(...) NOT NULL;`).
2. In `AdminHomeSectionController::validated()`, add the type to `$allowed` and add a `match` arm that builds its settings array.
3. In `admin/views/home-sections/form.php`, add the type to the option list, add its label as `home.type_<type>` to every file in `core/lang/`, and add a `<fieldset data-type-fields="<type>">` with its inputs. Input names may repeat across fieldsets, because inactive fieldsets are disabled.
4. In `site/views/home/index.php`, decide which group it renders in (hero / split / rest) and add the markup. Escape everything, and give it a heading with `aria-labelledby`.
5. Add theme CSS, and update `docs/database.md` (settings JSON).

### Add a page template

1. Extend the `pages.template` ENUM, plus a migration.
2. Add it to the allowlist in `AdminPageController::validated()` and the `<select>` in `admin/views/pages/form.php`.
3. Branch on `$page['template']` in `site/views/pages/show.php`, and add the scripts it needs in `PageController::show`.

### Add a UI language

1. Copy `core/lang/en.php` to `core/lang/<code>.php` (for example `fr.php`) and translate the values. Keep the keys and the `:placeholders`.
2. Add the code to `LOCALES` in `core/helpers.php`.

### Allow a new HTML tag or attribute in rich text

Edit `clean_html()` in `core/helpers.php`. Tags go in the `$allowed` string. Attributes are stripped except for `a[href]` and `img[src|alt]`, so add handling for a new attribute explicitly. Never allow `style`, `on*`, `<script>`, `<iframe>` or `javascript:` URLs. If the Quill toolbar needs a matching button, add it in `public/js/admin-editor.js`.

### Add a widget or plugin

See [plugins.md](plugins.md). Prefer this to a new home section type or page template when the feature is optional.

## Deployment notes

- Point the web root at `public/`. Never expose the project root.
- Apache needs `mod_rewrite`, and `AllowOverride` must allow `.htaccess`. On nginx, route `/themes/(.*)` to `theme-asset.php?path=$1`, `/plugins/(.*)` to `theme-asset.php?area=plugins&path=$1` and everything else to `try_files $uri /index.php`.
- In production, keep `'debug' => false` (the default), use a strong admin password and serve over HTTPS. Over HTTPS the session cookie is `Secure` and HSTS is sent; behind a proxy that ends TLS, it must send `X-Forwarded-Proto: https`.
- After an update, run new `sql/migrate-*.sql` files (see [database.md](database.md#existing-migrations)), for example `sql/migrate-login-attempts.sql` for the login rate limit, `sql/migrate-two-factor.sql` for two-factor authentication and `sql/migrate-sso.sql` for single sign-on.
- Two-factor codes depend on the time: keep the server clock synchronized (NTP). If an admin lost both the phone and the recovery codes, run `php bin/reset-two-factor.php <email>`.
- Single sign-on: set `base_url` (especially behind a proxy) and register `{base_url}/admin/login` as the redirect URI at the provider. Keep `oidc.client_secret` out of the repository: `config/config.php` or `CMS_OIDC_CLIENT_SECRET`.
- The login rate limit counts by `REMOTE_ADDR`. Behind a reverse proxy every visitor has the proxy's address, so failed logins of one person can block logins of everyone for 15 minutes.
- Keep the `.htaccess` files in the project root and in `public/uploads/`. On nginx, refuse scripts in `/uploads/` yourself, and never serve the project root.
- `public/uploads/` must be writable by the web server user. Back it up together with the database.
