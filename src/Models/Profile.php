<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Perfil no WhatsApp: o do seu número (`GET /profile`) ou o de um contato
 * (`GET /contacts/{wid}/profile`). Os dois têm o mesmo formato.
 */
final class Profile extends Model
{
    /**
     * @param string $about    Recado.
     * @param string $picture  URL da foto (CDN do WhatsApp, expira).
     * @param bool   $business Conta business.
     */
    public function __construct(
        public readonly string $wid,
        public readonly string $jid,
        public readonly string $lid,
        public readonly string $phone,
        public readonly string $about,
        public readonly string $picture,
        public readonly bool $business,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            wid: (string) ($data['wid'] ?? ''),
            jid: (string) ($data['jid'] ?? ''),
            lid: (string) ($data['lid'] ?? ''),
            phone: (string) ($data['phone'] ?? ''),
            about: (string) ($data['about'] ?? ''),
            picture: (string) ($data['picture'] ?? ''),
            business: self::bool($data['business'] ?? false),
        );
    }
}
