<?php

namespace App\Monitoring;

use App\Enums\MonitorStatus;
use Carbon\CarbonImmutable;

final readonly class CheckResult
{
    public function __construct(
        public MonitorStatus $status,
        public ?int $statusCode = null,
        public ?int $responseTimeMs = null,
        public ?string $errorMessage = null,
        public ?string $cause = null,
        public ?CarbonImmutable $sslExpiresAt = null,
        public ?string $sslIssuer = null,
        public ?CarbonImmutable $domainExpiresAt = null,
    ) {}

    public static function up(
        ?int $statusCode,
        ?int $responseTimeMs,
        ?CarbonImmutable $sslExpiresAt = null,
        ?string $sslIssuer = null,
        ?CarbonImmutable $domainExpiresAt = null,
    ): self {
        return new self(
            status: MonitorStatus::Up,
            statusCode: $statusCode,
            responseTimeMs: $responseTimeMs,
            sslExpiresAt: $sslExpiresAt,
            sslIssuer: $sslIssuer,
            domainExpiresAt: $domainExpiresAt,
        );
    }

    public static function down(
        string $cause,
        string $errorMessage,
        ?int $statusCode = null,
        ?int $responseTimeMs = null,
        ?CarbonImmutable $sslExpiresAt = null,
        ?string $sslIssuer = null,
        ?CarbonImmutable $domainExpiresAt = null,
    ): self {
        return new self(
            status: MonitorStatus::Down,
            statusCode: $statusCode,
            responseTimeMs: $responseTimeMs,
            errorMessage: $errorMessage,
            cause: $cause,
            sslExpiresAt: $sslExpiresAt,
            sslIssuer: $sslIssuer,
            domainExpiresAt: $domainExpiresAt,
        );
    }
}
