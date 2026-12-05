<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Referência a um evento: `{id, type, topic}` (`Delivery::$event` e o retorno
 * de `POST /webhooks/{id}/resend`).
 */
final class EventReference extends Model
{
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly ?string $topic,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            type: (string) ($data['type'] ?? ''),
            topic: self::str($data['topic'] ?? null),
        );
    }
}
