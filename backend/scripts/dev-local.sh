#!/usr/bin/env bash
# Local-only DCMS development and test runner.
#
# The local database holds REFERENCE data only: roles, permissions, the official
# ONP code lists and the permanent default administrator. It never loads demo
# users, demo units or sample documents unless you ask for them.
#
#   bash backend/scripts/dev-local.sh                  # prepare and serve 127.0.0.1:8000
#   bash backend/scripts/dev-local.sh --prepare-only   # reference data only, then exit
#   bash backend/scripts/dev-local.sh --serve-only     # serve without touching the database
#   bash backend/scripts/dev-local.sh --samples-only   # load the Owner/Reviewer/KMT/MCC demo
#   bash backend/scripts/dev-local.sh --notifications-only # reset sample notifications only
#
# Playwright uses its own database (database/e2e.sqlite), never the local one:
#   bash backend/scripts/dev-local.sh --e2e-prepare    # fresh e2e DB + demo data
#   bash backend/scripts/dev-local.sh --e2e-serve      # serve the e2e DB
#   bash backend/scripts/dev-local.sh --e2e-samples    # rebuild e2e demo documents
#   bash backend/scripts/dev-local.sh --e2e-notifications
#
# The demo password is the fictional LocalDemo!2026 from LocalPhase8DemoSeeder.
# Sign in as the default administrator with the one-time password printed by the
# reference seeder, or rotate it with: php artisan dcms:reset-admin-password

set -euo pipefail

BACKEND="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
REPO="$(cd "$BACKEND/.." && pwd)"
cd "$BACKEND"

PREPARE=1
SERVE=1
SAMPLES_ONLY=0
NOTIFY_ONLY=0
E2E=0

for arg in "$@"; do
  case "$arg" in
    --prepare-only) SERVE=0 ;;
    --serve-only) PREPARE=0 ;;
    --samples-only) PREPARE=0; SERVE=0; SAMPLES_ONLY=1 ;;
    --notifications-only) PREPARE=0; SERVE=0; NOTIFY_ONLY=1 ;;
    --e2e-prepare) E2E=1; SERVE=0 ;;
    --e2e-serve) E2E=1; PREPARE=0 ;;
    --e2e-samples) E2E=1; PREPARE=0; SERVE=0; SAMPLES_ONLY=1 ;;
    --e2e-notifications) E2E=1; PREPARE=0; SERVE=0; NOTIFY_ONLY=1 ;;
    *) echo "Unknown option: $arg" >&2; exit 2 ;;
  esac
done

PHP_BIN="${PHP_BIN:-$REPO/.local-tools/php-8.5.12/php.exe}"
if [ ! -x "$PHP_BIN" ]; then
  PHP_BIN="$(command -v php || true)"
fi
if [ ! -x "$PHP_BIN" ]; then
  echo "PHP 8.4+ was not found. Set PHP_BIN to a PHP 8.4 or 8.5 executable." >&2
  exit 1
fi
if ! "$PHP_BIN" -r 'exit(PHP_VERSION_ID >= 80401 ? 0 : 1);'; then
  echo "$("$PHP_BIN" -v | head -1) is too old. DCMS needs PHP 8.4.1 or newer." >&2
  exit 1
fi

if [ -z "${PHPRC:-}" ] && [ -f "$REPO/.local-tools/php-8.5.12/php-test.ini" ]; then
  export PHPRC="$REPO/.local-tools/php-8.5.12/php-test.ini"
fi

DB_NAME="local-dev"
if [ "$E2E" -eq 1 ]; then
  DB_NAME="e2e"
fi
DB_FILE="$BACKEND/database/$DB_NAME.sqlite"
DB_PATH="$DB_FILE"
if command -v cygpath >/dev/null 2>&1; then
  DB_PATH="$(cygpath -m "$DB_FILE")"
fi

export APP_ENV=local
export APP_DEBUG=true
export APP_URL=http://127.0.0.1:8000
export DB_CONNECTION=sqlite
export DB_DATABASE="$DB_PATH"
export SESSION_DRIVER=file
export CACHE_STORE=file
export QUEUE_CONNECTION=sync
export SESSION_DOMAIN=

run() { "$PHP_BIN" artisan "$@" --no-interaction; }

if [ "$E2E" -eq 1 ] && [ "$PREPARE" -eq 1 ]; then
  touch "$DB_FILE"
  run migrate:fresh --force
  run db:seed --class=ReferenceDataSeeder --force
  run dcms:dev-sample-documents
  echo "E2E database prepared: database/e2e.sqlite"
fi

if [ "$E2E" -eq 0 ] && [ "$PREPARE" -eq 1 ]; then
  touch "$DB_FILE"
  run migrate --force
  run db:seed --class=ReferenceDataSeeder --force
  echo "Local database: database/local-dev.sqlite (reference data only)"
  echo "Demo data on demand: bash backend/scripts/dev-local.sh --samples-only"
fi

if [ "$SAMPLES_ONLY" -eq 1 ]; then
  if [ ! -f "$DB_FILE" ]; then
    echo "The $DB_NAME database is missing. Prepare it first." >&2
    exit 1
  fi
  run dcms:dev-sample-documents
  exit 0
fi

if [ "$NOTIFY_ONLY" -eq 1 ]; then
  if [ ! -f "$DB_FILE" ]; then
    echo "The $DB_NAME database is missing. Prepare it first." >&2
    exit 1
  fi
  run dcms:dev-notifications --email=kmt@example.test
  exit 0
fi

if [ "$SERVE" -eq 1 ]; then
  echo "DCMS API on http://127.0.0.1:8000 using database/$DB_NAME.sqlite"
  exec "$PHP_BIN" -S 127.0.0.1:8000 -t public
fi
