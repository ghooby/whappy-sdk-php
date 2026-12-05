<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Tipos que sobem por `POST /files`. Figurinha e nota de voz saem de imagem e
 * áudio processados com o preset `chat-sticker` / `chat-voice`.
 */
enum UploadType: string
{
    case Image    = 'image';
    case Video    = 'video';
    case Audio    = 'audio';
    case Document = 'document';
}
