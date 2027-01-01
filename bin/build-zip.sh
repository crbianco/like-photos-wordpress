#!/usr/bin/env bash
#
# Builds dist/like-photos.zip: a clean copy of the plugin that can be uploaded
# in WordPress under Plugins > Add New > Upload Plugin.
#
# Usage:  npm run zip        (or: bash bin/build-zip.sh)
# Needs:  php, node + npm, zip
#
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SLUG="like-photos"
DIST="$ROOT/dist"
STAGE="$DIST/$SLUG"

cd "$ROOT"

echo "==> Checking that the version is the same everywhere"
HEADER_VERSION="$(sed -n 's/^ \* Version:[[:space:]]*//p' like-photos.php | tr -d '[:space:]')"
CONST_VERSION="$(sed -n "s/^define( 'LKPH_VERSION', '\(.*\)' );/\1/p" like-photos.php)"
README_VERSION="$(sed -n 's/^Stable tag:[[:space:]]*//p' readme.txt | tr -d '[:space:]')"

if [ -z "$HEADER_VERSION" ] || [ "$HEADER_VERSION" != "$CONST_VERSION" ] || [ "$HEADER_VERSION" != "$README_VERSION" ]; then
	echo "Version mismatch: header=$HEADER_VERSION constant=$CONST_VERSION readme=$README_VERSION"
	exit 1
fi
echo "    $HEADER_VERSION"

echo "==> PHP lint"
bash bin/lint-php.sh

echo "==> Building the block editor script"
if [ ! -d node_modules ]; then
	npm ci --no-audit --no-fund
fi
npm run build --silent

for required in build/index.js build/index.asset.php build/galleries/block.json build/gallery/block.json; do
	if [ ! -f "$required" ]; then
		echo "Missing $required after the build."
		exit 1
	fi
done

# The plugin supports WordPress 6.0, which does not have this script.
if grep -q "react-jsx-runtime" build/index.asset.php; then
	echo "build/index.asset.php depends on react-jsx-runtime. Do not use JSX in src/."
	exit 1
fi

echo "==> Copying plugin files"
rm -rf "$DIST"
mkdir -p "$STAGE"

# Only what the plugin needs at run time, plus the block source for review.
for item in like-photos.php uninstall.php readme.txt LICENSE includes assets build src languages; do
	if [ ! -e "$item" ]; then
		echo "Missing $item"
		exit 1
	fi
	cp -R "$item" "$STAGE/"
done

find "$STAGE" \( -name '.DS_Store' -o -name '*.map' -o -name '.gitkeep' -o -name 'Thumbs.db' \) -delete

echo "==> Zipping"
( cd "$DIST" && zip -rqX "$SLUG.zip" "$SLUG" )

echo "==> Checking the zip"
if unzip -Z1 "$DIST/$SLUG.zip" | grep -Eq '(^|/)(node_modules|docs|bin|tests|\.git|\.github|package(-lock)?\.json|composer\.(json|lock)|phpcs\.xml(\.dist)?|\.[^/]+)(/|$)'; then
	echo "The zip contains development files:"
	unzip -Z1 "$DIST/$SLUG.zip" | grep -E '(^|/)(node_modules|docs|bin|tests|\.git|\.github|package(-lock)?\.json|composer\.(json|lock)|phpcs\.xml(\.dist)?|\.[^/]+)(/|$)'
	exit 1
fi

if ! unzip -Z1 "$DIST/$SLUG.zip" | grep -qx "$SLUG/like-photos.php"; then
	echo "The zip does not have $SLUG/like-photos.php at its root."
	exit 1
fi

FILES="$(unzip -Z1 "$DIST/$SLUG.zip" | grep -vc '/$')"
SIZE="$(du -h "$DIST/$SLUG.zip" | cut -f1)"

echo
echo "Done: dist/$SLUG.zip ($FILES files, $SIZE, version $HEADER_VERSION)"
