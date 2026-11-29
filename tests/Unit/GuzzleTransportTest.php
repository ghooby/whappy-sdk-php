<?php

declare(strict_types=1);

namespace Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Whappy\Config;
use Whappy\Exceptions\TransportException;
use Whappy\Http\GuzzleTransport;

/**
 * O GuzzleTransport roda sobre o MockHandler do Guzzle — nenhum socket é aberto.
 */
final class GuzzleTransportTest extends TestCase
{
    public function test_returns_raw_response_for_errors_and_normalizes_headers(): void
    {
        $history = [];
        $stack   = HandlerStack::create(new MockHandler([
            new Response(422, ['Content-Type' => 'application/json', 'X-RateLimit-Remaining' => '7'], '{"code":"VALIDATION_FAILED"}'),
        ]));
        $stack->push(Middleware::history($history));

        $response = (new GuzzleTransport(new Client(['handler' => $stack])))->send(
            'POST',
            'https://api.whappy.dev/v1/messages/text',
            ['X-Api-Key' => 'k', 'Content-Type' => 'application/json'],
            '{"to":"5511","text":"oi"}',
            new Config('k'),
        );

        self::assertSame(422, $response->status);
        self::assertSame('7', $response->header('X-RateLimit-Remaining'));
        self::assertSame('{"code":"VALIDATION_FAILED"}', $response->body);

        $sent = $history[0]['request'];
        self::assertSame('POST', $sent->getMethod());
        self::assertSame('k', $sent->getHeaderLine('X-Api-Key'));
        self::assertSame('{"to":"5511","text":"oi"}', (string) $sent->getBody());
        self::assertFalse($history[0]['options']['http_errors']);
    }

    public function test_connection_failure_becomes_transport_exception(): void
    {
        $mock = new MockHandler([
            new ConnectException('Connection refused', new Request('GET', 'https://api.whappy.dev/v1/ping')),
        ]);

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Connection refused');

        (new GuzzleTransport(new Client(['handler' => HandlerStack::create($mock)])))
            ->send('GET', 'https://api.whappy.dev/v1/ping', [], null, new Config('k'));
    }
}
