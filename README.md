# UptimeBot

<p align="center">
  <img src="https://img.shields.io/github/v/release/sewox/uptimebot?label=latest%20release" alt="Latest release">
  <img src="https://img.shields.io/github/license/sewox/uptimebot" alt="License: MIT">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/github/stars/sewox/uptimebot" alt="GitHub stars">
</p>

**Self-hosted uptime monitoring and public status pages, running on your own server.**
Watch your websites, APIs, TCP ports and cron jobs — get notified by email, Telegram, Slack, Discord, webhook or ntfy when something goes down, and publish a branded status page for your users. A self-hosted alternative to UptimeRobot, Better Stack and StatusCake.

🌐 **Website:** <https://uptimebot.syntropycorp.tech> · **Interface:** English / Türkçe — each user picks their language (top-right switcher)

[English](README.md) · [Türkçe](README.tr.md)

## ✨ Features

- **Five monitor types**
  - HTTP / HTTPS — status code, response time, method (GET/HEAD/POST)
  - Keyword — searches the response body for a phrase
  - TCP port — connectivity check
  - SSL certificate — expiry monitoring with a configurable warning threshold
  - Heartbeat / cron — waits for your scheduled job to ping in
- **Advanced HTTP checks** — custom headers, Basic Auth / Bearer token, JSON body for POST/PUT/PATCH, expected body & regex matching, max response-time threshold
- **Flexible checks** — intervals from 1 minute to 1 hour, consecutive error/recovery thresholds, per-monitor SLA target (e.g. 99.9%) with breach detection
- **Maintenance windows** — planned work suppresses incidents and alerts while checks keep recording
- **Incident management** — incidents open and close automatically, manual incidents, public/internal updates (`Investigating → Identified → Monitoring → Resolved`), team notes
- **Public status pages** — branded pages with 90-day uptime bars, open & recent incidents, upcoming maintenance, and double opt-in email subscriptions (confirm + unsubscribe links)
- **Notification channels** — Email, Telegram, Webhook (HMAC-SHA256 signed), Slack, Discord, ntfy — with test notifications
- **Communication hub** — incidents, status pages, subscribers and channels in one admin view
- **Projects & team** — group monitors per project; admin-managed users (no open registration)
- **Read-only REST API** — `/api/v1` for monitors and incidents with personal API tokens
- **Automatic updates** — checks GitHub Releases weekly (or manually in Settings), updates itself and rolls back on failure

## 📸 Screenshots

Screenshots show the Turkish UI; the English interface is included and selectable per user.

### Public status page

![Public Status Page](screenshots/01-public-status.png)

### Admin login

![Admin Login](screenshots/02-admin-login.png)

### Admin dashboard

![Admin Dashboard](screenshots/03-admin-dashboard.png)

## 🛠 Tech stack

- PHP 8.3+ (Docker image: PHP 8.5) / Laravel 13
- Inertia.js + React 19 + TypeScript + Tailwind CSS 4
- PostgreSQL 17 via Docker Compose (SQLite for local development)
- Docker Compose: `app` + `worker` (queue) + `scheduler` + `db`

## 🚀 Quickstart (Docker)

```bash
git clone https://github.com/sewox/uptimebot.git
cd uptimebot
cp .env.example .env

# Generate APP_KEY into .env (or run `php artisan key:generate` if you have PHP locally)
sed -i.bak "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" .env && rm .env.bak

docker compose up -d --build --wait   # migrations run automatically on startup

# Create the first admin user (a password is generated and printed if you omit --password)
docker compose exec app php artisan user:create you@example.com --admin
```

Open <http://localhost:8000> and sign in. Notes:

- Set `APP_URL` in `.env` to your domain before the first start if you serve it publicly.
- Email channels need working `MAIL_*` settings in `.env` (see `.env.example`).
- The interface defaults to English for new installs; switch to Türkçe from the language menu in the header.

## 💻 Local development (without Docker)

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate        # SQLite by default (see .env.example)
npm install
composer run dev           # http://localhost:8000
```

## 🔄 Updating

Use **Settings → App Update** (“Check for updates” / “Update now”), or update on the server:

```bash
git pull
docker compose up -d --build
```

Docker Compose installs can use the helper instead: `./scripts/deploy.sh` (pull, build, startup health check). On Kubernetes, build and push a new image and roll out the deployment — the Settings page detects the runtime and shows the matching command (override with `UPTIMEBOT_UPDATE_DEPLOY_COMMAND` in `.env`). A Helm chart is available at `deploy/helm/uptimebot/`.

Data lives in Docker volumes (`uptimebot-db`, `uptimebot-storage`) and is preserved across rebuilds.

## 🧪 Tests

```bash
php artisan test
```

## 📄 License

MIT — see the `LICENSE` file.
