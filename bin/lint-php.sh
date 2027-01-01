#!/usr/bin/env bash
# Checks every PHP file of the plugin for syntax errors.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

PHP_BIN="${PHP_BIN:-php}"
failed=0

while IFS= read -r -d '' file; do
	if ! output="$("$PHP_BIN" -l "$file" 2>&1)"; then
		echo "$output"
		failed=1
	fi
done < <(find . -name '*.php' -not -path './node_modules/*' -not -path './vendor/*' -not -path './dist/*' -print0)

if [ "$failed" -ne 0 ]; then
	echo "PHP lint failed."
	exit 1
fi

echo "PHP lint passed ($("$PHP_BIN" -r 'echo PHP_VERSION;'))."
