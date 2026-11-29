<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * `health.connection` — estado do socket com o WhatsApp.
 */
final class HealthConnection extends Model
{
    public function __construct(
        public readonly bool $connected,
        public readonly bool $paired,
        public readonly bool $unstable,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            connected: self::bool($data['connected'] ?? false),
            paired: self::bool($data['paired'] ?? false),
            unstable: self::bool($data['unstable'] ?? false),
        );
    }
}
