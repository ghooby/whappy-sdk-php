<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Foto de perfil (`GET /pictures/{wid}`).
 *
 * `url` é do CDN do WhatsApp, assinada e com validade curta: para guardar a
 * foto, baixe o arquivo.
 */
final class Picture extends Model
{
    public function __construct(
        public readonly string $url,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(url: (string) ($data['url'] ?? ''));
    }
}
