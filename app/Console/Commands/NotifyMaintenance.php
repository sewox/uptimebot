<?php

namespace App\Console\Commands;

use App\Models\MaintenanceWindow;
use App\Monitoring\StatusPageNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('maintenance:notify')]
#[Description('Planlı bakım başlangıç ve bitiş bildirimlerini gönderir')]
class NotifyMaintenance extends Command
{
    public function handle(StatusPageNotifier $notifier): int
    {
        MaintenanceWindow::query()
            ->whereNull('started_notified_at')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->get()
            ->each(function (MaintenanceWindow $window) use ($notifier): void {
                $notifier->maintenanceStarted($window);
                $window->forceFill(['started_notified_at' => now()])->save();
            });

        MaintenanceWindow::query()
            ->whereNull('ended_notified_at')
            ->where('ends_at', '<', now())
            ->get()
            ->each(function (MaintenanceWindow $window) use ($notifier): void {
                $window->forceFill([
                    'started_notified_at' => $window->started_notified_at ?? now(),
                    'ended_notified_at' => now(),
                ])->save();

                $notifier->maintenanceEnded($window);
            });

        return self::SUCCESS;
    }
}
