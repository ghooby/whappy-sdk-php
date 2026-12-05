<?php

declare(strict_types=1);

namespace Whappy\Models;

use DateTimeImmutable;
use Whappy\Enums\DeliverySource;

/**
 * Uma tentativa de entrega de webhook (`GET /webhooks/{id}/deliveries`).
 */
final class Delivery extends Model
{
    /**
     * @param int|null $code     Status HTTP que seu servidor respondeu (null se nem respondeu).
     * @param int|null $duration Duração em milissegundos.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $object,
        public readonly ?DeliverySource $source,
        public readonly ?int $code,
        public readonly bool $success,
        public readonly ?int $duration,
        public readonly int $attempt,
        public readonly ?string $error,
        public readonly ?string $responseBody,
        public readonly ?EventReference $event,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $updatedAt,
    ) {}

    public static function fromArray(array $data): static
    {
        $event = self::nullableMap($data['event'] ?? null);

        return new self(
            id: (string) ($data['id'] ?? ''),
            object: (string) ($data['object'] ?? 'delivery'),
            source: self::enum(DeliverySource::class, $data['source'] ?? null),
            code: self::int($data['code'] ?? null),
            success: self::bool($data['success'] ?? false),
            duration: self::int($data['duration'] ?? null),
            attempt: self::int($data['attempt'] ?? null) ?? 1,
            error: self::str($data['error'] ?? null),
            responseBody: self::str($data['response_body'] ?? null),
            event: $event !== null ? EventReference::fromArray($event) : null,
            createdAt: self::date($data['created_at'] ?? null),
            updatedAt: self::date($data['updated_at'] ?? null),
        );
    }
}
