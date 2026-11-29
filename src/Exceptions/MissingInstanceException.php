<?php

declare(strict_types=1);

namespace Whappy\Exceptions;

/**
 * A rota exige `X-Instance-ID` e o cliente não tem instância configurada.
 *
 * Lançada antes de qualquer requisição — use `$whappy->withInstance('ins_…')`
 * ou `new Config(apiKey: …, instanceId: …)`.
 */
final class MissingInstanceException extends WhappyException
{
    public static function forPath(string $path): self
    {
        return new self(
            "A rota {$path} exige uma instância (header X-Instance-ID). Use \$whappy->withInstance('ins_…').",
        );
    }
}
