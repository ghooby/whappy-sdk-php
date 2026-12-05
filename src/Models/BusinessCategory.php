<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Categoria de um perfil comercial (`BusinessProfile::$categories`).
 */
final class BusinessCategory extends Model
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            name: (string) ($data['name'] ?? ''),
        );
    }
}
