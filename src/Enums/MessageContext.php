<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Contexto do chat de destino da mensagem (`Message::$context`).
 */
enum MessageContext: string
{
    case Contact    = 'contact';
    case Group      = 'group';
    case Newsletter = 'newsletter';
    case Status     = 'status';
    case Self       = 'self';
    case MetaAi     = 'meta-ai';
    case Bot        = 'bot';
    case Unknown    = 'unknown';
}
