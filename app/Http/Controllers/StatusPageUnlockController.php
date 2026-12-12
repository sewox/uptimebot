<?php

namespace App\Http\Controllers;

use App\Models\StatusPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class StatusPageUnlockController extends Controller
{
    public function show(string $slug): Response|RedirectResponse
    {
        $statusPage = $this->passwordProtectedPage($slug);

        if (auth()->check() || $this->hasAccess($statusPage)) {
            return redirect()->route('status.show', $statusPage->slug);
        }

        return Inertia::render('Status/Unlock', [
            'statusPage' => [
                'name' => $statusPage->name,
                'slug' => $statusPage->slug,
                'accent_color' => $statusPage->accent_color,
            ],
        ]);
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $statusPage = $this->passwordProtectedPage($slug);

        if (auth()->check() || $this->hasAccess($statusPage)) {
            return redirect()->route('status.show', $statusPage->slug);
        }

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! $statusPage->password_hash || ! Hash::check($validated['password'], $statusPage->password_hash)) {
            return back()->withErrors(['password' => __('Parola hatalı.')]);
        }

        $request->session()->put('status_page_access_'.$statusPage->id, true);

        return redirect()->route('status.show', $statusPage->slug);
    }

    private function passwordProtectedPage(string $slug): StatusPage
    {
        return StatusPage::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->where('visibility', 'password')
            ->firstOrFail();
    }

    private function hasAccess(StatusPage $statusPage): bool
    {
        return session('status_page_access_'.$statusPage->id) === true;
    }
}
