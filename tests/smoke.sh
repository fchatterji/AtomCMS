#!/usr/bin/env bash
# End-to-end check: create a fresh database, serve the site with `php -S` and
# exercise the public pages, the admin login and the page editor with curl.
#
# Uses a temporary SQLite database unless DB_DRIVER is set in the environment
# (CI sets DB_DRIVER=mysql and the DB_* variables to test MySQL too).
# Fails on any PHP warning, notice or deprecation in the server log.
set -eu

cd "$(dirname "$0")/.."

work_dir="$(mktemp -d)"
port="${SMOKE_PORT:-8089}"
base="http://127.0.0.1:${port}"
jar="${work_dir}/cookies.txt"
php_errors="${work_dir}/php-errors.log"

if [ -z "${DB_DRIVER:-}" ]; then
    export DB_DRIVER=sqlite
    export DB_PATH="${work_dir}/smoke.sqlite"
fi
export ADMIN_EMAIL=smoke@example.com
export ADMIN_PASSWORD=smoke-test-password

php bin/init-db.php

php -d display_errors=0 -d log_errors=1 -d error_reporting=-1 -d error_log="${php_errors}" \
    -S "127.0.0.1:${port}" >"${work_dir}/server.log" 2>&1 &
server_pid=$!
trap 'kill "${server_pid}" 2>/dev/null || true; rm -rf "${work_dir}"' EXIT

for _ in $(seq 1 50); do
    curl -s -o /dev/null "${base}/" && break
    sleep 0.1
done

fail() {
    echo "FAIL: $*" >&2
    echo "--- PHP errors" >&2
    cat "${php_errors}" >&2 2>/dev/null || true
    exit 1
}

status_of() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
csrf_from() { sed -n 's/.*name="csrf_token" value="\([0-9a-f]*\)".*/\1/p' | head -n 1; }

# Public site
[ "$(status_of "${base}/")" = 200 ] || fail "home page is not 200"
curl -s "${base}/" | grep -q 'Welcome to AtomCMS' || fail "home page content missing"
curl -s "${base}/" | grep -q 'href="?page=about">About</a>' || fail "navigation missing"
curl -s "${base}/?page=contact" | grep -q '<p>Plain-text bodies' || fail "plain-text body not wrapped"
[ "$(status_of "${base}/?page=missing")" = 404 ] || fail "unknown page is not 404"
[ "$(status_of "${base}/?page=%27%20OR%20%271%27%3D%271")" = 404 ] || fail "SQL injection in slug matched a page"

# Admin requires a login and must not render anything before redirecting
[ "$(status_of "${base}/admin/index.php")" = 302 ] || fail "admin is reachable without login"
if curl -s "${base}/admin/index.php" | grep -q 'Admin dashboard'; then
    fail "admin dashboard rendered without login"
fi

# Wrong password and SQL injection in the login form are rejected
token="$(curl -s -c "${jar}" -b "${jar}" "${base}/admin/login.php" | csrf_from)"
[ -n "${token}" ] || fail "login form has no CSRF token"
curl -s -c "${jar}" -b "${jar}" --data-urlencode "email=${ADMIN_EMAIL}' -- " \
    --data-urlencode "password=x' OR '1'='1" --data-urlencode "csrf_token=${token}" \
    "${base}/admin/login.php" | grep -q 'Invalid email or password' || fail "bad login not rejected"

# Log in
code="$(status_of -c "${jar}" -b "${jar}" --data-urlencode "email=${ADMIN_EMAIL}" \
    --data-urlencode "password=${ADMIN_PASSWORD}" --data-urlencode "csrf_token=${token}" \
    "${base}/admin/login.php")"
[ "${code}" = 302 ] || fail "login returned ${code}"

dashboard="$(curl -s -c "${jar}" -b "${jar}" "${base}/admin/index.php")"
grep -q 'Admin dashboard' <<<"${dashboard}" || fail "dashboard not shown after login"
grep -q 'Admin User' <<<"${dashboard}" || fail "signed-in user name missing"
token="$(csrf_from <<<"${dashboard}")"
[ -n "${token}" ] || fail "page form has no CSRF token"

# Saving without the CSRF token is refused
curl -s -b "${jar}" --data-urlencode 'title=Forged' --data-urlencode 'slug=forged' \
    "${base}/admin/index.php?id=" | grep -q 'form expired' || fail "page saved without CSRF token"

# Add a page, then check it is escaped on the public site
curl -s -b "${jar}" \
    --data-urlencode 'title=Smoke test' --data-urlencode 'user_id=1' --data-urlencode 'slug=smoke-test' \
    --data-urlencode 'label=Smoke <b>label</b>' --data-urlencode 'header=Smoke <b>header</b>' \
    --data-urlencode 'body=<p>Smoke body</p>' --data-urlencode 'id=' --data-urlencode "csrf_token=${token}" \
    "${base}/admin/index.php?id=" | grep -q 'Page was added!' || fail "page not added"
page="$(curl -s "${base}/?page=smoke-test")"
grep -q '<h1>Smoke &lt;b&gt;header&lt;/b&gt;</h1>' <<<"${page}" || fail "header not escaped"
grep -q 'Smoke &lt;b&gt;label&lt;/b&gt;</a>' <<<"${page}" || fail "nav label not escaped"
grep -q '<p>Smoke body</p>' <<<"${page}" || fail "body not rendered"

# Edit the page
curl -s -b "${jar}" \
    --data-urlencode 'title=Smoke test edited' --data-urlencode 'user_id=1' --data-urlencode 'slug=smoke-test' \
    --data-urlencode 'label=Smoke' --data-urlencode 'header=Edited header' \
    --data-urlencode 'body=<p>Smoke body</p>' --data-urlencode 'id=4' --data-urlencode "csrf_token=${token}" \
    "${base}/admin/index.php?id=4" | grep -q 'Page was updated!' || fail "page not updated"
curl -s "${base}/?page=smoke-test" | grep -q '<h1>Edited header</h1>' || fail "edit not visible"

# Log out
[ "$(status_of -c "${jar}" -b "${jar}" "${base}/admin/logout.php")" = 302 ] || fail "logout did not redirect"
[ "$(status_of -b "${jar}" "${base}/admin/index.php")" = 302 ] || fail "still signed in after logout"

if [ -s "${php_errors}" ]; then
    fail "PHP reported errors"
fi

echo "Smoke test passed (${DB_DRIVER})."
