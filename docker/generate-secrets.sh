#!/bin/sh
set -e

dir="$(dirname "$0")/secrets"
mkdir -p "$dir"
chmod 700 "$dir" 2>/dev/null || true

for name in app_secret db_password jwt_passphrase; do
    file="$dir/$name"
    if [ -s "$file" ]; then
        echo "  $name : existant, conservé"
    else
        if command -v openssl >/dev/null 2>&1; then
            openssl rand -hex 32 | tr -d '\n' > "$file"
        else
            head -c 32 /dev/urandom | od -An -tx1 | tr -d ' \n' > "$file"
        fi
        echo "  $name : généré"
    fi
    chmod 644 "$file" 2>/dev/null || true
done
