<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Horário de funcionamento de um dia (`BusinessProfile::$hours`).
 */
final class BusinessHours extends Model
{
    public function __construct(
        public readonly string $dayOfWeek,
        public readonly string $mode,
        public readonly string $openTime,
        public readonly string $closeTime,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            dayOfWeek: (string) ($data['day_of_week'] ?? ''),
            mode: (string) ($data['mode'] ?? ''),
            openTime: (string) ($data['open_time'] ?? ''),
            closeTime: (string) ($data['close_time'] ?? ''),
        );
    }
}
