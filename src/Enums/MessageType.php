<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Tipo da mensagem (`Message::$type`).
 *
 * Espelha `App\Enums\MessageType` do whappy-backend. O envio pela API gera
 * `text`, `image`, `video`, `audio`, `voice`, `document`, `location`,
 * `contact`, `sticker` e `reaction`; os demais aparecem em mensagens
 * recebidas. Valor desconhecido vira `null`.
 */
enum MessageType: string
{
    case Text     = 'text';
    case Image    = 'image';
    case Video    = 'video';
    case Audio    = 'audio';
    case Voice    = 'voice';
    case Document = 'document';
    case Location = 'location';
    case Contact  = 'contact';
    case Sticker  = 'sticker';
    case Reaction = 'reaction';
    case Poll     = 'poll';
    case Event    = 'event';
    case Invite   = 'invite';
    case Unknown  = 'unknown';
    case Pix      = 'pix';
    case Order    = 'order';
    case Product  = 'product';
}
