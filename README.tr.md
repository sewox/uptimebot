# UptimeBot

<p align="center">
  <img src="https://img.shields.io/github/v/release/sewox/uptimebot?label=son%20s%C3%BCr%C3%BCm" alt="Son sürüm">
  <img src="https://img.shields.io/github/license/sewox/uptimebot" alt="Lisans: MIT">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/github/stars/sewox/uptimebot" alt="GitHub yıldızları">
</p>

**Kendi sunucunuzda çalışan, self-hosted uptime izleme ve herkese açık durum sayfaları.**
Sitelerinizi, API'lerinizi, TCP portlarınızı ve cron işlerinizi izleyin — bir şey çöktüğünde e-posta, Telegram, Slack, Discord, webhook veya ntfy ile haber alın ve kullanıcılarınız için markalı bir durum sayfası yayınlayın. UptimeRobot, Better Stack ve StatusCake'e self-hosted bir alternatif.

🌐 **Website:** <https://uptimebot.syntropycorp.tech> · **Arayüz:** Türkçe / English — her kullanıcı üstteki değiştiriciden dilini seçer

[English](README.md) · [Türkçe](README.tr.md)

## ✨ Özellikler

- **Beş monitör türü**
  - HTTP / HTTPS — durum kodu, yanıt süresi, yöntem (GET/HEAD/POST)
  - Anahtar kelime — yanıt gövdesinde metin arama
  - TCP port — bağlantı kontrolü
  - SSL sertifikası — ayarlanabilir uyarı eşiğiyle süre takibi
  - Heartbeat / cron — zamanlanmış işinizin ping göndermesini bekler
- **Gelişmiş HTTP kontrolleri** — özel başlıklar, Basic Auth / Bearer token, POST/PUT/PATCH için JSON gövde, beklenen gövde ve regex eşleşmesi, azami yanıt süresi eşiği
- **Esnek kontroller** — 1 dakikadan 1 saate aralıklar, ardışık hata/düzelme eşikleri, monitör bazlı SLA hedefi (örn. %99,9) ve ihlal tespiti
- **Bakım pencereleri** — planlı çalışma sırasında kontroller kaydedilmeye devam ederken kesinti ve alarmlar bastırılır
- **Kesinti yönetimi** — kesintiler otomatik açılır ve kapanır, manuel kesinti oluşturma, herkese açık/iç güncellemeler (`İnceleniyor → Tespit edildi → İzleniyor → Çözüldü`), ekip notları
- **Herkese açık durum sayfaları** — 90 günlük uptime çubukları, açık ve geçmiş kesintiler, yaklaşan bakımlar ve çift onaylı e-posta abonelikleri (onay + abonelikten çıkma bağlantıları) içeren markalı sayfalar
- **Bildirim kanalları** — E-posta, Telegram, Webhook (HMAC-SHA256 imzalı), Slack, Discord, ntfy — test bildirimi gönderimiyle
- **İletişim merkezi** — kesintiler, durum sayfaları, aboneler ve kanallar tek yönetici görünümünde
- **Projeler ve ekip** — monitörleri proje bazında gruplama; yönetici tarafından yönetilen kullanıcılar (açık kayıt yoktur)
- **Salt okunur REST API** — kişisel API token'larıyla monitörler ve kesintiler için `/api/v1`
- **Otomatik güncelleme** — GitHub Releases'ı haftalık kontrol eder (veya Ayarlar'dan manuel), kendini günceller ve hata durumunda geri döner

## 📸 Ekran Görüntüleri

Ekran görüntüleri Türkçe arayüzü gösterir; İngilizce arayüz dahildir ve her kullanıcı tarafından seçilebilir.

### Herkese açık durum sayfası

![Public Status Page](screenshots/01-public-status.png)

### Yönetici girişi

![Admin Login](screenshots/02-admin-login.png)

### Yönetici paneli

![Admin Dashboard](screenshots/03-admin-dashboard.png)

## 🛠 Teknoloji Yığını

- PHP 8.3+ (Docker image: PHP 8.5) / Laravel 13
- Inertia.js + React 19 + TypeScript + Tailwind CSS 4
- Docker Compose ile PostgreSQL 17 (yerel geliştirmede SQLite)
- Docker Compose: `app` + `worker` (kuyruk) + `scheduler` (zamanlayıcı) + `db`

## 🚀 Hızlı Başlangıç (Docker)

```bash
git clone https://github.com/sewox/uptimebot.git
cd uptimebot
cp .env.example .env

# APP_KEY'i .env'e üretin (yerelde PHP'niz varsa `php artisan key:generate` de çalıştırabilirsiniz)
sed -i.bak "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" .env && rm .env.bak

docker compose up -d --build --wait   # migration'lar açılışta otomatik çalışır

# İlk yönetici kullanıcısını oluşturun (--password verilmezse parola üretilip yazdırılır)
docker compose exec app php artisan user:create you@example.com --admin
```

<http://localhost:8000> adresini açın ve giriş yapın. Notlar:

- Herkese açık yayınlayacaksanız ilk çalıştırmadan önce `.env` içindeki `APP_URL`'yi kendi alan adınıza ayarlayın.
- E-posta kanalları için `.env` içinde çalışır `MAIL_*` ayarları gerekir (bkz. `.env.example`).
- Yeni kurulumlarda arayüz varsayılanı İngilizcedir; üstteki dil menüsünden Türkçe'ye geçebilirsiniz.

## 💻 Yerel Geliştirme (Docker olmadan)

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate        # Varsayılan olarak SQLite (bkz. .env.example)
npm install
composer run dev           # http://localhost:8000
```

## 🔄 Güncelleme

**Ayarlar → Uygulama Güncellemesi** bölümünden (“Güncellemeleri kontrol et” / “Şimdi güncelle”) güncelleyin veya sunucuda güncelleyin:

```bash
git pull
docker compose up -d --build
```

Docker Compose kurulumları bunun yerine yardımcı betiği kullanabilir: `./scripts/deploy.sh` (çekme, derleme, açılış sağlık kontrolü). Kubernetes'te yeni imajı build edip push edin ve deployment'ı güncelleyin — Ayarlar sayfası çalışma ortamını algılar ve uygun komutu gösterir (`.env` içinde `UPTIMEBOT_UPDATE_DEPLOY_COMMAND` ile özelleştirebilirsiniz). Helm chart'ı `deploy/helm/uptimebot/` altında bulunur.

Veriler Docker volume'larında (`uptimebot-db`, `uptimebot-storage`) saklanır ve yeniden derlemelerde korunur.

## 🧪 Testler

```bash
php artisan test
```

## 📄 Lisans

MIT — detaylar `LICENSE` dosyasında.
