<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Resposta a pedidos de entrada no grupo (`POST /groups/{wid}/requests`).
 */
enum RequestAction: string
{
    case Approve = 'approve';
    case Reject  = 'reject';
}
