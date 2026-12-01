#!/usr/bin/env bash
# Ships the committed repo code to local production:
#   deploy/deploy.sh
# The production folder and backup folder come from deploy/deploy.env (copy deploy.env.example).
# Builds an image tagged with the current date and time, backs up the database, then switches
# APP_IMAGE_TAG and restarts (migrations run on boot). Roll back by restoring the old tag in .env
# and running `docker compose up -d` in the production folder.
set -euo pipefail

repo="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
config="$repo/deploy/deploy.env"

[ -f "$config" ] || { echo "Missing $config (copy deploy/deploy.env.example)." >&2; exit 1; }
# shellcheck source=/dev/null
source "$config"
: "${PRODUCTION_DIR:?set PRODUCTION_DIR in $config}" "${BACKUP_DIR:?set BACKUP_DIR in $config}"

[ -z "$(git -C "$repo" status --porcelain)" ] || { echo "Uncommitted changes: commit before deploying." >&2; exit 1; }

cd "$PRODUCTION_DIR"
[ -f .env ] || { echo "No .env in $PRODUCTION_DIR." >&2; exit 1; }

tag="$(date +%Y.%m.%d-%H%M)"
docker build -t "financial-management:$tag" "$repo"
"$repo/deploy/backup.sh" "$BACKUP_DIR"

previous="$(grep '^APP_IMAGE_TAG=' .env | cut -d= -f2)"
sed -i "s#^APP_IMAGE_TAG=.*#APP_IMAGE_TAG=$tag#" .env
docker compose up -d --wait

echo "Deployed $tag (previous: $previous)."
