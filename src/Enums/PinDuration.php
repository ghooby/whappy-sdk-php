<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Por quanto tempo fixar uma mensagem (`POST /messages/pin`). Padrão da API: `7d`.
 */
enum PinDuration: string
{
    case Day   = '24h';
    case Week  = '7d';
    case Month = '30d';
}
