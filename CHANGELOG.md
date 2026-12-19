# Changelog

All notable changes to this project are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added
- Contribution guidelines (`CONTRIBUTING.md`), a pull request template and this changelog.
- Configuration via `CMS_*` environment variables, layered over `config/config.example.php` and an optional `config/config.php`.
- Docker: development admin (`admin@example.local` / `admin`) on a fresh database, an Adminer database UI on port 8081, configurable host ports via `.env`, and PHP development settings (`docker/php/cms.ini`).
- README quick start for Docker, with everyday commands.
- Admin UI in German and English, chosen from the browser language. Translations live in `core/lang/`.
- The public site, including dates and the calendar, is available in German and English. The `locale` config key sets the language for all visitors.
- Plugins: folders in `plugins/` that are activated in the admin. They add widgets and lists of entries with ready-made admin screens, from a short declaration in `plugin.php`. Guide: `docs/plugins.md`.
- Widgets can be placed on the homepage (beside the news or full width) and inside pages, posts and free content with **Insert widget** in the editor.
- Calendar events are edited in the admin under **Events**.
- Plugins can have their own public URLs, admin pages and database tables. Tables are created and updated automatically, without running SQL by hand.
- Forms plugin: build your own forms in the admin, add them to any page and read the submissions. A form can repeat another form, for example to register one participant or a whole club with the same fields. Activate it under **Plugins**.
- Forms plugin: a form can insert another form once or repeatable. Visitors can collapse and expand the entries of a repeated form. Fields marked as **Key field** are shown in collapsed entries and as columns in the list of submissions.
- Forms plugin: required fields are marked with *. A form with mistakes shows a list of all errors above it, with links to the fields, and marks the fields and the entries of repeated forms that need to be corrected.
- Forms plugin: validation limits that fit the field type (length of a text, smallest and largest number, whole numbers, earliest and latest date).
- Forms plugin: a **Logic** tab in the form editor with rules "if *condition* then *action*". Conditions can be combined with AND, OR and NOT, also in groups. Actions show or hide, require or make optional, and activate or deactivate fields and inserted forms; the opposite applies automatically while the condition is not met. The browser and the server evaluate the same rules (migration `003-add-rules.sql` adds `forms_definitions.rules_json`).
- Forms plugin: a **Checkbox group** field type, where visitors can tick several options. Its validation sets the minimum and maximum number of ticked boxes, and rules can check whether a given option, any option or no option is ticked.

- **Single sign-on** with one OpenID Connect provider (Microsoft Entra ID, Google, Keycloak, …): admins link their provider account under **My account**, then use **Log in with …** on the login page. Accounts are matched by the provider's user ID, never by email. Set up in the `oidc` config keys (README: "Single sign-on"). Existing installs: run `sql/migrate-sso.sql`. All admins are logged out once after the update.
- **Two-factor authentication** for admins, under **My account**: scan a QR code with an authenticator app (Aegis, Google or Microsoft Authenticator, 1Password, …), then enter a code from the app at every login. Ten one-time recovery codes help if the phone is lost, and `bin/reset-two-factor.php` turns it off as a last resort. The QR code is made on the server, so the secret never leaves it. Existing installs: run `sql/migrate-two-factor.sql`. All admins are logged out once after the update.
- **My account** in the admin (click your name in the top bar): change your name, email and password. Changing the email or password needs the current password. New passwords need at least 12 characters, and a password change logs out your other sessions.

### Changed
- **Breaking:** the calendar is now a plugin. Run `sql/migrate-plugins.sql` on existing installs, which is required for the site to work. It keeps existing calendars, but events from `public/js/events.js` must be added again in the admin. Themes that override `layouts/public.php` need two new lines for widget CSS and JS (see `docs/themes.md`), and nginx needs a rule for `/plugins/` (see `docs/development.md`).
- **Breaking:** public routes are now English: `/news`, `/post/{slug}` and `/page/{slug}`. The old paths redirect permanently. Run `sql/migrate-english-routes.sql` on existing installs to update stored links.
- The default `locale` is now `en`. Set it to `de` for a German site.
- Forms plugin: a cleaner, more modern look. Inserted and repeated forms no longer sit in a frame of their own: they get a heading, and the entries of a repeated form use the full width in one list, with less padding on phones. Inputs have a colored focus ring, select boxes a matching arrow, and the submit button spans the width on phones. Themes can set the widest form with `--forms-max-width` (default `56rem`).
- Forms plugin: a clearer form editor. Each field is a card with a header holding its number and the buttons to move or remove it. **Required** and **Key field** are two options side by side, and the limits are in their own folded **Validation** section, shown only for types that have limits. The number of entries of a repeated form sits next to the name of one entry, and the hint about rules appears once above the fields.
- The German admin uses consistent German labels and the formal "Sie". The Quill menu and link popup are translated too.
- Simpler folder structure: `app/` is split into `site/` (public area), `admin/` (admin area) and `core/` (shared code). URLs, the database and theme overrides of public views are unchanged. Custom code that uses `app/…` paths needs the new ones, and theme overrides of the admin layouts move from `views/layouts/` to `views/admin/layouts/`.
- New classes no longer need to be registered in `bootstrap.php`. They are found by their file name.
- Consistent file names, for example `sql/migrate-*.sql` and `admin/views/home-sections/`.
- Admin lists show readable labels for status, navigation location and section type instead of the raw database values.
- Demo content for fresh installs is now in English, including page slugs (for example `/page/about-us`), sample events and the default footer text.
- Neutral default logo, showing page blocks instead of letters. The bundled images have English descriptions.

### Fixed
- Admin on phones: the top bar no longer grows on pages that are shorter than the screen.
- Admin on phones: the sidebar becomes a bar with a burger menu, which opens below it. The page no longer scrolls sideways.
- After an update, browsers load the new CSS and JS files instead of old copies from their cache: local files are linked with their modification time (`asset_url()`).
- The mobile menu of the public site opens below the header across the whole width, instead of as a small box in the middle of the page.
- Special characters in `sql/seed.sql` are no longer garbled when Docker imports it.
- `docker compose up` now works out of the box, with no hand-written `config/config.php` and no manual admin creation.
- Uploads up to the configured 5 MB now work in Docker. PHP's 2 MB default used to reject them.
- The web container now waits until the database has finished importing the demo content.
- Paths that only start with "admin", such as `/administration`, now show the normal 404 page.
- The mobile menu of the default theme is now closed until the menu button is pressed.
- Requests with an invalid CSRF token are now answered with status 403. Apache used to turn the former 419 into a 500.
- Several calendars on one page no longer share the same HTML ID.
- Calendar accessibility: the keyboard focus stays in place when you change the month or pick a day, screen readers announce days with their weekday, and weekday names and event dates have enough contrast.
- The homepage section form now only shows the fields of the selected type.

### Security
- Rich text is cleaned by a new HTML sanitizer that builds the HTML again from an allowlist of tags and attributes. The old one let `<a href=javascript:…>` without quotes and unquoted `on…` attributes through.
- Link and image fields (navigation, homepage sections, post images, plugin URL fields) only accept http(s), mailto, tel, site paths and anchors, not `javascript:` URLs.
- Failed admin logins are rate limited (5 per IP and email, 20 per IP, 50 per email in 15 minutes). **Run `sql/migrate-login-attempts.sql` on existing installs.** Wrong emails no longer answer faster than wrong passwords.
- Admin sessions end after 2 hours without activity and when the user is deleted. Logout checks the CSRF token.
- The session cookie is `HttpOnly`, `SameSite=Lax` and `Secure` over HTTPS, and the server refuses session IDs it did not create.
- Security headers on every page (`nosniff`, `Referrer-Policy`, frame protection, `Permissions-Policy`, a basic Content Security Policy, HSTS over HTTPS). The admin gets a strict Content Security Policy that blocks inline scripts, and pages that are never cached. Its inline scripts moved to `public/js/admin.js`.
- `debug` is now off by default. `bin/install.php` writes `debug => false`, generates a random admin password instead of `change-me`, and requires at least 12 characters.
- Theme and plugin assets are served only for known file types, never for hidden files. Scripts in `public/uploads/` are refused, a project root `.htaccess` refuses everything outside `public/` if the document root is wrong, and `bin/` scripts only run on the command line.
- One central login check now protects every admin route, instead of a separate check in each controller method.
- Docker ports now listen on `127.0.0.1` only.

## [0.1.0] - 2026-12-11

First public version.

### Added
- Pages and news posts with draft/published status, slugs and meta descriptions.
- Main and footer navigation managed in the admin.
- Homepage built from ordered sections: hero, news, calendar, discover and free HTML.
- Themes with `theme.json`, CSS and optional view overrides. Includes a neutral `default` theme.
- Quill rich-text editor with server-side HTML sanitizing, and a media library with image upload.
- Event calendar fed from `public/js/events.js`.
- Installer (`bin/install.php`), a dependency-free linter (`bin/lint.php`) and a Docker setup.
- Developer and agent documentation (`AGENTS.md`, `CLAUDE.md`, `docs/`).
