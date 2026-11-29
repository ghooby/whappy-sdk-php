<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * `health.can` — o que a instância consegue fazer agora.
 */
final class HealthCapabilities extends Model
{
    public function __construct(
        public readonly bool $send,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(send: self::bool($data['send'] ?? false));
    }
}
