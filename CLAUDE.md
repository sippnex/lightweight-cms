# CLAUDE.md

All project instructions live in `AGENTS.md` so that every coding agent reads the same rules.

@AGENTS.md

## Claude Code specifics

- After a PHP change, run `docker compose exec web php bin/lint.php` (start the stack with `docker compose up -d` first), or `php bin/lint.php` if PHP is installed locally.
- Do not run `bin/install.php` or `docker compose down -v` without asking: both wipe the database.
- Read `docs/known-issues.md` before fixing a bug. It may already be documented, together with the intended fix.
