<?php

namespace App\Console\Commands;

use App\Models\Incident;
use App\Monitoring\AlertNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('incidents:remind')]
#[Description('Onaylanmamış veya ertelemesi dolmuş açık kesintiler için hatırlatma bildirimi gönderir')]
class RemindIncidents extends Command
{
    public function handle(AlertNotifier $notifier): int
    {
        $intervalMinutes = (int) config('uptime.incident_reminder_minutes', 60);

        if ($intervalMinutes <= 0) {
            return self::SUCCESS;
        }

        $now = now();
        $sent = 0;

        $incidents = Incident::query()
            ->open()
            ->with('monitor')
            ->where('started_at', '<=', $now->copy()->subMinutes($intervalMinutes))
            ->get();

        foreach ($incidents as $incident) {
            if ($this->reminderDue($incident, $now, $intervalMinutes)) {
                $notifier->incidentReminder($incident);
                $incident->forceFill(['last_reminded_at' => $now])->save();
                $sent++;
            }
        }

        $this->info("{$sent} hatırlatma bildirimi gönderildi.");

        return self::SUCCESS;
    }

    private function reminderDue(Incident $incident, \DateTimeInterface $now, int $intervalMinutes): bool
    {
        if ($incident->isAcknowledged() && $incident->snoozed_until === null) {
            return false;
        }

        if ($incident->snoozed_until !== null && $incident->snoozed_until->isFuture()) {
            return false;
        }

        if ($incident->last_reminded_at !== null
            && $incident->last_reminded_at->gt($now->modify("-{$intervalMinutes} minutes"))) {
            return false;
        }

        return true;
    }
}
