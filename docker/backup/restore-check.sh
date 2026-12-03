#!/bin/sh
# Proves that the newest backup can be restored (docs/09-deployment.md
# "Backups", docs/decisions.md D29). "A backup you have never restored is a
# hope, not a backup."
#
#   restore-check.sh   (make restore-check, or in the backup container)
#
#   1. restore the newest db-*.dump into a scratch database, restore_check
#      (never the live one), stopping at the first error
#   2. check that the restored data obeys the same rules the app enforces:
#      every wallet equals its ledger, every departure's counter equals its
#      held and confirmed spots, no departure over capacity
#   3. list the newest uploads archive completely (a corrupt .tar.gz fails)
#   4. print row counts, to compare with the live database by eye
#   5. drop the scratch database, also when a step failed
#
# Exit code 0 only if every step passed.
set -eu

: "${POSTGRES_DB:?}" "${POSTGRES_USER:?}" "${POSTGRES_PASSWORD:?}"
export PGHOST="${PGHOST:-db}" PGUSER="$POSTGRES_USER" PGPASSWORD="$POSTGRES_PASSWORD"

DIR=/backups
SCRATCH=restore_check

dump=$(ls -1 "$DIR"/db-*.dump 2>/dev/null | sort | tail -n 1)
files=$(ls -1 "$DIR"/uploads-*.tar.gz 2>/dev/null | sort | tail -n 1)
if [ -z "$dump" ] || [ -z "$files" ]; then
    echo "No backup found in $DIR."
    exit 1
fi
echo "Newest backup: $(basename "$dump"), $(basename "$files") (last success: $(cat "$DIR/LAST_SUCCESS" 2>/dev/null || echo unknown))"

psql_admin() { psql -d "$POSTGRES_DB" -v ON_ERROR_STOP=1 -q "$@"; }
cleanup() { psql_admin -c "DROP DATABASE IF EXISTS $SCRATCH WITH (FORCE)" >/dev/null 2>&1 || true; }
trap cleanup EXIT

cleanup
psql_admin -c "CREATE DATABASE $SCRATCH"

echo "Restoring into $SCRATCH..."
# --no-owner: the scratch database belongs to whoever runs the check.
# --exit-on-error: a half-restored database must not count as a success.
pg_restore --no-owner --exit-on-error -d "$SCRATCH" "$dump"

echo "Checking the restored data..."
problems=$(psql -d "$SCRATCH" -v ON_ERROR_STOP=1 -Atq <<'SQL'
select 'no migrations table rows: not a database of this app'
 where (select count(*) from migrations) = 0
union all
select 'wallet ' || w.id || ': balance ' || w.balance_cents || ', ledger ' ||
       coalesce(sum(case t.type when 'credit' then t.amount_cents else -t.amount_cents end), 0)
  from wallets w left join wallet_transactions t on t.wallet_id = w.id
 group by w.id, w.balance_cents
having w.balance_cents <> coalesce(sum(case t.type when 'credit' then t.amount_cents else -t.amount_cents end), 0)
union all
select 'departure ' || d.id || ': counter ' || d.booked_spots || ', held + confirmed spots ' || coalesce(sum(b.spots), 0)
  from departures d left join bookings b on b.departure_id = d.id and b.status in ('pending', 'confirmed')
 group by d.id, d.booked_spots
having d.booked_spots <> coalesce(sum(b.spots), 0)
union all
select 'departure ' || id || ' over capacity' from departures where booked_spots > capacity;
SQL
)
if [ -n "$problems" ]; then
    echo "RESTORED DATA IS INCONSISTENT:"
    echo "$problems"
    exit 1
fi

echo "Checking the uploads archive..."
count=$(tar -tzf "$files" | wc -l)

echo ""
echo "Row counts in the restored backup (compare with the live database):"
psql -d "$SCRATCH" -At -F '  ' -c "
    select 'users', count(*) from users union all
    select 'tours', count(*) from tours union all
    select 'departures', count(*) from departures union all
    select 'bookings', count(*) from bookings union all
    select 'wallet_transactions', count(*) from wallet_transactions union all
    select 'audit_events', count(*) from audit_events"
echo "uploads archive entries  $count"
echo ""
echo "Restore check passed."
