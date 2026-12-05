<?php

declare(strict_types=1);

namespace Whappy\Models;

use DateTimeImmutable;
use Whappy\Enums\GroupType;
use Whappy\Enums\Participation;

/**
 * Um grupo ou comunidade (comunidade é um grupo com `type` = `community`).
 *
 * `participants` só vem preenchido quando pedido (`participants: true`) ou
 * em rotas que já o trazem; senão é lista vazia.
 */
final class Group extends Model
{
    /**
     * @param Participation|null     $participation Papel da sua conexão no grupo.
     * @param bool                   $announce      Só admins mandam mensagem.
     * @param bool                   $locked        Só admins editam as informações.
     * @param bool                   $restricted    Só admins adicionam participantes.
     * @param bool                   $approval      Entrada precisa de aprovação.
     * @param string|null            $parentWid     Comunidade dona, quando há.
     * @param list<GroupParticipant> $participants
     */
    public function __construct(
        public readonly string $wid,
        public readonly ?Person $owner,
        public readonly ?GroupType $type,
        public readonly ?Participation $participation,
        public readonly string $name,
        public readonly string $description,
        public readonly bool $announce,
        public readonly bool $hidden,
        public readonly bool $locked,
        public readonly bool $restricted,
        public readonly bool $approval,
        public readonly ?MessageExpiration $messageExpiration,
        public readonly ?string $parentWid,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly array $participants,
    ) {}

    public static function fromArray(array $data): static
    {
        $owner      = self::nullableMap($data['owner'] ?? null);
        $expiration = self::nullableMap($data['message_expiration'] ?? null);
        $parent     = self::str($data['parent_wid'] ?? null);

        return new self(
            wid: (string) ($data['wid'] ?? ''),
            owner: $owner !== null ? Person::fromArray($owner) : null,
            type: self::enum(GroupType::class, $data['type'] ?? null),
            participation: self::enum(Participation::class, $data['participation'] ?? null),
            name: (string) ($data['name'] ?? ''),
            description: (string) ($data['description'] ?? ''),
            announce: self::bool($data['announce'] ?? false),
            hidden: self::bool($data['hidden'] ?? false),
            locked: self::bool($data['locked'] ?? false),
            restricted: self::bool($data['restricted'] ?? false),
            approval: self::bool($data['approval'] ?? false),
            messageExpiration: $expiration !== null ? MessageExpiration::fromArray($expiration) : null,
            parentWid: $parent !== '' ? $parent : null,
            createdAt: self::date($data['created_at'] ?? null),
            participants: self::many(GroupParticipant::class, $data['participants'] ?? null),
        );
    }
}
