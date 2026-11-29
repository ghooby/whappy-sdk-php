<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Tipo da conta de WhatsApp da instância.
 */
enum InstanceType: string
{
    case Personal = 'personal';
    case Business = 'business';
}
