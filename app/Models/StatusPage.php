<?php

namespace App\Models;

use App\Enums\StatusPageVisibility;
use App\Models\Concerns\HasUniqueSlug;
use Database\Factories\StatusPageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'name', 'slug', 'headline', 'description', 'accent_color', 'is_published',
    'visibility', 'password_hash', 'custom_domain', 'custom_domain_token', 'custom_domain_verified_at',
    'logo_url', 'support_url', 'announcement', 'footer_text',
    'show_uptime_bars', 'show_incident_history', 'show_maintenance',
    'show_subscribe_form', 'show_powered_by', 'custom_css',
])]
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
            'custom_domain_verified_at' => 'datetime',
            'visibility' => StatusPageVisibility::class,
            'show_uptime_bars' => 'boolean',
            'show_incident_history' => 'boolean',
            'show_maintenance' => 'boolean',
            'show_subscribe_form' => 'boolean',
            'show_powered_by' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (StatusPage $statusPage): void {
            $statusPage->deleteLogoFile();
        });
    }

    public function deleteLogoFile(): void
    {
        if (! $this->logo_url || ! str_contains($this->logo_url, '/storage/status-logos/')) {
            return;
        }

        $path = substr($this->logo_url, strpos($this->logo_url, '/storage/') + strlen('/storage/'));

        if ($path !== false && $path !== '') {
            Storage::disk('public')->delete($path);
        }
    }

    public function isPublic(): bool
    {
        return $this->visibility === StatusPageVisibility::Public;
    }

    public function isPrivate(): bool
    {
        return $this->visibility === StatusPageVisibility::Private;
    }

    public function hasVerifiedCustomDomain(): bool
    {
        return $this->custom_domain_verified_at !== null && ! blank($this->custom_domain);
    }

    public function isPasswordProtected(): bool
    {
        return $this->visibility === StatusPageVisibility::Password;
    }

    public function requiresAuthentication(): bool
    {
        return $this->visibility === StatusPageVisibility::Private;
    }

    /**
     * @return BelongsToMany<Monitor, $this>
     */
    public function monitors(): BelongsToMany
    {
        return $this->belongsToMany(Monitor::class, 'status_page_monitor')
            ->withPivot(['display_order', 'override_status', 'override_message'])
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
