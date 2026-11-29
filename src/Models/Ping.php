<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Resposta de `GET /ping`.
 *
 * A API devolve `data.ping.IsConnected` (em PascalCase, o único campo fora do
 * padrão snake_case); aqui vira `isConnected`.
 */
final class Ping extends Model
{
    public function __construct(
        public readonly bool $isConnected,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(isConnected: self::bool($data['IsConnected'] ?? false));
    }
}
