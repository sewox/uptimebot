<?php

namespace App\Http\Controllers;

use App\Support\AuditLogger;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileTwoFactorController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $request->user()->forceFill([
            'two_factor_secret' => Totp::generateSecret(),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return back()
            ->with('success', __('İki faktörlü doğrulama kurulumu başlatıldı.'))
            ->with('two_factor_secret', $request->user()->two_factor_secret);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $request->user();
        $recoveryCodes = $user->confirmTwoFactor($validated['code']);

        if ($recoveryCodes === null) {
            return back()->withErrors(['code' => __('Kod hatalı.')]);
        }

        $request->session()->put('two_factor_verified_at', now()->toIso8601String());

        AuditLogger::record('auth.two_factor_enabled', $user);

        return back()
            ->with('success', __('İki faktörlü doğrulama etkinleştirildi.'))
            ->with('two_factor_recovery_codes', $recoveryCodes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        $request->user()->disableTwoFactor();
        $request->session()->forget('two_factor_verified_at');

        AuditLogger::record('auth.two_factor_disabled', $request->user());

        return back()->with('success', __('İki faktörlü doğrulama kapatıldı.'));
    }
}
