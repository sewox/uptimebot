<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserPreferenceController extends Controller
{
    /**
     * Update a single whitelisted preference for the current user.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string', Rule::in(['monitors_grouped', 'monitors_collapsed'])],
            'value' => ['required'],
        ]);

        $user = $request->user();
        $preferences = $user->preferences ?? [];
        $preferences[$validated['key']] = $validated['value'];

        $user->forceFill(['preferences' => $preferences])->save();

        return back();
    }
}
