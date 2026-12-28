# Deployment kit

Ready-to-edit server files for Ubuntu 24.04 + Nginx + PHP-FPM 8.3 + MySQL 8. Full walkthrough: `docs/deployment/deployment.md`; go-live list: `docs/deployment/go-live-checklist.md`.

| File | Goes to |
|---|---|
| `nginx/api.conf` | `/etc/nginx/sites-available/apollo-api` (API, Laravel `public/`) |
| `nginx/web.conf` | `/etc/nginx/sites-available/apollo-web` (React build `web/dist`) |
| `supervisor/apollo-worker.conf` | `/etc/supervisor/conf.d/` (queue worker) |
| `crontab.txt` | `crontab -u www-data -e` (Laravel scheduler: reminders, sweeps, nightly backup) |
| `deploy.sh` | run on the server for each release |
| `backup-offsite.sh` | optional nightly copy of backups to another machine / cloud with rclone |

Replace `amc.example.com` / `api.amc.example.com` and `/var/www/apollo-amc` with your own values.
