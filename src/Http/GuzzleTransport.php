<?php

declare(strict_types=1);

namespace Whappy\Http;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Request as PsrRequest;
use Whappy\Config;
use Whappy\Exceptions\TransportException;

/**
 * Implementação de {@see Transport} sobre o Guzzle.
 *
 * É o único arquivo do SDK que importa Guzzle. `http_errors` fica desligado:
 * a {@see Response} volta crua e o {@see Client} traduz status em exceções.
 */
final class GuzzleTransport implements Transport
{
    private readonly ClientInterface $guzzle;

    public function __construct(?ClientInterface $guzzle = null)
    {
        $this->guzzle = $guzzle ?? new GuzzleClient();
    }

    public function send(string $method, string $url, array $headers, ?string $body, Config $config): Response
    {
        try {
            $psr = $this->guzzle->send(new PsrRequest($method, $url, $headers, $body), [
                'timeout'         => $config->timeout,
                'connect_timeout' => $config->connectTimeout,
                'http_errors'     => false,
                'allow_redirects' => false,
            ]);
        } catch (GuzzleException $e) {
            throw new TransportException('Falha de comunicação com a API Whappy: ' . $e->getMessage(), previous: $e);
        }

        $normalized = [];

        foreach ($psr->getHeaders() as $name => $values) {
            $normalized[strtolower((string) $name)] = implode(', ', $values);
        }

        return new Response($psr->getStatusCode(), $normalized, (string) $psr->getBody());
    }
}
