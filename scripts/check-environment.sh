#!/usr/bin/env bash
# Native Local Development Environment Check
# School Management System & LMS — Phase 01.01
# Run from the project root: ./scripts/check-environment.sh

set -uo pipefail

PASS=0
FAIL=0
WARN=0

ok()   { printf "[PASS] %s\n" "$1"; PASS=$((PASS + 1)); }
fail() { printf "[FAIL] %s\n" "$1"; FAIL=$((FAIL + 1)); }
warn() { printf "[WARN] %s\n" "$1"; WARN=$((WARN + 1)); }

echo "============================================================"
echo " School Management System — Native Environment Check"
echo "============================================================"

# 1. Operating System
if [[ -r /etc/os-release ]]; then
    # shellcheck disable=SC1091
    source /etc/os-release
    ok "OS: ${PRETTY_NAME:-Unknown} ($(uname -m), kernel $(uname -r))"
else
    warn "Could not read /etc/os-release"
fi

# 2. PHP 8.5 & Extensions
if command -v php >/dev/null 2>&1; then
    PHP_VER="$(php -r 'echo PHP_VERSION;')"
    if [[ "$PHP_VER" == 8.5.* ]]; then
        ok "PHP CLI: $PHP_VER ($(command -v php))"
    else
        warn "PHP CLI: $PHP_VER (expected 8.5.x)"
    fi

    REQUIRED_EXTS=(
        bcmath ctype curl dom fileinfo gd intl mbstring
        openssl PDO pdo_mysql session tokenizer xml zip
    )
    LOADED_EXTS="$(php -m | tr '[:upper:]' '[:lower:]')"
    MISSING_EXTS=()
    for ext in "${REQUIRED_EXTS[@]}"; do
        ext_lc="$(printf '%s' "$ext" | tr '[:upper:]' '[:lower:]')"
        if ! printf '%s\n' "$LOADED_EXTS" | grep -qx "$ext_lc"; then
            MISSING_EXTS+=("$ext")
        fi
    done

    if [[ ${#MISSING_EXTS[@]} -eq 0 ]]; then
        ok "PHP required extensions (${#REQUIRED_EXTS[@]}/${#REQUIRED_EXTS[@]} loaded)"
    else
        fail "Missing PHP extensions: ${MISSING_EXTS[*]}"
    fi

    for opt_ext in exif redis pcntl posix; do
        if printf '%s\n' "$LOADED_EXTS" | grep -qx "$opt_ext"; then
            ok "PHP extension '$opt_ext' loaded"
        else
            warn "PHP optional/recommended extension '$opt_ext' not loaded"
        fi
    done
else
    fail "PHP CLI not found in PATH"
fi

# 3. Composer 2.x
if command -v composer >/dev/null 2>&1; then
    COMP_VER="$(composer --version 2>/dev/null | head -n 1)"
    if [[ "$COMP_VER" == *"2."* ]]; then
        ok "Composer: $COMP_VER"
    else
        warn "Composer: $COMP_VER (expected 2.x)"
    fi
else
    fail "Composer not found in PATH"
fi

# 4. Node.js & npm
if command -v node >/dev/null 2>&1; then
    NODE_VER="$(node --version)"
    NODE_MAJOR="${NODE_VER#v}"
    NODE_MAJOR="${NODE_MAJOR%%.*}"
    if [[ "$NODE_MAJOR" -ge 20 ]]; then
        ok "Node.js: $NODE_VER ($(command -v node))"
    else
        fail "Node.js: $NODE_VER (deprecated; expected LTS >= 20)"
    fi
else
    fail "Node.js not found in PATH"
fi

if command -v npm >/dev/null 2>&1; then
    ok "npm: $(npm --version)"
else
    fail "npm not found in PATH"
fi

# 5. Git
if command -v git >/dev/null 2>&1; then
    ok "Git: $(git --version)"
else
    fail "Git not found in PATH"
fi

# 6. MySQL Client & Server
if command -v mysql >/dev/null 2>&1; then
    ok "MySQL Client: $(mysql --version)"
else
    fail "MySQL Client not found in PATH"
fi

if [[ -x /usr/sbin/mysqld ]] || command -v mysqld >/dev/null 2>&1; then
    MYSQLD_BIN="$(command -v mysqld 2>/dev/null || echo /usr/sbin/mysqld)"
    ok "MySQL Server: $("$MYSQLD_BIN" --version)"
else
    fail "MySQL Server (mysqld) not found"
fi

# 7. Redis Server & CLI
if command -v redis-server >/dev/null 2>&1; then
    ok "Redis Server: $(redis-server --version)"
else
    fail "redis-server not found in PATH"
fi

if command -v redis-cli >/dev/null 2>&1; then
    ok "Redis CLI: $(redis-cli --version)"
else
    fail "redis-cli not found in PATH"
fi

# 8. Mailpit
if command -v mailpit >/dev/null 2>&1; then
    ok "Mailpit: $(mailpit version 2>/dev/null | head -n 1) ($(command -v mailpit))"
else
    fail "Mailpit not found in PATH"
fi

# 9. Local Storage Directories
STORAGE_DIRS=(
    "storage/public/school-assets"
    "storage/public/public-images"
    "storage/private/students"
    "storage/private/staff"
    "storage/private/homework"
    "storage/private/examinations"
    "storage/private/finance"
    "storage/temporary"
)
MISSING_DIRS=()
for d in "${STORAGE_DIRS[@]}"; do
    if [[ ! -d "$d" ]]; then
        MISSING_DIRS+=("$d")
    fi
done

if [[ ${#MISSING_DIRS[@]} -eq 0 ]]; then
    ok "Local storage directory structure present (${#STORAGE_DIRS[@]} directories)"
else
    fail "Missing storage directories: ${MISSING_DIRS[*]}"
fi

echo "------------------------------------------------------------"
printf "Summary: %d passed, %d warnings, %d failed\n" "$PASS" "$WARN" "$FAIL"
echo "============================================================"

if [[ "$FAIL" -gt 0 ]]; then
    exit 1
fi
exit 0
