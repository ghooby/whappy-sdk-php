<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Tempo de mensagem temporária aceito na escrita: `PUT /profile/disappearing`,
 * `PUT /chats/{wid}/disappearing` e `PATCH /groups/{wid}/ephemeral`.
 *
 * Na leitura de grupo (`MessageExpiration::$duration`) pode vir também
 * `custom`, que não é aceito na escrita.
 */
enum DisappearingDuration: string
{
    case Off     = 'off';
    case Day     = '24h';
    case Week    = '7d';
    case Quarter = '90d';
}
