# UptimeBot

<p align="center">
  <img src="https://img.shields.io/badge/UptimeBot-self--hosted-0A0A0A?logo=laravel&logoColor=white" alt="UptimeBot">
  <img src="https://img.shields.io/badge/status-production-brightgreen" alt="Status">
</p>

**UptimeBot** — kendi sunucunuzda çalıştırabileceğiniz, self-hosted bir uptime monitoring ve status page platformudur. UptimeRobot, Better Stack ve StatusCake alternatifleri.

🌐 **Website:** <https://uptimebot.syntropycorp.tech>

## ✨ Özellikler

- **Monitör tipleri**
  - HTTP / HTTPS (status kodu, yanıt süresi, keyword)
  - Anahtar Kelime (sayfa içeriği kontrolü)
  - Port (TCP) erişim kontrolü
  - SSL / Sertifika süresi ve issuer takibi
  - Heartbeat / Cron ping izleme
- **Gelişmiş HTTP kontrolleri**
  - Header gönderimi (`Key: Value`)
  - Basic Auth ve Bearer token desteği
  - POST / PUT / PATCH isteklerine JSON gövde gönderimi
  - Beklenen yanıt gövdesi / regex doğrulaması
  - Maksimum yanıt süresi eşiği (`max_response_time_ms`)
- **SLA hedefi** — monitör bazlı SLA yüzdesi (ör. %99.9) ve SLA ihlali tespiti
- **Bakım pencereleri** — planlı bakım sırasında gereksiz alarmlar engellenir
- **Incident yönetimi** — manuel incident açma, durum güncellemeleri (`investigating` → `identified` → `monitoring` → `resolved`), postmortem notu
- **Status page** — herkese açık izleme sayfası, e-posta abonelikleri (double opt-in / unsubscribe), kesinti ve çözüm bildirimleri
- **Bildirim kanalları** — E-posta, Telegram, Webhook, Slack, Discord, ntfy
- **Admin "İletişim" merkezi** — destek / iletişim formu ve ticket takibi
- **Public API** — `/api/v1` (monitor, incident, token endpoint’leri) + kişisel erişim token’ları

## 📸 Ekran Görüntüleri

### Public Status Page

![Public Status Page](screenshots/01-public-status.png)

### Admin Giriş

![Admin Giriş](screenshots/02-admin-login.png)

### Admin Dashboard

![Admin Dashboard](screenshots/03-admin-dashboard.png)

## 🛠 Teknoloji Yığını

- PHP 8.5 / Laravel 13
- Inertia.js (React 19) + TypeScript + Tailwind CSS
- PostgreSQL
- Docker Compose (`app` + `worker` + `scheduler` + `postgres`)

## 🚀 Hızlı Başlangıç

```bash
git clone git@github.com:sewox/uptimebot.git
cd uptimebot
cp .env.example .env

docker compose up -d
docker compose exec app php artisan migrate
```

- Admin: `admin@uptimebot.test` / `password`
- Local dev: `composer run dev` → http://localhost:8000

## 🧪 Testler

```bash
php artisan test
```

## 📄 Lisans

MIT — detaylar `LICENSE` dosyasında.
