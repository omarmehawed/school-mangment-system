#!/usr/bin/env bash
set -euo pipefail

# Isolated Playwright E2E runner using a dedicated E2E database (never touches school_management_dev)
# and ephemeral generated credentials per run.

E2E_PORT="${E2E_PORT:-8099}"
export E2E_BASE_URL="http://127.0.0.1:${E2E_PORT}"
export E2E_PASSWORD="$(openssl rand -hex 12)Aa1!"

if [[ "${E2E_USE_MYSQL:-0}" == "1" ]]; then
    export DB_CONNECTION="mysql"
    export DB_DATABASE="${E2E_DB_NAME:-school_management_e2e}"
else
    mkdir -p storage/testing
    E2E_SQLITE="$(pwd)/storage/testing/school_management_e2e.sqlite"
    rm -f "${E2E_SQLITE}"
    touch "${E2E_SQLITE}"
    export DB_CONNECTION="sqlite"
    export DB_DATABASE="${E2E_SQLITE}"
fi

php artisan migrate --force --no-interaction
php artisan db:seed --class=E2eSmokeSeeder --force --no-interaction
php artisan permission:cache-reset --no-interaction || true

php artisan serve --host=127.0.0.1 --port="${E2E_PORT}" > /tmp/e2e_laravel.log 2>&1 &
SERVER_PID=$!
trap 'kill "${SERVER_PID}" 2>/dev/null || true' EXIT

for i in $(seq 1 30); do
    if curl -s -o /dev/null -w "%{http_code}" "${E2E_BASE_URL}/login" | grep -q "200"; then
        break
    fi
    sleep 0.5
done

npx playwright test
