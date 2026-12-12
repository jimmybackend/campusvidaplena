#!/usr/bin/env bash
# Servidor desechable solo por socket privado. Nunca acepta un DSN externo.
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
[[ $EUID != 0 ]] || { echo "Usa una cuenta local sin privilegios"; exit 1; }
base=${MARIADB_BASE:-/usr}
work=$(mktemp -d /tmp/tutor-db.XXXXXXXX)
cleanup() {
    if [[ -n ${pid:-} ]]; then
        kill "$pid" 2>/dev/null || true
        wait "$pid" || true
    fi
    rm -rf -- "$work"
}
trap cleanup EXIT
"$base/bin/mariadb-install-db" --no-defaults --basedir="$base" --datadir="$work/data" \
    --auth-root-authentication-method=socket --auth-root-socket-user="$(id -un)" \
    --skip-test-db > "$work/install.log" 2>&1 || { tail "$work/install.log"; exit 1; }
if [[ ${1:-} == --bootstrap ]]; then
    {
        cat <<'SQL'
CREATE DATABASE tutor_test CHARACTER SET utf8mb4;
USE tutor_test;
SET NAMES utf8mb4;
CREATE TABLE CourseSubjects(id INT PRIMARY KEY) ENGINE=InnoDB;
CREATE TABLE Users(id INT PRIMARY KEY) ENGINE=InnoDB;
CREATE TABLE CourseContents(id INT PRIMARY KEY,course_id INT) ENGINE=InnoDB;
CREATE TABLE ContentResources(id INT PRIMARY KEY,content_id INT) ENGINE=InnoDB;
INSERT INTO Users VALUES(9);
INSERT INTO CourseSubjects VALUES(2);
INSERT INTO CourseContents VALUES(12,2);
INSERT INTO ContentResources VALUES(7,12);
SQL
        cat database/tutor-00{1,2}.sql database/tutor-00{1,2}.sql tests/tutor-bootstrap.sql
    } > "$work/check.sql"
    "$base/sbin/mariadbd" --no-defaults --bootstrap --skip-networking --basedir="$base" \
        --datadir="$work/data" --innodb-buffer-pool-size=32M --sql-mode=STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION \
        < "$work/check.sql" > "$work/bootstrap.log" 2>&1 || { tail -20 "$work/bootstrap.log"; exit 1; }
    "$base/sbin/mariadbd" --no-defaults --version
    echo "OK DDL doble y comprobaciones SQL"
    exit 0
fi
"$base/sbin/mariadbd" --no-defaults --basedir="$base" --datadir="$work/data" \
    --socket="$work/db.sock" --pid-file="$work/db.pid" --skip-networking --skip-log-bin \
    --default-time-zone=+00:00 --character-set-server=utf8mb4 --innodb-buffer-pool-size=32M \
    --sql-mode=STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION > "$work/server.log" 2>&1 &
pid=$!
client=("$base/bin/mariadb" --no-defaults --protocol=socket --socket="$work/db.sock" -u "$(id -un)")
for _ in {1..100}; do
    if "${client[@]}" -e 'SELECT VERSION()' 2>/dev/null; then break; fi
    kill -0 "$pid" || { tail "$work/server.log"; exit 1; }
    sleep 0.1
done
"${client[@]}" -e 'CREATE DATABASE tutor_test CHARACTER SET utf8mb4'
python3 tests/tutor-fixture.py > "$work/test.pdf"
python3 scripts/tutor-extract.py < "$work/test.pdf" > "$work/doc.json"
php tests/tutor-import.php "$work/doc.json" "$work/test.pdf" "$work/db.sock" "$(id -un)"
