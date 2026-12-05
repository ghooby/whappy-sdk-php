<?php

declare(strict_types=1);

namespace Whappy\Models;

use Whappy\Enums\Participation;

/**
 * Participante de um grupo (`Group::$participants`, `POST /groups/{wid}/participants`).
 */
final class GroupParticipant extends Model
{
    public function __construct(
        public readonly string $jid,
        public readonly string $lid,
        public readonly string $phone,
        public readonly string $name,
        public readonly bool $self,
        public readonly ?Participation $participation,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            jid: (string) ($data['jid'] ?? ''),
            lid: (string) ($data['lid'] ?? ''),
            phone: (string) ($data['phone'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            self: self::bool($data['self'] ?? false),
            participation: self::enum(Participation::class, $data['participation'] ?? null),
        );
    }
}
