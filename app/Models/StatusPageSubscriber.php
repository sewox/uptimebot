<?php

namespace App\Models;

use Database\Factories\StatusPageSubscriberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['status_page_id', 'email', 'locale', 'token', 'verified_at', 'unsubscribed_at'])]
class StatusPageSubscriber extends Model
{
    /** @use HasFactory<StatusPageSubscriberFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (StatusPageSubscriber $subscriber): void {
            if (blank($subscriber->token)) {
                $subscriber->token = Str::random(64);
            }
        });
    }

    /**
     * @return BelongsTo<StatusPage, $this>
     */
    public function statusPage(): BelongsTo
    {
        return $this->belongsTo(StatusPage::class);
    }

    /**
     * @param  Builder<StatusPageSubscriber>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNotNull('verified_at')->whereNull('unsubscribed_at');
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function isUnsubscribed(): bool
    {
        return $this->unsubscribed_at !== null;
    }

    public function isActive(): bool
    {
        return $this->isVerified() && ! $this->isUnsubscribed();
    }

    public function verificationUrl(): string
    {
        return route('status.subscribe.verify', $this->token);
    }

    public function unsubscribeUrl(): string
    {
        return route('status.subscribe.unsubscribe', $this->token);
    }
}
