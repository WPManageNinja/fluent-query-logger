#!/usr/bin/env bash
# Checks on a local site that queries are logged, once for each Query Monitor version you name.
# It replaces the site's Query Monitor, its logs and its settings, so use a disposable site.
#
#   tests/smoke.sh ~/sites/fqllab 3.20.4 4.2.0      (default: the installed version)
#
# The site needs an http address, this plugin active, and an administrator "admin" with the password "admin".
# The script starts its own PHP server: Valet on macOS may serve ~/sites for a folder that is really ~/Sites,
# and then Query Monitor before 4.1 loads its files twice and stops with a fatal error.

site=$(php -r 'echo realpath($argv[1]);' "${1:?Usage: tests/smoke.sh /path/to/site [Query Monitor version ...]}")
shift

run() { wp --path="$site" "$@" 2>/dev/null; }
get() { curl -s --connect-to "::127.0.0.1:$port" -o /dev/null "$@"; }
query() { run db query "$1" --skip-column-names; }

url=$(run option get home)
table=$(run db prefix)fql_logs
jar=$(mktemp)
port=${PORT:-8896}
failed=0
server=
trap 'rm -f "$jar"; kill $server 2>/dev/null' EXIT

check() { # name, expected, actual
    if [ "$2" == "$3" ]; then echo "  ok    $1"; else echo "  FAIL  $1: expected $2, got $3"; failed=1; fi
}

for version in "${@:-$(run plugin get query-monitor --field=version)}"; do
    echo "Query Monitor $version"
    run plugin install query-monitor --version="$version" --force --activate > /dev/null
    check 'installed version' "$version" "$(run plugin get query-monitor --field=version)"
    run option update _fql_settings '{"active":"yes","modules":["core"]}' --format=json > /dev/null
    query "TRUNCATE TABLE $table"

    # A new server for each version, so no old file stays in OPcache.
    kill $server 2>/dev/null; wait $server 2>/dev/null
    php -S "127.0.0.1:$port" -t "$site" > /dev/null 2>&1 &
    server=$!
    sleep 1

    rm -f "$jar"
    get -c "$jar" -b 'wordpress_test_cookie=WP%20Cookie%20check' -d 'log=admin&pwd=admin&testcookie=1' "$url/wp-login.php"
    check 'login' 1 "$(grep -c wordpress_logged_in "$jar")"
    query "TRUNCATE TABLE $table"
    search="fqlsmoke$RANDOM"

    get "$url/?s=$search"
    check 'a visitor is not logged' 0 "$(query "SELECT COUNT(*) FROM $table")"

    check 'the page works' 200 "$(get -b "$jar" -w '%{http_code}' "$url/?s=$search")"
    get -b "$jar" "$url/?s=$search"
    check 'the search is logged once, with two calls' '1 2' "$(query "SELECT CONCAT(COUNT(*), ' ', SUM(total_counter)) FROM $table WHERE \`sql\` LIKE '%$search%'")"
    check 'caller and type' 'WP_Query->get_posts() SELECT core' "$(query "SELECT CONCAT(caller, ' ', type, ' ', context) FROM $table WHERE \`sql\` LIKE '%$search%'")"
    check 'every row has a backtrace' 0 "$(query "SELECT COUNT(*) FROM $table WHERE COALESCE(trace, '') = ''")"

    run option get home > /dev/null
    check 'WP-CLI works with logging on' 0 $?
done

exit $failed
