<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Tipo da mensagem (`Message::$type`), conforme o OpenAPI.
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
}
