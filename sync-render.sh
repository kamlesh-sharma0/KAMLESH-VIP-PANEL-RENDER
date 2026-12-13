#!/bin/sh
# Publish a secret-free copy of this app to the public GitHub repo that
# Render deploys from (Render free tier can only build from public repos).
#
# Only files tracked in git are published, and the handful of files that
# contain credentials or dumps are removed afterwards.
#
# Usage: ./sync-render.sh
set -e

SRC="$(cd "$(dirname "$0")" && pwd)"
MIRROR_REPO="${MIRROR_REPO:-https://github.com/kamlesh-sharma0/KAMLESH-VIP-PANEL-RENDER.git}"
TMP="${TMPDIR:-/tmp}/kamlesh-render-mirror"

rm -rf "$TMP"
mkdir -p "$TMP"

cd "$SRC"
git archive --format=tar HEAD | (cd "$TMP" && tar -xf -)

cd "$TMP"

# Never publish these: credentials, DB dumps, installer key, local notes.
rm -f .env .env.* database.sql database-pg.sql install.key
rm -f LIVE-SETUP.md DEPLOY-INFINITYFREE.md keepalive.sh Newkeys.txt tunnel.log
rm -rf writable/logs writable/session writable/cache writable/debugbar writable/uploads
mkdir -p writable/logs writable/session writable/cache writable/debugbar writable/uploads
touch writable/logs/index.html writable/session/index.html writable/cache/index.html \
      writable/debugbar/index.html writable/uploads/index.html

git init -q -b main
git add -A
git -c user.name="Kamlesh Sharma" -c user.email="kamlesh-sharma0@users.noreply.github.com" \
  commit -qm "KAMLESH VIP PANEL — Render deploy build"
git remote add origin "$MIRROR_REPO" 2>/dev/null || git remote set-url origin "$MIRROR_REPO"
git push -f origin main

echo "Mirror pushed: $MIRROR_REPO"
echo "Files: $(find . -path ./.git -prune -o -type f -print | wc -l)"
