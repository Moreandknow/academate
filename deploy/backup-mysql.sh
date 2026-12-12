#!/usr/bin/env bash
set -euo pipefail

PATH="/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin:${PATH:-}"

DEPLOY_DIR="${DEPLOY_DIR:-/opt/academate}"
COMPOSE_FILE="${COMPOSE_FILE:-${DEPLOY_DIR}/docker-compose.prod.yml}"
BACKUP_DIR="${BACKUP_DIR:-${DEPLOY_DIR}/backups}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"

mkdir -p "$BACKUP_DIR"

TIMESTAMP="$(date -u +%Y%m%dT%H%M%SZ)"
BACKUP_FILE="${BACKUP_DIR}/academate-${TIMESTAMP}.sql.gz"
TMP_FILE="${BACKUP_FILE}.tmp"

cleanup() {
    rm -f "$TMP_FILE"
}
trap cleanup EXIT

docker compose -f "$COMPOSE_FILE" exec -T mysql sh -c \
    'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump -uroot --single-transaction --routines --triggers --events --no-tablespaces "$MYSQL_DATABASE"' \
    | gzip -c > "$TMP_FILE"

if [ ! -s "$TMP_FILE" ]; then
    echo "Backup failed: generated dump is empty." >&2
    exit 1
fi

mv "$TMP_FILE" "$BACKUP_FILE"
find "$BACKUP_DIR" -maxdepth 1 -type f -name 'academate-*.sql.gz' -mtime +"$RETENTION_DAYS" -delete

echo "Backup completed: ${BACKUP_FILE}"
