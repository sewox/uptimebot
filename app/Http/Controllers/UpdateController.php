<?php

namespace App\Http\Controllers;

use App\Support\AppUpdater;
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
            return back()->with('error', 'Güncelleme kontrolü yapılamadı: GitHub Releases erişilemedi.');
        }

        $updater->rememberLatestVersion($latest);
        $updater->rememberCheckTime();

        if (version_compare($latest, $current, '<=')) {
            return back()->with('success', "Uygulama güncel: v{$current}");
        }

        return back()->with('success', "Yeni sürüm mevcut: v{$current} → v{$latest}. Güncellemeyi başlatmak için “Şimdi Güncelle” butonunu kullan.");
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
            return back()->with('error', 'Güncelleme başlatılamadı: GitHub Releases erişilemedi.');
        }

        $updater->rememberLatestVersion($latest);
        $updater->rememberCheckTime();

        if (version_compare($latest, $current, '<=')) {
            return back()->with('success', "Uygulama zaten güncel: v{$current}");
        }

        try {
            $updater->update($latest);
        } catch (\Throwable) {
            try {
                $updater->rollback($current);
            } catch (\Throwable) {
                // Geri dönüş de başarısız oldu; kullanıcıya yine de hata bildirilir.
            }

            return back()->with('error', "Güncelleme başarısız oldu; v{$current} sürümüne geri dönüldü.");
        }

        return back()->with('success', "Uygulama v{$latest} sürümüne güncellendi.");
    }
}
