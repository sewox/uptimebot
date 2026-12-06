<?php

namespace App\Models;

use Database\Factories\MonitorDailyStatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['monitor_id', 'date', 'total_checks', 'successful_checks', 'avg_response_time_ms'])]
class MonitorDailyStat extends Model
{
    /** @use HasFactory<MonitorDailyStatFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'total_checks' => 'integer',
            'successful_checks' => 'integer',
            'avg_response_time_ms' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Monitor, $this>
     */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    public function uptimePercentage(): ?float
    {
        if ($this->total_checks === 0) {
            return null;
        }

        return round(($this->successful_checks / $this->total_checks) * 100, 2);
    }
}
