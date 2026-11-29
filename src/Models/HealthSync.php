<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * `health.sync` — sincronização inicial/histórico em andamento.
 */
final class HealthSync extends Model
{
    /**
     * @param list<string> $pending
     */
    public function __construct(
        public readonly bool $active,
        public readonly int $elapsed,
        public readonly array $pending,
        public readonly int $historyBlobsPending,
    ) {}

    public static function fromArray(array $data): static
    {
        $pending = is_array($data['pending'] ?? null) ? $data['pending'] : [];

        return new self(
            active: self::bool($data['active'] ?? false),
            elapsed: self::int($data['elapsed'] ?? null) ?? 0,
            pending: array_values(array_map('strval', $pending)),
            historyBlobsPending: self::int($data['history_blobs_pending'] ?? null) ?? 0,
        );
    }
}
