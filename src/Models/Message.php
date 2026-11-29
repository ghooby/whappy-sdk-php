<?php

declare(strict_types=1);

namespace Whappy\Models;

use DateTimeImmutable;
use Whappy\Enums\MessageContext;
use Whappy\Enums\MessageStatus;
use Whappy\Enums\MessageType;

/**
 * Mensagem enviada (`POST /messages/*`).
 *
 * O envio é assíncrono: o que volta é o registro recém-criado (`queued`, ou
 * `pending` se a mídia ainda está processando), não a confirmação de entrega.
 * O resultado real (sent/delivered/failed) chega depois por webhook.
 */
final class Message extends Model
{
    /**
     * @param string|null              $code     AppCode do motivo da falha (só quando `status` é `failed`).
     * @param string                   $wid      WID da mensagem no WhatsApp — use em `Quote` para responder.
     * @param array<string,mixed>|null $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly string $object,
        public readonly ?MessageType $type,
        public readonly string $to,
        public readonly ?MessageContext $context,
        public readonly ?MessageStatus $status,
        public readonly ?string $code,
        public readonly string $wid,
        public readonly ?array $metadata,
        public readonly ?DateTimeImmutable $expiresAt,
        public readonly ?DateTimeImmutable $readyAt,
        public readonly ?DateTimeImmutable $processedAt,
        public readonly ?DateTimeImmutable $queuedAt,
        public readonly ?DateTimeImmutable $sendingAt,
        public readonly ?DateTimeImmutable $sentAt,
        public readonly ?DateTimeImmutable $deliveredAt,
        public readonly ?DateTimeImmutable $failedAt,
        public readonly ?DateTimeImmutable $canceledAt,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $updatedAt,
        public readonly ?Reference $instance,
    ) {}

    public static function fromArray(array $data): static
    {
        $instance = self::nullableMap($data['instance'] ?? null);

        return new self(
            id: (string) ($data['id'] ?? ''),
            object: (string) ($data['object'] ?? 'message'),
            type: self::enum(MessageType::class, $data['type'] ?? null),
            to: (string) ($data['to'] ?? ''),
            context: self::enum(MessageContext::class, $data['context'] ?? null),
            status: self::enum(MessageStatus::class, $data['status'] ?? null),
            code: self::str($data['code'] ?? null),
            wid: (string) ($data['wid'] ?? ''),
            metadata: self::nullableMap($data['metadata'] ?? null),
            expiresAt: self::date($data['expires_at'] ?? null),
            readyAt: self::date($data['ready_at'] ?? null),
            processedAt: self::date($data['processed_at'] ?? null),
            queuedAt: self::date($data['queued_at'] ?? null),
            sendingAt: self::date($data['sending_at'] ?? null),
            sentAt: self::date($data['sent_at'] ?? null),
            deliveredAt: self::date($data['delivered_at'] ?? null),
            failedAt: self::date($data['failed_at'] ?? null),
            canceledAt: self::date($data['canceled_at'] ?? null),
            createdAt: self::date($data['created_at'] ?? null),
            updatedAt: self::date($data['updated_at'] ?? null),
            instance: $instance !== null ? Reference::fromArray($instance) : null,
        );
    }
}
