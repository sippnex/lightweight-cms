# Known issues and backlog

Findings from a full repository review (2026-12-11). Each entry names the location and a suggested fix. When you fix one, remove it here in the same commit.

Severity: **High** means broken or a security risk, **Medium** means wrong behavior or a hardening gap, **Low** means polish or a missing feature.

## Bugs

| # | Severity | Issue | Location | Suggested fix |
|---|----------|-------|----------|---------------|
| B1 | High | The Docker setup does not work out of the box. `config()` only loads `config/config.php` (no environment variables), so `config.php` must be created by hand with `db.host = db`. The seed also creates no admin user. | `app/helpers.php` `config()`, `docker-compose.yml` | Let `config.example.php` read `getenv('CMS_DB_HOST') ?: '127.0.0.1'` etc. and set those in `docker-compose.yml`, or add env overrides in `config()`. Document or automate admin creation (for example a `bin/create-user.php`). |
| B2 | Medium | `/favicon.ico` is referenced but does not exist (404 on every page). | `app/Views/layouts/public.php` | Add `public/favicon.ico`, or make the favicon a `theme.json` key. |
| B3 | Medium | With several `news` sections, all of them show the same posts, limited by the *last* section's `limit`. | `HomeController::index`, `home/index.php` | Load posts per section, or document that only one news section is supported. |
| B4 | Medium | Every calendar section on the homepage uses `id="home-calendar"`, so two of them produce duplicate IDs. | `app/Views/home/index.php` | Append the section ID: `home-calendar-<?= (int) $section['id'] ?>`. |
| B5 | Low | `Theme::logoAlt()` never falls back to `site_name`, because the manifest defaults always contain `logo_alt => 'Logo'`. | `app/Theme.php` | Drop `logo_alt` from the defaults, or fall back explicitly. |
| B6 | Low | `str_starts_with($path, '/admin')` also captures paths like `/administration` and returns the admin 404. | `public/index.php` | Match `/admin` exactly, or `/admin/` as a prefix. |

## Security hardening

The admin is single-role and trusted, so most of these need a logged-in admin to exploit. They still matter if accounts are shared or compromised.

| # | Severity | Issue | Location | Suggested fix |
|---|----------|-------|----------|---------------|
| S1 | Medium | `clean_html()` is regex-based. It only strips **quoted** `on*` attributes, so `<p onclick=alert(1)>` (unquoted) on an allowed tag survives. `<a>` and `<img>` are rebuilt safely, but other allowed tags keep their attributes. | `app/helpers.php` | Rebuild every allowed tag without attributes (as `<a>` and `<img>` already are), or switch to a `DOMDocument` allowlist sanitizer. |
| S2 | Medium | The session cookie has no explicit `HttpOnly`, `SameSite` or `Secure` flags (PHP's default for `httponly` is off). | `app/bootstrap.php` | Call `session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])])` before `session_start()`. |
| S3 | Medium | Login has no throttling or lockout. | `AdminAuthController::login` | Count failures in the session or a table, then add a delay or lockout. |
| S4 | Low | URL fields (nav `href`, hero button links, discover links, hero image, post image) accept `javascript:` URLs. | admin controllers | Validate with the same URL allowlist that `clean_html()` uses for `<a href>`. |
| S5 | Low | Logout is a POST with a CSRF field, but the token is never verified. | `AdminAuthController::logout` | Call `verify_csrf()`. |
| S6 | Low | No security headers (CSP, `X-Content-Type-Options`, `Referrer-Policy`, frame options). | `public/.htaccess` / bootstrap | Add basic headers (the Dockerfile already enables `mod_headers`). |
| S7 | Low | A deleted user keeps their active session. | `Auth::check` | Re-check that the user exists, or accept this and document it. |

## Gaps and feature backlog

| # | Area | Item |
|---|------|------|
| F1 | Calendar | Events live in `public/js/events.js` instead of the DB, so editors cannot change them in the admin. Move them to an `events` table with admin CRUD and emit JSON into the page. |
| F2 | Media | Post featured images are a free-text path. Add a media picker. Deleting media does not check where it is used. |
| F3 | Posts | No pagination on `/aktuelles`. Posts with a future `published_at` show immediately (no scheduling). Add `published_at <= NOW()` if scheduling is wanted. |
| F4 | Users | No user management or password change in the admin. |
| F5 | i18n | UI strings are hard-coded German. Page headings such as "Aktuelles" in `posts/index.php` are fixed in core views. The admin `<html lang>` is hard-coded. Consider moving such strings to config or a language file. |
| F6 | Forms | No contact or form feature. A form needs a backend (mail, or storage in the DB) plus spam protection.
| F7 | Config | `base_url` exists but is unused. Either implement it (subfolder installs) or remove it. |
| F8 | Quality | No automated tests or CI. Candidates: unit tests for `clean_html()`, `slugify()`, `nav_is_active()`, `splitSqlStatements()`, plus a GitHub Actions job running `php bin/lint.php`. |
| F9 | Migrations | Migrations are ad hoc (`bin/migrate-media.php`). Consider a tiny runner that applies `sql/migrate_*.sql` once and records them in a `migrations` table. |
| F10 | SEO | No sitemap.xml, canonical URLs or Open Graph tags. |
