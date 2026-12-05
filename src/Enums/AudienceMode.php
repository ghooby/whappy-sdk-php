<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Regra de privacidade de status do número (`StatusAudience::$mode`).
 *
 * `Contacts`: todos os contatos; `Blacklist`: contatos exceto os de `list`;
 * `Whitelist`: só os de `list`.
 */
enum AudienceMode: string
{
    case Contacts  = 'contacts';
    case Blacklist = 'blacklist';
    case Whitelist = 'whitelist';
}
