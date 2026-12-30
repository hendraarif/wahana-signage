#!/usr/bin/env bash
# Start / restart server PHP built-in untuk Wahana Digital Signage.
# Pakai: PORT=8790 bash scripts/start_server.sh
set -u

BASE_DIR="$(cd "$(dirname "$0")/.." && pwd)"
PORT="${PORT:-8790}"
LOG="$BASE_DIR/logs/php_server_${PORT}.log"
mkdir -p "$BASE_DIR/logs"

# Hentikan instance lama di port yang sama (pattern aman agar tidak membunuh dirinya sendiri)
PATTERN="0\.0\.0\.0:${PORT}[^0-9]"
for pid in $(pgrep -f "$PATTERN" 2>/dev/null || true); do
  [ "$pid" = "$$" ] && continue
  kill "$pid" 2>/dev/null || true
done
sleep 1

cd "$BASE_DIR" || exit 1
# Batas upload dinaikkan agar fitur "Proses & Upload Video ke Google Drive" bisa menerima file video.
setsid nohup env PHP_CLI_SERVER_WORKERS=4 php \
  -d upload_max_filesize=1024M \
  -d post_max_size=1024M \
  -d max_input_time=600 \
  -d max_execution_time=0 \
  -d memory_limit=256M \
  -S "0.0.0.0:${PORT}" -t webroot webroot/index.php >> "$LOG" 2>&1 < /dev/null &
sleep 1

if curl -s -o /dev/null --max-time 5 "http://127.0.0.1:${PORT}/admin/login"; then
  echo "Server berjalan di http://0.0.0.0:${PORT} (log: ${LOG})"
else
  echo "Gagal memeriksa server di port ${PORT}; cek ${LOG}" >&2
  exit 1
fi
