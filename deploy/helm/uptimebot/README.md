# UptimeBot Helm chart

Deploys UptimeBot (app, queue worker, scheduler) to Kubernetes. PostgreSQL
is external — point `config.DB_HOST` at your database (or install a chart
such as Bitnami PostgreSQL alongside).

## Install

```bash
# 1. Build and push the image (from the repository root)
docker build -t ghcr.io/sewox/uptimebot:1.1.1 .
docker push ghcr.io/sewox/uptimebot:1.1.1

# 2. Generate an APP_KEY if you don't have one
#    php -r "echo 'base64:'.base64_encode(random_bytes(32));"

# 3. Install / upgrade
helm upgrade --install uptimebot deploy/helm/uptimebot \
  --set image.repository=ghcr.io/sewox/uptimebot \
  --set image.tag=1.1.1 \
  --set secrets.appKey="base64:..." \
  --set secrets.dbPassword="your-db-password" \
  --set config.DB_HOST=postgres-host \
  --set config.APP_URL=https://status.example.com \
  --set ingress.enabled=true \
  --set ingress.host=status.example.com
```

Instead of chart-managed secrets you can set `existingSecret=<name>` with a
pre-created Secret containing `APP_KEY` and `DB_PASSWORD`.

## Notes

- Database migrations run automatically when the app pod starts
  (`RUN_MIGRATIONS=true` on the app deployment only).
- The scheduler deployment must run **exactly once** — do not scale it.
- The in-app Settings updater only stamps the version in the database;
  on Kubernetes, upgrades are image rollout: bump `image.tag` and
  `helm upgrade` (Settings shows the matching runtime command).
- Storage (uploaded status-page logos) lives on the PVC mounted at
  `/app/storage`.
- The application image serves via `php artisan serve` (same as the
  Docker Compose setup); put it behind your ingress as usual.
