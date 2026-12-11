# Development

## Local setup (PHP + MySQL on the host)

1. Install PHP 8.2+ (with `pdo_mysql`) and MySQL 8.
2. Run `php bin/install.php` and answer the prompts. Or pass the values as flags:

   | Flag | Default with `--yes` |
   |------|----------------------|
   | `--host` / `--port` | `127.0.0.1` / `3306` |
   | `--user` / `--pass` | `root` / *(empty)* |
   | `--db` | `lightweight_cms` |
   | `--admin-email` / `--admin-pass` / `--admin-name` | `admin@example.local` / `change-me` / `Administrator` |
   | `--theme` | `default` |
   | `--site-name` | `Meine Website` |

   Flags take the form `--key=value`.

   > ⚠️ The installer truncates all CMS tables before seeding. Never point it at a database with real content.

3. Start the server: `php -S localhost:8080 -t public public/router.php`
4. Open http://localhost:8080/ and http://localhost:8080/admin/login

To skip the installer, copy `config/config.example.php` to `config/config.php`, then import `sql/schema.sql` and `sql/seed.sql` and insert a user yourself (see `docs/database.md`).

## Docker

`docker-compose.yml` starts Apache + PHP 8.3 (`web`, port 8080) and MySQL 8.4 (`db`, port 3307 on the host). On the first start of the `db_data` volume, MySQL imports `schema.sql` and `seed.sql`.

The app reads its settings **only from `config/config.php`**. Environment variables are not supported yet (see known-issues.md B1). Until that changes:

1. Create `config/config.php` from the example, with `'db' => ['host' => 'db', 'port' => 3306, 'name' => 'lightweight_cms', 'user' => 'cms', 'pass' => 'cmssecret', 'charset' => 'utf8mb4']`.
2. Run `docker compose up --build`.
3. Create an admin user, because the seed contains none:
   ```bash
   docker compose exec web php -r "echo password_hash('change-me', PASSWORD_DEFAULT), PHP_EOL;"
   docker compose exec db mysql -ucms -pcmssecret lightweight_cms \
     -e "INSERT INTO users (email, password_hash, name) VALUES ('admin@example.local', '<hash>', 'Administrator');"
   ```
4. To reset the database, run `docker compose down -v`. This deletes the `db_data` volume.

## Verification

The project has no automated tests yet. Before you call a change done:

1. **Lint:** run `php bin/lint.php`, which must print `Lint OK`. Without local PHP: `docker run --rm -v "$PWD":/app -w /app php:8.3-cli php bin/lint.php`.
2. **Smoke test** whatever you touched, with the dev server running:
   - [ ] `/` renders every active home section, with no PHP warnings (keep `debug` set to `true` locally)
   - [ ] `/aktuelles`, one `/beitrag/{slug}`, one `/seite/{slug}`, `/seite/termine` (calendar)
   - [ ] an unknown URL returns a 404 page
   - [ ] mobile menu opens and closes (narrow window), and keyboard focus is visible
   - [ ] admin: log in, then create, edit and delete the entity you changed, check the flash messages, then log out
   - [ ] Quill editor loads, saves formatting and uploads an image
   - [ ] views and CSS still work with the `default` theme (and any custom theme you use)
3. **Accessibility** for UI changes: labels, contrast, `alt` text, landmarks and heading order.

## Coding conventions

- PHP: `declare(strict_types=1);`, `final class`, typed parameters and return types, 4-space indent, single quotes unless you interpolate.
- One repository per table, and SQL only in repositories. Named placeholders must match the keys of the data array exactly.
- Controllers: guard with `Auth::requireLogin()`, then `verify_csrf()` on POST. Validate in `validated()`, which returns `?array` and flashes an error on failure. Finish with Post/Redirect/Get.
- Views: plain PHP with the alternative syntax (`if: … endif;`). Escape with `e()`, cast IDs with `(int)`.
- JS: vanilla ES2020+ in an IIFE, loaded with `defer`, no dependencies. Hook into the DOM through `data-*` attributes.
- CSS: public styles go in the theme, admin styles in `public/css/admin.css`. 2-space indent.
- UI strings are German. Code, comments and docs are English.

## Recipes

### Add a public route

1. Add an arm to the public `match` in `public/index.php`, for example:
   `preg_match('#^/galerie/([a-z0-9\-]+)$#', $path, $m) === 1 => (new GalleryController())->show($m[1]),`
   Place it before `default`.
2. Create `app/Controllers/GalleryController.php` (`final class`) and add it to the autoload map in `app/bootstrap.php`.
3. Call `render('gallery/show', ['title' => … . ' – ' . site_name(), 'metaDescription' => …, 'scripts' => ['/js/main.js']])`.
4. Create `app/Views/gallery/show.php` and add styles to the theme(s).
5. Add the route to the table in `docs/architecture.md`.

### Add an admin CRUD entity

Model it on `nav` (the simplest one):

1. **Schema:** add the table to `sql/schema.sql`, add `sql/migrate_<entity>.sql`, and add the table to the truncate list in `bin/install.php`.
2. **Repository:** create `app/Repositories/<Entity>Repository.php` with `all`, `find`, `create`, `update` and `delete`.
3. **Controller:** create `app/Controllers/Admin/<Entity>Controller.php` with class `Admin<Entity>Controller`, implementing `index`, `create`, `store`, `edit`, `update`, `destroy` and `validated`.
4. **Autoload:** add both classes to the map in `app/bootstrap.php`.
5. **Routes:** copy the six `nav` arms in `public/index.php` and instantiate the controller at the top of the admin block.
6. **Views:** create `app/Views/admin/<entity>/index.php` and `form.php`. Include `<?= csrf_field() ?>` in every form, and use a POST form with a confirm prompt for delete.
7. **Navigation:** add a sidebar link in `app/Views/layouts/admin.php`, and optionally a counter in the dashboard.
8. **Docs:** update `docs/database.md` and `docs/architecture.md`.

### Add a home section type

1. Extend the `home_sections.type` ENUM in `schema.sql`, plus a migration (`ALTER TABLE home_sections MODIFY type ENUM(...) NOT NULL;`).
2. In `AdminHomeSectionController::validated()`, add the type to `$allowed` and add a `match` arm that builds its settings array.
3. In `app/Views/admin/home_sections/form.php`, add the type to the option list and add a `<fieldset data-type-fields="<type>">` with its inputs. Input names may repeat across fieldsets, because inactive fieldsets are disabled.
4. In `app/Views/home/index.php`, decide which group it renders in (hero / split / rest) and add the markup. Escape everything, and give it a heading with `aria-labelledby`.
5. Add theme CSS, and update `docs/database.md` (settings JSON).

### Add a page template

1. Extend the `pages.template` ENUM, plus a migration.
2. Add it to the allowlist in `AdminPageController::validated()` and the `<select>` in `app/Views/admin/pages/form.php`.
3. Branch on `$page['template']` in `app/Views/pages/show.php`, and add the scripts it needs in `PageController::show`.

### Allow a new HTML tag or attribute in rich text

Edit `clean_html()` in `app/helpers.php`. Tags go in the `$allowed` string. Attributes are stripped except for `a[href]` and `img[src|alt]`, so add handling for a new attribute explicitly. Never allow `style`, `on*`, `<script>`, `<iframe>` or `javascript:` URLs. If the Quill toolbar needs a matching button, add it in `public/js/admin-editor.js`.

### Add a calendar event

Append `{ date: "YYYY-MM-DD", title: "…", location: "…" }` to `window.CMS_EVENTS` in `public/js/events.js`.

## Deployment notes

- Point the web root at `public/`. Never expose the project root.
- Apache needs `mod_rewrite`, and `AllowOverride` must allow `.htaccess`. On nginx, route `/themes/(.*)` to `theme-asset.php?path=$1` and everything else to `try_files $uri /index.php`.
- In production, set `'debug' => false`, use a strong admin password and serve over HTTPS.
- `public/uploads/` must be writable by the web server user. Back it up together with the database.
