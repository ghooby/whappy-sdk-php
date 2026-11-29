<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Status da instância (conexão de WhatsApp).
 */
enum InstanceStatus: string
{
    case Created           = 'created';
    case Pairing           = 'pairing';
    case Connected         = 'connected';
    case Disconnected      = 'disconnected';
    case Unpaired          = 'unpaired';
    case TemporaryBanned   = 'temporary_banned';
    case PermanentlyBanned = 'permanently_banned';
}
