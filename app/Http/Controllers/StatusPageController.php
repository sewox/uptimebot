<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatusPageRequest;
use App\Models\Monitor;
use App\Models\StatusPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class StatusPageController extends Controller
{
    public function index(): Response
    {
        $statusPages = StatusPage::query()
            ->withCount(['monitors', 'subscribers'])
            ->orderBy('name')
            ->get()
            ->map(fn (StatusPage $page): array => [
                'id' => $page->id,
                'name' => $page->name,
                'slug' => $page->slug,
                'headline' => $page->headline,
                'accent_color' => $page->accent_color,
                'is_published' => $page->is_published,
                'visibility' => $page->visibility->value,
                'monitors_count' => $page->monitors_count,
                'subscribers_count' => $page->subscribers_count,
                'public_url' => route('status.show', $page->slug),
            ]);

        return Inertia::render('StatusPages/Index', [
            'statusPages' => $statusPages,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('StatusPages/Form', [
            'statusPage' => null,
            'monitors' => $this->monitorOptions(),
        ]);
    }

    public function store(StatusPageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $monitorIds = $data['monitors'] ?? [];
        $logoFile = $data['logo_file'] ?? null;
        unset($data['monitors'], $data['logo_file'], $data['logo_remove']);

        if (blank($data['slug'] ?? null)) {
            unset($data['slug']);
        }

        if ($logoFile instanceof UploadedFile) {
            $data['logo_url'] = $this->storeLogo($logoFile);
        }

        $statusPage = StatusPage::create($data);
        $this->syncMonitors($statusPage, $monitorIds);

        return redirect()->route('status-pages.index')->with('success', __('Durum sayfası oluşturuldu.'));
    }

    public function edit(StatusPage $statusPage): Response
    {
        return Inertia::render('StatusPages/Form', [
            'statusPage' => [
                'id' => $statusPage->id,
                'name' => $statusPage->name,
                'slug' => $statusPage->slug,
                'headline' => $statusPage->headline,
                'description' => $statusPage->description,
                'accent_color' => $statusPage->accent_color,
                'is_published' => $statusPage->is_published,
                'visibility' => $statusPage->visibility->value,
                'logo_url' => $statusPage->logo_url,
                'support_url' => $statusPage->support_url,
                'announcement' => $statusPage->announcement,
                'footer_text' => $statusPage->footer_text,
                'show_uptime_bars' => $statusPage->show_uptime_bars,
                'show_incident_history' => $statusPage->show_incident_history,
                'show_maintenance' => $statusPage->show_maintenance,
                'show_subscribe_form' => $statusPage->show_subscribe_form,
                'show_powered_by' => $statusPage->show_powered_by,
                'custom_css' => $statusPage->custom_css,
                'monitors' => $statusPage->monitors()->pluck('monitors.id')->all(),
            ],
            'monitors' => $this->monitorOptions(),
        ]);
    }

    public function update(StatusPageRequest $request, StatusPage $statusPage): RedirectResponse
    {
        $data = $request->validated();
        $monitorIds = $data['monitors'] ?? [];
        $logoFile = $data['logo_file'] ?? null;
        $logoRemove = (bool) ($data['logo_remove'] ?? false);
        unset($data['monitors'], $data['logo_file'], $data['logo_remove']);

        if (blank($data['slug'] ?? null)) {
            unset($data['slug']);
        }

        $previous = clone $statusPage;

        if ($logoFile instanceof UploadedFile) {
            $data['logo_url'] = $this->storeLogo($logoFile);
        } elseif ($logoRemove) {
            $data['logo_url'] = null;
        }

        $statusPage->update($data);

        if ($logoFile instanceof UploadedFile || $logoRemove) {
            $previous->deleteLogoFile();
        }

        $this->syncMonitors($statusPage, $monitorIds);

        return redirect()->route('status-pages.index')->with('success', __('Durum sayfası güncellendi.'));
    }

    private function storeLogo(UploadedFile $file): string
    {
        $path = Storage::disk('public')->putFile('status-logos', $file);

        return Storage::disk('public')->url($path);
    }

    public function destroy(StatusPage $statusPage): RedirectResponse
    {
        $statusPage->delete();

        return back()->with('success', __('Durum sayfası silindi.'));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function monitorOptions(): array
    {
        return Monitor::query()
            ->with('project')
            ->orderBy('name')
            ->get()
            ->map(fn (Monitor $monitor): array => [
                'id' => $monitor->id,
                'name' => $monitor->name,
                'display_target' => $monitor->displayTarget(),
                'status' => $monitor->status->value,
                'project' => $monitor->project?->name,
                'project_color' => $monitor->project?->color,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<int, mixed>  $monitorIds
     */
    private function syncMonitors(StatusPage $statusPage, array $monitorIds): void
    {
        $sync = [];

        foreach (array_values($monitorIds) as $index => $id) {
            $sync[(int) $id] = ['display_order' => $index];
        }

        $statusPage->monitors()->sync($sync);
    }
}
