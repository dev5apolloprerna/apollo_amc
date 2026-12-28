#!/usr/bin/env bash
# Copy nightly backups to another location with rclone (https://rclone.org): S3, Backblaze B2, Google Drive, another server…
# One-time: `rclone config` and create a remote called "offsite". Keeps the remote in sync (deletes what was pruned locally after 30 days).
set -euo pipefail
SRC="${SRC:-/var/www/apollo-amc/backend/storage/app/private/backups}"
DEST="${DEST:-offsite:apollo-amc-backups}"
rclone copy "$SRC" "$DEST" --include "apollo-backup-*.zip" --transfers 2 --log-level INFO
rclone delete "$DEST" --min-age 30d --include "apollo-backup-*.zip" --log-level INFO
