#!/usr/bin/env bash
# Native MySQL Database Check
# School Management System & LMS — Phase 01.01
# Run from the project root: ./scripts/check-database.sh
# Uses ~/.my.cnf (or standard MySQL client env vars) without printing credentials.

set -uo pipefail

TARGET_DB="${DB_DATABASE:-school_management_dev}"
PASS=0
FAIL=0
WARN=0

ok()   { printf "[PASS] %s\n" "$1"; PASS=$((PASS + 1)); }
fail() { printf "[FAIL] %s\n" "$1"; FAIL=$((FAIL + 1)); }
warn() { printf "[WARN] %s\n" "$1"; WARN=$((WARN + 1)); }

echo "============================================================"
echo " School Management System — MySQL Database Check"
echo "============================================================"

if ! command -v mysql >/dev/null 2>&1; then
    fail "mysql client not found in PATH"
    exit 1
fi

# Test connection & fetch server metadata
META="$(mysql -N -B -e "SELECT VERSION(), @@default_storage_engine, @@character_set_server, @@collation_server, @@bind_address, CURRENT_USER();" 2>&1)"
if [[ $? -ne 0 ]]; then
    fail "Could not connect to MySQL (verify ~/.my.cnf or credentials and mysql.service)"
    exit 1
fi

IFS=$'\t' read -r DB_VER DB_ENGINE DB_CHARSET DB_COLLATION DB_BIND DB_USER <<< "$META"
ok "Connected to MySQL $DB_VER as $DB_USER"

if [[ "$DB_ENGINE" == "InnoDB" ]]; then
    ok "Default storage engine: $DB_ENGINE"
else
    fail "Default storage engine is '$DB_ENGINE' (expected InnoDB)"
fi

if [[ "$DB_CHARSET" == "utf8mb4" ]]; then
    ok "Server character set: $DB_CHARSET (collation: $DB_COLLATION)"
else
    fail "Server character set is '$DB_CHARSET' (expected utf8mb4)"
fi

if [[ "$DB_BIND" == "127.0.0.1" || "$DB_BIND" == "::1" || "$DB_BIND" == "localhost" ]]; then
    ok "MySQL bind_address: $DB_BIND (localhost-only)"
else
    fail "MySQL bind_address is '$DB_BIND' (expected localhost-only)"
fi

# Verify target database exists and uses utf8mb4
DB_INFO="$(mysql -N -B -e "SELECT SCHEMA_NAME, DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = '${TARGET_DB}';" 2>/dev/null || true)"
if [[ -n "$DB_INFO" ]]; then
    IFS=$'\t' read -r SCHEMA_NAME SCHEMA_CHARSET SCHEMA_COLLATION <<< "$DB_INFO"
    ok "Database '$SCHEMA_NAME' exists (charset: $SCHEMA_CHARSET, collation: $SCHEMA_COLLATION)"
    if [[ "$SCHEMA_CHARSET" != "utf8mb4" ]]; then
        fail "Database '$SCHEMA_NAME' charset is '$SCHEMA_CHARSET' (expected utf8mb4)"
    fi
else
    fail "Database '$TARGET_DB' does not exist or is not accessible"
fi

# Verify table count (read-only)
TABLE_COUNT="$(mysql -N -B -e "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = '${TARGET_DB}';" 2>/dev/null || echo "err")"
if [[ "$TABLE_COUNT" =~ ^[0-9]+$ ]]; then
    ok "Database '$TARGET_DB' accessible (table count: $TABLE_COUNT)"
else
    fail "Could not inspect tables in '$TARGET_DB'"
fi

echo "------------------------------------------------------------"
printf "Summary: %d passed, %d warnings, %d failed\n" "$PASS" "$WARN" "$FAIL"
echo "============================================================"

if [[ "$FAIL" -gt 0 ]]; then
    exit 1
fi
exit 0
