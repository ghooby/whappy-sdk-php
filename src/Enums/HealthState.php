<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Estado consolidado da instância em `GET /health` (`Health::$state`).
 */
enum HealthState: string
{
    case Banned       = 'banned';
    case Unpaired     = 'unpaired';
    case Disconnected = 'disconnected';
    case Unstable     = 'unstable';
    case Syncing      = 'syncing';
    case Ready        = 'ready';
}
