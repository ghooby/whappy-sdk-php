<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * QR de pareamento atual (`GET /pairing/qr`).
 *
 * `code` é o link `https://wa.me/settings/linked_devices#…` — o mesmo conteúdo
 * de um QR visual; renderize com a lib de QR que preferir. O WhatsApp gira o
 * código periodicamente, então chame de novo para pegar o mais recente.
 */
final class Qr extends Model
{
    public function __construct(
        public readonly string $code,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(code: (string) ($data['code'] ?? ''));
    }
}
