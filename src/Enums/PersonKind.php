<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Que tipo de conta é uma pessoa (`Person::$kind`).
 */
enum PersonKind: string
{
    case Self    = 'self';
    case Contact = 'contact';
    case Bot     = 'bot';
    case MetaAi  = 'meta-ai';
    case Unknown = 'unknown';
}
