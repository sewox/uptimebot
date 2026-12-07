<?php

namespace App\Support;

use App\Models\AppVersion;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

class AppUpdater
{
    public function currentVersion(): string
    {
        return (string) (AppVersion::current()?->version ?? config('app.version'));
    }

    public function latestVersion(): ?string
    {
        $repository = (string) config('uptime.updates.repository');

        $response = Http::get("https://api.github.com/repos/{$repository}/releases/latest");

        if ($response->failed()) {
            return null;
        }

        $tag = $response->json('tag_name');

        if (! is_string($tag) || blank($tag)) {
            return null;
        }

        return ltrim($tag, 'v');
    }

    public function update(string $version): void
    {
        $current = $this->currentVersion();

        if (version_compare($version, $current, '<=')) {
            return;
        }

        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('optimize:clear');

        AppVersion::query()->updateOrCreate(
            ['version' => $version],
            ['version' => $version, 'applied_at' => now()],
        );
    }
}
