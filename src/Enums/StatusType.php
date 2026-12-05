<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Tipo do status postado (`StatusPosted::$type`).
 */
enum StatusType: string
{
    case Text  = 'text';
    case Image = 'image';
    case Video = 'video';
    case Voice = 'voice';
}
