<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Download automático de mídia recebida (`preferences.download.mode`).
 *
 * `Off` nunca baixa sozinho; `Sync` baixa antes de enviar o evento da
 * mensagem; `Async` envia o evento na hora e a mídia chega depois em
 * `media:download/completed`.
 */
enum DownloadMode: string
{
    case Off   = 'off';
    case Sync  = 'sync';
    case Async = 'async';
}
