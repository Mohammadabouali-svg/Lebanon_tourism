#!/bin/sh
# Load test of the API on a throwaway database (docs/08-testing.md
# "Load testing", docs/decisions.md D28).
#
#   sh tools/loadtest/loadtest.sh        (or: make loadtest)
#
# Steps:
#   1. drop and re-create lebanon_tourism_load (never your dev database)
#   2. point php + queue at it (compose.loadtest.yaml); php migrates on start
#   3. seed: CatalogSeeder + DemoSeeder (tours to browse), then LoadTestSeeder
#      (the race departure and 10 funded travelers)
#   4. run tools/loadtest/load.js in the official k6 image, on the stack's
#      Docker network, against nginx (the same entry point as production)
#   5. check the database itself: the counter, the bookings and every
#      wallet's ledger must agree, whatever k6 reported
#   6. point php + queue back at your own database, even if a step failed
#
# Exit code: 0 only if k6's thresholds AND the database checks passed.
# Tune with environment variables: BROWSE_VUS (default 20), P95_MS (1500).
set -eu
cd "$(dirname "$0")/../.."

DB=lebanon_tourism_load
K6_IMAGE=grafana/k6:1.0.0
DC="docker compose"
LOAD="$DC -f compose.yaml -f tools/loadtest/compose.loadtest.yaml"
PSQL_ADMIN="$DC exec -T db psql -U lebanon_tourism -d lebanon_tourism -v ON_ERROR_STOP=1 -q"
PSQL_LOAD="$DC exec -T db psql -U lebanon_tourism -d $DB -v ON_ERROR_STOP=1 -Atq"

# Must match LoadTestSeeder's constants.
TRAVELERS=10
ATTEMPTS=3
CAPACITY=15

back_to_dev() {
    echo ""
    echo "Pointing php and queue back at your own database..."
    $DC up -d php queue >/dev/null
    # nginx caches the php container's IP: without a restart, 502 (AGENTS.md §14).
    $DC restart nginx >/dev/null
}
trap back_to_dev EXIT

echo "Re-creating database $DB..."
$PSQL_ADMIN -c "DROP DATABASE IF EXISTS $DB WITH (FORCE)"
$PSQL_ADMIN -c "CREATE DATABASE $DB"

echo "Pointing php and queue at $DB (they migrate on start)..."
$LOAD up -d --force-recreate php queue
$DC restart nginx
until status=$($LOAD exec -T php php artisan migrate:status 2>/dev/null) && ! echo "$status" | grep -q Pending; do sleep 3; done

echo "Seeding..."
$LOAD exec -T php php artisan db:seed --force
$LOAD exec -T php php artisan db:seed --class=LoadTestSeeder --force

DEPARTURE_ID=$($PSQL_LOAD -c "select d.id from departures d join tours t on t.id = d.tour_id where t.title = 'Load test race tour'")
NETWORK=$(docker inspect -f '{{range $name, $_ := .NetworkSettings.Networks}}{{$name}}{{end}}' "$($DC ps -q nginx)")

echo "Running k6 (about 90 seconds; race departure $DEPARTURE_ID)..."
k6_status=0
# The script goes in on stdin (`k6 run -`): no bind mount, so no Windows
# path conversion trouble in Git Bash.
docker run --rm -i --network "$NETWORK" \
    -e BASE_URL=http://nginx -e DEPARTURE_ID="$DEPARTURE_ID" \
    -e TRAVELERS=$TRAVELERS -e ATTEMPTS=$ATTEMPTS -e CAPACITY=$CAPACITY \
    -e BROWSE_VUS="${BROWSE_VUS:-20}" -e P95_MS="${P95_MS:-1500}" \
    $K6_IMAGE run --quiet - < tools/loadtest/load.js || k6_status=$?

echo ""
echo "Checking the database..."
# One row per broken rule; no rows means everything agrees.
problems=$($PSQL_LOAD <<SQL
select 'departure counter is ' || booked_spots || ', expected $CAPACITY'
  from departures where id = $DEPARTURE_ID and booked_spots <> $CAPACITY
union all
select 'confirmed spots are ' || coalesce(sum(spots), 0) || ', counter is ' || max(d.booked_spots)
  from departures d left join bookings b on b.departure_id = d.id and b.status = 'confirmed'
 where d.id = $DEPARTURE_ID
having coalesce(sum(b.spots), 0) <> max(d.booked_spots)
union all
select 'departure is over capacity'
  from departures where booked_spots > capacity
union all
select 'wallet ' || w.id || ': balance ' || w.balance_cents || ' but ledger says ' ||
       coalesce(sum(case t.type when 'credit' then t.amount_cents else -t.amount_cents end), 0)
  from wallets w left join wallet_transactions t on t.wallet_id = w.id
 group by w.id, w.balance_cents
having w.balance_cents <> coalesce(sum(case t.type when 'credit' then t.amount_cents else -t.amount_cents end), 0);
SQL
)

if [ -n "$problems" ]; then
    echo "DATABASE CHECK FAILED:"
    echo "$problems"
    exit 1
fi
echo "Database OK: $CAPACITY spots booked of $CAPACITY, bookings and every wallet ledger agree."

if [ "$k6_status" -ne 0 ]; then
    echo "k6 thresholds FAILED (exit $k6_status): see the summary above."
    exit "$k6_status"
fi
echo "Load test passed."
