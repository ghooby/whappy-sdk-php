<?php

declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Framework\TestCase as BaseTestCase;
use Whappy\Config;
use Whappy\Whappy;

abstract class TestCase extends BaseTestCase
{
    protected FakeTransport $transport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->transport = new FakeTransport();
    }

    /** Cliente com instância configurada e retry desligado. */
    protected function whappy(?string $instanceId = 'ins_test', int $maxRetries = 0): Whappy
    {
        return new Whappy(new Config('key_test', $instanceId, maxRetries: $maxRetries), transport: $this->transport);
    }

    /**
     * Confere a última requisição: método, URL (path + query), corpo e se o
     * header `X-Instance-ID` foi enviado.
     *
     * @param array<string,mixed>|null $body Corpo JSON esperado (null = sem corpo).
     */
    protected function assertLastRequest(string $method, string $pathAndQuery, ?array $body = null, bool $withInstance = true): void
    {
        $request = $this->transport->lastCall();

        self::assertSame($method, $request['method']);
        self::assertSame('https://api.whappy.dev/v1' . $pathAndQuery, $request['url']);

        if ($body === null) {
            self::assertNull($request['body']);
            self::assertArrayNotHasKey('Content-Type', $request['headers']);
        } else {
            self::assertSame('application/json', $request['headers']['Content-Type']);
            self::assertSame($body, $this->transport->lastBody());
        }

        if ($withInstance) {
            self::assertSame('ins_test', $request['headers']['X-Instance-ID'] ?? null);
        } else {
            self::assertArrayNotHasKey('X-Instance-ID', $request['headers']);
        }
    }
}
