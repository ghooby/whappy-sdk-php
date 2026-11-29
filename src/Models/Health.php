<?php

declare(strict_types=1);

namespace Whappy\Models;

use Whappy\Enums\HealthState;

/**
 * Saúde da instância (`GET /health`), espelhando `data.health`.
 *
 * `state` resume tudo num valor só (`ready` = pode enviar). `session` é null
 * fora de um episódio de conexão em curso (ex.: instância desconectada).
 */
final class Health extends Model
{
    public function __construct(
        public readonly ?HealthState $state,
        public readonly HealthCapabilities $can,
        public readonly HealthConnection $connection,
        public readonly HealthSync $sync,
        public readonly ?HealthSession $session,
        public readonly HealthInstance $instance,
    ) {}

    public static function fromArray(array $data): static
    {
        $session = self::nullableMap($data['session'] ?? null);

        return new self(
            state: self::enum(HealthState::class, $data['state'] ?? null),
            can: HealthCapabilities::fromArray(self::map($data['can'] ?? null)),
            connection: HealthConnection::fromArray(self::map($data['connection'] ?? null)),
            sync: HealthSync::fromArray(self::map($data['sync'] ?? null)),
            session: $session !== null ? HealthSession::fromArray($session) : null,
            instance: HealthInstance::fromArray(self::map($data['instance'] ?? null)),
        );
    }

    /** Atalho para `state === HealthState::Ready`. */
    public function isReady(): bool
    {
        return $this->state === HealthState::Ready;
    }
}
