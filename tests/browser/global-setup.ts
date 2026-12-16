import { execFileSync } from 'node:child_process';
import { existsSync, mkdirSync, writeFileSync } from 'node:fs';
import { dirname } from 'node:path';

export const E2E_EMAIL = 'e2e-admin@example.com';
export const E2E_PASSWORD = 'password123!';

export default function globalSetup(): void {
    const databasePath = 'database/database.sqlite';

    if (!existsSync(databasePath)) {
        mkdirSync(dirname(databasePath), { recursive: true });
        writeFileSync(databasePath, '');
    }

    execFileSync('php', ['artisan', 'migrate', '--force', '--no-interaction'], {
        stdio: 'inherit',
    });

    const code = `
        $user = \\App\\Models\\User::query()->firstOrCreate(
            ['email' => '${E2E_EMAIL}'],
            ['name' => 'E2E Admin', 'password' => '${E2E_PASSWORD}'],
        );
        $user->forceFill([
            'role' => 'admin',
            'is_admin' => true,
            'email_verified_at' => now(),
        ])->save();

        \\App\\Models\\StatusPage::query()->firstOrCreate(
            ['slug' => 'e2e'],
            [
                'name' => 'E2E Durumu',
                'accent_color' => '#6366f1',
                'is_published' => true,
            ],
        );

        $project = \\App\\Models\\Project::query()->firstOrCreate(
            ['slug' => 'e2e'],
            ['name' => 'E2E Project', 'color' => '#6366f1'],
        );

        \\App\\Models\\Monitor::query()->firstOrCreate(
            ['project_id' => $project->id, 'name' => 'E2E Monitor'],
            [
                'type' => 'http',
                'url' => 'https://example.com',
                'method' => 'GET',
                'expected_status_code' => 200,
                'interval_seconds' => 300,
                'timeout_seconds' => 10,
                'failure_threshold' => 2,
                'recovery_threshold' => 1,
                'is_active' => true,
            ],
        );
    `;

    execFileSync('php', ['artisan', 'tinker', '--execute', code], {
        stdio: 'inherit',
    });
}
