#!/usr/bin/env bash
#
# Refreshes the translation files after interface text has changed.
#
#   1. languages/like-photos.pot       template with all English strings
#   2. languages/like-photos-uk.po     gets the new strings (translate them by hand)
#   3. languages/like-photos-uk.mo     compiled translation for PHP
#   4. languages/like-photos-uk-lkph-blocks.json   translation for the block editor script
#
# Needs WP-CLI (https://wp-cli.org). Set WP_CLI if the command is not called "wp".
# Run "npm run build" first, so build/index.js is up to date.
#
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

WP_CLI="${WP_CLI:-wp}"

$WP_CLI i18n make-pot . languages/like-photos.pot \
	--slug=like-photos --domain=like-photos \
	--exclude=node_modules,vendor,dist,docs,bin \
	--headers='{"Report-Msgid-Bugs-To":"https://wordpress.org/support/plugin/like-photos/","Last-Translator":"","Language-Team":""}'

$WP_CLI i18n update-po languages/like-photos.pot languages/

UNTRANSLATED="$(grep -c '^msgstr ""$' languages/like-photos-uk.po || true)"
# The file header has one empty msgstr of its own.
if [ "$UNTRANSLATED" -gt 1 ]; then
	echo "languages/like-photos-uk.po has $((UNTRANSLATED - 1)) untranslated string(s). Translate them and run this script again."
fi

$WP_CLI i18n make-mo languages/

# The block editor script is registered with the handle "lkph-blocks",
# and WordPress looks for <domain>-<locale>-<handle>.json first.
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
HASH="$(printf '%s' 'build/index.js' | md5sum | cut -d' ' -f1)"

for po in languages/like-photos-*.po; do
	locale="$(basename "$po" .po)"
	locale="${locale#like-photos-}"
	$WP_CLI i18n make-json "$po" "$TMP"
	if [ -f "$TMP/like-photos-$locale-$HASH.json" ]; then
		cp "$TMP/like-photos-$locale-$HASH.json" "languages/like-photos-$locale-lkph-blocks.json"
	fi
done

echo "Translations refreshed."
