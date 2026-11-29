<?php

declare(strict_types=1);

namespace Whappy\Models;

use DateTimeImmutable;
use Whappy\Enums\InstanceStatus;
use Whappy\Enums\InstanceType;

/**
 * Instância — uma conexão de WhatsApp (`ins_…`).
 *
 * Volta de `POST /pairing/scan` e `POST /pairing/code`. O `id` é o que vai no
 * header `X-Instance-ID` (ver `Whappy::withInstance()`).
 */
final class Instance extends Model
{
    public function __construct(
        public readonly string $id,
        public readonly string $object,
        public readonly ?string $name,
        public readonly ?string $phone,
        public readonly ?string $device,
        public readonly ?string $jid,
        public readonly ?string $lid,
        public readonly ?string $profileName,
        public readonly ?string $profilePicture,
        public readonly ?InstanceType $type,
        public readonly ?InstanceStatus $status,
        public readonly ?DateTimeImmutable $pairedAt,
        public readonly ?DateTimeImmutable $connectedAt,
        public readonly ?DateTimeImmutable $disconnectedAt,
        public readonly ?DateTimeImmutable $bannedAt,
        public readonly ?DateTimeImmutable $banExpiresAt,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $updatedAt,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            object: (string) ($data['object'] ?? 'instance'),
            name: self::str($data['name'] ?? null),
            phone: self::str($data['phone'] ?? null),
            device: self::str($data['device'] ?? null),
            jid: self::str($data['jid'] ?? null),
            lid: self::str($data['lid'] ?? null),
            profileName: self::str($data['profile_name'] ?? null),
            profilePicture: self::str($data['profile_picture'] ?? null),
            type: self::enum(InstanceType::class, $data['type'] ?? null),
            status: self::enum(InstanceStatus::class, $data['status'] ?? null),
            pairedAt: self::date($data['paired_at'] ?? null),
            connectedAt: self::date($data['connected_at'] ?? null),
            disconnectedAt: self::date($data['disconnected_at'] ?? null),
            bannedAt: self::date($data['banned_at'] ?? null),
            banExpiresAt: self::date($data['ban_expires_at'] ?? null),
            createdAt: self::date($data['created_at'] ?? null),
            updatedAt: self::date($data['updated_at'] ?? null),
        );
    }
}
