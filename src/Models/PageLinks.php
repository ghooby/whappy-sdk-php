<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * `links` de uma listagem paginada: URLs absolutas da primeira, última,
 * anterior e próxima página (`prev`/`next` nulos nas pontas).
 */
final class PageLinks extends Model
{
    public function __construct(
        public readonly ?string $first,
        public readonly ?string $last,
        public readonly ?string $prev,
        public readonly ?string $next,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            first: self::str($data['first'] ?? null),
            last: self::str($data['last'] ?? null),
            prev: self::str($data['prev'] ?? null),
            next: self::str($data['next'] ?? null),
        );
    }
}
