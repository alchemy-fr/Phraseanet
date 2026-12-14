#!/usr/bin/env bash
# Loads the data the Cypress suite needs into a running stack (fresh install), so that
# no spec fails, is skipped or passes without checking anything for lack of data:
#
#   - images, a video, an audio file and a PDF from tests/files (selection, actions,
#     baskets, stories, Lightbox, Video.js / pdf.js players, video editor);
#   - a file forced into quarantine (quarantine detail and thumbnail);
#   - an empty thesaurus on the databox (§4 Thésaurus specs that create terms).
#
# Then waits until the workers have built the sub-definitions and indexed the records.
#
#   tests/cypress/scripts/seed.sh                 # from the repository root
#   COMPOSE="docker compose --env-file .env --env-file env.local" tests/cypress/scripts/seed.sh
#
# Variables: COMPOSE (command used to reach the stack), SEED_BASE_ID (target collection,
# default: the first one), SEED_TIMEOUT (seconds to wait for the workers, default 600).
# Run it once per install: each run adds the files again.
set -euo pipefail

cd "$(dirname "$0")/../../.."
SCRIPT_DIR=tests/cypress/scripts

COMPOSE=${COMPOSE:-docker compose}
SEED_TIMEOUT=${SEED_TIMEOUT:-600}

# Files of tests/files, present in the image under /var/alchemy/Phraseanet/tests/files.
RECORD_FILES=(test001.jpg cestlafete.jpg p4logo.jpg iphone_pic.jpg extractfile.jpg 14082008057.mp4 audio.wav HelloWorld.pdf)
QUARANTINE_FILE=logocoll.gif

app_exec() { $COMPOSE exec -T -u app phraseanet "$@"; }
seed_php() { app_exec php -d memory_limit=-1 -- "$@" < "$SCRIPT_DIR/seed.php"; }

base_id=${SEED_BASE_ID:-$(seed_php base)}
echo "Seeding collection base_id=$base_id"

for file in "${RECORD_FILES[@]}"; do
  app_exec bin/console records:add --yes --force=record "$base_id" "tests/files/$file"
done
app_exec bin/console records:add --yes --force=quarantine "$base_id" "tests/files/$QUARANTINE_FILE"

seed_php thesaurus "$base_id"

echo "Waiting for sub-definitions and indexing (max ${SEED_TIMEOUT}s)"
deadline=$((SECONDS + SEED_TIMEOUT))
while :; do
  status=$(seed_php status "$base_id")
  [ "$status" = ready ] && break
  if [ "$SECONDS" -ge "$deadline" ]; then
    echo "Timeout, still missing: $status" >&2
    exit 1
  fi
  sleep 10
done
echo "Seed done"
