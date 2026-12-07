# AtomCMS

A small PHP content management system: a public site whose pages live in a database, and an admin dashboard to sign in and edit them with a rich-text editor.

## Status
Done. A 2016 learning project, built while following the "AtomCMS" PHP tutorial series on YouTube; revived in 2026 to run on PHP 8.3+ with SQLite or MySQL, prepared statements and tests. No new features planned.

## Quick start
Needs PHP 8.3+ with the `pdo_sqlite` extension (and `pdo_mysql` for MySQL). Composer is only needed for the dev tools.

```powershell
composer install                 # PHPUnit + PHPCS; the site itself has no Composer dependencies
Copy-Item .env.example .env      # then set ADMIN_PASSWORD (and DB_* if you use MySQL)
php bin/init-db.php              # creates database/atomcms.sqlite with demo pages and the admin user
php -S localhost:8000            # site: http://localhost:8000  admin: http://localhost:8000/admin/login.php
```

With MySQL instead of SQLite (Docker):

```powershell
# in .env: DB_DRIVER=mysql and a DB_PASSWORD of your choice
docker compose up -d             # MySQL 8.4 on 127.0.0.1:3306, settings from .env
php bin/init-db.php
php -S localhost:8000
```

`php bin/init-db.php` drops and recreates the tables, so run it again to reset the demo data.

## Usage
- Public site: `/` shows the `home` page; `/?page=<slug>` shows any other page. The navigation lists every page by its label. Unknown slugs return a 404 page.
- Admin: sign in at `/admin/login.php` with `ADMIN_EMAIL` / `ADMIN_PASSWORD` from `.env`. The left column lists pages; click one to edit it or use "New page". Fields: title, author, slug (URL), label (navigation text), header (page heading) and body (TinyMCE editor).
- Debug console: set the `debug_status` row of the `settings` table to `active` to show a "Debug" button that toggles a panel with the request and page data.

## Project structure
```
index.php               public page, chosen by ?page=<slug>
config/                 site bootstrap (setup.php), DB connection, CSS/JS includes
functions/              shared logic: env.php (.env), db.php (PDO), data.php (queries),
                        helpers.php (escaping, formatting, passwords, CSRF), template.php (navigation)
template/, widgets/     site navigation, footer and debug console
admin/                  login.php, logout.php, index.php (dashboard + page editor)
admin/config/           admin bootstrap, page save handler (query.php), CSS/JS (TinyMCE)
admin/template/, admin/widgets/   admin navigation, footer and debug console
bin/init-db.php         creates the schema, demo pages and admin user
database/               schema.sqlite.sql, schema.mysql.sql, seed.sql
tests/                  PHPUnit tests and smoke.sh (end-to-end check with php -S + curl)
```

## Development
```powershell
composer test                    # PHPUnit
composer lint                    # PHPCS, PSR-12 (composer lint:fix to auto-fix)
bash tests/smoke.sh              # end-to-end: fresh temporary SQLite DB, php -S, curl (Git Bash on Windows)
```
- Unit tests cover the `.env` parser, DB config/DSN building, the SQL script splitter, escaping, page body formatting and excerpts, form input normalisation, password checks (bcrypt and legacy SHA1), CSRF tokens, and every query function plus the navigation against an in-memory SQLite database built from the real schema and seed.
- The smoke test covers the public pages, 404s, the login (wrong password, SQL injection attempt), the admin redirect, CSRF rejection, adding and editing a page, output escaping and logout, and fails on any PHP warning.
- PSR-12 is checked on the PHP-only files (`functions/`, `bin/`, `tests/`, bootstrap files). Templates that mix HTML and PHP are not linted.
- CI (`.github/workflows/ci.yml`) runs Composer validate/install, `php -l`, PHPCS and PHPUnit on PHP 8.3, then the smoke test against SQLite and a MySQL 8.4 service.

## Notes
- State in 2016, before the revival: no database schema in the repo; DB credentials hard-coded in `config/connection.php` (purged from git history in 2026, now read from `.env`); SQL injection in the login, page lookup and page save; no output escaping (XSS); unsalted SHA1 passwords; the admin did not stop after redirecting anonymous visitors, so its page and save handler still ran for them; on PHP 8.1+ saving a new page crashed (`WHERE id = ` with an empty id); the TinyMCE 4 CDN (`cdn.tinymce.com`) has been shut down, so the editor no longer loaded.
- Changes: mysqli queries replaced by PDO prepared statements (SQLite or MySQL), password_hash with automatic upgrade of old SHA1 hashes on login, CSRF tokens on the forms, escaping in every template, TinyMCE 4.9.11 from jsDelivr, duplicate admin copies of the connection and data functions merged into `functions/`, an unused photo and editor settings removed.
- Page bodies are stored and shown as HTML on purpose (they come from the editor and only signed-in admins can write them). Everything else is escaped.
- Bootstrap 3, Font Awesome 4, jQuery and TinyMCE load from public CDNs, so the pages need internet access to look right.
- `.env` and `database/*.sqlite` are git-ignored.
