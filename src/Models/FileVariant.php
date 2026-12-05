<?php

declare(strict_types=1);

namespace Whappy\Models;

/** Versão gerada por `/files/{id}/process` com preset. O `id` também serve de `file_id`. */
final class FileVariant extends Model
{
    public function __construct(
        public readonly string $id,
        public readonly string $preset,
        public readonly ?string $url,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            preset: (string) ($data['preset'] ?? ''),
            url: self::str($data['url'] ?? null),
        );
    }
}
