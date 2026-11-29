#!/bin/sh
# Builds the throwaway showcase database the README screenshots are taken on.
#
#   sh tools/readme-shots/showcase.sh        (or: make showcase)
#
# Steps:
#   1. delete the image files the previous showcase uploaded (they live in the
#      shared storage/app/public folder, next to your own uploads)
#   2. drop and re-create lebanon_tourism_showcase (never your dev database)
#   3. point php + queue at it (compose.showcase.yaml); php migrates on start
#   4. seed: CatalogSeeder + DemoSeeder (the README's demo accounts keep
#      working), then ShowcaseSeeder
#
# Afterwards the app on http://localhost:5173 shows the showcase data until
# `make showcase-off` puts php + queue back on your own database.
set -eu
cd "$(dirname "$0")/../.."

DB=lebanon_tourism_showcase
DC="docker compose"
SHOW="$DC -f compose.yaml -f tools/readme-shots/compose.showcase.yaml"
PSQL="$DC exec -T db psql -U lebanon_tourism -d lebanon_tourism -v ON_ERROR_STOP=1 -q"

if $DC exec -T db psql -U lebanon_tourism -d $DB -Atc 'select 1' >/dev/null 2>&1; then
    echo "Removing the previous showcase's uploaded images..."
    # Only paths recorded in the showcase database: your own uploads are untouched.
    # (Silent when a previous run stopped before the tables existed.)
    $DC exec -T db psql -U lebanon_tourism -d $DB -At 2>/dev/null \
        -c "select image_path from tours where image_path is not null union all select path from review_photos" \
        | $DC exec -T php sh -c 'cd storage/app/public && xargs -r rm -f --'
fi

echo "Re-creating database $DB..."
$PSQL -c "DROP DATABASE IF EXISTS $DB WITH (FORCE)"
$PSQL -c "CREATE DATABASE $DB"

echo "Pointing php and queue at $DB (they migrate on start)..."
# --force-recreate: on a second run the containers already have this
# configuration, so a plain `up` would keep them, and nothing would migrate
# the database that was just re-created.
$SHOW up -d --force-recreate php queue
# nginx resolved the old php container's IP at start-up: without a restart
# every request answers 502 (AGENTS.md §14).
$DC restart nginx
# Wait until the entrypoint's migrations are complete, not merely started.
until status=$($SHOW exec -T php php artisan migrate:status 2>/dev/null) && ! echo "$status" | grep -q Pending; do sleep 3; done

$SHOW exec -T php php artisan db:seed --force
$SHOW exec -T php php artisan db:seed --class=ShowcaseSeeder --force

echo ""
echo "Showcase data ready on http://localhost:5173. Back to your own data: make showcase-off"
