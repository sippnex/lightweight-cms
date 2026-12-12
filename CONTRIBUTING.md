# Contributing to Lightweight CMS

Thanks for helping! These rules keep the project small, readable and easy to maintain by hand. They apply to human and AI contributors alike. Agents also follow [AGENTS.md](AGENTS.md).

## Principles

- **Keep it plain.** PHP 8.2+, MySQL, vanilla JS and CSS. Do not add npm, Composer, frameworks or build steps without discussing it in an issue first.
- **Small, focused changes.** One topic per branch, per pull request and per commit.
- **Site-neutral core.** This repository is the generic CMS. Content, branding and themes for a specific organization belong in your own deployment or a private theme, not here.
- **Secure and accessible by default.** Follow the security checklist and the accessibility rules in [AGENTS.md](AGENTS.md).

## Workflow

1. **Open an issue first** for anything bigger than a small fix, so the approach can be agreed before you write code.
2. **Create a branch** from an up-to-date `main` (see [Branches](#branches)).
3. **Make your change**, with docs and changelog updated in the same branch.
4. **Verify** it: run `php bin/lint.php` and the smoke test checklist in [docs/development.md](docs/development.md#verification).
5. **Open a pull request** against `main` and fill in the template.
6. After review, the PR is **squash-merged** and the branch is deleted.

`main` must always be deployable. Never push directly to `main`, and never force-push to it.

## Branches

Format: `<type>/<short-description>`, in lowercase kebab-case, optionally with an issue number.

| Type | Use for | Example |
|------|---------|---------|
| `feat/` | new functionality | `feat/events-admin` |
| `fix/` | bug fixes | `fix/12-duplicate-calendar-id` |
| `docs/` | documentation only | `docs/nginx-setup` |
| `refactor/` | code changes without behavior change | `refactor/repository-base` |
| `style/` | CSS or theme changes | `style/default-theme-contrast` |
| `chore/` | tooling, config, housekeeping | `chore/ci-lint` |
| `security/` | security hardening | `security/session-cookie-flags` |

Keep branches short-lived. Rebase on `main` (`git pull --rebase origin main`) instead of merging `main` into your branch. You may force-push your own feature branch, but never a shared one.

## Commit messages

The project uses [Conventional Commits](https://www.conventionalcommits.org/):

```
<type>(<optional scope>): <summary>

<optional body: what and why, wrapped at ~72 characters>

<optional footer: Closes #12, BREAKING CHANGE: …, Co-Authored-By: …>
```

- **Types:** `feat`, `fix`, `docs`, `refactor`, `style`, `perf`, `test`, `chore`, `security`, `revert`
- **Scopes (optional):** `admin`, `public`, `theme`, `db`, `media`, `nav`, `home`, `plugins`, `calendar`, `install`, `docker`, `docs`
- **Summary:** English, imperative mood ("add", not "added"), lowercase, no trailing period, about 50 characters at most
- **Body:** explain *why* the change is needed and anything surprising. The diff already shows *what* changed.
- **Breaking changes** (schema changes that need a migration, removed config keys, changed routes): add `!` after the type and a `BREAKING CHANGE:` footer that says what to do.
- Each commit should leave the project working (`php bin/lint.php` passes).
- Do not use commit messages like "wip", "fix" or "update" on their own.

Examples:

```
feat(home): add optional "all events" link to calendar sections
fix(admin): verify CSRF token on logout
docs: describe nginx configuration
security: set HttpOnly and SameSite flags on the session cookie
feat(db)!: remove departments page template

BREAKING CHANGE: run sql/migrate-remove-departments-template.sql on existing installs.
```

AI agents add a `Co-Authored-By:` trailer naming the model that wrote the code.

## Pull requests

- Title in the same format as a commit message. It becomes the squash commit message.
- Fill in the template: what and why, linked issue, how you verified it, screenshots for UI changes.
- Keep PRs small, ideally under about 400 changed lines. Split larger work into a series.
- PRs are not mergeable until:
  - `php bin/lint.php` passes
  - the relevant smoke test steps are done
  - docs and `CHANGELOG.md` are updated
  - the reviewer approves (or, on a solo project, you have reviewed your own diff)

## Documentation

Docs are part of the change, not a follow-up. Update them in the same PR:

| If you change… | …update |
|----------------|---------|
| routes, request flow, security mechanisms | `docs/architecture.md` |
| tables, columns, section settings | `docs/database.md`, plus a `sql/migrate-*.sql` |
| theme structure, CSS hooks used by core views | `docs/themes.md` |
| the plugin API (`plugin.php` keys, routes, field types, helpers) | `docs/plugins.md` |
| setup, commands, recipes, deployment | `docs/development.md`, `README.md` |
| config keys | `README.md` (config table), `config/config.example.php`, `bin/install.php` |
| working rules for agents | `AGENTS.md` |
| a bug from the list (fixed or found) | `docs/known-issues.md` |
| anything users or admins will notice | `CHANGELOG.md` |

Writing style:
- Docs, code comments and commit messages are in **English**. UI strings (admin and public) live in `core/lang/` in **German and English**. German uses the formal "Sie". Demo content is in **English**.
- Be short and concrete. Prefer tables and examples to long prose, and reference files as `path/to/file.php`.
- Document the *current* state. History belongs in the changelog and in git.

## Changelog and versions

- [CHANGELOG.md](CHANGELOG.md) follows [Keep a Changelog](https://keepachangelog.com/). Add an entry under `## [Unreleased]`, in one of the sections `Added`, `Changed`, `Deprecated`, `Removed`, `Fixed` or `Security`.
- Releases use [Semantic Versioning](https://semver.org/):
  - **major:** breaking schema, config or route changes
  - **minor:** new features
  - **patch:** fixes
- To release: move the `Unreleased` entries under a new version heading with the date, commit with `chore: release vX.Y.Z`, then tag it with `git tag -a vX.Y.Z -m "vX.Y.Z"` and push the tag.

## Code style

The essentials are in `.editorconfig` and [docs/development.md](docs/development.md#coding-conventions):

- **PHP:** `declare(strict_types=1);`, `final class`, typed parameters and returns, 4-space indent. SQL only in repositories, with prepared statements.
- **Views:** escape all output with `e()`.
- **JS:** vanilla JS in an IIFE, loaded with `defer`, with `data-*` hooks.
- **CSS:** public styles go in the theme, admin styles in `public/css/admin.css`. 2-space indent.
- **Line endings:** LF.

## Never commit

- `config/config.php` or any other secrets, passwords or API keys
- files in `public/uploads/`
- database dumps containing real content or personal data
- content, logos or branding of a specific organization
- editor or OS clutter (`.idea/`, `.DS_Store`, …). Extend `.gitignore` if needed.

## Reporting security issues

Do not open public issues for vulnerabilities. Report them privately to the maintainer through GitHub's "Report a vulnerability" (Security tab) and allow time for a fix before you disclose.

## License

By contributing, you agree that your contributions are licensed under the [MIT License](LICENSE).
