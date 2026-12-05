<?php

declare(strict_types=1);

namespace Whappy\Enums;

/**
 * Alcance do webhook: `Global` recebe eventos de todas as instâncias da
 * organização; `Scoped` só das listadas em `instances`.
 */
enum WebhookType: string
{
    case Global = 'global';
    case Scoped = 'scoped';
}
