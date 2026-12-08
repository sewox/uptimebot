---
paths:
  - '**/*'
---

# General

## Rebuild local Docker deployment after every code change
After every code change (PHP, JS, routes, config), rebuild and restart the local Docker deployment so the user can see it at http://localhost:8001. Run `composer local:deploy` (equivalent: `APP_PORT=8001 APP_URL=http://localhost:8001 docker compose up -d --build --wait`). Never use `docker compose down -v`; data lives in the uptimebot-db volume and must be preserved. The dev server at http://localhost:8000 is separate from the Docker deployment.
