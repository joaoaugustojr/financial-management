#!/usr/bin/env bash
# Ships the current repo code to local production. Run from the production folder:
#   /path/to/repo/deploy/deploy.sh <backup-dir>
# Builds an image tagged with the current date and time, backs up the database, then switches
# APP_IMAGE_TAG and restarts (migrations run on boot). Roll back by restoring the old tag in .env
# and running `docker compose up -d`.
set -euo pipefail

backup_dir="${1:?usage: deploy.sh <backup-dir>}"
repo="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
tag="$(date +%Y.%m.%d-%H%M)"

[ -f .env ] || { echo "Run from the production folder (no .env here)." >&2; exit 1; }

docker build -t "financial-management:$tag" "$repo"
"$repo/deploy/backup.sh" "$backup_dir"

previous="$(grep '^APP_IMAGE_TAG=' .env | cut -d= -f2)"
sed -i "s#^APP_IMAGE_TAG=.*#APP_IMAGE_TAG=$tag#" .env
docker compose up -d --wait

echo "Deployed $tag (previous: $previous)."
