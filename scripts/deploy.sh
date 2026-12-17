#!/usr/bin/env bash
# UptimeBot deploy scripti (Docker Compose kurulumları için).
# Kullanim:  ./scripts/deploy.sh            (main'i ceker, derler, baslatir, saglik kontrolu yapar)
#            ./scripts/deploy.sh --no-pull  (sadece mevcut kodu yeniden derler)
# Ortam degiskenleri:
#   APP_DIR  - depo kok dizini (varsayilan: bu scriptin ust dizini)
#   URL      - saglik kontrolu adresi (varsayilan: http://localhost:8000/login)
# Kubernetes kullanicilari bu scripti kullanmaz; yeni imaji build edip
# push edin ve deployment'i guncelleyin (UPTIMEBOT_UPDATE_DEPLOY_COMMAND
# ile Settings ekranindaki oneriyi ozellestirebilirsiniz).
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="${APP_DIR:-$(dirname "$SCRIPT_DIR")}"
URL="${URL:-http://localhost:8000/login}"
cd "$APP_DIR"

# docker icin sudo gerekiyorsa otomatik kullan
if docker info >/dev/null 2>&1; then DC="docker compose"; DOCKER="docker"; else DC="sudo docker compose"; DOCKER="sudo docker"; fi

PULL=1; [ "${1:-}" = "--no-pull" ] && PULL=0
PREV="$(git rev-parse --short HEAD)"
echo "==> Mevcut surum: $PREV"

if [ "$PULL" = 1 ]; then
  STASHED=0
  if ! git diff --quiet || ! git diff --cached --quiet; then
    echo "==> Yerel degisiklikler gecici olarak saklaniyor (git stash)"
    git stash push -m "deploy-$(date +%F-%H%M%S)" >/dev/null
    STASHED=1
  fi
  git fetch --all --tags --prune
  git pull --ff-only
  if [ "$STASHED" = 1 ]; then
    echo "==> Yerel degisiklikler geri aliniyor (git stash pop)"
    git stash pop || { echo "HATA: stash pop catisti. Elle coz: git status"; exit 1; }
  fi
fi
NEW="$(git rev-parse --short HEAD)"
echo "==> Yeni surum: $NEW"

# Disk dolarsa build "no space left on device" ile dusuyor; yer acmak icin
# build cache temizlenir. Bos alan azsa tumu, degilse sadece eski kayitlar.
AVAIL_KB="$(df -P . | awk 'NR == 2 { print $4 }')"
if [ -n "$AVAIL_KB" ] && [ "$AVAIL_KB" -lt 2097152 ]; then
    echo "==> Bos alan az (${AVAIL_KB} KB), tum build cache temizleniyor"
    $DOCKER builder prune -af >/dev/null 2>&1 || true
    $DOCKER image prune -f >/dev/null 2>&1 || true
else
    echo "==> Eski build cache temizleniyor (48 saatten eski kayitlar)"
    $DOCKER builder prune -af --filter until=48h >/dev/null 2>&1 || true
fi

echo "==> Derleniyor ve baslatiliyor"
$DC up -d --build

echo "==> Saglik kontrolu bekleniyor"
OK=0
for i in $(seq 1 30); do
  CODE="$(curl -s -o /dev/null -w '%{http_code}' --max-time 5 "$URL" || true)"
  if [ "$CODE" = "200" ]; then OK=1; break; fi
  sleep 4
done

if [ "$OK" = 1 ]; then
  echo "==> Basarili: $PREV -> $NEW  ($URL 200)"
  $DC ps --format 'table {{.Service}}\t{{.Status}}'
  docker image prune -f >/dev/null 2>&1 || sudo docker image prune -f >/dev/null 2>&1 || true
else
  echo "HATA: site cevap vermedi (son kod: ${CODE:-yok}). Loglar:"
  $DC logs --tail=40 app || true
  echo "Geri almak icin:  git checkout $PREV && $0 --no-pull"
  exit 1
fi
