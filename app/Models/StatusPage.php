<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use Database\Factories\StatusPageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'headline', 'description', 'accent_color', 'is_published'])]
class StatusPage extends Model
{
    /** @use HasFactory<StatusPageFactory> */
    use HasFactory, HasUniqueSlug;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Monitor, $this>
     */
    public function monitors(): BelongsToMany
    {
        return $this->belongsToMany(Monitor::class, 'status_page_monitor')
            ->withPivot('display_order')
            ->orderBy('status_page_monitor.display_order');
    }

    /**
     * @return HasMany<StatusPageSubscriber, $this>
     */
    public function subscribers(): HasMany
    {
        return $this->hasMany(StatusPageSubscriber::class);
    }
}
