<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Tipo do grupo (`Group::$type`).
 */
enum GroupType: string
{
    case Regular      = 'regular';
    case Community    = 'community';
    case Announcement = 'announcement';
    case Subgroup     = 'subgroup';
}
