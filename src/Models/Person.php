<?php

declare(strict_types=1);

namespace Whappy\Models;

use Whappy\Enums\PersonKind;

/**
 * Uma pessoa no WhatsApp (dono de grupo, quem pediu para entrar, participante
 * de comunidade). `wid` é o JID de telefone quando existe, senão o LID.
 */
final class Person extends Model
{
    public function __construct(
        public readonly string $wid,
        public readonly string $jid,
        public readonly string $lid,
        public readonly string $phone,
        public readonly string $name,
        public readonly ?PersonKind $kind,
        public readonly bool $self,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            wid: (string) ($data['wid'] ?? ''),
            jid: (string) ($data['jid'] ?? ''),
            lid: (string) ($data['lid'] ?? ''),
            phone: (string) ($data['phone'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            kind: self::enum(PersonKind::class, $data['kind'] ?? null),
            self: self::bool($data['self'] ?? false),
        );
    }
}
