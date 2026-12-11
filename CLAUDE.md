# CLAUDE.md

All project instructions live in `AGENTS.md` so that every coding agent reads the same rules.

@AGENTS.md

## Claude Code specifics

- After a PHP change, run `php bin/lint.php`. If PHP is not installed locally, run it through Docker: `docker run --rm -v "$PWD":/app -w /app php:8.3-cli php bin/lint.php`.
- Do not run `bin/install.php` without asking: it wipes all tables.
- Read `docs/known-issues.md` before fixing a bug. It may already be documented, together with the intended fix.
