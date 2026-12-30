#!/usr/bin/env bash
set -euo pipefail

BASE_DIR="$(cd "$(dirname "$0")/.." && pwd)"
SRC="$BASE_DIR/clients/web-vidaa"
WEBROOT="$BASE_DIR/webroot/player"
DEST_ANDROID="$BASE_DIR/clients/android-tv/www"
SERVER_URL="${SIGNAGE_SERVER_URL:-https://promosi-dev.wahanaartha.com}"

mkdir -p "$WEBROOT" "$DEST_ANDROID"

# 1) Salin ke webroot/player (dilayani oleh CakePHP /player)
rm -rf "$WEBROOT"
mkdir -p "$WEBROOT"
cp -r "$SRC"/. "$WEBROOT"/

# 2) Salin ke wrapper Android (www dibundel lokal, API memakai serverUrl absolut)
rm -rf "$DEST_ANDROID"
mkdir -p "$DEST_ANDROID"
cp -r "$SRC"/. "$DEST_ANDROID"/
cat > "$DEST_ANDROID/js/config.js" <<EOF
window.SIGNAGE_CONFIG = {
  serverUrl: '$SERVER_URL',
  syncIntervalMs: 300000,
  heartbeatIntervalMs: 45000,
  debug: false
};
EOF

echo "Player tersinkron ke:"
echo "  - $WEBROOT (web/PWA same-origin)"
echo "  - $DEST_ANDROID (wrapper Android, serverUrl=$SERVER_URL)"
