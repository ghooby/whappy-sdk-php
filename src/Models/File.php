<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Arquivo salvo no storage da Whappy (`POST /media/download`).
 *
 * `width`/`height` só em imagem e vídeo, `duration` (segundos) em áudio e
 * vídeo, `pages` em documento.
 */
final class File extends Model
{
    /**
     * @param int|null $size Tamanho em bytes.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $mime,
        public readonly string $extension,
        public readonly ?int $size,
        public readonly string $sha256,
        public readonly string $url,
        public readonly ?int $width,
        public readonly ?int $height,
        public readonly ?int $duration,
        public readonly ?int $pages,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            mime: (string) ($data['mime'] ?? ''),
            extension: (string) ($data['extension'] ?? ''),
            size: self::int($data['size'] ?? null),
            sha256: (string) ($data['sha256'] ?? ''),
            url: (string) ($data['url'] ?? ''),
            width: self::int($data['width'] ?? null),
            height: self::int($data['height'] ?? null),
            duration: self::int($data['duration'] ?? null),
            pages: self::int($data['pages'] ?? null),
        );
    }
}
