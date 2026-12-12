#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
base=${MARIADB_BASE:-/usr}
work=$(mktemp -d /tmp/campus-install.XXXXXXXX)
trap 'rm -rf -- "$work"' EXIT
"$base/bin/mariadb-install-db" --no-defaults --basedir="$base" --datadir="$work/data" --skip-test-db > "$work/install.log" 2>&1 || { tail "$work/install.log"; exit 1; }
bash deploy/campus-install --sql > "$work/install.sql"
{
    echo "FLUSH PRIVILEGES;"
    cat "$work/install.sql"
    echo "INSERT INTO TutorRates VALUES ('fixture','mock','test',1,2,20,'2020-01-01','2100-01-01');"
    echo "UPDATE Schools SET name='Conservar' WHERE id=1000;"
    cat "$work/install.sql"
    cat <<'SQL'
CREATE TABLE InstallAssertions (ok INT NOT NULL CHECK (ok=1));
INSERT INTO InstallAssertions SELECT COUNT(*)=1 FROM Schools WHERE id=1000 AND name='Conservar';
INSERT INTO InstallAssertions SELECT COUNT(*)=10 FROM information_schema.TABLES WHERE TABLE_SCHEMA='vidaplena' AND TABLE_NAME LIKE 'Tutor%' AND ENGINE='InnoDB';
INSERT INTO InstallAssertions SELECT COUNT(*)=0 FROM TutorEnrollments;
INSERT INTO InstallAssertions SELECT COUNT(*)=1 FROM TutorRates WHERE rate_id='fixture' AND usd_mxn=20;
INSERT INTO InstallAssertions SELECT COUNT(*)=1 FROM mysql.user WHERE User='campusphp' AND Host='localhost' AND Create_priv='N' AND Drop_priv='N';
SQL
} > "$work/double.sql"
"$base/sbin/mariadbd" --no-defaults --bootstrap --skip-networking --basedir="$base" --datadir="$work/data" \
    --sql-mode=STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION < "$work/double.sql" > "$work/log" 2>&1 || { tail -16 "$work/log"; exit 1; }
echo 'OK instalación doble y datos conservados'
