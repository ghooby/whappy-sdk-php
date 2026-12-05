<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Status de um arquivo do storage (`/files`). `Pending`: reservado, esperando
 * os bytes e o `/process`. `Ready`: o id já serve de `file_id`.
 */
enum FileStatus: string
{
    case Pending    = 'pending';
    case Processing = 'processing';
    case Ready      = 'ready';
    case Failed     = 'failed';
}
