#!/bin/bash
# Moves a reviewed release onto the live TISH site. The site is not a Git
# checkout, so only the files listed in deploy-live.manifest are copied, and
# only while the live copy is still the exact version the release was built on.
#
#   deploy-live.sh check              read-only: is the site ready for this release?
#   deploy-live.sh rehearse           migrations on a temporary copy of the database
#   deploy-live.sh apply              backup, copy, migrate, verify (asks first)
#   deploy-live.sh rollback <backup>  put the previous files back
#
# Run as root. SITE=/path overrides the site folder.
# .env, config, storage, uploads and customer data are never replaced.
set -uo pipefail
umask 077

HERE=$(cd "$(dirname "$0")" && pwd)
REPO=$(cd "$HERE/.." && pwd)
SITE=${SITE:-/home/user/htdocs/srv2185190.hstgr.cloud}
BACKUPS=${BACKUPS:-/root/tish-backups}
PHP=${PHP:-php}
MANIFEST=$HERE/deploy-live.manifest

say() { printf '%s\n' "$*"; }
die() { say "STOP: $*" >&2; exit 1; }

[ -f "$SITE/artisan" ] || die "site not found: $SITE"
[ -s "$MANIFEST" ] || die "manifest missing: $MANIFEST"
OWNER=$(stat -c %U "$SITE/artisan")
GROUP=$(stat -c %G "$SITE/artisan")
COMMIT=$(sed -n 's/^# commit //p' "$MANIFEST")
[ -n "$COMMIT" ] || die "manifest has no commit"

as() { # as <user> <command...>
    local u=$1; shift
    if [ "$(id -un)" = "$u" ]; then "$@"; else runuser -u "$u" -- "$@"; fi
}
repo_git() { as "$(stat -c %U "$REPO/.git")" git -C "$REPO" "$@"; }
site_artisan() { (umask 022; cd "$SITE" && as "$OWNER" "$PHP" artisan "$@"); }
entries() { grep -v '^#' "$MANIFEST"; }
hash_of() { sha256sum < "$1" | cut -d' ' -f1; }
migrations() { entries | cut -d' ' -f3 | grep '^database/migrations/' ; }

TMP=$(mktemp -d); SCRATCH_DB=; STAGE=; GRANTED=
cleanup() {
    if [ -n "$SCRATCH_DB" ]; then
        admin_sql "DROP DATABASE IF EXISTS \`$SCRATCH_DB\`" 2>/dev/null || say "Please drop the temporary database $SCRATCH_DB"
        [ -z "$GRANTED" ] || admin_sql "REVOKE ALL ON \`$SCRATCH_DB\`.* FROM $GRANTED" 2>/dev/null
    fi
    if [ -n "$STAGE" ]; then rm -rf -- "$STAGE"; fi
    rm -rf -- "$TMP"
}
trap cleanup EXIT

unpack_release() {
    mkdir -p "$TMP/new"
    entries | cut -d' ' -f3 > "$TMP/paths"
    repo_git archive "$COMMIT" $(cat "$TMP/paths") | tar -x -C "$TMP/new" || die "cannot read release $COMMIT"
    while read -r _ new path; do
        [ "$(hash_of "$TMP/new/$path")" = "$new" ] || die "release file differs from the manifest: $path"
    done < <(entries)
}

# Writes the site's own connection settings to a root-only file, never to the screen.
db_login() {
    cat > "$TMP/login.php" <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$c = config('database.connections.'.config('database.default'));
$q = fn ($v) => '"'.addcslashes((string) $v, "\\\"").'"';
echo $c['driver'], "\n", $c['database'], "\n[client]\n";
foreach (['host' => 'host', 'port' => 'port', 'username' => 'user', 'password' => 'password', 'unix_socket' => 'socket'] as $k => $o) {
    if (! empty($c[$k])) echo $o, '=', $q($c[$k]), "\n";
}
PHP
    (cd "$SITE" && as "$OWNER" "$PHP" < "$TMP/login.php") > "$TMP/login" 2> "$TMP/login.err" || die "cannot read the site's database settings"
    DRIVER=$(sed -n 1p "$TMP/login"); DB=$(sed -n 2p "$TMP/login")
    sed -n '3,$p' "$TMP/login" > "$TMP/my.cnf"
    case "$DRIVER" in mysql|mariadb) ;; *) die "unexpected database type: $DRIVER" ;; esac
    mysql --defaults-extra-file="$TMP/my.cnf" -e 'SELECT 1' "$DB" > /dev/null || die "cannot connect to the site's database"
}
dump_db() { # dump_db <file.gz>
    mysqldump --defaults-extra-file="$TMP/my.cnf" --single-transaction --quick --triggers --no-tablespaces --set-gtid-purged=OFF "$DB" | gzip > "$1" || return 1
    gzip -t "$1" && zcat "$1" | tail -c 200 | grep -q 'Dump completed'
}
# Creating the temporary database needs the database administrator.
admin_sql() { mysql "${ADMIN[@]}" -e "$1"; }
admin_login() {
    ADMIN=(--connect-timeout=10)
    admin_sql 'SELECT 1' > /dev/null 2>&1 && return 0
    local password host
    read -r -s -p "Database root password (used only for the temporary copy): " password; echo
    host=$(grep -E '^(host|port|socket)=' "$TMP/my.cnf")
    printf '[client]\nuser=root\npassword="%s"\n%s\n' "$(printf %s "$password" | sed 's/[\\"]/\\&/g')" "$host" > "$TMP/admin.cnf"
    ADMIN=(--defaults-extra-file="$TMP/admin.cnf")
    admin_sql 'SELECT 1' > /dev/null 2>&1
}

check() {
    local bad=0 ready=0 done=0 old new path now
    while read -r old new path; do
        if [ -e "$SITE/$path" ]; then now=$(hash_of "$SITE/$path"); else now=NEW; fi
        if [ "$now" = "$new" ]; then done=$((done + 1))
        elif [ "$now" = "$old" ]; then ready=$((ready + 1))
        else bad=$((bad + 1)); say "  edited on the site since the release was built: $path"; fi
    done < <(entries)
    say "Files ready to update: $ready, already updated: $done, conflicting: $bad"
    [ "$bad" = 0 ]
}
pending() { site_artisan migrate:status --no-ansi 2>/dev/null | grep -i 'pending' | awk '{print $1}'; }
check_migrations() {
    local m extra=0
    for m in $(pending); do
        if ! migrations | grep -q "/$m.php$"; then say "  other migration waiting on the site (it will not be run): $m"; extra=1; fi
    done
    say "Migrations of this release: $(migrations | wc -l)"; return 0
}

rebuild_caches() {
    site_artisan view:clear > /dev/null && site_artisan config:clear > /dev/null &&
        site_artisan route:clear > /dev/null && site_artisan event:clear > /dev/null || return 1
    [ "$HAD_CONFIG" = 1 ] && { site_artisan config:cache > /dev/null || return 1; }
    [ "$HAD_ROUTES" = 1 ] && { site_artisan route:cache > /dev/null || return 1; }
    [ "$HAD_EVENTS" = 1 ] && { site_artisan event:cache > /dev/null || return 1; }
    site_artisan queue:restart > /dev/null 2>&1
    return 0
}
remember_caches() {
    HAD_CONFIG=0; HAD_ROUTES=0; HAD_EVENTS=0
    [ -f "$SITE/bootstrap/cache/config.php" ] && HAD_CONFIG=1
    ls "$SITE"/bootstrap/cache/routes-*.php > /dev/null 2>&1 && HAD_ROUTES=1
    [ -f "$SITE/bootstrap/cache/events.php" ] && HAD_EVENTS=1
}

restore_files() { # restore_files <backup>
    local path failed=0
    tar -xpf "$1/files.tar" -C "$SITE" || failed=1
    while read -r path; do rm -f -- "$SITE/$path" || failed=1; done < "$1/new-files"
    return $failed
}

rehearse() {
    db_login; unpack_release
    admin_login || die "the database administrator login did not work; nothing was changed"
    local account; account=$(mysql --defaults-extra-file="$TMP/my.cnf" -N -e "SELECT CONCAT(QUOTE(SUBSTRING_INDEX(CURRENT_USER(),'@',1)),'@',QUOTE(SUBSTRING_INDEX(CURRENT_USER(),'@',-1)))")
    SCRATCH_DB="tish_rehearsal_$(date +%s)"
    admin_sql "CREATE DATABASE \`$SCRATCH_DB\`" || { SCRATCH_DB=; die "the temporary database could not be created; nothing was changed"; }
    admin_sql "GRANT ALL ON \`$SCRATCH_DB\`.* TO $account" && GRANTED=$account || die "the temporary database could not be opened to the site"
    say "Copying the database to a temporary one ..."
    dump_db "$TMP/copy.sql.gz" || die "the database copy failed; nothing was changed"
    zcat "$TMP/copy.sql.gz" | mysql --defaults-extra-file="$TMP/my.cnf" "$SCRATCH_DB" || die "the temporary copy could not be filled"
    rm -f "$TMP/copy.sql.gz"
    STAGE=$(mktemp -d)
    local m; for m in $(migrations); do cp "$TMP/new/$m" "$STAGE/"; done
    chmod -R a+rX "$STAGE"
    cat > "$TMP/run.php" <<'PHP'
<?php
// Runs the new migrations on the temporary copy, and refuses any other database.
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
[, $dir, $copy] = $argv;
$name = config('database.default');
$live = config("database.connections.$name.database");
config(["database.connections.$name.database" => $copy, "database.connections.$name.url" => null]);
DB::purge($name);
if ($copy === $live || DB::selectOne('select database() as d')->d !== $copy) { echo "wrong database\n"; exit(1); }
$log = function () { foreach (DB::getQueryLog() as $q) if (preg_match('/^\s*(alter|create|drop|update|insert|delete)\b/i', $q['query'])) echo '  ', $q['query'], "\n"; DB::flushQueryLog(); };
$rows = fn () => DB::table('payments')->count().' payments, '.DB::table('orders')->count().' orders, '.DB::table('restaurant_menu_items')->count().' menu items';
$before = $rows();
DB::enableQueryLog();
foreach (glob($dir.'/*.php') as $file) {
    $migration = basename($file, '.php');
    if (DB::table('migrations')->where('migration', $migration)->exists()) { echo "$migration: already on the site\n"; continue; }
    DB::flushQueryLog(); echo "$migration\n"; $start = microtime(true);
    (require $file)->up(); $log();
    printf("  took %.1f s\n", microtime(true) - $start);
}
if ($rows() !== $before) { echo "row counts changed: $before -> {$rows()}\n"; exit(1); }
echo "Rows unchanged: $before\n";
PHP
    (cd "$SITE" && as "$OWNER" "$PHP" -- "$STAGE" "$SCRATCH_DB" < "$TMP/run.php") || die "a migration FAILED on the copy; the live database is untouched"
    say "Rehearsal passed on a copy of the database. The live database was not changed."
}

apply() {
    check || die "resolve the conflicting files first; nothing was changed"
    check_migrations; db_login; unpack_release; remember_caches
    local answer
    say ""; say "This takes the site offline for a few minutes: $SITE"
    read -r -p "Is the restaurant closed and the update approved? Type YES: " answer
    [ "$answer" = YES ] || die "cancelled; nothing was changed"

    local B; B="$BACKUPS/$(date +%Y%m%d-%H%M%S)"; mkdir -p "$B" || die "cannot create $B"
    site_artisan down --retry=60 > /dev/null || die "cannot switch on maintenance mode"
    say "Backing up to $B ..."
    if ! dump_db "$B/database.sql.gz"; then site_artisan up > /dev/null; die "database backup failed; site is back online, unchanged"; fi
    : > "$B/new-files"; : > "$TMP/existing"
    local path
    while read -r _ _ path; do
        if [ -e "$SITE/$path" ]; then echo "$path" >> "$TMP/existing"; else echo "$path" >> "$B/new-files"; fi
    done < <(entries)
    if ! tar -cpf "$B/files.tar" -C "$SITE" -T "$TMP/existing" || ! check > /dev/null; then
        site_artisan up > /dev/null; die "file backup failed; site is back online, unchanged"
    fi

    undo() {
        say "$1 — putting the previous files back ..."
        if restore_files "$B" && rebuild_caches; then site_artisan up > /dev/null; say "The previous version is online again."
        else say "The site was LEFT OFFLINE. Restore from $B before running: php artisan up"; fi
        exit 1
    }
    while read -r _ _ path; do
        as "$OWNER" mkdir -p -m 755 "$(dirname "$SITE/$path")" &&
            install -o "$OWNER" -g "$GROUP" -m 644 "$TMP/new/$path" "$SITE/$path" || undo "Copying $path failed"
    done < <(entries)
    local left; left=$(check) || undo "The copied files did not verify"
    rebuild_caches || undo "Rebuilding the caches failed"
    for path in $(migrations); do
        site_artisan migrate --force --no-ansi --path="$path" || undo "Migration $path failed"
    done
    site_artisan route:list > /dev/null 2>&1 || undo "The new code does not start"
    site_artisan up > /dev/null || die "the update is in place, but maintenance mode is still on"
    say "$left"; say "Done. Site is online with release ${COMMIT:0:8}."
    say "Backup: $B"; say "To go back: bash $HERE/deploy-live.sh rollback $B"
}

rollback() {
    local B=${1:-}; [ -f "$B/files.tar" ] && [ -f "$B/new-files" ] || die "backup folder not found: $B"
    remember_caches
    local answer; read -r -p "Put back the files saved in $B? Type YES: " answer
    [ "$answer" = YES ] || die "cancelled; nothing was changed"
    site_artisan down --retry=60 > /dev/null
    restore_files "$B" && rebuild_caches || die "rollback incomplete; site left offline"
    site_artisan up > /dev/null || die "files are back, but maintenance mode is still on"
    say "The previous files are back. The added database columns stay; the old code ignores them."
    say "The database backup was not restored, so orders taken since the update are kept."
}

case "${1:-}" in
    check) check; r=$?; check_migrations; exit $r ;;
    rehearse) rehearse ;;
    apply) apply ;;
    rollback) rollback "${2:-}" ;;
    *) sed -n '2,13p' "$0"; exit 2 ;;
esac
