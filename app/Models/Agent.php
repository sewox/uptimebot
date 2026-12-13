<?php

namespace App\Models;

use Database\Factories\AgentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

#[Fillable(['name', 'token_hash', 'regions', 'is_active', 'last_seen_at', 'last_ip_address'])]
class Agent extends Model
{
    /** @use HasFactory<AgentFactory> */
    use HasFactory;

    /**
     * Region codes this agent serves; null/empty means every non-local region.
     *
     * @var array<int, string>
     */
    public const LOCAL_CODES = ['local', 'primary'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'regions' => 'array',
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Check, $this>
     */
    public function checks(): HasMany
    {
        return $this->hasMany(Check::class);
    }

    public function servesRegion(string $code): bool
    {
        $regions = $this->regions ?? [];

        return $regions === [] || in_array($code, $regions, true);
    }

    public function markSeen(Request $request): void
    {
        $this->forceFill([
            'last_seen_at' => now(),
            'last_ip_address' => $request->ip(),
        ])->save();
    }
}
