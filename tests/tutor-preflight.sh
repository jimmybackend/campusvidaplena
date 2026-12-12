#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
work=$(mktemp -d /tmp/tutor-preflight.XXXXXXXX)
trap 'rm -rf -- "$work"' EXIT
sed -e "s|/var/www/campusvidaplena/app/|$work/|g" -e "s|/etc/campusvidaplena/|$work/|g" \
    -e "s|/opt/campusvidaplena-bedrock/|$work/|g" scripts/tutor-preflight.php > "$work/check.php"
rc=0
php "$work/check.php" > "$work/report" || rc=$?
test "$rc" = 2
grep -q '"database": "unavailable"' "$work/report"
cat > "$work/aws-bedrock.php" <<'PHP'
<?php
echo 'DO_NOT_PRINT';
return ['model_id'=>'amazon.nova-lite-v1:0','secret_access_key'=>'DO_NOT_PRINT'];
PHP
cat > "$work/bootstrap.php" <<'PHP'
<?php
function campusDb(int $timeout) {
    throw new RuntimeException('DO_NOT_PRINT');
}
PHP
rc=0
php "$work/check.php" > "$work/report" 2>&1 || rc=$?
test "$rc" = 2
grep -q '"database": "check_failed"' "$work/report"
grep -q '"model_matches_example": true' "$work/report"
if grep -q DO_NOT_PRINT "$work/report"; then exit 1; fi
echo "OK diagnóstico sin configuración y error sin secretos"
