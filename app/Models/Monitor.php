<?php

namespace App\Models;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use Database\Factories\MonitorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

#[Fillable([
    'project_id',
    'name',
    'type',
    'url',
    'method',
    'expected_status_code',
    'keyword',
    'keyword_case_sensitive',
    'port',
    'interval_seconds',
    'timeout_seconds',
    'verify_ssl',
    'follow_redirects',
    'headers',
    'auth_type',
    'auth_username',
    'auth_password',
    'post_body',
    'max_response_time_ms',
    'expected_body',
    'expected_body_regex',
    'sla_percentage',
    'ssl_expiry_threshold_days',
    'ssl_expires_at',
    'ssl_issuer',
    'is_active',
    'failure_threshold',
    'recovery_threshold',
    'status',
    'last_checked_at',
    'next_check_at',
    'last_status_code',
    'last_response_time_ms',
    'consecutive_failures',
    'consecutive_successes',
    'last_error',
    'heartbeat_token',
    'last_ping_at',
    'heartbeat_grace_seconds',
    'dns_record_type',
    'expected_dns_value',
    'domain_expires_at',
    'domain_expiry_threshold_days',
    'expected_response_headers',
    'json_path',
    'json_expected',
    'docker_endpoint',
    'docker_container',
    'docker_expected_status',
])]
class Monitor extends Model
{
    /** @use HasFactory<MonitorFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MonitorType::class,
            'status' => MonitorStatus::class,
            'is_active' => 'boolean',
            'verify_ssl' => 'boolean',
            'follow_redirects' => 'boolean',
            'headers' => 'array',
            'auth_type' => 'string',
            'auth_username' => 'string',
            'auth_password' => 'string',
            'post_body' => 'array',
            'max_response_time_ms' => 'integer',
            'expected_body' => 'string',
            'expected_body_regex' => 'string',
            'sla_percentage' => 'decimal:2',
            'keyword_case_sensitive' => 'boolean',
            'ssl_expiry_threshold_days' => 'integer',
            'ssl_expires_at' => 'datetime',
            'heartbeat_grace_seconds' => 'integer',
            'domain_expires_at' => 'datetime',
            'domain_expiry_threshold_days' => 'integer',
            'expected_response_headers' => 'array',
            'expected_status_code' => 'integer',
            'port' => 'integer',
            'interval_seconds' => 'integer',
            'timeout_seconds' => 'integer',
            'failure_threshold' => 'integer',
            'recovery_threshold' => 'integer',
            'last_status_code' => 'integer',
            'last_response_time_ms' => 'integer',
            'consecutive_failures' => 'integer',
            'consecutive_successes' => 'integer',
            'last_checked_at' => 'datetime',
            'next_check_at' => 'datetime',
            'last_ping_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Monitor $monitor): void {
            if ($monitor->type === MonitorType::Heartbeat && blank($monitor->heartbeat_token)) {
                $monitor->heartbeat_token = Str::random(48);
            }
        });
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return HasMany<Check, $this>
     */
    public function checks(): HasMany
    {
        return $this->hasMany(Check::class);
    }

    /**
     * @return HasMany<MonitorRegion, $this>
     */
    public function regions(): HasMany
    {
        return $this->hasMany(MonitorRegion::class);
    }

    /**
     * @return HasMany<Incident, $this>
     */
    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    /**
     * @return BelongsToMany<NotificationChannel, $this>
     */
    public function notificationChannels(): BelongsToMany
    {
        return $this->belongsToMany(NotificationChannel::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->orderBy('name');
    }

    /**
     * @return BelongsToMany<StatusPage, $this>
     */
    public function statusPages(): BelongsToMany
    {
        return $this->belongsToMany(StatusPage::class, 'status_page_monitor');
    }

    /**
     * @return HasMany<MonitorDailyStat, $this>
     */
    public function dailyStats(): HasMany
    {
        return $this->hasMany(MonitorDailyStat::class);
    }

    /**
     * @return HasMany<MaintenanceWindow, $this>
     */
    public function maintenanceWindows(): HasMany
    {
        return $this->hasMany(MaintenanceWindow::class);
    }

    /**
     * @return HasOne<MaintenanceWindow, $this>
     */
    public function activeMaintenance(): HasOne
    {
        return $this->hasOne(MaintenanceWindow::class)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->orderByDesc('starts_at');
    }

    public function activeMaintenanceWindow(): ?MaintenanceWindow
    {
        if ($this->relationLoaded('activeMaintenance')) {
            return $this->getRelation('activeMaintenance');
        }

        return $this->maintenanceWindows()->active()->latest('starts_at')->first();
    }

    public function isInMaintenance(): bool
    {
        return $this->activeMaintenanceWindow() !== null;
    }

    public function heartbeatUrl(): ?string
    {
        return $this->heartbeat_token === null
            ? null
            : route('heartbeat.ping', $this->heartbeat_token);
    }

    /**
     * @param  Builder<Monitor>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<Monitor>  $query
     */
    public function scopeDue(Builder $query): void
    {
        $query->where('is_active', true)
            ->where('type', '!=', MonitorType::Heartbeat->value)
            ->where(function (Builder $query): void {
                $query->whereNull('next_check_at')
                    ->orWhere('next_check_at', '<=', now());
            });
    }

    /**
     * @param  Builder<Monitor>  $query
     */
    public function scopeHeartbeats(Builder $query): void
    {
        $query->where('type', MonitorType::Heartbeat->value);
    }

    public function isPaused(): bool
    {
        return ! $this->is_active;
    }

    public function isDown(): bool
    {
        return $this->status === MonitorStatus::Down;
    }

    public function isUp(): bool
    {
        return $this->status === MonitorStatus::Up;
    }

    public function displayTarget(): string
    {
        if ($this->type === MonitorType::Port) {
            return $this->url.':'.$this->port;
        }

        if ($this->type === MonitorType::Heartbeat) {
            return $this->heartbeatUrl() ?? 'Heartbeat';
        }

        return $this->url;
    }

    /**
     * Calculate uptime percentage from a collection of daily stats.
     *
     * @param  Collection<int, MonitorDailyStat>  $stats
     */
    public static function uptimeFromStats(Collection $stats): ?float
    {
        $total = (int) $stats->sum('total_checks');

        if ($total === 0) {
            return null;
        }

        return round(((int) $stats->sum('successful_checks') / $total) * 100, 2);
    }

    public function uptimeForDays(int $days): ?float
    {
        $stats = $this->dailyStats()
            ->where('date', '>=', now()->subDays($days - 1)->toDateString())
            ->get();

        return static::uptimeFromStats($stats);
    }
}
