# Academate Deployment & Operations Guide

## 1. Branch & Release Workflow (GitHub Flow)

- **`main`** is the protected production branch. Every push to `main` (outside documentation-only edits) triggers `.github/workflows/deploy.yml` to run tests, build/push Docker images to GHCR, and deploy to `/opt/academate` on the VPS.
- **Feature & bugfix work** should happen on short-lived branches such as `feat/<topic>` or `fix/<topic>` and merge into `main` via Pull Request.
- Opening a Pull Request against `main` runs the `test` job (SQLite test suite, MySQL 8.0 schema integration test, TypeScript check, and Nuxt static build check) **without** pushing production images or touching the VPS.

### Recommended GitHub Branch Protection (`main`)

In GitHub **Settings → Branches → Add branch protection rule** (or **Rules → Rulesets**):

- Branch name pattern: `main`
- Enable **Require a pull request before merging**
- Enable **Require status checks to pass before merging** and add the `test` check
- Enable **Do not allow bypassing the above settings** (optional if working solo, recommended for teams)
- Block force pushes and branch deletions

## 2. Automated MySQL Backups on the VPS

Every deployment syncs `deploy/backup-mysql.sh` to `/opt/academate/backup-mysql.sh` and marks it executable.

### Enable Daily Cron Job (VPS)

Run on the VPS:

```bash
# Test manually once first
sudo /opt/academate/backup-mysql.sh
ls -lh /opt/academate/backups

# Schedule daily at 02:00 UTC (09:00 WIB) with 14-day retention
(crontab -l 2>/dev/null; echo "0 2 * * * /opt/academate/backup-mysql.sh >> /var/log/academate-backup.log 2>&1") | crontab -
```

### Restore From a Backup (Emergency)

```bash
gunzip -c /opt/academate/backups/academate-YYYYMMDDTHHMMSSZ.sql.gz | \
  docker compose -f /opt/academate/docker-compose.prod.yml exec -T mysql \
  sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -uroot "$MYSQL_DATABASE"'
```
