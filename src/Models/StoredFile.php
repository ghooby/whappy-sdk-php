<?php

declare(strict_types=1);

namespace Whappy\Models;

use DateTimeImmutable;
use Whappy\Enums\FileStatus;

/**
 * Arquivo do storage da organização (`/files`). O `id` (`fil_…`) vai no lugar
 * da URL nos envios de mídia.
 *
 * Não confundir com {@see File}, a mídia baixada por `/media/download`.
 */
final class StoredFile extends Model
{
    /**
     * @param string                   $type       `image`, `video`, `audio`, `document`, `sticker` ou `voice`.
     * @param string                   $preset     `original` no que você subiu; o preset nas variantes.
     * @param string                   $hash       SHA-256 do conteúdo, em hexadecimal.
     * @param array<string,mixed>|null $properties Medidas lidas no processamento (`width`, `height`, `duration`, `pages`…).
     * @param list<FileVariant>        $variants
     * @param DateTimeImmutable|null   $expiresAt  `null` = não expira.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $object,
        public readonly string $name,
        public readonly string $type,
        public readonly string $preset,
        public readonly string $mime,
        public readonly string $extension,
        public readonly int $size,
        public readonly string $hash,
        public readonly string $source,
        public readonly ?FileStatus $status,
        public readonly ?string $url,
        public readonly ?array $properties,
        public readonly ?FileVariant $thumbnail,
        public readonly array $variants,
        public readonly ?DateTimeImmutable $expiresAt,
        public readonly ?DateTimeImmutable $processedAt,
        public readonly ?DateTimeImmutable $createdAt,
    ) {}

    public static function fromArray(array $data): static
    {
        $thumbnail = self::nullableMap($data['thumbnail'] ?? null);

        /** @var array<string,mixed>|null $properties */
        $properties = self::nullableMap($data['properties'] ?? null);

        return new self(
            id: (string) ($data['id'] ?? ''),
            object: (string) ($data['object'] ?? 'file'),
            name: (string) ($data['name'] ?? ''),
            type: (string) ($data['type'] ?? ''),
            preset: (string) ($data['preset'] ?? ''),
            mime: (string) ($data['mime'] ?? ''),
            extension: (string) ($data['extension'] ?? ''),
            size: self::int($data['size'] ?? null) ?? 0,
            hash: (string) ($data['hash'] ?? ''),
            source: (string) ($data['source'] ?? ''),
            status: self::enum(FileStatus::class, $data['status'] ?? null),
            url: self::str($data['url'] ?? null),
            properties: $properties,
            thumbnail: $thumbnail !== null ? FileVariant::fromArray(['preset' => 'thumbnail', ...$thumbnail]) : null,
            variants: self::many(FileVariant::class, $data['variants'] ?? null),
            expiresAt: self::date($data['expires_at'] ?? null),
            processedAt: self::date($data['processed_at'] ?? null),
            createdAt: self::date($data['created_at'] ?? null),
        );
    }
}
