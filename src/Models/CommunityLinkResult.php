<?php

declare(strict_types=1);

namespace Whappy\Models;

/**
 * Resultado de vincular (`POST`) ou desvincular (`DELETE`) grupos de uma
 * comunidade (`/communities/{wid}/groups`).
 *
 * Cada grupo é uma chamada separada ao WhatsApp, então a operação não é tudo
 * ou nada: `succeeded` traz os WIDs que deram certo (`linked` ou `unlinked`
 * na API) e `failed` os que falharam.
 */
final class CommunityLinkResult extends Model
{
    /**
     * @param list<string> $succeeded
     * @param list<string> $failed
     */
    public function __construct(
        public readonly array $succeeded,
        public readonly array $failed,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            succeeded: self::strings($data['linked'] ?? $data['unlinked'] ?? null),
            failed: self::strings($data['failed'] ?? null),
        );
    }
}
