# AtomCMS

Small PHP CMS from a 2016 tutorial: public site of database pages (`index.php?page=<slug>`) plus an admin dashboard with a TinyMCE page editor.
Stack: plain PHP 8.3+ (no framework, no runtime Composer packages), PDO with SQLite (default) or MySQL, Bootstrap 3 + jQuery from CDNs. Dev tools: Composer, PHPUnit 12, PHPCS (PSR-12).

## Commands
- Install: `composer install` (dev tools only), `Copy-Item .env.example .env`, set `ADMIN_PASSWORD`
- Create/reset the database: `php bin/init-db.php` (drops and recreates the tables)
- Run: `php -S localhost:8000` from the repo root (site `/`, admin `/admin/login.php`). Never open a browser; use the built-in browser pane if a visual check is needed.
- MySQL instead of SQLite: `DB_DRIVER=mysql` + `DB_PASSWORD` in `.env`, `docker compose up -d`, then `php bin/init-db.php`
- Test: `composer test` (PHPUnit), `bash tests/smoke.sh` (end-to-end with php -S + curl on a temporary SQLite DB)
- Lint: `composer lint` (PSR-12), `composer lint:fix` to auto-fix

## Architecture
- Entry points: `index.php` (public), `admin/index.php` (dashboard, requires session), `admin/login.php`, `admin/logout.php`.
- Bootstrap: `config/setup.php` (public) and `admin/config/setup.php` (admin) require `config/connection.php`, which loads `.env` (`functions/env.php`) and opens `$connection` (PDO, `functions/db.php`).
- Queries live only in `functions/data.php` (prepared statements; `data_get_page_by_slug/by_id`, `data_list_pages`, `data_save_page`, users, settings).
- Pure helpers in `functions/helpers.php`: `e()` escaping, `page_prepare()` (body_formatted), `page_excerpt()`, `page_fields_from_input()`, `auth_verify_password()`, CSRF.
- `admin/config/query.php` handles the page editor POST (CSRF check, then `data_save_page`).
- Templates: `template/`, `widgets/`, `admin/template/`, `admin/widgets/`, CSS/JS includes in `config/` and `admin/config/` (TinyMCE config in `admin/config/js.php`).
- Schema: `database/schema.sqlite.sql`, `database/schema.mysql.sql` (keep both in sync), demo content in `database/seed.sql`; the admin user is created by `bin/init-db.php` from `.env`.

## Conventions
- PSR-12 for PHP-only files (see `phpcs.xml.dist`); templates keep the original HTML layout and `<?php ... ?>` blocks.
- Global snake_case functions prefixed by area (`data_`, `page_`, `auth_`, `csrf_`, `env_`, `db_`); `declare(strict_types=1)` in `functions/`, `bin/`, `tests/`.
- Include files with `__DIR__`-based paths.
- Tests in `tests/` (namespace `AtomCms\Tests`); DB tests extend `DatabaseTestCase` (in-memory SQLite from the real schema + seed).

## Rules
- Never build SQL from request data; add new queries to `functions/data.php` with placeholders.
- Escape every value printed in a template with `e()`. Only `body_formatted` is printed raw (admin-authored HTML).
- POST forms need a `csrf_token` hidden field and a `csrf_is_valid()` check.
- Keep the look (Bootstrap 3 markup, CDN assets) and the purpose; no framework rewrite.
- Never commit `.env`, database files or credentials. DB settings come from env vars only.
- Public repo. Commit on `master` (the default branch) and push.
