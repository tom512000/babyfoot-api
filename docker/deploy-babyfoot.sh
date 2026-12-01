#!/bin/sh
set -eu

ROOT=/opt/apps/babyfoot
OWNER=$(stat -c %U "$ROOT")

exec 9>/var/lock/deploy-babyfoot.lock
flock 9

for repo in babyfoot-api babyfoot-frontend; do
    sudo -u "$OWNER" git -C "$ROOT/$repo" fetch --prune origin
    sudo -u "$OWNER" git -C "$ROOT/$repo" reset --hard origin/prod
done

cd "$ROOT/babyfoot-api"
docker compose -f docker-compose.prod.yml --env-file .env.production up -d --build --wait
docker image prune -f --filter label=com.docker.compose.project=babyfoot
docker compose -f docker-compose.prod.yml --env-file .env.production ps
