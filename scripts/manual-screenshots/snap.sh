#!/usr/bin/env bash
# Snapshots of the manual demo database, so a screenshot scene can be resumed or re-run.
# usage: snap.sh <project-dir> save|load NAME     (demo database only; snapshots kept in ./pages/snaps)
# Works only on the demo database sru_asset_tracking_manual; `load` overwrites that database.
set -e
PROJ="$1"; ACT="$2"; NAME="$3"
ENV="$PROJ/.env"
get() { grep -E "^$1=" "$ENV" | head -1 | cut -d= -f2- | sed 's/^"//;s/"$//'; }
[ "$(get APP_ENV)" = "production" ] && { echo "refusing: APP_ENV=production"; exit 1; }
BIN="/d/laragon/bin/mysql/mysql-8.4.13-winx64/bin"
DUMP="mysqldump"; CLI="mysql"
[ -n "$BIN" ] && { DUMP="$BIN/mysqldump"; CLI="$BIN/mysql"; }
ARGS=(-h"$(get DB_HOST)" -P"$(get DB_PORT)" -u"$(get DB_USERNAME)" )
PW="$(get DB_PASSWORD)"; [ -n "$PW" ] && ARGS+=(-p"$PW")
DB=sru_asset_tracking_manual  # fixed: never touch the database named in .env
DIR="$(dirname "$0")/pages/snaps"; mkdir -p "$DIR"
case "$ACT" in
  save) "$DUMP" "${ARGS[@]}" --single-transaction --routines --no-tablespaces "$DB" > "$DIR/$NAME.sql" 2>/dev/null; echo "saved $NAME";;
  load) "$CLI" "${ARGS[@]}" "$DB" < "$DIR/$NAME.sql" 2>/dev/null; echo "loaded $NAME";;
  *) echo "usage: snap.sh <project-dir> save|load NAME"; exit 1;;
esac
