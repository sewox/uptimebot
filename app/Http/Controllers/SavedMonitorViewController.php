<?php

namespace App\Http\Controllers;

use App\Models\UserSavedView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SavedMonitorViewController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'filters' => ['required', 'array'],
            'filters.q' => ['nullable', 'string', 'max:255'],
            'filters.project' => ['nullable', 'integer'],
            'filters.status' => ['nullable', 'string', 'max:50'],
            'filters.tag' => ['nullable', 'string', 'max:30'],
        ]);

        $filters = array_filter($validated['filters'], fn ($value): bool => $value !== null && $value !== '');

        $request->user()->savedViews()->create([
            'name' => $validated['name'],
            'filters' => $filters,
        ]);

        return back()->with('success', __('Görünüm kaydedildi.'));
    }

    public function destroy(Request $request, UserSavedView $savedView): RedirectResponse
    {
        abort_unless($savedView->user_id === $request->user()->id, 404);

        $savedView->delete();

        return back()->with('success', __('Kayıtlı görünüm silindi.'));
    }
}
