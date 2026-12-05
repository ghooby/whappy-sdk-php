<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Origem de uma entrega de webhook: `Automatic` (envio normal e retentativas)
 * ou `Manual` (reenvio por `POST /webhooks/{id}/resend` ou pelo painel).
 */
enum DeliverySource: string
{
    case Automatic = 'automatic';
    case Manual    = 'manual';
}
