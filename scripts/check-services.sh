#!/usr/bin/env bash
# Native Local Services Check
# School Management System & LMS — Phase 01.01
# Run from the project root: ./scripts/check-services.sh

set -uo pipefail

PASS=0
FAIL=0
WARN=0

ok()   { printf "[PASS] %s\n" "$1"; PASS=$((PASS + 1)); }
fail() { printf "[FAIL] %s\n" "$1"; FAIL=$((FAIL + 1)); }
warn() { printf "[WARN] %s\n" "$1"; WARN=$((WARN + 1)); }

echo "============================================================"
echo " School Management System — Native Services Check"
echo "============================================================"

# 1. MySQL systemd service
if systemctl is-active --quiet mysql.service; then
    ok "systemd: mysql.service is active (running)"
else
    fail "systemd: mysql.service is NOT active"
fi

# 2. Redis systemd service & PING
if systemctl is-active --quiet redis-server.service; then
    ok "systemd: redis-server.service is active (running)"
else
    fail "systemd: redis-server.service is NOT active"
fi

if command -v redis-cli >/dev/null 2>&1; then
    PING_OUT="$(redis-cli -h 127.0.0.1 -p 6379 ping 2>/dev/null || true)"
    if [[ "$PING_OUT" == "PONG" ]]; then
        ok "Redis: PING -> PONG (127.0.0.1:6379)"
    else
        fail "Redis: PING failed (got: '${PING_OUT:-empty}')"
    fi
else
    fail "Redis: redis-cli not available"
fi

# 3. Mailpit systemd user service, SMTP & Web UI
if systemctl --user is-active --quiet mailpit.service; then
    ok "systemd (user): mailpit.service is active (running)"
else
    fail "systemd (user): mailpit.service is NOT active"
fi

SMTP_BANNER="$(timeout 3 bash -c 'exec 3<>/dev/tcp/127.0.0.1/1025; read -r line <&3; echo "$line"; echo "QUIT" >&3; exec 3<&-' 2>/dev/null | tr -d '\r' || true)"
if [[ "$SMTP_BANNER" == 220* ]]; then
    ok "Mailpit SMTP (127.0.0.1:1025): $SMTP_BANNER"
else
    fail "Mailpit SMTP (127.0.0.1:1025) unreachable"
fi

WEB_CODE="$(curl -sS -o /dev/null -w '%{http_code}' --max-time 3 http://127.0.0.1:8025/ 2>/dev/null || echo "000")"
if [[ "$WEB_CODE" == "200" ]]; then
    ok "Mailpit Web UI (http://127.0.0.1:8025/): HTTP 200"
else
    fail "Mailpit Web UI (http://127.0.0.1:8025/) returned HTTP $WEB_CODE"
fi

# 4. Localhost-only port binding verification
echo "------------------------------------------------------------"
echo "Listening Port Security Check (localhost-only expected):"
if command -v ss >/dev/null 2>&1; then
    for pair in "3306:MySQL" "6379:Redis" "1025:Mailpit-SMTP" "8025:Mailpit-UI"; do
        PORT="${pair%%:*}"
        NAME="${pair##*:}"
        ADDRS="$(ss -tlnH "sport = :$PORT" 2>/dev/null | awk '{print $4}')"
        if [[ -z "$ADDRS" ]]; then
            fail "$NAME (port $PORT): not listening"
            continue
        fi
        PUBLIC_EXPOSED=0
        while IFS= read -r addr; do
            case "$addr" in
                127.0.0.1:*|"[::1]":*) ;;
                *) PUBLIC_EXPOSED=1 ;;
            esac
        done <<< "$ADDRS"
        if [[ "$PUBLIC_EXPOSED" -eq 0 ]]; then
            ok "$NAME (port $PORT): bound to localhost only ($(echo "$ADDRS" | tr '\n' ' ' | sed 's/ $//'))"
        else
            fail "$NAME (port $PORT): exposed on non-localhost interface ($(echo "$ADDRS" | tr '\n' ' ' | sed 's/ $//'))"
        fi
    done
else
    warn "'ss' command not available; skipped port binding check"
fi

echo "------------------------------------------------------------"
printf "Summary: %d passed, %d warnings, %d failed\n" "$PASS" "$WARN" "$FAIL"
echo "============================================================"

if [[ "$FAIL" -gt 0 ]]; then
    exit 1
fi
exit 0
