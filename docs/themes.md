# Themes

A theme controls the **look** of the public site. Content (pages, posts, nav, home sections) and branding (`site_name`, `footer_text`, `logo`, `meta_description` in config) stay the same when you switch themes. The admin UI is not themeable (`public/css/admin.css`).

## Switching

In `config/config.php`:

```php
'theme' => 'default', // folder name in themes/
```

The slug is lowercased and reduced to `[a-z0-9-]`. If the folder does not exist, the CMS falls back to `default`.

## Structure

```
themes/my-theme/
  theme.json        # required in practice (defaults apply if missing or invalid)
  css/styles.css    # public stylesheet(s)
  views/            # optional, overrides site/views/... with the same relative path
  js/ images/ fonts/  # optional, publicly served
```

### `theme.json`

```json
{
  "name": "My Theme",
  "description": "Short description.",
  "css": ["css/styles.css"],
  "fonts": ["https://fonts.googleapis.com/css2?family=…&display=swap"],
  "logo": "/images/logo.svg",
  "logo_alt": "Logo of My Site"
}
```

| Key | Default | Meaning |
|-----|---------|---------|
| `name` | slug | display name (not shown anywhere yet) |
| `css` | `["css/styles.css"]` | stylesheets relative to the theme folder, linked in order |
| `fonts` | `[]` | external stylesheet URLs (for example Google Fonts). Preconnect hints are added automatically. |
| `logo` | `/images/logo.svg` | logo URL. `config('logo')` overrides it. |
| `logo_alt` | `Logo` | alt text of the logo |

### Asset URLs

Theme files are served at `/themes/{slug}/{css|js|images|fonts}/…`. `themes/` lies outside the document root, so a PHP script streams these files (`public/router.php` for the built-in server, `public/theme-asset.php` for Apache). Only those four folders are reachable, and `.php`, `.json`, `.md` and `.sql` files are always blocked. In PHP, build URLs with `Theme::assetUrl('images/bg.jpg')`.

Images referenced by seed content (`/images/…`) and uploads (`/uploads/…`) live in `public/` and work with every theme.

## View overrides

`Theme::viewPath($name)` first looks for `themes/{slug}/views/{name}.php`, then for `site/views/{name}.php`. To change markup for one theme only, copy the core view to the same relative path and edit it:

```
site/views/home/index.php       →  themes/my-theme/views/home/index.php
site/views/layouts/public.php   →  themes/my-theme/views/layouts/public.php
```

Widget views of plugins can be overridden the same way: `plugins/calendar/views/calendar.php` → `themes/my-theme/views/plugins/calendar/calendar.php`.

An override of `layouts/public.php` must print `Plugins::cssUrls()` and `Plugins::jsUrls()` like the core layout does, otherwise widgets have no styles and scripts.

Overrides apply to admin views too (`admin/views/…` → `themes/my-theme/views/admin/…`), but don't use that: keep the admin consistent across themes.

When you override a view, keep the escaping (`e()`), landmarks, skip link and `aria-*` attributes intact. Use `t()` for UI texts and `format_date()` for dates. The override no longer receives core updates, so override as little as possible.

## CSS hooks used by core views

Your stylesheet should style at least these classes, which come from `site/views/`. The `default` theme is the reference implementation for all of them.

- **Layout:** `.skip-link`, `.site-header`, `.toolbar`, `.toolbar-desktop`, `.toolbar-left`, `.toolbar-right`, `.toolbar-mobile`, `.logo-link`, `.logo`, `#burger-menu`, `#burger-menu-button`, `#burger-menu-navigation`, `.footer`, `.footer-brand`, `.footer-copy`, `.footer-nav`, `.is-active`
- **Content:** `.content`, `.content--home`, `.content-inner`, `.content-inner--prose`, `.content-header`, `.eyebrow`, `.prose`, `.text-link`, `.btn`, `.btn-primary`, `.btn-secondary`
- **Home:** `.hero`, `.hero-media`, `.hero-image`, `.hero-overlay`, `.hero-brand`, `.hero-lead`, `.hero-actions`, `.home-split`, `.section`, `.section-header`, `.section-more`, `.news-section`, `.news-grid`, `.news-card`, `.news-card-link`, `.news-card-image`, `.news-card-body`, `.widget-section`, `.discover-section`, `.discover-list`, `.discover-title`, `.discover-text`
- **Posts:** `.list-header`, `.posts`, `.post-teaser-link`, `.post-teaser-image`, `.post-teaser-body`, `.read-more`, `.featured-figure`, `.featured-image`

Plugins ship their own CSS, which loads before the theme. They use the theme's color variables (`--color-brand`, `--color-ink`, `--color-muted`, `--color-subtle`, `--color-surface-strong`), so define these. To restyle a widget, override its classes. For the calendar (`plugins/calendar/css/calendar.css`) these are: `.calendar`, `.calendar-panel`, `.calendar-toolbar`, `.calendar-month`, `.calendar-nav`, `.calendar-grid`, `.calendar-weekday`, `.calendar-day` (`.is-today`, `.is-selected`, `.has-events`), `.calendar-day-dot`, `.calendar-event-list`, `.calendar-location`, `.calendar-empty`, `.calendar-more`

## Creating a theme

1. Copy `themes/default` to `themes/my-theme`.
2. Edit `theme.json` (name, fonts, logo).
3. Adjust `css/styles.css`. Check focus styles and color contrast (WCAG AA: 4.5:1 for body text).
4. Set `'theme' => 'my-theme'` in `config/config.php` and check home, a page, a calendar page, the post list, a post, the 404 page and the mobile menu.
