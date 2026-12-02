# Eyes Platform — Deployment & Scaling Runbook (M13)

## 1. Current Hosting (cPanel / WHM)
- **App Root**: `/home/egdr/ai.egdr.net`
- **PHP Binary**: `/usr/local/bin/ea-php84`
- **Cron Schedule**: `* * * * * cd /home/egdr/ai.egdr.net && /usr/local/bin/ea-php84 artisan schedule:run >> /dev/null 2>&1`
- **Pre-Deploy Mandatory Steps**:
  1. `mysqldump "$DB_NAME" | gzip > /home/egdr/backups/ai_egdr_$(date +%Y%m%d_%H%M%S).sql.gz`
  2. `git pull origin <branch>` & upload `public/build`
  3. `/usr/local/bin/ea-php84 artisan migrate --force`
  4. Clear & warm caches: `view:clear`, `cache:clear`, `config:cache`, `route:cache`
  5. Verify `curl -I https://ai.egdr.net/health` returns `200 OK`

## 2. Backup Restoration Drill
```bash
gunzip -c /home/egdr/backups/<backup_file>.sql.gz | mysql "$DB_NAME"
```

## 3. VPS Scaling Path (When Concurrent Load Exceeds Shared Hosting)
- Move database queue to Redis (`QUEUE_CONNECTION=redis`) with Horizon / Supervisor (`numprocs=4`).
- Offload `ScheduledProjectAuditJob` and `GeoMonitorService` batch scans to dedicated queue workers.
- Add MySQL read replica for analytics & reporting queries.
