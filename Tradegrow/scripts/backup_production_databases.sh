#!/usr/bin/env bash
set -eo pipefail

# ==============================================================================
# TradeGrow & Expert Stocks — Automated Production Database Backup & Retention
# ==============================================================================

BACKUP_ROOT="/opt/backups"
DAILY_DIR="${BACKUP_ROOT}/daily"
WEEKLY_DIR="${BACKUP_ROOT}/weekly"
LOG_FILE="/var/log/tradegrow_backup.log"
DATE_STR=$(date '+%Y%m%d_%H%M%S')
DAY_OF_WEEK=$(date '+%u') # 1 = Monday, 7 = Sunday

mkdir -p "$DAILY_DIR" "$WEEKLY_DIR"

echo "======================================================================" >> "$LOG_FILE"
echo "[$(date '+%Y-%m-%d %H:%M:%S')] 🚀 Starting automated multi-database backup..." >> "$LOG_FILE"

# 1. Backup TradeGrow Brokerage Database (Docker PostgreSQL)
TG_TARGET="${DAILY_DIR}/tradegrow_db_${DATE_STR}.sql.gz"
if docker exec tradegrow_postgres pg_dump -U tradegrow tradegrow | gzip > "$TG_TARGET"; then
    TG_SIZE=$(du -h "$TG_TARGET" | cut -f1)
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] ✅ TradeGrow DB backup success: $TG_TARGET ($TG_SIZE)" >> "$LOG_FILE"
else
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] ❌ TradeGrow DB backup FAILED!" >> "$LOG_FILE"
fi

# 2. Backup Expert Stocks Advisory Database (MySQL)
ES_TARGET="${DAILY_DIR}/expertstocks_db_${DATE_STR}.sql.gz"
if mysqldump -h 127.0.0.1 -u expertstocks -poXjFhTnrO8sq3HVNB7SpkCdy expertstocks 2>/dev/null | gzip > "$ES_TARGET"; then
    ES_SIZE=$(du -h "$ES_TARGET" | cut -f1)
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] ✅ Expert Stocks DB backup success: $ES_TARGET ($ES_SIZE)" >> "$LOG_FILE"
else
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] ❌ Expert Stocks DB backup failed!" >> "$LOG_FILE"
fi

# 3. Weekly Snapshot (Every Sunday)
if [ "$DAY_OF_WEEK" -eq 7 ]; then
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] 📅 Sunday detected: Archiving weekly snapshot..." >> "$LOG_FILE"
    [ -f "$TG_TARGET" ] && cp "$TG_TARGET" "${WEEKLY_DIR}/weekly_tradegrow_${DATE_STR}.sql.gz"
    [ -f "$ES_TARGET" ] && cp "$ES_TARGET" "${WEEKLY_DIR}/weekly_expertstocks_${DATE_STR}.sql.gz"
fi

# 4. Retention Policy: Keep 7 daily backups, 4 weekly backups
find "$DAILY_DIR" -type f -name "*.sql.gz" -mtime +7 -delete
find "$WEEKLY_DIR" -type f -name "*.sql.gz" -mtime +28 -delete
echo "[$(date '+%Y-%m-%d %H:%M:%S')] 🧹 Retention cleanup: pruned daily > 7 days, weekly > 28 days." >> "$LOG_FILE"

# 5. Offsite S3 / Cloudflare R2 Upload (if credentials configured)
if [ -n "$R2_BUCKET" ] || [ -n "$S3_BUCKET" ]; then
    BUCKET="${R2_BUCKET:-$S3_BUCKET}"
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] ☁️ Uploading daily backups to offsite bucket: $BUCKET..." >> "$LOG_FILE"
    if command -v rclone &>/dev/null; then
        rclone sync "$DAILY_DIR" "r2:${BUCKET}/daily" >> "$LOG_FILE" 2>&1 || true
    elif command -v aws &>/dev/null; then
        aws s3 sync "$DAILY_DIR" "s3://${BUCKET}/daily" >> "$LOG_FILE" 2>&1 || true
    fi
fi

echo "[$(date '+%Y-%m-%d %H:%M:%S')] 🎉 Backup run complete." >> "$LOG_FILE"
