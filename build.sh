#!/usr/bin/env bash
# Builds builds/fluent-query-logger.zip for a release: checks the versions, builds the admin app, packs the files a site needs.
set -euo pipefail
cd "$(dirname "$0")"

slug=fluent-query-logger
fail() { echo "Build failed: $1" >&2; exit 1; }

header=$(sed -n 's/^Version: *//p' $slug.php)
[ -n "$header" ] || fail "no Version in the header of $slug.php"
constant=$(sed -n "s/^define('FLUENT_QUERY_LOGGER_VERSION', '\(.*\)');/\1/p" $slug.php)
readme=$(sed -n 's/^Stable tag: *//p' readme.txt)
package=$(sed -n 's/^ *"version": "\(.*\)",/\1/p' package.json)

for version in "$constant" "$readme" "$package"; do
    [ "$version" == "$header" ] || fail "versions differ: header $header, constant $constant, readme.txt $readme, package.json $package"
done
grep -q "^= $header" readme.txt || fail "readme.txt has no changelog entry for $header"

for file in $slug.php uninstall.php $(find app -name '*.php'); do
    php -l "$file" > /dev/null || fail "syntax error in $file"
done

npm run production

rm -rf builds
mkdir -p builds/$slug
cp -R app assets language $slug.php index.php uninstall.php readme.txt builds/$slug/
(cd builds && zip -rqX $slug.zip $slug -x '*.DS_Store')
rm -rf builds/$slug

echo "builds/$slug.zip is ready, version $header."
