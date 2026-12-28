#!/bin/bash
# Enters the owner's shelf count of 2026-12-23 (28 materials) on the site, once.
#
#   live-count-2312.sh check            what would be entered; everything is rolled back
#   live-count-2312.sh apply            backs the database up, asks, then enters it
#
# COUNT=live-supplies-2312 in front of it enters the packaging that completes that count instead.
# COUNT=live-raw-2812 makes every sale take raw materials and takes off what was sold since the last filling.
# A username may follow, to record it under another admin. Run as root.
# SITE=/path and BACKUPS=/path override the folders.
set -uo pipefail
umask 077

SITE=${SITE:-/home/user/htdocs/srv2185190.hstgr.cloud}
BACKUPS=${BACKUPS:-/root/tish-backups}
PHP=${PHP:-php}
HERE=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
die() { echo "STOP: $*" >&2; exit 1; }
ROWS=$HERE/${COUNT:-live-count-2312}.php
[ -f "$ROWS" ] || die "not found: $ROWS"
[ -f "$SITE/artisan" ] || die "site not found: $SITE"
OWNER=$(stat -c %U "$SITE/artisan")
site() { # site <arguments>, the PHP comes on stdin
    local as=(); [ "$(id -un)" = "$OWNER" ] || as=(runuser -u "$OWNER" --)
    (umask 022; cd "$SITE" && "${as[@]}" "$PHP" -- "$@")
}

backup() { # backup <file.gz>
    local tmp; tmp=$(mktemp -d) || return 1
    site > "$tmp/login" <<'PHP' || { rm -rf -- "$tmp"; return 1; }
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$c = config('database.connections.'.config('database.default'));
echo $c['database'], "\n[client]\n";
foreach (['host' => 'host', 'port' => 'port', 'username' => 'user', 'password' => 'password', 'unix_socket' => 'socket'] as $k => $o) {
    if (! empty($c[$k])) echo $o, '="', addcslashes((string) $c[$k], "\\\""), "\"\n";
}
PHP
    sed 1d "$tmp/login" > "$tmp/my.cnf"
    mysqldump --defaults-extra-file="$tmp/my.cnf" --single-transaction --quick --triggers --no-tablespaces --set-gtid-purged=OFF "$(sed -n 1p "$tmp/login")" | gzip > "$1"
    local done=$?
    rm -rf -- "$tmp"
    [ $done = 0 ] && gzip -t "$1" && zcat "$1" | tail -c 200 | grep -q 'Dump completed'
}

case "${1:-}" in
    check) site check "${2:-}" < "$ROWS" ;;
    apply)
        site check "${2:-}" < "$ROWS" || die "the check did not pass; nothing was changed"
        read -r -p "Enter this count on the site? Type YES: " answer
        [ "$answer" = YES ] || die "cancelled; nothing was changed"
        file=$BACKUPS/count-$(date +%Y%m%d-%H%M%S).sql.gz
        mkdir -p "$BACKUPS" && { [ -n "${NO_BACKUP:-}" ] || backup "$file"; } || die "the backup failed; nothing was changed"
        site apply "${2:-}" < "$ROWS" || die "not entered; nothing was changed"
        echo "Backup from before it: $file" ;;
    *) sed -n '2,11p' "$0"; exit 2 ;;
esac
