<?php

declare(strict_types=1);

namespace Whappy\Models;

use DateTimeImmutable;

/**
 * Pedido de entrada pendente num grupo (`GET /groups/{wid}/requests`).
 */
final class GroupRequest extends Model
{
    public function __construct(
        public readonly ?Person $requester,
        public readonly ?DateTimeImmutable $requestedAt,
    ) {}

    public static function fromArray(array $data): static
    {
        $requester = self::nullableMap($data['requester'] ?? null);

        return new self(
            requester: $requester !== null ? Person::fromArray($requester) : null,
            requestedAt: self::date($data['requested_at'] ?? null),
        );
    }
}
