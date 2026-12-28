# Backups and restore

## What is backed up
`php artisan apollo:backup` creates `apollo-backup-YYYYMMDD-HHMMSS.zip` containing
- `database.sql` — full MySQL dump (uses `mysqldump`; falls back to a built-in PHP dump if mysqldump is not found),
- `files/…` — everything on the private disk: logos, service photos, signatures, complaint files, import files.

It runs automatically every night at **02:30** (Laravel scheduler) and keeps **14 days** (`BACKUP_KEEP_DAYS`; the newest three are always kept). Super Admin → **Backups** lists them, runs one on demand and downloads them.

| Setting (.env) | Meaning |
|---|---|
| `BACKUP_DISK` | `local` = `storage/app/private/backups`. For off-site, configure an `s3` disk (`composer require league/flysystem-aws-s3-v3`, `AWS_*` vars) and set `BACKUP_DISK=s3`. |
| `BACKUP_KEEP_DAYS` | Retention (default 14). |
| `BACKUP_MYSQLDUMP_PATH` | Full path to mysqldump if it is not on PATH (auto-detected on WAMP). |
| `BACKUP_INCLUDE_FILES` | `false` to back up only the database. |

**Off-site copy is essential**: a backup on the same disk does not survive a server loss. Use `BACKUP_DISK=s3` or `deploy/backup-offsite.sh` (rclone) nightly.

## Local PC (WAMP)
- Run once: `php artisan apollo:backup` → file in `C:\wamp64\www\AMC\storage\app\private\backups`.
- Automatic: keep the "Reminders" window from START.bat open (it runs the scheduler), or add a Windows Task Scheduler job that runs `php artisan schedule:run` every minute.

## Restore (practise this monthly on a test database)
1. Unzip the backup.
2. Database:
   ```bash
   mysql -u root -p -e "CREATE DATABASE apollo_amc_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   mysql -u root -p apollo_amc_restore < database.sql
   ```
   (WAMP: `C:\wamp64\bin\mysql\mysql8.x\bin\mysql.exe` or phpMyAdmin → Import.)
3. Files: copy the contents of `files/` into `storage/app/private/` of the target installation.
4. Point `.env` `DB_DATABASE` at the restored database, use the **same APP_KEY** as the backed-up system (WhatsApp tokens are encrypted with it), then `php artisan optimize:clear`.
5. Log in, open a customer, a service report photo and an invoice PDF to confirm.

Keep a copy of the production `.env` (APP_KEY, JWT secrets) in your password manager — without APP_KEY, encrypted WhatsApp credentials cannot be read after a restore (they can be re-entered).
