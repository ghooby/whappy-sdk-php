<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Pareamento iniciado (`POST /pairing/scan` ou `POST /pairing/code`).
 *
 * `instance` é a conexão recém-criada. `code` só vem no pareamento por código:
 * são os 8 caracteres (ex.: `1XSK-QX5X`) a digitar no celular em WhatsApp >
 * Aparelhos conectados > Conectar com número de telefone. No `scan`, o QR chega
 * de forma assíncrona — busque com `pairing->qr()`.
 */
final class Pairing extends Model
{
    public function __construct(
        public readonly Instance $instance,
        public readonly ?string $code,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            instance: Instance::fromArray(self::map($data['instance'] ?? null)),
            code: self::str($data['code'] ?? null),
        );
    }
}
