# Changelog

All notable changes to this project are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added
- Contribution guidelines (`CONTRIBUTING.md`), a pull request template and this changelog.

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
