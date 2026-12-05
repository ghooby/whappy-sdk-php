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
     * @param string                    $method           Verbo HTTP em maiúsculas (GET, POST, PUT, PATCH, DELETE).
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

    /** @param array<string,scalar|null> $query */
    public static function get(string $path, bool $requiresInstance = false, array $query = []): self
    {
        return new self('GET', $path, null, $requiresInstance, $query);
    }

    /** @param array<string,mixed>|null $body */
    public static function post(string $path, ?array $body = null, bool $requiresInstance = false): self
    {
        return new self('POST', $path, $body, $requiresInstance);
    }

    /** @param array<string,mixed>|null $body */
    public static function put(string $path, ?array $body = null, bool $requiresInstance = false): self
    {
        return new self('PUT', $path, $body, $requiresInstance);
    }

    /** @param array<string,mixed>|null $body */
    public static function patch(string $path, ?array $body = null, bool $requiresInstance = false): self
    {
        return new self('PATCH', $path, $body, $requiresInstance);
    }

    /**
     * `DELETE` aceita corpo: algumas rotas identificam o alvo nele
     * (ex.: `DELETE /messages` com `chat` + `wid`).
     *
     * @param array<string,mixed>|null $body
     */
    public static function delete(string $path, bool $requiresInstance = false, ?array $body = null): self
    {
        return new self('DELETE', $path, $body, $requiresInstance);
    }
}
