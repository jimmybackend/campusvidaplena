#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
work=$(mktemp -d ./tests/fixture.XXXXXXXX)
trap 'rm -rf -- "$work"' EXIT
php_cli() {
    if [[ -n ${PHP_WASM_CLI:-} ]]; then node "$PHP_WASM_CLI" "$@"; else php "$@"; fi
}
python3 tests/tutor-fixture.py > "$work/test.pdf"
sha256sum "$work/test.pdf" > "$work/source.sha"
python3 scripts/tutor-extract.py < "$work/test.pdf" > "$work/doc.json"
python3 scripts/tutor-extract.py --ocr < "$work/test.pdf" > "$work/text-only.json"
cmp "$work/doc.json" "$work/text-only.json"
sha256sum --check "$work/source.sha"
if printf 'invalid' | python3 scripts/tutor-extract.py > "$work/invalid" 2>/dev/null; then exit 1; fi
test ! -s "$work/invalid"
php_cli tests/tutor-import.php "$work/doc.json" "$work/test.pdf"
php_cli scripts/test-chat.php
