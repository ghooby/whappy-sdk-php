<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Status da mensagem enviada.
 *
 * `Pending` quando ainda depende de processamento de mídia; `Queued` quando já
 * está na fila de envio. O resultado real (sent/delivered/failed) chega depois
 * por webhook.
 */
enum MessageStatus: string
{
    case Pending   = 'pending';
    case Queued    = 'queued';
    case Sent      = 'sent';
    case Delivered = 'delivered';
    case Failed    = 'failed';
    case Canceled  = 'canceled';
}
