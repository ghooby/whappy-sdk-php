<?php

declare(strict_types=1);

namespace Whappy\Models;

use DateTimeImmutable;
use Whappy\Enums\WebhookType;

/**
 * Webhook cadastrado na organização (`/webhooks`).
 *
 * Não confundir com {@see \Whappy\Webhook}, o atalho para validar a
 * assinatura das entregas. `secret` (`whsec_…`) é a chave dessa assinatura:
 * trate como senha.
 */
final class Webhook extends Model
{
    /**
     * @param list<string> $events    Topics assinados. `*` no fim vale como curinga; `*` sozinho assina tudo.
     * @param list<string> $instances IDs das instâncias, só em webhook `scoped`.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $object,
        public readonly string $name,
        public readonly string $url,
        public readonly array $events,
        public readonly string $secret,
        public readonly bool $enabled,
        public readonly ?WebhookType $type,
        public readonly array $instances,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $updatedAt,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            object: (string) ($data['object'] ?? 'webhook'),
            name: (string) ($data['name'] ?? ''),
            url: (string) ($data['url'] ?? ''),
            events: self::strings($data['events'] ?? null),
            secret: (string) ($data['secret'] ?? ''),
            enabled: self::bool($data['enabled'] ?? false),
            type: self::enum(WebhookType::class, $data['type'] ?? null),
            instances: self::strings($data['instances'] ?? null),
            createdAt: self::date($data['created_at'] ?? null),
            updatedAt: self::date($data['updated_at'] ?? null),
        );
    }
}
