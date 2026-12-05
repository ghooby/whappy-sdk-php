<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Papel de alguém num grupo (`Group::$participation`, `GroupParticipant::$participation`).
 */
enum Participation: string
{
    case None       = 'none';
    case Member     = 'member';
    case Admin      = 'admin';
    case SuperAdmin = 'super_admin';
    case Owner      = 'owner';
}
