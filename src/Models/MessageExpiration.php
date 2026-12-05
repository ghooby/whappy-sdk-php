<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Mensagem temporária de um grupo (`Group::$messageExpiration`).
 *
 * `duration` é `off`, `24h`, `7d`, `90d` ou `custom` (tempo fora dos
 * predefinidos; o valor real em segundos fica em `expiration`).
 */
final class MessageExpiration extends Model
{
    public function __construct(
        public readonly bool $enabled,
        public readonly ?int $expiration,
        public readonly ?string $duration,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            enabled: self::bool($data['enabled'] ?? false),
            expiration: self::int($data['expiration'] ?? null),
            duration: self::str($data['duration'] ?? null),
        );
    }
}
