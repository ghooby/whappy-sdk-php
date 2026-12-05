<?php

declare(strict_types=1);

namespace Whappy\Models;

use Whappy\Enums\PrivacySetting;

/**
 * Privacidade do número (`GET`/`PATCH /profile/privacy`).
 *
 * Veja em {@see PrivacySetting} quais valores cada campo aceita.
 */
final class PrivacySettings extends Model
{
    /**
     * @param PrivacySetting|null $lastSeen     Visto por último.
     * @param PrivacySetting|null $online       Quem vê que você está online.
     * @param PrivacySetting|null $profile      Foto do perfil.
     * @param PrivacySetting|null $status       Recado.
     * @param PrivacySetting|null $groupAdd     Quem pode te adicionar em grupo.
     * @param PrivacySetting|null $readReceipts Confirmação de leitura.
     * @param PrivacySetting|null $callAdd      Chamadas de desconhecidos.
     */
    public function __construct(
        public readonly ?PrivacySetting $lastSeen,
        public readonly ?PrivacySetting $online,
        public readonly ?PrivacySetting $profile,
        public readonly ?PrivacySetting $status,
        public readonly ?PrivacySetting $groupAdd,
        public readonly ?PrivacySetting $readReceipts,
        public readonly ?PrivacySetting $callAdd,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            lastSeen: self::enum(PrivacySetting::class, $data['last_seen'] ?? null),
            online: self::enum(PrivacySetting::class, $data['online'] ?? null),
            profile: self::enum(PrivacySetting::class, $data['profile'] ?? null),
            status: self::enum(PrivacySetting::class, $data['status'] ?? null),
            groupAdd: self::enum(PrivacySetting::class, $data['group_add'] ?? null),
            readReceipts: self::enum(PrivacySetting::class, $data['read_receipts'] ?? null),
            callAdd: self::enum(PrivacySetting::class, $data['call_add'] ?? null),
        );
    }
}
