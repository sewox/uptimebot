<?php

namespace App\Http\Controllers;

use App\Support\DockerClient;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ContainersController extends Controller
{
    public function index(Request $request, DockerClient $client): Response
    {
        $error = null;
        $containers = [];

        try {
            $containers = collect($client->listContainers(true))
                ->map(function (array $container): array {
                    $names = collect($container['Names'] ?? [])
                        ->map(fn ($name): string => ltrim((string) $name, '/'))
                        ->values();

                    return [
                        'id' => substr((string) ($container['Id'] ?? ''), 0, 12),
                        'name' => $names->first() ?? substr((string) ($container['Id'] ?? ''), 0, 12),
                        'image' => (string) ($container['Image'] ?? ''),
                        'state' => (string) ($container['State'] ?? ''),
                        'status' => (string) ($container['Status'] ?? ''),
                        'created_at' => isset($container['Created'])
                            ? CarbonImmutable::createFromTimestamp((int) $container['Created'])->toIso8601String()
                            : null,
                    ];
                })
                ->values()
                ->all();
        } catch (Throwable $exception) {
            $error = $exception->getMessage();
        }

        return Inertia::render('Containers/Index', [
            'containers' => $containers,
            'error' => $error,
            'endpoint' => (string) config('uptime.docker_endpoint'),
        ]);
    }
}
