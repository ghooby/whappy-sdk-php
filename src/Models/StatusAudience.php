<?php

declare(strict_types=1);

namespace Whappy\Models;

use Whappy\Enums\AudienceMode;

/**
 * Quem vê os status do número (`GET /status/audience`).
 *
 * `mode` e `list` são a regra de privacidade configurada no celular;
 * `recipients` é quem receberia um status postado agora.
 */
final class StatusAudience extends Model
{
    /**
     * @param list<string> $list       Exceções (`blacklist`) ou escolhidos (`whitelist`). Vazio em `contacts`.
     * @param list<string> $recipients Destinatários já resolvidos a partir da regra.
     */
    public function __construct(
        public readonly ?AudienceMode $mode,
        public readonly array $list,
        public readonly array $recipients,
    ) {}

    public static function fromArray(array $data): static
    {
        return new self(
            mode: self::enum(AudienceMode::class, $data['mode'] ?? null),
            list: self::strings($data['list'] ?? null),
            recipients: self::strings($data['recipients'] ?? null),
        );
    }
}
