<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Resultado de `POST /messages/pin`.
 *
 * `duration` (`24h`, `7d`, `30d`) só vem ao fixar; ao desafixar é `null`.
 */
final class MessagePin extends Model
{
    public function __construct(
        public readonly bool $pinned,
        public readonly ?string $duration,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            pinned: self::bool($data['pinned'] ?? false),
            duration: self::str($data['duration'] ?? null),
        );
    }
}
