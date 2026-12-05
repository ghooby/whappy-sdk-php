<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Configuração de grupo alterável por `PATCH /groups/{wid}/settings`.
 */
enum GroupSetting: string
{
    case SendMessages        = 'send_messages';
    case EditGroupInfo       = 'edit_group_info';
    case ApproveParticipants = 'approve_participants';
    case AddParticipants     = 'add_participants';
}
