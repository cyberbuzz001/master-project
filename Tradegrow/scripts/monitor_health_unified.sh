#!/usr/bin/env bash
# ==============================================================================
# Unified Uptime & Health Monitor — TradeGrow, Expert Stocks, WhatsApp API
# Runs every 2-5 min via cron. Non-intrusive probe with safe self-healing.
# ==============================================================================

LOG_FILE="/var/log/unified_uptime_monitor.log"
TG_URL="http://127.0.0.1:5001/api/v1/health/live"
ES_URL="https://api.expertstocks.in/api/v1/health"
WA_URL="http://127.0.0.1:8080/instance/fetchInstances"
WA_KEY="shreesvarn_evolution_secret_token"
FAIL_STATE_FILE="/tmp/unified_health_fail_state"

mkdir -p "$(dirname "$LOG_FILE")"

# ── Market hours guard (09:10 - 15:35 IST) ───────────────────────────────────
HOUR_IST=$(TZ=Asia/Kolkata date +%H)
MIN_IST=$(TZ=Asia/Kolkata date +%M)
TOTAL_MIN=$(( 10#$HOUR_IST * 60 + 10#$MIN_IST ))
MARKET_HOURS=false
if [ $TOTAL_MIN -ge 550 ] && [ $TOTAL_MIN -le 935 ]; then
    MARKET_HOURS=true
fi

# ── Probing Endpoints ────────────────────────────────────────────────────────
TG_STATUS=$(curl -s -o /dev/null -w "%{http_code}" --max-time 6 "$TG_URL" || echo "000")
ES_STATUS=$(curl -s -o /dev/null -w "%{http_code}" -k --max-time 6 "$ES_URL" || echo "000")
WA_STATUS=$(curl -s -o /dev/null -w "%{http_code}" -H "apikey: $WA_KEY" --max-time 6 "$WA_URL" || echo "000")

ALL_HEALTHY=true
[ "$TG_STATUS" != "200" ] && ALL_HEALTHY=false
[ "$ES_STATUS" != "200" ] && ALL_HEALTHY=false
[ "$WA_STATUS" != "200" ] && ALL_HEALTHY=false

TIMESTAMP=$(date '+%Y-%m-%d %H:%M:%S')

if [ "$ALL_HEALTHY" = true ]; then
    echo "[$TIMESTAMP] 🟢 ALL SYSTEMS HEALTHY — TradeGrow: $TG_STATUS | ExpertStocks: $ES_STATUS | WhatsApp: $WA_STATUS" >> "$LOG_FILE"
    echo 0 > "$FAIL_STATE_FILE"
    exit 0
fi

# ── Health Degradation Detected ──────────────────────────────────────────────
FAIL_COUNT=$(cat "$FAIL_STATE_FILE" 2>/dev/null || echo 0)
FAIL_COUNT=$(( FAIL_COUNT + 1 ))
echo "$FAIL_COUNT" > "$FAIL_STATE_FILE"

echo "[$TIMESTAMP] ⚠️ PROBE WARNING (Attempt $FAIL_COUNT/2) — TradeGrow: $TG_STATUS | ExpertStocks: $ES_STATUS | WhatsApp: $WA_STATUS" >> "$LOG_FILE"

# Wait for 2 consecutive failures to prevent transient flapping
if [ "$FAIL_COUNT" -lt 2 ]; then
    exit 0
fi

echo "[$TIMESTAMP] 🚨 CRITICAL: 2 consecutive probe failures confirmed." >> "$LOG_FILE"
echo 0 > "$FAIL_STATE_FILE"

# Self-healing: TradeGrow Container (skip restart if market hours are active)
if [ "$TG_STATUS" != "200" ]; then
    if [ "$MARKET_HOURS" = true ]; then
        echo "[$TIMESTAMP] 🛡️ Market hours active ($HOUR_IST:$MIN_IST IST) — restart guard ACTIVE. TradeGrow restart deferred." >> "$LOG_FILE"
    else
        echo "[$TIMESTAMP] 🔄 Restarting TradeGrow cluster node 1..." >> "$LOG_FILE"
        docker restart tradegrow_app_1 >> "$LOG_FILE" 2>&1 || true
    fi
fi

# Self-healing: WhatsApp Evolution API
if [ "$WA_STATUS" != "200" ]; then
    echo "[$TIMESTAMP] 🔄 Restarting Evolution WhatsApp API container..." >> "$LOG_FILE"
    docker restart evolution_api >> "$LOG_FILE" 2>&1 || true
fi

# Self-healing: Expert Stocks Queue / Nginx
if [ "$ES_STATUS" != "200" ]; then
    echo "[$TIMESTAMP] 🔄 Reloading Nginx & checking supervisor..." >> "$LOG_FILE"
    systemctl reload nginx >> "$LOG_FILE" 2>&1 || true
    supervisorctl restart esc-queue-critical:* >> "$LOG_FILE" 2>&1 || true
fi
