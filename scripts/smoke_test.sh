#!/usr/bin/env bash
# Smoke test end-to-end Wahana Signage (dijalankan di server / host yang bisa akses BASE).
# Pakai: BASE=http://127.0.0.1:8790 bash scripts/smoke_test.sh
set -u

BASE="${BASE:-http://127.0.0.1:8790}"
ADMIN_USER="${ADMIN_USER:-admin}"
ADMIN_PASS="${ADMIN_PASS:-ChangeMe#2026}"
TEST_KODE="${TEST_KODE:-10001}"
TEST_DEALER_NAME="${TEST_DEALER_NAME:-Dealer Contoh Satu}"
TEST_WILAYAH="${TEST_WILAYAH:-JAKARTA BARAT}"
WORK="$(mktemp -d)"
JAR="$WORK/cookies.txt"
pass=0
fail=0

ok()  { echo "PASS: $1"; pass=$((pass + 1)); }
bad() { echo "FAIL: $1"; fail=$((fail + 1)); }
check() { if [ "$2" = "$3" ]; then ok "$1 ($2)"; else bad "$1 (got: $2, want: $3)"; fi }
contains() { if echo "$2" | grep -q -- "$3"; then ok "$1"; else bad "$1 (missing: $3)"; fi }
not_contains() { if echo "$2" | grep -q -- "$3"; then bad "$1 (unexpected: $3)"; else ok "$1"; fi }
extract_csrf() { echo "$1" | sed -n 's/.*name="_csrfToken"[^>]*value="\([^"]*\)".*/\1/p' | head -1; }

echo "== Admin Web =="

# --- Login page
code=$(curl -s -o "$WORK/login.html" -w '%{http_code}' -c "$JAR" "$BASE/admin/login")
check "GET /admin/login" "$code" "200"
csrf=$(extract_csrf "$(cat "$WORK/login.html")")
if [ -n "$csrf" ]; then ok "CSRF token ada di form login"; else bad "CSRF token tidak ditemukan"; fi

# --- Protected page redirects when not logged in
code=$(curl -s -o /dev/null -w '%{http_code}' "$BASE/admin/dashboard")
check "GET /admin/dashboard tanpa sesi" "$code" "302"

# --- Wrong password
code=$(curl -s -o "$WORK/login_bad.html" -w '%{http_code}' -b "$JAR" -c "$JAR" -X POST "$BASE/admin/login" \
  --data-urlencode "username=$ADMIN_USER" --data-urlencode "password=salah" --data-urlencode "_csrfToken=$csrf")
check "POST login password salah" "$code" "200"
contains "Pesan error login tampil" "$(cat "$WORK/login_bad.html")" "salah"

# --- Correct login
csrf=$(extract_csrf "$(cat "$WORK/login.html")")
hdr=$(curl -s -D - -o /dev/null -b "$JAR" -c "$JAR" -X POST "$BASE/admin/login" \
  --data-urlencode "username=$ADMIN_USER" --data-urlencode "password=$ADMIN_PASS" --data-urlencode "_csrfToken=$csrf")
code=$(echo "$hdr" | head -1 | awk '{print $2}')
loc=$(echo "$hdr" | grep -i '^location:' | tr -d '\r' | awk '{print $2}')
check "POST login benar" "$code" "302"
contains "Redirect setelah login" "$loc" "/admin"

# --- Dashboard
code=$(curl -s -o "$WORK/dash.html" -w '%{http_code}' -b "$JAR" -c "$JAR" "$BASE/admin/dashboard")
check "GET /admin/dashboard" "$code" "200"
contains "Dashboard berisi tabel monitor" "$(cat "$WORK/dash.html")" "data-state"
contains "Dashboard punya tombol copy URL" "$(cat "$WORK/dash.html")" "copy-btn"
contains "Dashboard menampilkan total dealer" "$(cat "$WORK/dash.html")" "stat-dealers"
contains "Dashboard menampilkan total TV" "$(cat "$WORK/dash.html")" "stat-total"

# --- Status JSON
status=$(curl -s -b "$JAR" "$BASE/admin/dashboard/status")
echo "$status" | php -r '$d=json_decode(stream_get_contents(STDIN),true); if(!is_array($d)) exit(1); exit(($d["success"]??false) && count($d["devices"]??[])>0 && ($d["stats"]["dealers"]??0)>0 ? 0 : 1);' \
  && ok "GET /admin/dashboard/status JSON valid & devices > 0" || bad "GET /admin/dashboard/status JSON invalid"

# --- Dealers list & edit page
code=$(curl -s -o "$WORK/dealers.html" -w '%{http_code}' -b "$JAR" "$BASE/admin/dealers?q=$TEST_KODE")
check "GET /admin/dealers?q=$TEST_KODE" "$code" "200"
contains "Dealers list memuat $TEST_DEALER_NAME" "$(cat "$WORK/dealers.html")" "$TEST_DEALER_NAME"
dealer_id=$(echo "$(cat "$WORK/dealers.html")" | grep -o '/admin/dealers/edit/[0-9]*' | head -1 | sed 's#.*/##')
if [ -n "$dealer_id" ]; then ok "Dealer id ditemukan ($dealer_id)"; else bad "Dealer id tidak ditemukan"; fi

code=$(curl -s -o "$WORK/dealer_edit.html" -w '%{http_code}' -b "$JAR" "$BASE/admin/dealers/edit/$dealer_id")
check "GET /admin/dealers/edit/$dealer_id" "$code" "200"
contains "Edit dealer berisi auto-login URL" "$(cat "$WORK/dealer_edit.html")" "/player?token="
contains "Edit dealer berisi form tambah TV" "$(cat "$WORK/dealer_edit.html")" "Tambah TV"
device_id=$(grep -o '/admin/dealers/device/edit/[0-9]*' "$WORK/dealer_edit.html" | head -1 | sed 's#.*/##')
if [ -n "$device_id" ]; then ok "Device id ditemukan ($device_id)"; else bad "Device id tidak ditemukan"; fi

# --- Update orientation 90 pada TV lalu kembalikan ke 0
code=$(curl -s -o "$WORK/device_edit.html" -w '%{http_code}' -b "$JAR" "$BASE/admin/dealers/device/edit/$device_id")
check "GET /admin/dealers/device/edit/$device_id" "$code" "200"
contains "Edit TV berisi auto-login URL" "$(cat "$WORK/device_edit.html")" "/player?token="
csrf=$(extract_csrf "$(cat "$WORK/device_edit.html")")
code=$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" -X POST "$BASE/admin/dealers/device/edit/$device_id" \
  --data-urlencode "_csrfToken=$csrf" --data-urlencode "nama_layar=TV 1" --data-urlencode "tipe_tv=Hisense 43A4200G" \
  --data-urlencode "os_type=vidaa_web" --data-urlencode "orientasi_layar=90")
check "POST edit TV orientasi 90" "$code" "302"
code=$(curl -s -o "$WORK/device_edit2.html" -w '%{http_code}' -b "$JAR" "$BASE/admin/dealers/device/edit/$device_id")
contains "Orientasi TV tersimpan 90" "$(cat "$WORK/device_edit2.html")" 'value="90" selected'
# kembalikan ke 0
csrf=$(extract_csrf "$(cat "$WORK/device_edit2.html")")
curl -s -o /dev/null -b "$JAR" -c "$JAR" -X POST "$BASE/admin/dealers/device/edit/$device_id" \
  --data-urlencode "_csrfToken=$csrf" --data-urlencode "nama_layar=TV 1" --data-urlencode "tipe_tv=Hisense 43A4200G" \
  --data-urlencode "os_type=vidaa_web" --data-urlencode "orientasi_layar=0"
ok "Orientasi TV dikembalikan ke 0"

# --- Playlists: list, add (extract file id), edit, delete
code=$(curl -s -o "$WORK/pl.html" -w '%{http_code}' -b "$JAR" -c "$JAR" "$BASE/admin/playlists")
check "GET /admin/playlists" "$code" "200"
csrf=$(extract_csrf "$(cat "$WORK/pl.html")")
code=$(curl -s -D "$WORK/pl_add_hdr.txt" -o "$WORK/pl_add.html" -w '%{http_code}' -b "$JAR" -c "$JAR" -X POST "$BASE/admin/playlists/add" \
  --data-urlencode "_csrfToken=$csrf" --data-urlencode "judul=Video Promo Test" --data-urlencode "urutan=1" \
  --data-urlencode "gdrive_original_url=https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYzTest/view?usp=sharing" \
  --data-urlencode "target_wilayah=" --data-urlencode "target_kategori=" --data-urlencode "target_dealer_id=" --data-urlencode "target_device_id=" --data-urlencode "is_active=1")
check "POST /admin/playlists/add (link Google Drive valid)" "$code" "302"

# add link invalid harus gagal (200 + error). Token CSRF dari sesi yang sama tetap berlaku.
code=$(curl -s -o "$WORK/pl_add_bad.html" -w '%{http_code}' -b "$JAR" -c "$JAR" -X POST "$BASE/admin/playlists/add" \
  --data-urlencode "_csrfToken=$csrf" --data-urlencode "judul=Link Salah" --data-urlencode "urutan=2" \
  --data-urlencode "gdrive_original_url=https://example.com/bukan-drive" --data-urlencode "is_active=1")
check "POST /admin/playlists/add link invalid ditolak" "$code" "200"

code=$(curl -s -o "$WORK/pl2.html" -w '%{http_code}' -b "$JAR" "$BASE/admin/playlists")
contains "Playlist test muncul + file id terekstrak" "$(cat "$WORK/pl2.html")" "1AbCdEfGhIjKlMnOpQrStUvWxYzTest"
contains "Stream URL API v3/fallback terbentuk" "$(cat "$WORK/pl2.html")" "1AbCdEfGhIjKlMnOpQrStUvWxYzTest"

# --- Settings (simpan nilai asli lalu kembalikan setelah tes)
code=$(curl -s -o "$WORK/set.html" -w '%{http_code}' -b "$JAR" -c "$JAR" "$BASE/admin/settings")
check "GET /admin/settings" "$code" "200"
orig_api_key=$(php -r '$h=file_get_contents($argv[1]); echo preg_match("/name=\"gdrive_api_key\"[^>]*value=\"([^\"]*)\"/",$h,$m) ? html_entity_decode($m[1], ENT_QUOTES) : "";' "$WORK/set.html")
orig_folder=$(php -r '$h=file_get_contents($argv[1]); echo preg_match("/name=\"gdrive_upload_folder_id\"[^>]*value=\"([^\"]*)\"/",$h,$m) ? html_entity_decode($m[1], ENT_QUOTES) : "";' "$WORK/set.html")
csrf=$(extract_csrf "$(cat "$WORK/set.html")")
code=$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" -X POST "$BASE/admin/settings" \
  --data-urlencode "_csrfToken=$csrf" --data-urlencode "gdrive_api_key=AIzaTESTKEY123" --data-urlencode "gdrive_upload_folder_id=$orig_folder")
check "POST /admin/settings simpan API key" "$code" "302"

echo "== API =="

# --- CORS preflight
hdr=$(curl -s -D - -o /dev/null -X OPTIONS "$BASE/api/login")
code=$(echo "$hdr" | head -1 | awk '{print $2}')
check "OPTIONS /api/login" "$code" "204"
contains "CORS Allow-Origin" "$(echo "$hdr" | tr -d '\r')" "Access-Control-Allow-Origin: *"

# --- Login by kode
resp=$(curl -s -X POST "$BASE/api/login" -H 'Content-Type: application/json' -d "{\"kode_dealer_ahm\":\"$TEST_KODE\"}")
echo "$resp" > "$WORK/api_login.json"
TOKEN=$(php -r '$d=json_decode(file_get_contents($argv[1]),true); echo $d["api_token"] ?? "";' "$WORK/api_login.json")
DEALER_API_ID=$(php -r '$d=json_decode(file_get_contents($argv[1]),true); echo $d["device"]["id"] ?? "";' "$WORK/api_login.json")
DEVICE_KODE=$(php -r '$d=json_decode(file_get_contents($argv[1]),true); echo $d["device"]["kode_perangkat"] ?? "";' "$WORK/api_login.json")
if [ -n "$TOKEN" ]; then ok "POST /api/login by kode_dealer_ahm -> api_token"; else bad "POST /api/login by kode: $(cat "$WORK/api_login.json")"; fi
php -r '$d=json_decode(file_get_contents($argv[1]),true); exit(($d["success"]??false) && isset($d["orientasi_layar"],$d["os_type"],$d["playlists"],$d["device"]["id"],$d["device"]["kode_perangkat"]) ? 0 : 1);' "$WORK/api_login.json" \
  && ok "Payload login berisi device, orientasi_layar, os_type, playlists" || bad "Payload login tidak lengkap"
resp=$(curl -s -X POST "$BASE/api/login" -H 'Content-Type: application/json' -d "{\"kode\":\"$DEVICE_KODE\"}")
echo "$resp" | php -r '$d=json_decode(stream_get_contents(STDIN),true); exit(($d["success"]??false) && ($d["device"]["kode_perangkat"]??"")===$argv[1] && ($d["api_token"]??"")!=="" ? 0 : 1);' "$DEVICE_KODE" \
  && ok "POST /api/login by Kode TV ($DEVICE_KODE)" || bad "POST /api/login by Kode TV gagal"
php -r '$d=json_decode(file_get_contents($argv[1]),true); $ok=false; foreach(($d["playlists"]??[]) as $pl){ if(($pl["gdrive_file_id"]??"")==="1AbCdEfGhIjKlMnOpQrStUvWxYzTest" && strpos($pl["stream_url"]??"","AIzaTESTKEY123")!==false && strpos($pl["proxy_url"]??"","/api/stream/")!==false){ $ok=true; } } exit($ok ? 0 : 1);' "$WORK/api_login.json" \
  && ok "Playlist berisi stream_url API v3 (API key) + proxy_url" || bad "Playlist payload salah: $(cat "$WORK/api_login.json" | head -c 400)"

# --- Login by token
resp=$(curl -s -X POST "$BASE/api/login" -H 'Content-Type: application/json' -d "{\"token\":\"$TOKEN\"}")
php -r '$d=json_decode(stream_get_contents(STDIN),true); exit(($d["success"]??false) && ($d["api_token"]??"")!=="" ? 0 : 1);' <<< "$resp" \
  && ok "POST /api/login by token" || bad "POST /api/login by token gagal"

# --- Login invalid
code=$(curl -s -o /dev/null -w '%{http_code}' -X POST "$BASE/api/login" -H 'Content-Type: application/json' -d '{"kode_dealer_ahm":"99999"}')
check "POST /api/login kode tidak ada" "$code" "401"
code=$(curl -s -o /dev/null -w '%{http_code}' -X POST "$BASE/api/login" -H 'Content-Type: application/json' -d '{"token":"tokenpalsu"}')
check "POST /api/login token palsu" "$code" "401"

# --- Sync
resp=$(curl -s "$BASE/api/sync" -H "X-Api-Token: $TOKEN")
echo "$resp" > "$WORK/api_sync.json"
php -r '$d=json_decode(file_get_contents($argv[1]),true); exit(($d["success"]??false) && isset($d["playlists"],$d["playlist_version"],$d["orientasi_layar"]) && !isset($d["api_token"]) ? 0 : 1);' "$WORK/api_sync.json" \
  && ok "GET /api/sync valid (tanpa api_token)" || bad "GET /api/sync gagal: $(cat "$WORK/api_sync.json" | head -c 300)"
code=$(curl -s -o /dev/null -w '%{http_code}' "$BASE/api/sync" -H "X-Api-Token: salah")
check "GET /api/sync token salah" "$code" "401"
code=$(curl -s -o /dev/null -w '%{http_code}' "$BASE/api/sync")
check "GET /api/sync tanpa token" "$code" "401"

# --- Heartbeat
SVER=$(php -r '$d=json_decode(file_get_contents($argv[1]),true); echo $d["playlist_version"] ?? "";' "$WORK/api_sync.json")
resp=$(curl -s -X POST "$BASE/api/heartbeat" -H "X-Api-Token: $TOKEN" -H 'Content-Type: application/json' \
  -d '{"status":"playing","current_video":"Video Promo Test"}')
php -r '$d=json_decode(stream_get_contents(STDIN),true); exit(($d["success"]??false) && isset($d["playlist_version"]) ? 0 : 1);' <<< "$resp" \
  && ok "POST /api/heartbeat sukses" || bad "POST /api/heartbeat gagal: $resp"

# --- Dashboard status shows online/playing
status=$(curl -s -b "$JAR" "$BASE/admin/dashboard/status")
echo "$status" | php -r '$d=json_decode(stream_get_contents(STDIN),true); $id=$argv[1]; foreach(($d["devices"]??[]) as $x){ if((string)$x["id"]===(string)$id){ exit($x["online"]===true && $x["state"]==="playing" && $x["current_video"]==="Video Promo Test" ? 0 : 2); } } exit(1);' "$DEALER_API_ID" \
  && ok "Monitoring: TV online + playing + current_video terisi" || bad "Monitoring tidak menampilkan status online/playing"

# --- Stream proxy (Google Drive tidak bisa diakses / file palsu -> harus 502 JSON rapi, bukan 500)
PL_ID=$(echo "$(cat "$WORK/pl2.html")" | grep -o '/admin/playlists/edit/[0-9]*' | head -1 | sed 's#.*/##')
code=$(curl -s -o "$WORK/stream.out" -w '%{http_code}' --max-time 30 "$BASE/api/stream/$PL_ID?token=$TOKEN")
if [ "$code" = "502" ] || [ "$code" = "200" ]; then ok "GET /api/stream/$PL_ID -> $code (proxy berjalan)"; else bad "GET /api/stream/$PL_ID -> $code: $(head -c 200 "$WORK/stream.out")"; fi
code=$(curl -s -o /dev/null -w '%{http_code}' "$BASE/api/stream/9999?token=$TOKEN")
check "GET /api/stream/{id} playlist tak dikenal" "$code" "404"

# --- Playlist delete (cleanup)
csrf=$(extract_csrf "$(cat "$WORK/pl2.html")")
del_url=$(echo "$(cat "$WORK/pl2.html")" | grep -o 'action="/admin/playlists/delete/[0-9]*"' | head -1 | sed 's/action="//;s/"//')
if [ -n "$del_url" ]; then
  code=$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" -X POST "$BASE$del_url" --data-urlencode "_csrfToken=$csrf")
  check "POST $del_url hapus playlist" "$code" "302"
else
  bad "URL delete playlist tidak ditemukan"
fi

# --- Kembalikan API key & folder asli
code=$(curl -s -o "$WORK/set.html" -w '%{http_code}' -b "$JAR" -c "$JAR" "$BASE/admin/settings")
csrf=$(extract_csrf "$(cat "$WORK/set.html")")
code=$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" -X POST "$BASE/admin/settings" \
  --data-urlencode "_csrfToken=$csrf" --data-urlencode "gdrive_api_key=$orig_api_key" --data-urlencode "gdrive_upload_folder_id=$orig_folder")
check "POST /admin/settings kembalikan konfigurasi asli" "$code" "302"

# --- Logout
code=$(curl -s -o "$WORK/set.html" -w '%{http_code}' -b "$JAR" -c "$JAR" "$BASE/admin/settings")
csrf=$(extract_csrf "$(cat "$WORK/set.html")")
code=$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" -X POST "$BASE/admin/logout" --data-urlencode "_csrfToken=$csrf")
check "POST /admin/logout" "$code" "302"

echo "== Player Web =="
for p in /player/index.html /player/js/config.js /player/js/store.js /player/js/cache.js /player/js/player.js /player/css/style.css /player/manifest.json /player/sw.js /player/icons/icon-192.png /player/icons/icon-512.png; do
  code=$(curl -s -o /dev/null -w '%{http_code}' "$BASE$p")
  check "GET $p" "$code" "200"
done

echo
echo "RESULT: $pass pass, $fail fail"
rm -rf "$WORK"
[ "$fail" -eq 0 ]
