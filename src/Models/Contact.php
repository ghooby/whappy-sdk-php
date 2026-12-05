<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Contato sincronizado pela conexão (`GET /contacts`, `GET /contacts/{wid}`).
 *
 * Para exibir um nome, uma ordem que funciona bem é `name`, depois `notify`,
 * depois `phone` (veja {@see displayName()}).
 */
final class Contact extends Model
{
    /**
     * @param string $wid          Identificador principal: o JID quando conhecido, senão o LID.
     * @param string $jid          JID do telefone. Vazio quando só se conhece o LID.
     * @param string $name         Nome completo salvo na agenda. Vazio para quem não está salvo.
     * @param string $short        Primeiro nome salvo na agenda.
     * @param string $notify       Nome que a própria pessoa escolheu no WhatsApp.
     * @param string $organization Nome verificado da empresa (vazio = não se sabe).
     * @param bool   $self         É o próprio número da conexão.
     * @param bool   $hidden       Conhecido só pelo LID, visto num grupo sem expor o telefone.
     */
    public function __construct(
        public readonly string $wid,
        public readonly string $jid,
        public readonly string $lid,
        public readonly string $phone,
        public readonly string $name,
        public readonly string $short,
        public readonly string $notify,
        public readonly string $organization,
        public readonly bool $self,
        public readonly bool $hidden,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            wid: (string) ($data['wid'] ?? ''),
            jid: (string) ($data['jid'] ?? ''),
            lid: (string) ($data['lid'] ?? ''),
            phone: (string) ($data['phone'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            short: (string) ($data['short'] ?? ''),
            notify: (string) ($data['notify'] ?? ''),
            organization: (string) ($data['organization'] ?? ''),
            self: self::bool($data['self'] ?? false),
            hidden: self::bool($data['hidden'] ?? false),
        );
    }

    /** Primeiro nome não vazio entre `name`, `notify` e `phone`. */
    public function displayName(): string
    {
        foreach ([$this->name, $this->notify, $this->phone] as $candidate) {
            if ($candidate !== '') {
                return $candidate;
            }
        }

        return $this->wid;
    }
}
