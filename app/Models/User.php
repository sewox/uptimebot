<?php

namespace App\Models;

use App\Support\Totp;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'locale', 'role', 'oidc_subject'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'preferences' => 'array',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<UserSavedView, $this>
     */
    public function savedViews(): HasMany
    {
        return $this->hasMany(UserSavedView::class);
    }

    /**
     * @return HasMany<ApiToken, $this>
     */
    public function apiTokens(): HasMany
    {
        return $this->hasMany(ApiToken::class);
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->isDirty('role') && $user->role !== null) {
                $user->is_admin = $user->role === 'admin';
            } elseif (blank($user->role)) {
                $user->role = $user->is_admin ? 'admin' : 'member';
            }
        });
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin' || ($this->role === null && (bool) $this->is_admin);
    }

    public function isViewer(): bool
    {
        return $this->role === 'viewer';
    }

    public function canWrite(): bool
    {
        return ! $this->isViewer();
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'admin' => __('Yönetici'),
            'viewer' => __('İzleyici'),
            default => __('Üye'),
        };
    }

    public function hasEnabledTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && ! blank($this->two_factor_secret);
    }

    public function verifyTwoFactorCode(string $code): bool
    {
        if (! $this->hasEnabledTwoFactor()) {
            return false;
        }

        if (Totp::verify((string) $this->two_factor_secret, $code)) {
            return true;
        }

        $codes = $this->two_factor_recovery_codes ?? [];
        $normalized = strtoupper(trim($code));

        foreach ($codes as $index => $hash) {
            if (Hash::check($normalized, (string) $hash)) {
                unset($codes[$index]);
                $this->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string> Plain-text recovery codes (shown once).
     */
    public function confirmTwoFactor(string $code): ?array
    {
        if (blank($this->two_factor_secret) || ! Totp::verify((string) $this->two_factor_secret, $code)) {
            return null;
        }

        $plainCodes = collect(range(1, 8))
            ->map(fn (): string => strtoupper(Str::random(10)))
            ->all();

        $this->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => collect($plainCodes)
                ->map(fn (string $plain): string => Hash::make($plain))
                ->all(),
        ])->save();

        return $plainCodes;
    }

    public function disableTwoFactor(): void
    {
        $this->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }
}
