<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Ação sobre participantes (`POST /groups/{wid}/participants`).
 */
enum ParticipantAction: string
{
    case Add     = 'add';
    case Remove  = 'remove';
    case Promote = 'promote';
    case Demote  = 'demote';
}
