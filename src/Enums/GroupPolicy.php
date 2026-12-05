<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Quem pode fazer o que a {@see GroupSetting} controla.
 */
enum GroupPolicy: string
{
    case Anyone = 'anyone';
    case Admins = 'admins';
}
