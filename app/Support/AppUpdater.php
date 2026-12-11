<?php

namespace App\Support;

use App\Models\AppVersion;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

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

    public function rememberedLatestVersion(): ?string
    {
        $version = Cache::get('app-latest-version');

        return is_string($version) && $version !== '' ? $version : null;
    }

    public function rememberLatestVersion(string $version): void
    {
        Cache::put('app-latest-version', $version, now()->addDays(7));
    }

    public function rememberedCheckTime(): ?string
    {
        $checkedAt = Cache::get('app-latest-checked-at');

        return is_string($checkedAt) && $checkedAt !== '' ? $checkedAt : null;
    }

    public function rememberCheckTime(): void
    {
        Cache::put('app-latest-checked-at', now()->toIso8601String(), now()->addDays(7));
    }

    /**
     * Detect where the app is running: 'kubernetes', 'docker' or 'other'.
     */
    public function runtimeEnvironment(): string
    {
        if (env('KUBERNETES_SERVICE_HOST') || is_file('/var/run/secrets/kubernetes.io/serviceaccount/token')) {
            return 'kubernetes';
        }

        if (is_file('/.dockerenv')) {
            return 'docker';
        }

        return 'other';
    }

    /**
     * Command the admin should run on the server/host to activate new code.
     * An explicit UPTIMEBOT_UPDATE_DEPLOY_COMMAND always wins; otherwise the
     * suggestion follows the detected runtime so Kubernetes and bare-metal
     * installs are not pointed at Docker Compose commands.
     */
    public function deployCommand(): string
    {
        $configured = config('uptime.updates.deploy_command');

        if (is_string($configured) && trim($configured) !== '') {
            return $configured;
        }

        return match ($this->runtimeEnvironment()) {
            'kubernetes' => 'kubectl rollout restart deployment/uptimebot',
            'docker' => 'git pull && docker compose up -d --build --wait',
            default => 'git pull',
        };
    }

    /**
     * @return array{current_version: string, code_version: string, needs_rebuild: bool, environment: string, deploy_command: string, latest_version: string|null, available: bool, last_checked_at: string|null}
     */
    public function status(): array
    {
        $current = $this->currentVersion();
        $codeVersion = (string) config('app.version');
        $latest = $this->rememberedLatestVersion();

        return [
            'current_version' => $current,
            'code_version' => $codeVersion,
            'needs_rebuild' => version_compare($current, $codeVersion, '>'),
            'environment' => $this->runtimeEnvironment(),
            'deploy_command' => $this->deployCommand(),
            'latest_version' => $latest,
            'available' => $latest !== null && version_compare($latest, $current, '>'),
            'last_checked_at' => $this->rememberedCheckTime(),
        ];
    }

    public function update(string $version): void
    {
        $current = $this->currentVersion();

        if (version_compare($version, $current, '<=')) {
            return;
        }

        $exitCode = Artisan::call('migrate', ['--force' => true]);

        if ($exitCode !== 0) {
            throw new RuntimeException("Migration update failed: v{$version}");
        }

        AppVersion::query()->updateOrCreate(
            ['version' => $version],
            ['version' => $version, 'applied_at' => now()],
        );
    }

    public function rollback(string $version): void
    {
        $current = $this->currentVersion();

        if (version_compare($version, $current, '>=')) {
            return;
        }

        $exitCode = Artisan::call('migrate:rollback', ['--force' => true]);

        if ($exitCode !== 0) {
            throw new RuntimeException("Migration rollback failed: v{$version}");
        }

        $record = AppVersion::query()->latest('id')->first();

        if ($record === null) {
            return;
        }

        $record->forceFill(['version' => $version, 'applied_at' => now()])->save();
    }

    public function previousVersion(): ?string
    {
        $records = AppVersion::query()->orderByDesc('id')->get();

        if ($records->isEmpty() || $records->count() < 2) {
            return null;
        }

        return (string) $records->get(1)->version;
    }
}
