<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Referência a outro objeto não expandido: só `{id, object}`.
 *
 * Ex.: `Message::$instance` traz a instância dona da mensagem assim.
 */
final class Reference extends Model
{
    public function __construct(
        public readonly string $id,
        public readonly string $object,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            object: (string) ($data['object'] ?? ''),
        );
    }
}
