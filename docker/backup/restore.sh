#!/bin/sh
set -eu

ARCHIVE="${1:?usage : restore.sh /backups/babyfoot-AAAAMMJJTHHMMSSZ.dump | /backups/uploads-AAAAMMJJTHHMMSSZ.tar.gz}"
HOST="${POSTGRES_HOST:-db}"
UPLOADS="${UPLOADS_DIR:-/uploads}"

[ -f "$ARCHIVE" ] || { echo "fichier introuvable : $ARCHIVE" >&2; exit 1; }

confirm() {
    printf 'Tapez « %s » pour confirmer : ' "$1"
    read -r answer
    [ "$answer" = "$1" ] || { echo "annulé."; exit 1; }
}

case "$ARCHIVE" in
    *.dump)
        : "${POSTGRES_USER:?POSTGRES_USER est requis}"
        : "${POSTGRES_DB:?POSTGRES_DB est requis}"
        : "${PGPASSWORD_FILE:?PGPASSWORD_FILE est requis}"
        PGPASSWORD="$(cat "$PGPASSWORD_FILE")"
        export PGPASSWORD

        pg_restore --list "$ARCHIVE" >/dev/null
        cat <<WARNING

  Restauration de $ARCHIVE dans $POSTGRES_DB sur $HOST.
  Toutes les tables du dump seront supprimées puis recréées : tout ce qui a été écrit
  depuis ce dump sera perdu. Arrêtez l'API avant :

      docker compose -f docker-compose.prod.yml --env-file .env.production stop php api

WARNING
        confirm "$POSTGRES_DB"
        pg_restore -h "$HOST" -U "$POSTGRES_USER" -d "$POSTGRES_DB" \
            --clean --if-exists --no-owner --no-privileges --single-transaction "$ARCHIVE"
        ;;
    *.tar.gz)
        [ "$(id -u)" = 0 ] || { echo "les images se restaurent en root : ajoutez --user root" >&2; exit 1; }
        tar -tzf "$ARCHIVE" >/dev/null
        echo "Restauration de $ARCHIVE dans $UPLOADS : les images existantes portant le même nom seront remplacées."
        confirm uploads
        tar -xzf "$ARCHIVE" -C "$UPLOADS"
        chown -R 33:33 "$UPLOADS"
        ;;
    *)
        echo "format inconnu : $ARCHIVE" >&2
        exit 1
        ;;
esac

echo "Restauré. Relancez l'application :"
echo "    docker compose -f docker-compose.prod.yml --env-file .env.production up -d"
