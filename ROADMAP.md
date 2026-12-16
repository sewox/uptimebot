# UptimeBot — Yol Haritası (Takip Dokümanı)

> Bu doküman UptimeBot’un ürün ve teknik eksikliklerini takip etmek için kullanılır.  
> `[x]` = tamamlandı · `[ ]` = henüz tamamlanmadı / ilerleyebilir.

## İlk eklenmesi gerekenler

- [x] Bakım pencereleri — Deploy/bakım sırasında gereksiz alarmları engeller, status sayfasında “planlı bakım” gösterir
- [x] SSL sertifika ve domain bitiş takibi — Sertifika bitince site çökmeden önce haber verir
- [x] Heartbeat / cron izleme — Yedekleme, cron job, queue gibi işlerin çalışıp çalışmadığını izler. Uptime Robot’un en çok kullanılan özelliklerinden
- [x] Daha fazla alarm kanalı — Slack, Discord, Teams, ntfy, Gotify. Self-hosted kullanımda ntfy/Gotify özellikle mantıklı

## Ürünü bir üst seviyeye taşıranlar

- [x] Status page aboneleri: E-posta aboneliği, double opt-in, yeni kesinti ve çözüm bildirimleri, unsubscribe linki.
- [x] Incident güncellemeleri: Manuel incident açma, zaman çizelgesi, “inceliyoruz / düzeltildi” güncellemeleri, postmortem notu.

## Teknik olarak güçlendirenler

- [x] API ve kişisel erişim token’ları: Sanctum zaten kurulu. Monitör oluşturma, sonuç okuma, incident listeleme ve status page verisi için REST API.
- [x] Kendi kendini güncelleme: `app:check-updates` (6 saatte bir) + `app:update`, `app_versions` tablosu, Inertia `appVersion` paylaşımı ve admin UI’da sürüm göstergesi.

## Gelişmiş HTTP kontrolleri

- [x] Gelişmiş HTTP kontrolleri: Header gönderimi, Basic Auth / Bearer token, POST/PUT gövde, beklenen yanıt gövdesi / regex doğrulaması, maksimum yanıt süresi eşiği.

## SLA ve Error Budget

- [x] SLA hedefi (%): Monitör bazlı SLA yüzdesi, 30 günlük uptime ile karşılaştırma, SLA ihlali bildirimi (presenter + UI).

## Çok konumlu kontrol / agent

- [x] MVP — Bölgeler (regions) tabanlı kontrol fan-out’u: `monitor_regions` tablosu, region bilgili check kayıtları, per-region `RunMonitorCheck` dispatch’ı ve varsayılan bölge backfill’i.

## En büyük fark yaratacak ama daha büyük iş

- [x] Çok konumlu kontrol / agent yapısı: Probe agent'lar (`agent/uptimebot-agent.php`) bölge bazlı kontrolleri merkezi API'ye gönderir; çok bölgeli monitörlerde sonuçlar kova bazında çoğunluk oyuyla (beraberlikte up) sonuçlandırılır, yarım kalan kovalar `checks:decide` ile zaman aşımında kapatılır.

## Bu tur eklenen tamamlandı maddeleri

- [x] Admin “İletişim” merkezi sayfası (`/communication`)
- [x] Public API + API token’ları (`/api/v1/*`: monitors, incidents, tokens)
