<?php

namespace App\Http\Controllers;

use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TwoFactorChallengeController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->hasEnabledTwoFactor() || $request->session()->get('two_factor_verified_at') !== null) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        return Inertia::render('Auth/TwoFactorChallenge');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string'],
        ]);

        $user = $request->user();

        if (! $user->verifyTwoFactorCode($validated['code'])) {
            return back()->withErrors(['code' => __('Kod hatalı.')]);
        }

        $request->session()->put('two_factor_verified_at', now()->toIso8601String());

        AuditLogger::record('auth.two_factor_verified', $user);

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
