<?php

declare(strict_types=1);

namespace Whappy\Webhooks;

use DateTimeImmutable;
use Whappy\Enums\Environment;
use Whappy\Enums\EventTopic;
use Whappy\Enums\EventType;
use Whappy\Exceptions\WhappyException;
use Whappy\Models\Model;

/**
 * Evento recebido via webhook (Whappy → seu endpoint).
 *
 * Envelope: `{id, type, topic, environment, instance, occurred_at, timestamp, payload}`.
 *
 *  - `type` é a categoria grossa (`message.received`) e `topic` a granular
 *    (`contact:new/text`). Viram enum quando conhecidos; o valor cru fica
 *    sempre em `typeString`/`topicString`, então tipos novos não se perdem.
 *  - `instance` é o `ins_…` de onde o evento veio — null em eventos que não
 *    são de instância (convite, membro, cargo…).
 *  - `payload` é o array de dados; a forma depende do topic.
 */
final class Event extends Model
{
    /**
     * @param array<string,mixed> $payload
     * @param array<string,mixed> $raw     Envelope completo, como recebido.
     */
    public function __construct(
        public readonly string $id,
        public readonly ?EventType $type,
        public readonly string $typeString,
        public readonly ?EventTopic $topic,
        public readonly ?string $topicString,
        public readonly ?Environment $environment,
        public readonly ?string $instance,
        public readonly ?DateTimeImmutable $occurredAt,
        public readonly ?int $timestamp,
        public readonly array $payload,
        public readonly ?int $attempt,
        public readonly array $raw,
    ) {}

    public static function fromArray(array $data): static
    {
        $typeString  = (string) ($data['type'] ?? '');
        $topicString = self::str($data['topic'] ?? null);

        return new self(
            id: (string) ($data['id'] ?? ''),
            type: EventType::tryFrom($typeString),
            typeString: $typeString,
            topic: $topicString !== null ? EventTopic::tryFrom($topicString) : null,
            topicString: $topicString,
            environment: self::enum(Environment::class, $data['environment'] ?? null),
            instance: self::str($data['instance'] ?? null),
            occurredAt: self::date($data['occurred_at'] ?? null),
            timestamp: self::int($data['timestamp'] ?? null),
            payload: self::map($data['payload'] ?? null),
            attempt: null,
            raw: $data,
        );
    }

    /**
     * Reconstrói o evento a partir de um payload **já persistido**, sem
     * verificar assinatura (você já verificou na recepção antes de salvar).
     *
     * @param array<string,mixed>|string $payload Array decodificado ou o JSON cru.
     *
     * @throws WhappyException Se `$payload` for uma string JSON inválida.
     */
    public static function constructFrom(array|string $payload): self
    {
        if (is_string($payload)) {
            $decoded = json_decode($payload, true);

            if (!is_array($decoded)) {
                throw new WhappyException('Payload do evento não é um JSON válido.');
            }

            $payload = $decoded;
        }

        /** @var array<string,mixed> $payload */
        return self::fromArray($payload);
    }

    /** Cópia marcando a tentativa de entrega (header `X-Webhook-Attempt`). */
    public function withAttempt(?int $attempt): self
    {
        return new self(
            $this->id,
            $this->type,
            $this->typeString,
            $this->topic,
            $this->topicString,
            $this->environment,
            $this->instance,
            $this->occurredAt,
            $this->timestamp,
            $this->payload,
            $attempt,
            $this->raw,
        );
    }

    /** `true` se o evento é de um dos tipos (categoria grossa) informados. */
    public function is(EventType|string ...$types): bool
    {
        foreach ($types as $type) {
            if (($type instanceof EventType ? $type->value : $type) === $this->typeString) {
                return true;
            }
        }

        return false;
    }

    /** `true` se o evento é de um dos topics (granular) informados. */
    public function isTopic(EventTopic|string ...$topics): bool
    {
        foreach ($topics as $topic) {
            if (($topic instanceof EventTopic ? $topic->value : $topic) === $this->topicString) {
                return true;
            }
        }

        return false;
    }
}
