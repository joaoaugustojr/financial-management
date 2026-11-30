#!/usr/bin/env bash
# Daily backup of the local production database. Run from the production folder:
#   /path/to/repo/deploy/backup.sh /mnt/c/Users/<you>/financial-management-backups
# Keeps the newest 30 dumps. Restore one with the app stopped:
#   docker compose stop app scheduler
#   docker compose exec -T pgsql sh -c 'pg_restore --clean --if-exists -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < <file>.dump
#   docker compose start app scheduler
set -euo pipefail

backup_dir="${1:?usage: backup.sh <backup-dir>}"
keep=30

mkdir -p "$backup_dir"
target="$backup_dir/financial-management-$(date +%Y-%m-%d-%H%M%S).dump"

trap 'rm -f "$target.partial"' EXIT

# Dump to a temp file first, so a failed dump never counts as a backup or rotates a good one out.
docker compose exec -T pgsql sh -c 'pg_dump -Fc -U "$POSTGRES_USER" "$POSTGRES_DB"' > "$target.partial"
mv "$target.partial" "$target"

ls -1t "$backup_dir"/financial-management-*.dump | tail -n +$((keep + 1)) | xargs -r rm --

echo "Backup written to $target"
