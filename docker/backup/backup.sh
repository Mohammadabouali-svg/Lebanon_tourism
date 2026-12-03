#!/bin/sh
# Nightly backup of everything that cannot be rebuilt from git
# (docs/09-deployment.md "Backups", docs/decisions.md D29):
#
#   - the database:   pg_dump custom format (compressed, restorable table by table)
#   - the uploads:    tour images and review photos, as a .tar.gz
#
# Runs in the `backup` container of compose.prod.yaml:
#
#   backup.sh          wait for BACKUP_TIME (UTC) every day, then back up
#   backup.sh --once   back up now and exit (make backup-now)
#
# A backup is written under a temporary name and renamed only when complete,
# so a crash half-way never leaves a file that looks like a good backup.
# LAST_SUCCESS is updated only after BOTH files are complete; monitor:check
# alerts when it gets old, so a backup that silently stopped is noticed.
#
# Not here, on purpose: APP_KEY (it lives in your secret store, not on this
# server) and the copy off the server (see docs/09: a backup on the same disk
# dies with the disk).
set -eu

: "${POSTGRES_DB:?}" "${POSTGRES_USER:?}" "${POSTGRES_PASSWORD:?}"
export PGHOST="${PGHOST:-db}" PGUSER="$POSTGRES_USER" PGPASSWORD="$POSTGRES_PASSWORD"

DIR=/backups
UPLOADS=/uploads
KEEP_DAYS="${BACKUP_KEEP_DAYS:-14}"
AT="${BACKUP_TIME:-02:30}"

log() { echo "$(date -u +%Y-%m-%dT%H:%M:%SZ) backup: $*"; }

run_backup() {
    stamp=$(date -u +%Y%m%d-%H%M%S)
    db="$DIR/db-$stamp.dump"
    files="$DIR/uploads-$stamp.tar.gz"

    log "dumping database $POSTGRES_DB"
    if ! pg_dump -Fc -d "$POSTGRES_DB" -f "$db.partial"; then
        rm -f "$db.partial"
        log "FAILED: pg_dump"
        return 1
    fi
    mv "$db.partial" "$db"

    log "archiving uploads"
    if ! tar -czf "$files.partial" -C "$UPLOADS" .; then
        rm -f "$files.partial"
        log "FAILED: uploads archive"
        return 1
    fi
    mv "$files.partial" "$files"

    date -u +%Y-%m-%dT%H:%M:%SZ > "$DIR/LAST_SUCCESS.partial"
    mv "$DIR/LAST_SUCCESS.partial" "$DIR/LAST_SUCCESS"

    # Delete old backups only AFTER a new one succeeded: a broken backup
    # job never eats the last good copies.
    find "$DIR" -maxdepth 1 \( -name 'db-*.dump' -o -name 'uploads-*.tar.gz' \) -mtime +"$KEEP_DAYS" -delete

    log "done: $(basename "$db") ($(du -h "$db" | cut -f1)), $(basename "$files") ($(du -h "$files" | cut -f1))"
}

if [ "${1:-}" = "--once" ]; then
    run_backup
    exit $?
fi

log "scheduled daily at $AT UTC, keeping $KEEP_DAYS days"
while true; do
    now=$(date -u +%s)
    next=$(date -u -d "today $AT" +%s)
    [ "$next" -le "$now" ] && next=$(date -u -d "tomorrow $AT" +%s)
    sleep $((next - now))
    # A failed night is logged and retried the next night; the container
    # keeps running, and monitor:check reports the stale LAST_SUCCESS.
    run_backup || true
done
