<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Indicador de presença no chat (`POST /chats/{wid}/presence`).
 *
 * `Typing` mostra "digitando…", `Recording` mostra "gravando áudio…" e
 * `Paused` apaga o indicador.
 */
enum PresenceType: string
{
    case Typing    = 'typing';
    case Recording = 'recording';
    case Paused    = 'paused';
}
