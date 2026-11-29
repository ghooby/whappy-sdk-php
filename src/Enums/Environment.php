<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Ambiente do evento de webhook.
 */
enum Environment: string
{
    case Live = 'live';
    case Test = 'test';
}
