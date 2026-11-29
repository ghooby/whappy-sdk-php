<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * `health.session` — episódio de conexão em curso (`sess_…`).
 *
 * `events` e `messages` são contadores por origem (ex.: `live`, `offline`,
 * `history`, `resync`/`outgoing`), mantidos como mapa para não quebrar quando
 * a API ganhar uma origem nova.
 */
final class HealthSession extends Model
{
    /**
     * @param array<string,int> $events
     * @param array<string,int> $messages
     */
    public function __construct(
        public readonly string $id,
        public readonly int $uptime,
        public readonly int $drops,
        public readonly array $events,
        public readonly array $messages,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            uptime: self::int($data['uptime'] ?? null) ?? 0,
            drops: self::int($data['drops'] ?? null) ?? 0,
            events: self::counters($data['events'] ?? null),
            messages: self::counters($data['messages'] ?? null),
        );
    }

    /**
     * @return array<string,int>
     */
    private static function counters(mixed $value): array
    {
        $counters = [];

        foreach (self::map($value) as $key => $count) {
            $counters[$key] = self::int($count) ?? 0;
        }

        return $counters;
    }
}
