<?php

declare(strict_types=1);

namespace Whappy\Http;

/**
 * Descrição pura de uma requisição HTTP, independente de transporte.
 *
 * Não sabe montar URL absoluta nem autenticar — isso é papel do {@see Client}.
 * É de propósito um saco de dados burro, trivial de reimplementar em qualquer
 * linguagem.
 */
final class Request
{
    /**
     * @param string                    $method           Verbo HTTP em maiúsculas (GET, POST, DELETE).
     * @param string                    $path             Caminho relativo à base (ex.: `/messages/text`).
     * @param array<string,mixed>|null  $body             Corpo JSON (null = sem corpo).
     * @param bool                      $requiresInstance A rota exige o header `X-Instance-ID`.
     * @param array<string,scalar|null> $query            Parâmetros de query string.
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly ?array $body = null,
        public readonly bool $requiresInstance = false,
        public readonly array $query = [],
    ) {}

    public static function get(string $path, bool $requiresInstance = false): self
    {
        return new self('GET', $path, null, $requiresInstance);
    }

    /** @param array<string,mixed>|null $body */
    public static function post(string $path, ?array $body = null, bool $requiresInstance = false): self
    {
        return new self('POST', $path, $body, $requiresInstance);
    }

    public static function delete(string $path, bool $requiresInstance = false): self
    {
        return new self('DELETE', $path, null, $requiresInstance);
    }
}
