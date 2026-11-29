<?php

declare(strict_types=1);

namespace Tests\Support;

use Whappy\Config;
use Whappy\Http\Response;
use Whappy\Http\Transport;

/**
 * Transport de teste: enfileira respostas e grava o que foi enviado, sem tocar
 * a rede. É a prova de que o núcleo do SDK é desacoplado do Guzzle — basta
 * implementar {@see Transport}.
 */
final class FakeTransport implements Transport
{
    /** @var list<array{method:string,url:string,path:string,headers:array<string,string>,body:?string}> */
    public array $calls = [];

    /** @var list<Response|\Throwable> */
    private array $queue = [];

    /**
     * Enfileira a próxima resposta (FIFO).
     *
     * @param array<string,mixed>  $body
     * @param array<string,string> $headers
     */
    public function push(array $body, int $status = 200, array $headers = []): self
    {
        $this->queue[] = self::json($status, $body, $headers);

        return $this;
    }

    /** Enfileira uma resposta crua (corpo arbitrário, não-JSON). */
    public function pushRaw(Response $response): self
    {
        $this->queue[] = $response;

        return $this;
    }

    /** Enfileira uma exceção a ser lançada no próximo envio. */
    public function fail(\Throwable $error): self
    {
        $this->queue[] = $error;

        return $this;
    }

    public function send(string $method, string $url, array $headers, ?string $body, Config $config): Response
    {
        $path = (string) parse_url($url, PHP_URL_PATH);

        $this->calls[] = ['method' => $method, 'url' => $url, 'path' => $path, 'headers' => $headers, 'body' => $body];

        $next = array_shift($this->queue);

        if ($next instanceof \Throwable) {
            throw $next;
        }

        return $next ?? self::json(500, ['code' => 'INTERNAL_ERROR', 'message' => 'Sem stub para ' . $method . ' ' . $path]);
    }

    /** @return array{method:string,url:string,path:string,headers:array<string,string>,body:?string} */
    public function lastCall(): array
    {
        return $this->calls[array_key_last($this->calls)];
    }

    /** @return array<string,mixed> */
    public function lastBody(): array
    {
        $body = $this->lastCall()['body'];

        return $body !== null ? (array) json_decode($body, true) : [];
    }

    /**
     * @param array<string,mixed>  $body
     * @param array<string,string> $headers
     */
    public static function json(int $status, array $body, array $headers = []): Response
    {
        return new Response($status, array_merge(['content-type' => 'application/json'], $headers), json_encode($body, JSON_THROW_ON_ERROR));
    }
}
