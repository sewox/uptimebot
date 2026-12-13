<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatusPageRequest;
use App\Models\Monitor;
use App\Models\StatusPage;
use App\Support\AuditLogger;
use App\Support\DnsTxtLookup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
                'custom_domain' => $page->custom_domain,
                'custom_domain_verified' => $page->hasVerifiedCustomDomain(),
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
        $monitorEntries = $data['monitors'] ?? [];
        $logoFile = $data['logo_file'] ?? null;
        $plainPassword = $data['password'] ?? null;
        unset($data['monitors'], $data['logo_file'], $data['logo_remove'], $data['password']);

        if (blank($data['slug'] ?? null)) {
            unset($data['slug']);
        }

        if (($data['visibility'] ?? null) === 'password' && filled($plainPassword)) {
            $data['password_hash'] = Hash::make($plainPassword);
        }

        if ($logoFile instanceof UploadedFile) {
            $data['logo_url'] = $this->storeLogo($logoFile);
        }

        $data = $this->applyCustomDomain($data, null);

        $statusPage = StatusPage::create($data);

        AuditLogger::record('status_page.created', $statusPage, $statusPage->name);
        $this->syncMonitors($statusPage, $monitorEntries);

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
                'custom_domain' => $statusPage->custom_domain,
                'custom_domain_token' => $statusPage->custom_domain_token,
                'custom_domain_verified_at' => $statusPage->custom_domain_verified_at?->toIso8601String(),
                'monitors' => $statusPage->monitors->map(fn (Monitor $monitor): array => [
                    'id' => $monitor->id,
                    'override_status' => $monitor->pivot->override_status,
                    'override_message' => $monitor->pivot->override_message,
                ])->values(),
            ],
            'monitors' => $this->monitorOptions(),
        ]);
    }

    public function update(StatusPageRequest $request, StatusPage $statusPage): RedirectResponse
    {
        $data = $request->validated();
        $monitorEntries = $data['monitors'] ?? [];
        $logoFile = $data['logo_file'] ?? null;
        $logoRemove = (bool) ($data['logo_remove'] ?? false);
        $plainPassword = $data['password'] ?? null;
        unset($data['monitors'], $data['logo_file'], $data['logo_remove'], $data['password']);

        if (blank($data['slug'] ?? null)) {
            unset($data['slug']);
        }

        if (($data['visibility'] ?? $statusPage->visibility->value) === 'password') {
            if (filled($plainPassword)) {
                $data['password_hash'] = Hash::make($plainPassword);
            }
        } elseif (array_key_exists('visibility', $data)) {
            $data['password_hash'] = null;
        }

        $previous = clone $statusPage;

        if ($logoFile instanceof UploadedFile) {
            $data['logo_url'] = $this->storeLogo($logoFile);
        } elseif ($logoRemove) {
            $data['logo_url'] = null;
        }

        $data = $this->applyCustomDomain($data, $statusPage);

        $statusPage->update($data);

        AuditLogger::record('status_page.updated', $statusPage, $statusPage->name);

        if ($logoFile instanceof UploadedFile || $logoRemove) {
            $previous->deleteLogoFile();
        }

        $this->syncMonitors($statusPage, $monitorEntries);

        return redirect()->route('status-pages.index')->with('success', __('Durum sayfası güncellendi.'));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function applyCustomDomain(array $data, ?StatusPage $existing): array
    {
        if (! array_key_exists('custom_domain', $data)) {
            return $data;
        }

        $domain = $data['custom_domain'];
        $previousDomain = $existing?->custom_domain;

        if (is_string($domain) && $domain !== '') {
            Cache::forget('custom-domain:'.$domain);
        }

        if (is_string($previousDomain) && $previousDomain !== '' && $previousDomain !== $domain) {
            Cache::forget('custom-domain:'.$previousDomain);
        }

        if (! $domain) {
            $data['custom_domain_token'] = null;
            $data['custom_domain_verified_at'] = null;

            return $data;
        }

        if ($existing !== null && $existing->custom_domain === $domain) {
            return $data;
        }

        $data['custom_domain_token'] = Str::random(32);
        $data['custom_domain_verified_at'] = null;

        return $data;
    }

    public function verifyDomain(StatusPage $statusPage, DnsTxtLookup $dns): RedirectResponse
    {
        if (blank($statusPage->custom_domain) || blank($statusPage->custom_domain_token)) {
            return back()->with('error', __('Özel domain tanımlı değil.'));
        }

        $records = $dns->txt('_uptimebot-challenge.'.$statusPage->custom_domain);

        if (! in_array($statusPage->custom_domain_token, $records, true)) {
            return back()->with('error', __('DNS doğrulaması başarısız oldu. TXT kaydını kontrol et.'));
        }

        $statusPage->forceFill(['custom_domain_verified_at' => now()])->save();
        Cache::forget('custom-domain:'.$statusPage->custom_domain);

        AuditLogger::record('status_page.domain_verified', $statusPage, $statusPage->custom_domain);

        return back()->with('success', __('Özel domain doğrulandı.'));
    }

    private function storeLogo(UploadedFile $file): string
    {
        $path = Storage::disk('public')->putFile('status-logos', $file);

        return Storage::disk('public')->url($path);
    }

    public function destroy(StatusPage $statusPage): RedirectResponse
    {
        AuditLogger::record('status_page.deleted', $statusPage, $statusPage->name);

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
     * @param  array<int, mixed>  $entries  Monitor ids or normalized entries with overrides.
     */
    private function syncMonitors(StatusPage $statusPage, array $entries): void
    {
        $sync = [];

        foreach (array_values($entries) as $index => $entry) {
            if (is_array($entry)) {
                $sync[(int) $entry['id']] = [
                    'display_order' => $index,
                    'override_status' => $entry['override_status'] ?? null,
                    'override_message' => $entry['override_message'] ?? null,
                ];
            } else {
                $sync[(int) $entry] = ['display_order' => $index];
            }
        }

        $statusPage->monitors()->sync($sync);
    }
}
