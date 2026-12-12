<?php

namespace App\Support;

use App\Enums\MonitorStatus;
use App\Models\Monitor;
use Illuminate\Support\Collection;

final class ComponentStatus
{
    public const Operational = 'operational';

    public const Degraded = 'degraded';

    public const Down = 'down';

    public const Maintenance = 'maintenance';

    public const Pending = 'pending';

    public const Paused = 'paused';

    public static function for(Monitor $monitor): string
    {
        $override = $monitor->pivot?->override_status;

        if (is_string($override) && $override !== '') {
            return $override;
        }

        if (! $monitor->is_active) {
            return self::Paused;
        }

        if ($monitor->activeMaintenanceWindow() !== null) {
            return self::Maintenance;
        }

        return match ($monitor->status) {
            MonitorStatus::Up => self::Operational,
            MonitorStatus::Down => self::Down,
            default => self::Pending,
        };
    }

    /**
     * @param  Collection<int, Monitor>  $monitors
     */
    public static function overall(Collection $monitors): string
    {
        if ($monitors->isEmpty()) {
            return 'empty';
        }

        $effective = $monitors->map(fn (Monitor $monitor): string => self::for($monitor));

        return match (true) {
            $effective->contains(self::Down) => 'down',
            $effective->contains(self::Degraded) => 'degraded',
            $effective->contains(self::Maintenance) => 'maintenance',
            default => 'operational',
        };
    }
}
