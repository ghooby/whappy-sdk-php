<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Quando marcar como lido (`preferences.read.messages` e `preferences.read.status`).
 *
 * `OnDemand` só vale para `read.messages` (marca quando você chama
 * `POST /messages/read`); `read.status` aceita `Immediately`, `Delayed` e `Off`.
 */
enum ReadMode: string
{
    case Immediately = 'immediately';
    case Delayed     = 'delayed';
    case OnDemand    = 'on_demand';
    case Off         = 'off';
}
