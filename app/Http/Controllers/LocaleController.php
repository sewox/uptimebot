<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    /**
     * Persist the selected locale for the session and the authenticated user.
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var array<int, string> $available */
        $available = config('app.available_locales', ['en', 'tr']);

        $validated = $request->validate([
            'locale' => ['required', 'string', 'in:'.implode(',', $available)],
        ]);

        $locale = $validated['locale'];

        $request->session()->put('locale', $locale);

        if ($user = $request->user()) {
            $user->update(['locale' => $locale]);
        }

        return back();
    }
}
