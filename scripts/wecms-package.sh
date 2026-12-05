#!/usr/bin/env bash
# Wzorcowa paczka weCMS do „Wydaj paczkę” w cmslicense: kod z HEAD + vendor + public/build, bez .env i treści.
# Użycie: scripts/wecms-package.sh [--upload]   (--upload = wgraj na s89 do ~/wecms-licencje/storage/app/private/packages/wecms.zip)
set -euo pipefail
cd "$(dirname "$0")/.."

VERSION=$(php -r 'echo (require "config/cms.php")["version"] ?? "";' 2>/dev/null || true)
COMMIT=$(git rev-parse --short HEAD)
WORK=$(mktemp -d)
trap 'rm -rf "$WORK"' EXIT
ROOT="$WORK/wecms"
mkdir -p "$ROOT" dist

git archive HEAD | tar -x -C "$ROOT"
cp -cR vendor "$ROOT/vendor" 2>/dev/null || cp -R vendor "$ROOT/vendor"
cp -cR public/build "$ROOT/public/build" 2>/dev/null || cp -R public/build "$ROOT/public/build"

( cd "$ROOT" && rm -rf tests legacy-html public-storage.tar.gz rezerwacje-demo docker docker-deploy docs CLAUDE.md .github .claude \
    && find storage/app/public -mindepth 1 -maxdepth 1 -type d -exec rm -rf {} + \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache )

OUT="dist/wecms-${VERSION:-x}-${COMMIT}.zip"
rm -f "$OUT"
( cd "$WORK" && zip -qr -X "$OLDPWD/$OUT" wecms -x 'wecms/.env' -x 'wecms/database/*.sqlite' )
printf 'weCMS %s (%s)' "${VERSION:-?}" "$COMMIT" | zip -qz "$OUT"
echo "Paczka: $OUT ($(du -h "$OUT" | cut -f1))"

if [[ "${1:-}" == "--upload" ]]; then
    ssh -o ControlPath=/tmp/ssh-mydevil-%r mydevil 'mkdir -p ~/wecms-licencje/storage/app/private/packages'
    scp -q -o ControlPath=/tmp/ssh-mydevil-%r "$OUT" mydevil:wecms-licencje/storage/app/private/packages/wecms.zip.new
    ssh -o ControlPath=/tmp/ssh-mydevil-%r mydevil 'mv ~/wecms-licencje/storage/app/private/packages/wecms.zip.new ~/wecms-licencje/storage/app/private/packages/wecms.zip'
    echo "Wgrano na cmslicense."
fi
