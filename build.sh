#!/usr/bin/env bash
# CaptchaLa — TYPO3 extension build script.
#
# Produces plugins/typo3/release/typo3-<version>.zip in the TER layout (the
# extension files at the ZIP root), with the PHP SDK bundled in vendor/ for
# classic (non-Composer) installations; ext_localconf.php loads it when the
# SDK is not already autoloaded. Composer installations use
# `composer require captchala/typo3` instead.
#
# The SDK comes from Packagist, or from a local checkout when
# CAPTCHALA_SDK_PATH is set (composer path repository, for pre-release
# builds). The build refuses a captchala-php older than 1.2.8.
# Use Composer 2.2 or newer.
#
#   ./build.sh
#   CAPTCHALA_SDK_PATH=/path/to/captchala-php ./build.sh

set -euo pipefail

HERE="$(cd "$(dirname "$0")" && pwd)"
VERSION="${VERSION:-$(cat "$HERE/VERSION" 2>/dev/null || cat "$HERE/../VERSION")}"
OUT_DIR="$HERE/release"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT
PKG="$STAGE/captchala"
DEPS="$STAGE/deps"

echo "==> building TYPO3 extension v$VERSION"
rm -rf "$OUT_DIR"
mkdir -p "$OUT_DIR" "$PKG" "$DEPS"
for path in ext_emconf.php ext_localconf.php ext_tables.php ext_conf_template.txt composer.json README.md Classes Configuration Resources; do
    cp -R "$HERE/$path" "$PKG/"
done

# Vendor only the SDK (TYPO3 itself is provided by the installation).
(
    cd "$DEPS"
    echo '{"require":{"captchala/captchala-php":"^1.2.8"},"config":{"optimize-autoloader":true}}' > composer.json
    if [[ -n "${CAPTCHALA_SDK_PATH:-}" ]]; then
        composer config repositories.captchala-sdk \
            "{\"type\":\"path\",\"url\":\"${CAPTCHALA_SDK_PATH}\",\"options\":{\"symlink\":false,\"versions\":{\"captchala/captchala-php\":\"1.2.9\"}}}"
    fi
    composer update --no-dev --no-interaction --no-progress --no-scripts --optimize-autoloader
)
VENDOR="$DEPS/vendor"
# Require captchala/captchala-php 1.2.8 or newer in the bundled vendor/.
SDK_VERSION="$(php -r '$i = require $argv[1]; echo ltrim($i["versions"]["captchala/captchala-php"]["pretty_version"] ?? "", "v");' "$VENDOR/composer/installed.php")"
if ! php -r 'exit(version_compare($argv[1], "1.2.8", ">=") ? 0 : 1);' "$SDK_VERSION"; then
    echo "bundled captchala-php (${SDK_VERSION:-unknown}) is older than 1.2.8; aborting" >&2
    exit 1
fi
if ! grep -q "'type' =>" "$VENDOR/composer/installed.php"; then
    echo "vendor/composer/installed.php has no package type; build with Composer 2.2 or newer" >&2
    exit 1
fi
rm -f "$VENDOR/composer/installed.json"
# A local SDK checkout (CAPTCHALA_SDK_PATH) is mirrored whole: keep only the library.
rm -rf "$VENDOR/captchala/captchala-php/vendor" "$VENDOR/captchala/captchala-php/tests" "$VENDOR"/captchala/captchala-php/README*.md "$VENDOR"/captchala/captchala-php/CHANGELOG*.md
find "$VENDOR" -mindepth 3 -maxdepth 3 \
    \( -name tests -o -name phpunit.xml -o -name phpunit.xml.dist -o -name composer.lock \) \
    -exec rm -rf {} +
cp -R "$VENDOR" "$PKG/vendor"
find "$PKG" -name '.*' -not -name '.' -prune -exec rm -rf {} +

( cd "$PKG" && zip -qr "$OUT_DIR/typo3-${VERSION}.zip" . )
echo "==> wrote $OUT_DIR/typo3-${VERSION}.zip"
ls -lh "$OUT_DIR/typo3-${VERSION}.zip"
