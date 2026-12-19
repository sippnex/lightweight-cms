# Architecture

## Design principles

- **Maintainable by hand.** Plain PHP, no framework, no Composer, no npm, no build step. Someone with basic PHP/HTML knowledge should be able to follow any request from URL to SQL.
- **Content in the database, look in the theme.** Pages, posts, navigation and homepage structure are rows in MySQL. Colors, fonts and layout are theme CSS and, optionally, theme view overrides.
- **Secure by default.** Prepared statements, output escaping, CSRF tokens, sanitized rich text, sniffed uploads.
- **Accessible.** Semantic HTML, landmarks, skip link, visible focus, WCAG AA basics.

## Directory map

Only `public/` is reachable by browsers. All other folders are outside the document root.

```
site/                    # public area, no login
  controllers/           # HomeController, PageController, PostController
  views/                 # PHP templates (layouts/, home/, pages/, posts/)
admin/                   # admin area, login required
  controllers/           # file and class names prefixed with "Admin"
  views/                 # PHP templates (layouts/, auth/, dashboard/, pages/, posts/, …)
core/                    # shared by both areas
  bootstrap.php          # requires helpers, autoloader, session, error display
  helpers.php            # e(), config(), render(), view(), csrf_*, flash(), clean_html(), slugify(), …
  Database.php           # lazy PDO singleton (exceptions, assoc fetch, native prepares)
  Auth.php               # session login against the users table, pending two-factor step
  TwoFactor.php          # two-factor authentication: app codes and recovery codes
  Totp.php               # time-based one-time passwords (RFC 6238)
  QrCode.php             # QR code as SVG, for the setup of the authenticator app
  Oidc.php               # single sign-on with one OpenID Connect provider (PKCE, discovery, code exchange)
  OidcIdToken.php        # checks the signed ID token (RS256, issuer, audience, expiry, nonce)
  Theme.php              # active theme, manifest, asset URLs, view resolution, asset file resolution
  Plugins.php            # finds and loads plugins, renders widgets and shortcodes
  PluginRouter.php       # endpoints and admin pages of plugins
  PluginFields.php       # cleans plugin field values by type
  MediaUploader.php      # validates and stores uploaded images
  repositories/          # one class per table, all SQL lives here
  lang/                  # UI strings, one file per language (de.php, en.php)
public/
  index.php              # front controller + route table
  router.php             # PHP built-in server router (static files, theme assets, else index.php)
  .htaccess              # Apache equivalent of router.php
  theme-asset.php        # Apache entry point for /themes/* and /plugins/* assets
  theme-mime.php         # MIME types + file sender for theme assets
  css/admin.css          # admin UI styles (not themeable)
  js/                    # main.js, admin-editor.js
  images/                # demo images used by seed content and the default logo
  uploads/               # media library files (git-ignored)
themes/{slug}/           # theme.json, css/, optional views/, js/, images/, fonts/
plugins/{slug}/          # plugin.json, plugin.php, src/, views/, migrations/, css/, js/, lang/ (see plugins.md)
sql/                     # schema.sql, seed.sql, migrate-*.sql
bin/                     # install.php, migrate-media.php, reset-two-factor.php, lint.php
config/                  # config.example.php (committed defaults), config.php (local, ignored)
docker/                  # php/cms.ini (PHP dev settings), mysql/03-dev-admin.sql (dev admin)
```

## Request lifecycle

1. **Web server.**
   - The built-in server runs `public/router.php` for every request. It serves existing files under `public/` directly, then serves theme and plugin assets (`/themes/{slug}/{css|js|images|fonts}/…`, `/plugins/…` likewise) through `Theme::resolvePublicAsset()` + `theme_send_file()`, and otherwise hands the request to `index.php`.
   - Apache uses `public/.htaccess`, which rewrites `/themes/*` and `/plugins/*` to `theme-asset.php` and every non-existent path to `index.php`.
2. **Bootstrap.** `public/index.php` requires `core/bootstrap.php`. That loads the helpers, registers the autoloader (it finds a class by its file name in `core/`, `core/repositories/`, `site/controllers/` and `admin/controllers/`), starts the session and sets error display from `config('debug')`. On first use, `config()` builds the configuration with `load_config()`: the defaults in `config/config.example.php`, then the optional `config/config.php`, then any `CMS_*` environment variables.
3. **Routing.** `request_path()` normalizes the path (decodes it and strips the trailing slash). Two `match (true)` blocks dispatch it. `/admin` and everything below it goes to the admin block, which first calls `Auth::requireLogin()` for every path except `/admin/login`, and ends with `exit`. The first matching arm wins. Each block has one arm that hands over to `PluginRouter`, for the routes that active plugins declare in `plugin.php`.
4. **Controller.**
   - Admin controllers call `verify_csrf()` on POST. The login was already checked in step 3.
   - They read `$_GET`/`$_POST`, validate input in a private `validated()` method and call repositories.
   - On success they set a `flash()` message and `redirect()` (Post/Redirect/Get). On a validation error they flash an error and redirect back to the form.
5. **Rendering.** `render($view, $data, $layout)` resolves the view through `Theme::viewPath()` (theme override first, then `admin/views/` for names starting with `admin/`, the plugin's `views/` for `plugins/{slug}/…`, else `site/views/`), captures its output into `$content`, then renders the layout with the same data plus `$content`.
   - Before that, the public controllers render widgets: `Plugins::renderWidget()` for `widget` home sections and `Plugins::renderContent()` for `[widget …]` shortcodes in rich text. The layout then links the CSS and JS of exactly those widgets.
   - Public pages use `layouts/public`, which loads the nav items itself through `NavRepository`.
   - Admin pages use `admin/layouts/admin`, and the login page uses `admin/layouts/admin-guest`.

### Variables the public layout understands

| Variable | Default | Meaning |
|----------|---------|---------|
| `$title` | site name | `<title>` |
| `$metaDescription` | `''` | `<meta name="description">` (omitted when empty) |
| `$bodyClass` | `'content'` | class of `<main>` |
| `$scripts` | `['/js/main.js']` | scripts loaded with `defer` at the end of `<body>`, after those of the widgets on the page |
| `$content` | - | rendered view (set by `render()`) |

The admin layout reads `$title`, `$success` and `$error` (flash messages).

Both layouts link local CSS and JS files (core, theme and plugin files) through `asset_url()` in `core/helpers.php`, which appends the file's modification time (`/css/admin.css?v=…`). Browsers then load a changed file again after an update instead of an old copy from their cache. Use it for any new `<link>` or `<script>` with a local file.

## Routes

### Public

| Method | Path | Handler | Notes |
|--------|------|---------|-------|
| GET | `/`, `/index.php` | `HomeController::index` | renders active `home_sections` |
| GET | `/news` | `PostController::index` | all published posts |
| GET | `/post/{slug}` | `PostController::show` | published post, slug `[a-z0-9-]+` |
| GET | `/page/{slug}` | `PageController::show` | published page, slug `[a-z0-9-]+` |
| GET | `/aktuelles`, `/beitrag/{slug}`, `/seite/{slug}` | 301 → `/news`, `/post/{slug}`, `/page/{slug}` | former German paths |
| GET/POST | `/plugin/{slug}/…` | `PluginRouter` → class in `plugins/{slug}/src/` | public endpoints of active plugins |
| * | anything else | 404 → `pages/not-found` | |

Static files under `public/` (for example `/images/…`, `/uploads/…`, or plain HTML files you drop into `public/`) are served directly by the web server.

### Admin (all except the login routes require login; all POSTs require CSRF)

| Method | Path | Handler |
|--------|------|---------|
| GET/POST | `/admin/login` | `AdminAuthController::loginForm` / `login` |
| POST | `/admin/logout` | `AdminAuthController::logout` |
| POST | `/admin/login` with `sso` | `AdminSsoController::startLogin` (redirect to the provider) |
| GET | `/admin/login?state=…` | `AdminSsoController::callback` (the provider sends the browser back) |
| GET/POST | `/admin/account` | `AdminAccountController::edit` / `updateProfile` (name and email of the logged-in admin) |
| POST | `/admin/account/password` | `AdminAccountController::updatePassword` |
| POST | `/admin/account/two-factor/start` | `AdminTwoFactorController::start` (new secret in the session) |
| GET | `/admin/account/two-factor` | `AdminTwoFactorController::setup` (QR code and confirmation) |
| POST | `/admin/account/two-factor/enable` | `AdminTwoFactorController::enable` |
| GET/POST | `/admin/account/two-factor/recovery-codes` | `AdminTwoFactorController::recoveryCodes` (shown once) / `regenerate` |
| POST | `/admin/account/two-factor/disable` | `AdminTwoFactorController::disable` |
| POST | `/admin/account/sso/connect` | `AdminSsoController::connect` (current password, and code with 2FA; then off to the provider) |
| POST | `/admin/account/sso/disconnect` | `AdminSsoController::disconnect` |
| GET | `/admin` | `AdminDashboardController::index` |
| GET | `/admin/media` | `AdminMediaController::index` |
| POST | `/admin/media/upload` | `upload` (HTML redirect, or JSON if `Accept: application/json` or `response=json`) |
| POST | `/admin/media/{id}` | `update` (alt text) |
| POST | `/admin/media/{id}/delete` | `destroy` (DB row + file) |

`pages`, `posts`, `nav` and `home` (home sections) share the same CRUD pattern:

| Method | Path | Action |
|--------|------|--------|
| GET | `/admin/{entity}` | `index` |
| GET | `/admin/{entity}/create` | `create` (form) |
| POST | `/admin/{entity}` | `store` |
| GET | `/admin/{entity}/{id}/edit` | `edit` (form) |
| POST | `/admin/{entity}/{id}` | `update` |
| POST | `/admin/{entity}/{id}/delete` | `destroy` |

Plugins:

| Method | Path | Handler |
|--------|------|---------|
| GET | `/admin/plugins` | `AdminPluginController::index` |
| POST | `/admin/plugins/activate`, `/admin/plugins/deactivate` | `activate` / `deactivate` (plugin in the `slug` field) |
| GET/POST | `/admin/plugins/{plugin}/{page}/…` | `PluginRouter` → class in `plugins/{plugin}/src/` |
| | `/admin/plugins/{plugin}/{collection}` | `AdminPluginItemController`, same CRUD pattern as above |

`/admin/home/create?type=news` preselects the section type.

## Layers and conventions

- **Helpers** (`core/helpers.php`) are global functions. The most used:
  - `e()`: escape for HTML
  - `config('a.b', $default)`: dot-path config read
  - `render()` / `view()`
  - `redirect()`: sends a header and exits
  - `is_post()`
  - `csrf_field()` / `verify_csrf()`
  - `flash($key, $msg)`: set a message. `flash($key)` reads it once.
  - `slugify()`
  - `clean_html()`
  - `t('key', $params)`: translated UI string. Returns plain text, so escape it in views.
  - `current_locale()`: UI language (see below)
  - `format_date()`: date in the UI language
  - `plugin_items('calendar', 'events')`: entries of a plugin collection
  - `plugin_assets()`: load CSS and JS of a plugin on the current page
  - `json_response()`: sends JSON and exits
  - `nav_is_active()`
- **Repositories** return plain associative arrays (`?array` for single rows). They take validated arrays whose keys match the named SQL placeholders exactly. Extra keys make PDO throw.
- **Controllers** are `final class` with `void` methods. Admin controllers are named `Admin{Name}Controller` and live in `admin/controllers/Admin{Name}Controller.php`.
- **Views** receive `$data` keys as local variables (`extract`). They must escape everything except sanitized HTML fields.
- **Static class state:** `Database`, `Theme` and the `config()` cache are request-scoped singletons.

## UI language

`current_locale()` picks the UI language:

| Area | Language |
|------|----------|
| Public site | `locale` config key, the same for every visitor, so that UI texts match the content |
| Admin (`/admin` and below) | Language with the highest `q` value in the browser's `Accept-Language` header that is listed in `LOCALES` (region subtags are ignored, so `de-AT` is `de`), else `locale` |

If `locale` is not listed in `LOCALES`, UI texts are English. `t()` reads the string from `core/lang/{locale}.php` or the `lang/` folder of an active plugin and falls back to English, then to the key itself. There is no language switch and nothing is stored.

## Security model

| Concern | Mechanism |
|---------|-----------|
| SQL injection | PDO prepared statements, `ATTR_EMULATE_PREPARES = false`. The only interpolation is the `(int)`-cast `LIMIT` in `PostRepository::published`. |
| XSS (plain fields) | `e()` on output (`htmlspecialchars`, `ENT_QUOTES`) |
| XSS (rich text) | `clean_html()` on input parses the HTML with `DOMDocument` and builds it again from an allowlist: only listed tags survive, each with only its listed attributes (`a[href]`, `img[src, alt]`, `li[data-list]`). Script-like tags are dropped with their content. URLs go through `safe_url()`. |
| XSS (URL fields) | `safe_url()` allows http(s), mailto, tel, site paths and anchors (images: http(s) and site paths). Used for navigation links, home section links and images, post images and plugin `url` fields. |
| XSS (defence in depth) | The admin sends a strict Content Security Policy (`core/SecurityHeaders.php`): scripts only from the site and jsDelivr, no inline scripts or `on…=""` attributes. Admin behaviour lives in `public/js/admin.js` (for example `data-confirm` on forms). |
| CSRF | Per-session token (`csrf_field()`), checked with `hash_equals` in `verify_csrf()`. Responds 403 on mismatch. Every state-changing admin route, including logout, checks it. `PluginRouter` calls it for every POST route of a plugin, except public ones declared with `'csrf' => false`. The session cookie is `SameSite=Lax`. |
| Admin access | One login check in `public/index.php` covers every admin route except `/admin/login` |
| Authentication | `password_hash`/`password_verify` (rehashed when PHP's default gets stronger), `session_regenerate_id(true)` on login. Unknown emails take as long as wrong passwords. Failed logins are rate limited per IP and email, per IP, and per email (`LoginThrottle`, table `login_attempts`). Sessions end after 2 hours without a request, when the user is deleted, and when the password, two-factor setting or linked single sign-on account is changed in another session (the session keeps a fingerprint of them). Changing the email or password on the account page needs the current password, and wrong ones count towards the rate limit. A single user role: every user is an admin. Passwords need at least `Auth::PASSWORD_MIN_LENGTH` (12) characters. |
| Two-factor authentication | Optional per admin (TOTP app plus 10 recovery codes, `TwoFactor`). After a correct password the session only holds a pending login (`Auth::pendingLogin()`, 5 minutes); `/admin/login` then asks for the code, so the exception to the login check stays the same. Wrong codes count towards `LoginThrottle`, and a correct password alone does not clear earlier failures. App codes work once (`totp_last_step`), recovery codes are stored as SHA-256 hashes and deleted when used. Setting up, turning off and new recovery codes need the current password (and a code). The QR code is generated on the server (`QrCode`), so the secret is never sent to another service. `bin/reset-two-factor.php` turns it off for an admin who lost phone and codes. |
| Single sign-on | Optional, one OpenID Connect provider (`Oidc`, config `oidc`). Authorization code flow with PKCE (S256), `state` and `nonce`, kept in the session for one use and 10 minutes. The provider returns to `/admin/login`, so the exception to the login check stays the same. The ID token is checked in `OidcIdToken`: RS256/384/512 signature with a key from the provider's JWKS (no `none` or HMAC), issuer, audience (`azp` with several), `exp`/`iat`/`nbf` with 2 minutes of leeway, nonce. Accounts are matched by `oidc_issuer` + `oidc_subject` (binary collation), which an admin links under My account after the current password (and a code with 2FA); never by email. SSO logins skip the CMS's two-factor step. Provider requests use HTTPS only (HTTP only with `debug` on, for a local test provider), with certificate checks and no redirects. The admin CSP allows the issuer's origin in `form-action`, so the browser may follow the redirect to the provider. |
| Sessions | Cookie with `HttpOnly`, `SameSite=Lax` and `Secure` over HTTPS. `session.use_strict_mode` refuses session IDs the server did not create. |
| HTTP headers | Every page: `X-Content-Type-Options`, `Referrer-Policy`, `X-Frame-Options`, `Permissions-Policy`, a basic CSP (`object-src`, `base-uri`, `frame-ancestors`) and HSTS over HTTPS. The admin adds its strict CSP, `X-Frame-Options: DENY` and `Cache-Control: no-store`. |
| Uploads | `is_uploaded_file`, size limit, MIME from `getimagesize` (JPEG/PNG/WebP/GIF only), random hex file name, original name kept only in the DB. `public/uploads/.htaccess` refuses scripts and pages in that folder. |
| Theme and plugin assets | Slug and folder whitelist via regex, `..` and hidden files rejected, only the file types in `Theme::ASSET_TYPES` are served, with `nosniff` |
| Wrong document root | The project root `.htaccess` refuses everything outside `public/` if the document root points at the project folder by mistake. Scripts in `bin/` exit unless run on the command line. |
| Plugins | Trusted code: installed by copying files on the server, never uploaded in the admin. The core handles login, CSRF, validation by field type and SQL for collections, and login and CSRF for admin pages of plugins. Widget views escape their own output. Shortcodes only run active widgets, with the declared settings. SQL files in `migrations/` run automatically once the plugin is active. |
| Secrets | `config/config.php` is git-ignored |

Known weaknesses are listed in [known-issues.md](known-issues.md).

## Front-end JavaScript

All scripts are vanilla, wrapped in IIFEs and loaded with `defer`. No modules or bundling.

| File | Used by | Purpose |
|------|---------|---------|
| `main.js` | all public pages and the admin | burger menus (`popover` API): every button with `popovertarget` and `data-close-label`. Keeps `aria-expanded` and the button label in sync |
| `admin.js` | admin layout | confirmation for forms with `data-confirm`, the type switch of the home section form, copying media URLs. Replaces inline scripts, which the admin CSP blocks |
| `admin-editor.js` | admin layout | turns `<textarea data-quill>` into a Quill editor that syncs HTML back to the textarea. Image button uploads to `/admin/media/upload`. "Insert widget" button writes shortcodes. Cooperates with the home section type switcher (`#section-type`). |

Plugins bring their own scripts, for example `plugins/calendar/js/calendar.js`.
