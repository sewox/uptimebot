<?php

namespace App\Http\Controllers;

use App\Support\AppUpdater;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;

class UpdateController extends Controller
{
    /**
     * GitHub Releases üzerinden yeni sürüm olup olmadığını kontrol eder.
     */
    public function check(): RedirectResponse
    {
        $updater = app(AppUpdater::class);
        $current = $updater->currentVersion();
        $latest = $updater->latestVersion();

        if ($latest === null) {
            return back()->with('error', __('Güncelleme kontrolü yapılamadı: GitHub Releases erişilemedi.'));
        }

        $updater->rememberLatestVersion($latest);
        $updater->rememberCheckTime();

        if (version_compare($latest, $current, '<=')) {
            return back()->with('success', __('Uygulama güncel: v:current', ['current' => $current]));
        }

        return back()->with('success', __('Yeni sürüm mevcut: v:current → v:latest. Güncellemeyi başlatmak için “Şimdi Güncelle” butonunu kullan.', ['current' => $current, 'latest' => $latest]));
    }

    /**
     * Yeni sürüm varsa güncellemeyi başlatır; hata olursa geri döner.
     */
    public function apply(): RedirectResponse
    {
        $updater = app(AppUpdater::class);
        $current = $updater->currentVersion();
        $latest = $updater->latestVersion();

        if ($latest === null) {
            return back()->with('error', __('Güncelleme başlatılamadı: GitHub Releases erişilemedi.'));
        }

        $updater->rememberLatestVersion($latest);
        $updater->rememberCheckTime();

        if (version_compare($latest, $current, '<=')) {
            return back()->with('success', __('Uygulama zaten güncel: v:current', ['current' => $current]));
        }

        try {
            $updater->update($latest);
        } catch (\Throwable) {
            try {
                $updater->rollback($current);
            } catch (\Throwable) {
                // Geri dönüş de başarısız oldu; kullanıcıya yine de hata bildirilir.
            }

            AuditLogger::record('update.failed', null, "v{$latest}");

            return back()->with('error', __('Güncelleme başarısız oldu; v:current sürümüne geri dönüldü.', ['current' => $current]));
        }

        AuditLogger::record('update.applied', null, "v{$latest}");

        return back()->with('success', __('Uygulama v:latest sürümüne güncellendi. Yeni kodun etkinleşmesi için sunucuda "git pull && docker compose up -d --build" çalıştır.', ['latest' => $latest]));
    }
}
