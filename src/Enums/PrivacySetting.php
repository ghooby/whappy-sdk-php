<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Valor de uma configuração de privacidade (`GET`/`PATCH /profile/privacy`).
 *
 * Cada campo aceita só parte dos valores:
 *  - `last_seen`, `profile`, `status`, `group_add`: `All`, `Contacts`, `None`
 *    (na leitura pode vir `ContactBlacklist`, que a API não aceita na escrita);
 *  - `online`: `All`, `MatchLastSeen`;
 *  - `read_receipts`: `All`, `None`;
 *  - `call_add`: `All`, `Known` (silencia chamadas de desconhecidos).
 */
enum PrivacySetting: string
{
    case All              = 'all';
    case Contacts         = 'contacts';
    case ContactBlacklist = 'contact_blacklist';
    case None             = 'none';
    case MatchLastSeen    = 'match_last_seen';
    case Known            = 'known';
}
