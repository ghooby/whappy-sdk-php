<?php

declare(strict_types=1);

namespace Whappy\Models;

use DateTimeImmutable;
use Whappy\Enums\InstanceStatus;

/**
 * `health.instance` — o que o Whappy sabe da instância no banco.
 */
final class HealthInstance extends Model
{
    public function __construct(
        public readonly ?InstanceStatus $status,
        public readonly ?DateTimeImmutable $pairedAt,
        public readonly ?DateTimeImmutable $lastConnectedAt,
        public readonly ?DateTimeImmutable $bannedAt,
        public readonly ?DateTimeImmutable $banExpiresAt,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            status: self::enum(InstanceStatus::class, $data['status'] ?? null),
            pairedAt: self::date($data['paired_at'] ?? null),
            lastConnectedAt: self::date($data['last_connected_at'] ?? null),
            bannedAt: self::date($data['banned_at'] ?? null),
            banExpiresAt: self::date($data['ban_expires_at'] ?? null),
        );
    }
}
