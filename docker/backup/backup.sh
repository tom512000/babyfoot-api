#!/bin/sh
set -eu

: "${POSTGRES_USER:?POSTGRES_USER est requis}"
: "${POSTGRES_DB:?POSTGRES_DB est requis}"
: "${PGPASSWORD_FILE:?PGPASSWORD_FILE est requis}"

PGPASSWORD="$(cat "$PGPASSWORD_FILE")"
export PGPASSWORD

HOST="${POSTGRES_HOST:-db}"
DIR="${BACKUP_DIR:-/backups}"
UPLOADS="${UPLOADS_DIR:-/uploads}"
KEEP="${BACKUP_KEEP:-14}"
INTERVAL="${BACKUP_INTERVAL_SECONDS:-86400}"

log() { echo "[backup] $(date -u '+%Y-%m-%dT%H:%M:%SZ') $*"; }

if ! touch "$DIR/.writable" 2>/dev/null; then
    cat >&2 <<ERROR
[backup] FATAL : impossible d'écrire dans $DIR

  Ce conteneur tourne avec l'uid 70 (postgres). Un dossier hôte garde ses propres droits :

      sudo mkdir -p <BACKUP_PATH> && sudo chown 70:70 <BACKUP_PATH>

ERROR
    exit 1
fi
rm -f "$DIR/.writable"

prune() {
    pattern="$1"
    total=$(find "$DIR" -maxdepth 1 -name "$pattern" | wc -l)
    if [ "$total" -gt "$KEEP" ]; then
        find "$DIR" -maxdepth 1 -name "$pattern" | sort | head -n "$((total - KEEP))" | while read -r old; do
            log "suppression de $old"
            rm -f "$old"
        done
    fi
}

run_once() {
    stamp=$(date -u '+%Y%m%dT%H%M%SZ')
    dump="$DIR/babyfoot-$stamp.dump"
    files="$DIR/uploads-$stamp.tar.gz"

    log "dump de $POSTGRES_DB depuis $HOST"
    if ! pg_dump -h "$HOST" -U "$POSTGRES_USER" -d "$POSTGRES_DB" -Fc -f "$dump.part"; then
        log "ÉCHEC : pg_dump a échoué, rien n'a été supprimé."
        rm -f "$dump.part"
        return 1
    fi
    if ! pg_restore --list "$dump.part" >/dev/null 2>&1; then
        log "ÉCHEC : dump illisible, conservé en $dump.part, rien n'a été supprimé."
        return 1
    fi
    mv "$dump.part" "$dump"
    log "écrit : $dump ($(du -h "$dump" | cut -f1))"

    if ! tar -czf "$files.part" -C "$UPLOADS" . || ! tar -tzf "$files.part" >/dev/null; then
        log "ÉCHEC : archive des images illisible, rien n'a été supprimé."
        rm -f "$files.part"
        return 1
    fi
    mv "$files.part" "$files"
    log "écrit : $files ($(du -h "$files" | cut -f1))"

    prune 'babyfoot-*.dump'
    prune 'uploads-*.tar.gz'
    log "terminé, $(find "$DIR" -maxdepth 1 -name 'babyfoot-*.dump' | wc -l) sauvegarde(s) conservée(s)"
}

log "démarrage : toutes les ${INTERVAL}s, $KEEP conservées, dans $DIR"

while true; do
    run_once || log "échec, nouvel essai dans ${INTERVAL}s"
    sleep "$INTERVAL"
done
