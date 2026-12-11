<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['monitor_id', 'title', 'description', 'starts_at', 'ends_at', 'started_notified_at', 'ended_notified_at'])]
class MaintenanceWindow extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'started_notified_at' => 'datetime',
            'ended_notified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Monitor, $this>
     */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    /**
     * @param  Builder<MaintenanceWindow>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now());
    }

    /**
     * @param  Builder<MaintenanceWindow>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('starts_at', '>', now());
    }

    public function isActive(): bool
    {
        return $this->starts_at->lte(now()) && $this->ends_at->gte(now());
    }

    public function isUpcoming(): bool
    {
        return $this->starts_at->isFuture();
    }

    public function isFinished(): bool
    {
        return $this->ends_at->isPast();
    }

    public function status(): string
    {
        return match (true) {
            $this->isActive() => 'active',
            $this->isUpcoming() => 'upcoming',
            default => 'finished',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status()) {
            'active' => __('Devam ediyor'),
            'upcoming' => __('Planlandı'),
            default => __('Tamamlandı'),
        };
    }
}
