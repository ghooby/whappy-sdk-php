<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * `meta` de uma listagem paginada (`GET /messages`, `GET /webhooks`, …).
 */
final class PageMeta extends Model
{
    public function __construct(
        public readonly int $currentPage,
        public readonly int $lastPage,
        public readonly int $perPage,
        public readonly int $total,
        public readonly ?int $from,
        public readonly ?int $to,
        public readonly string $path,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            currentPage: self::int($data['current_page'] ?? null) ?? 1,
            lastPage: self::int($data['last_page'] ?? null) ?? 1,
            perPage: self::int($data['per_page'] ?? null) ?? 0,
            total: self::int($data['total'] ?? null) ?? 0,
            from: self::int($data['from'] ?? null),
            to: self::int($data['to'] ?? null),
            path: (string) ($data['path'] ?? ''),
        );
    }
}
