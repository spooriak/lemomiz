#!/usr/bin/env bash
# Lint, strip PHP comments, minify JS/CSS into dev/build, then zip into dist/.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
SRC="$ROOT/plugin/lemomiz-finance-dashboard"
OUT="$ROOT/dev/build/lemomiz-finance-dashboard"
T="$ROOT/dev/tools/node_modules/.bin"
VER=$(grep -oP "LEMOMIZ_FD_VERSION', '\K[0-9.]+" "$SRC/lemomiz-finance-dashboard.php")
find "$SRC" -name '*.php' -print0 | xargs -0 -n1 php -l > /dev/null
node --check "$SRC/assets/js/admin-app.js"
rm -rf "$ROOT/dev/build" && mkdir -p "$ROOT/dev/build" && cp -a "$SRC" "$OUT"
find "$OUT" -name '*.php' -print0 | xargs -0 -n1 php "$ROOT/dev/strip-php.php"
find "$OUT" -name '*.php' -print0 | xargs -0 -n1 php -l > /dev/null
"$T/terser" "$SRC/assets/js/admin-app.js" -c -m -o "$OUT/assets/js/admin-app.js"
node -e 'const fs=require("fs");fs.writeFileSync(process.argv[2],require(process.argv[3]).minify(fs.readFileSync(process.argv[1],"utf8")).css)' "$SRC/assets/css/admin-app.css" "$OUT/assets/css/admin-app.css" "$ROOT/dev/tools/node_modules/csso"
node --check "$OUT/assets/js/admin-app.js"
mkdir -p "$ROOT/dist" && rm -f "$ROOT/dist/lemomiz-finance-dashboard-$VER.zip"
(cd "$ROOT/dev/build" && zip -qr -X "$ROOT/dist/lemomiz-finance-dashboard-$VER.zip" lemomiz-finance-dashboard -x '*.DS_Store')
echo "Built dist/lemomiz-finance-dashboard-$VER.zip"
