<?php

namespace App\Monitoring;

use App\Mail\StatusPageIncidentMail;
use App\Mail\StatusPageMaintenanceMail;
use App\Models\Incident;
use App\Models\IncidentUpdate;
use App\Models\MaintenanceWindow;
use App\Models\StatusPage;
use App\Models\StatusPageSubscriber;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

class StatusPageNotifier
{
    public function incidentOpened(Incident $incident): void
    {
        $this->notifyIncident($incident, 'opened');
    }

    public function incidentResolved(Incident $incident): void
    {
        $this->notifyIncident($incident, 'resolved');
    }

    public function incidentUpdate(Incident $incident, IncidentUpdate $update): void
    {
        if (! $update->is_public) {
            return;
        }

        $this->notifyIncident($incident, 'update', $update);
    }

    public function maintenanceStarted(MaintenanceWindow $window): void
    {
        $this->notifyMaintenance($window, 'started');
    }

    public function maintenanceEnded(MaintenanceWindow $window): void
    {
        $this->notifyMaintenance($window, 'ended');
    }

    private function notifyIncident(Incident $incident, string $event, ?IncidentUpdate $update = null): void
    {
        $incident->loadMissing('monitor');

        if ($incident->monitor === null) {
            return;
        }

        $this->activeSubscribers($incident->monitor->statusPages()->where('is_published', true)->get())
            ->each(function (array $pair) use ($incident, $event, $update): void {
                [$page, $subscriber] = $pair;

                Mail::to($subscriber->email)->queue(
                    (new StatusPageIncidentMail($subscriber, $incident, $page, $event, $update))
                        ->locale($subscriber->locale),
                );
            });
    }

    private function notifyMaintenance(MaintenanceWindow $window, string $event): void
    {
        $window->loadMissing('monitor');

        if ($window->monitor === null) {
            return;
        }

        $this->activeSubscribers($window->monitor->statusPages()->where('is_published', true)->get())
            ->each(function (array $pair) use ($window, $event): void {
                [$page, $subscriber] = $pair;

                Mail::to($subscriber->email)->queue(
                    (new StatusPageMaintenanceMail($subscriber, $window, $page, $event))
                        ->locale($subscriber->locale),
                );
            });
    }

    /**
     * @param  Collection<int, StatusPage>  $pages
     * @return Collection<int, array{0: StatusPage, 1: StatusPageSubscriber}>
     */
    private function activeSubscribers(Collection $pages): Collection
    {
        return $pages
            ->flatMap(function (StatusPage $page): array {
                return $page->subscribers()
                    ->active()
                    ->get()
                    ->map(fn (StatusPageSubscriber $subscriber): array => [$page, $subscriber])
                    ->all();
            })
            ->values();
    }
}
