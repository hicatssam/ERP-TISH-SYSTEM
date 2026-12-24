#!/bin/bash
# Writes deploy-live.manifest for the committed code (HEAD).
#
#   deploy-live-manifest.sh <commit now running on the site>
#
# deploy-live.sh copies a file only while the site still has the version named
# here, so a wrong commit stops the deployment instead of overwriting anything.
# Config and removed files are not deployed: handle those by hand.
set -euo pipefail
cd "$(dirname "$0")/.."
LIVE=$(git rev-parse --verify "${1:?commit now running on the site}^{commit}")
HEAD=$(git rev-parse HEAD)
OUT=scripts/deploy-live.manifest
FOLDERS=(app bootstrap/app.php bootstrap/providers.php routes resources public database/migrations)

hash_at() { git show "$1:$2" | sha256sum | cut -d' ' -f1; }
{
    echo "# commit $HEAD"
    echo '# <sha256 on the site, or NEW> <sha256 in the release> <path>'
    git diff --no-renames --name-only --diff-filter=AMT "$LIVE" "$HEAD" -- "${FOLDERS[@]}" | while read -r path; do
        old=NEW; if git cat-file -e "$LIVE:$path" 2>/dev/null; then old=$(hash_at "$LIVE" "$path"); fi
        echo "$old $(hash_at "$HEAD" "$path") $path"
    done
} > "$OUT.tmp"
mv "$OUT.tmp" "$OUT"
echo "$(grep -vc '^#' "$OUT") files, release ${HEAD:0:8}, from ${LIVE:0:8}"
git diff --no-renames --name-only --diff-filter=D "$LIVE" "$HEAD" -- "${FOLDERS[@]}" | sed 's/^/not deployed, removed in Git: /'
git diff --no-renames --name-only "$LIVE" "$HEAD" -- config composer.lock | sed 's/^/not deployed, needs a manual step: /'
