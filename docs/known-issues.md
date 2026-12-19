# Known issues and backlog

Findings from a full repository review (2026-12-11). Each entry names the location and a suggested fix. When you fix one, remove it here in the same commit.

Severity: **High** means broken or a security risk, **Medium** means wrong behavior or a hardening gap, **Low** means polish or a missing feature.

## Bugs

| # | Severity | Issue | Location | Suggested fix |
|---|----------|-------|----------|---------------|
| B2 | Medium | `/favicon.ico` is referenced but does not exist (404 on every page). | `site/views/layouts/public.php` | Add `public/favicon.ico`, or make the favicon a `theme.json` key. |
| B3 | Medium | With several `news` sections, all of them show the same posts, limited by the *last* section's `limit`. | `HomeController::index`, `home/index.php` | Load posts per section, or document that only one news section is supported. |
| B5 | Low | `Theme::logoAlt()` never falls back to `site_name`, because the manifest defaults always contain `logo_alt => 'Logo'`. | `core/Theme.php` | Drop `logo_alt` from the defaults, or fall back explicitly. |
| B9 | Low | The heading dropdown in the Quill toolbar has no accessible name. | `public/js/admin-editor.js` | Set a translated `aria-label` on `.ql-picker-label`. |

## Security hardening

The admin is single-role and trusted, so most of these need a logged-in admin to exploit. They still matter if accounts are shared or compromised.

| # | Severity | Issue | Location | Suggested fix |
|---|----------|-------|----------|---------------|
| S8 | Medium | Admin login is protected by a password only: no two-factor authentication (MFA) and no single sign-on (OIDC/SAML). | `Auth`, `AdminAuthController` | Add TOTP with recovery codes, then optionally OpenID Connect (e.g. Microsoft Entra ID). |
| S9 | Low | Admins cannot change their password in the admin (see F4), so the password policy only applies in `bin/install.php`. | admin | Add an account page that checks `Auth::PASSWORD_MIN_LENGTH`. |
| S10 | Low | The public forms endpoint has no rate limit. Its only spam protection is a hidden field, so bots can fill the submissions table. | `FormsController::submit` | Limit submissions per IP (like `LoginThrottle`) or add a challenge. |
| S11 | Low | Behind a reverse proxy, `LoginThrottle` sees the proxy's address for every visitor, so one attacker can trigger the per-IP limit for everyone. | `LoginThrottle::ip()` | Add a config key with trusted proxies and read `X-Forwarded-For` only from them. |
| S12 | Low | Every visitor of the public site gets a session cookie, even without a form on the page. | `core/bootstrap.php` | Start the session only when it is needed (admin, forms, flash messages). |
| S13 | Low | HTML stored before `clean_html()` was rebuilt is not cleaned again until it is saved once more. | `pages`, `posts`, `home_sections` | Only admins could store it. Re-save the content, or add a one-off script that runs `clean_html()` over stored HTML. |

## Gaps and feature backlog

| # | Area | Item |
|---|------|------|
| F2 | Media | Post featured images are a free-text path. Add a media picker. Deleting media does not check where it is used. |
| F3 | Posts | No pagination on `/news`. Posts with a future `published_at` show immediately (no scheduling). Add `published_at <= NOW()` if scheduling is wanted. |
| F4 | Users | No user management or password change in the admin. |
| F5 | i18n | The public site has one language, set by `locale`. Multilingual sites would need translated rows for pages, posts, navigation and home sections, plus a language switch. |
| F6 | Forms | The `forms` plugin stores submissions but sends no email notification and has no export (CSV). Its only spam protection is a hidden field. Adding entries to a repeated form needs JavaScript. |
| F7 | Config | `base_url` exists but is unused. Either implement it (subfolder installs) or remove it. |
| F8 | Quality | No automated tests or CI. Candidates: unit tests for `clean_html()`, `slugify()`, `nav_is_active()`, `Database::statements()`, plus a GitHub Actions job running `php bin/lint.php`. |
| F9 | Migrations | Migrations are ad hoc (`bin/migrate-media.php`). Consider a tiny runner that applies `sql/migrate-*.sql` once and records them in a `migrations` table. |
| F10 | SEO | No sitemap.xml, canonical URLs or Open Graph tags. |
