<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Resultado da verificação de um telefone (`POST /contacts/check`).
 */
final class PhoneStatus extends Model
{
    /**
     * @param string      $original     O telefone como você enviou.
     * @param string      $jid          JID do número, quando existe no WhatsApp.
     * @param string      $phone        Telefone normalizado.
     * @param bool        $exists       O número tem WhatsApp.
     * @param string|null $verifiedName Nome verificado da empresa, quando houver.
     */
    public function __construct(
        public readonly string $original,
        public readonly string $jid,
        public readonly string $phone,
        public readonly bool $exists,
        public readonly bool $isBusiness,
        public readonly ?string $verifiedName,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            original: (string) ($data['original'] ?? ''),
            jid: (string) ($data['jid'] ?? ''),
            phone: (string) ($data['phone'] ?? ''),
            exists: self::bool($data['exists'] ?? false),
            isBusiness: self::bool($data['is_business'] ?? false),
            verifiedName: self::str($data['verified_name'] ?? null),
        );
    }
}
